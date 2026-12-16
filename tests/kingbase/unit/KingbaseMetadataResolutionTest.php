<?php

declare(strict_types=1);

namespace tests\kingbase\unit;

use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use think\DbManager;
use think\db\connector\KingbaseMysql;
use think\db\connector\KingbaseOracle;
use think\db\connector\KingbaseSqlsrv;

class KingbaseMetadataResolutionTest extends TestCase
{
    public function testMetadataFollowsResolvedTableAfterSearchPathChanges(): void
    {
        $old = $this->relation(['first_schema', 'entry', '700', 'test_db']);
        $new = $this->relation(['second_schema', 'entry', '701', 'test_db']);
        $recreated = $this->relation(['second_schema', 'entry', '702', 'test_db']);
        $connector = $this->getMockBuilder(KingbaseMysql::class)
            ->setConstructorArgs([['type' => 'kingbaseMysql']])
            ->onlyMethods(['getPDOStatement', 'getTableFieldsInfo'])
            ->getMock();
        $connector->expects($this->exactly(4))->method('getPDOStatement')
            ->with($this->stringContains('pg_catalog.to_regclass(:relation)'), ['relation' => ['entry', PDO::PARAM_STR]])
            ->willReturnOnConsecutiveCalls($old, $old, $new, $recreated);
        $connector->expects($this->exactly(3))->method('getTableFieldsInfo')->with('entry')
            ->willReturnOnConsecutiveCalls(
                ['id' => 'int', '_pk' => 'id'],
                ['reference' => 'int', '_pk' => 'reference'],
                ['rebuilt' => 'int', '_pk' => 'rebuilt']
            );

        self::assertSame(['id'], $connector->getTableFields('entry'));
        self::assertSame('id', $connector->getTableInfo('entry', 'pk'));
        self::assertSame('reference', $connector->getTableInfo('entry', 'pk'));
        self::assertSame(['rebuilt'], $connector->getTableFields('entry'));
    }

    public function testOracleUsesBuilderSpellingWithoutFoldingExplicitQuotes(): void
    {
        $connector = $this->getMockBuilder(KingbaseOracle::class)
            ->setConstructorArgs([['type' => 'kingbaseOracle']])
            ->onlyMethods(['getPDOStatement'])
            ->getMock();
        $connector->expects($this->exactly(2))->method('getPDOStatement')
            ->withConsecutive(
                [$this->stringContains('COALESCE(pg_catalog.to_regclass(:quoted), '), [
                    'relation' => ['app.MixedName', PDO::PARAM_STR],
                    'quoted' => ['"app"."MixedName"', PDO::PARAM_STR],
                ]],
                [$this->logicalNot($this->stringContains('COALESCE')), [
                    'relation' => ['"app"."Other.Name"', PDO::PARAM_STR],
                ]]
            )->willReturn($this->relation(false));

        self::assertSame([], $connector->getFields('app.MixedName'));
        self::assertSame([], $connector->getTableFields('"app"."Other.Name" AS "source alias"'));
    }

    public function testSqlServerPreservesThreePartNamingAndQuotedSpace(): void
    {
        $connector = $this->getMockBuilder(KingbaseSqlsrv::class)
            ->setConstructorArgs([['type' => 'kingbaseSqlsrv']])
            ->onlyMethods(['getPDOStatement'])
            ->getMock();
        $connector->expects($this->once())->method('getPDOStatement')
            ->with($this->stringContains('pg_catalog.to_regclass(:relation)'), [
                'relation' => ['[CurrentDb].[Sales].[Order Entry]', PDO::PARAM_STR],
            ])->willReturn($this->relation(false));

        self::assertSame([], $connector->getTableFields('[CurrentDb] . [Sales].[Order Entry] AS [source row]'));
        self::assertSame([], $connector->getFields('[CurrentDb].[Sales].[Order Entry]; SELECT 1'));
    }

    public function testMetadataPreservesBusinessSqlAndCursorWithoutRevivingDisconnectedCursor(): void
    {
        $write = $this->createMock(PDO::class);
        $read = $this->createMock(PDO::class);
        $original = $this->createMock(PDOStatement::class);
        $original->expects($this->never())->method('closeCursor');
        $columns = $this->createConfiguredMock(PDOStatement::class, ['fetchAll' => [], 'closeCursor' => true]);
        $connector = new class (['type' => 'kingbaseMysql']) extends KingbaseMysql {
            public array $probes = [];

            public function seedBusinessState(PDO $write, PDO $read, PDOStatement $statement): void
            {
                $this->links = [$write, $read];
                $this->linkID = $write;
                $this->PDOStatement = $statement;
                $this->queryStr = 'SELECT id FROM application WHERE id = :id';
                $this->bind = ['id' => [123, PDO::PARAM_INT]];
                $this->queryStartTime = 1.0;
            }

            public function businessState(): array
            {
                return [$this->linkID, $this->PDOStatement, $this->queryStr, $this->bind, $this->queryStartTime];
            }

            public function getPDOStatement(string $sql, array $bind = [], bool $master = false, bool $procedure = false): PDOStatement
            {
                [$pdo, $statement, $disconnected] = array_shift($this->probes);
                if ($disconnected) {
                    $this->links = [$pdo];
                }
                $this->linkID = $pdo;
                $this->queryStr = $sql;
                $this->bind = $bind;
                $this->queryStartTime = 2.0;

                return $this->PDOStatement = $statement;
            }
        };
        $connector->seedBusinessState($write, $read, $original);
        $businessState = $connector->businessState();
        $connector->probes = [
            [$read, $this->relation(['schema_name', 'entry', '701', 'test_db']), false],
            [$read, $columns, false],
            [$read, $this->relation(false), true],
        ];

        self::assertSame([], $connector->getFields('entry'));
        self::assertSame($businessState, $connector->businessState());

        self::assertSame([], $connector->getFields('no_such_table'));
        $businessState[0] = $read;
        $businessState[1] = null;
        self::assertSame($businessState, $connector->businessState());
    }

    /** @dataProvider metadataModesWithInsertIdentity */
    public function testMetadataDoesNotPublishInternalSqlOrReplaceGeneratedIdentity(string $class, string $type, string $write): void
    {
        $value = '123';
        $pdo = $this->createMock(PDO::class);
        $pdo->method('lastInsertId')->willReturnCallback(static function (?string $sequence = null) use (&$value): string {
            return null === $sequence ? $value : 'explicit-sequence';
        });
        $insert = $this->createConfiguredMock(PDOStatement::class, ['rowCount' => 1]);
        $metadata = $this->relation(false);
        $connector = $this->getMockBuilder($class)
            ->setConstructorArgs([['type' => $type]])
            ->onlyMethods(['getPDOStatement'])
            ->getMock();
        $manager = new DbManager();
        $logged = [];
        $manager->listen(static function (string $sql) use (&$logged): void {
            $logged[] = $sql;
        });
        $connector->setDb($manager);

        $useStatement = function (PDO $link, PDOStatement $statement, string $sql, array $bind = []): void {
            $this->linkID = $link;
            $this->PDOStatement = $statement;
            $this->queryStr = $sql;
            $this->bind = $bind;
            $this->queryStartTime = microtime(true);
            $this->trigger();
        };
        $connector->expects($this->once())->method('getPDOStatement')
            ->willReturnCallback(static function (string $sql, array $bind) use ($connector, $pdo, $metadata, $useStatement, &$value): PDOStatement {
                // 模拟 PDO_KDB 将后续 SELECT 的结果用于 lastInsertId。
                $value = 'catalog_schema';
                $useStatement->call($connector, $pdo, $metadata, $sql, $bind);

                return $metadata;
            });

        $firstSql = $write . ' INTO entry VALUES (123)';
        $useStatement->call($connector, $pdo, $insert, $firstSql);
        self::assertSame([], $connector->getFields('entry'));
        self::assertSame('123', $connector->getAutoID());
        self::assertSame('explicit-sequence', $connector->getAutoID('entry_sequence'));
        self::assertSame($firstSql, $connector->getLastSql());
        self::assertSame([$firstSql], $logged);

        $nextSql = 'INSERT INTO entry VALUES (124)';
        $value = '124';
        $useStatement->call($connector, $pdo, $this->createMock(PDOStatement::class), $nextSql);
        self::assertSame('124', $connector->getAutoID());
        self::assertSame([$firstSql, $nextSql], $logged);

        $differentPdo = $this->createConfiguredMock(PDO::class, ['lastInsertId' => '125']);
        $useStatement->call($connector, $differentPdo, $insert, $nextSql);
        self::assertSame('125', $connector->getAutoID());
    }

    public static function metadataModesWithInsertIdentity(): array
    {
        return [
            [KingbaseMysql::class, 'kingbaseMysql', 'INSERT'],
            [KingbaseMysql::class, 'kingbaseMysql', 'REPLACE'],
            [KingbaseSqlsrv::class, 'kingbaseSqlsrv', 'INSERT'],
        ];
    }

    private function relation(array|false $result): PDOStatement
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->method('fetch')->with(PDO::FETCH_NUM)->willReturn($result);
        $statement->method('closeCursor')->willReturn(true);

        return $statement;
    }
}
