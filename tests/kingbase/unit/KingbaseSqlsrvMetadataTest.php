<?php

declare(strict_types=1);

namespace tests\kingbase\unit;

use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use think\db\connector\KingbaseSqlsrv;

class KingbaseSqlsrvMetadataTest extends TestCase
{
    public function testReadsRequiredColumnsAndEveryPrimaryKeyMember(): void
    {
        $rows = [
            $this->column('tenant_id', 'no', 1),
            $this->column('entry_id', 'NO', 1),
            $this->column('code', 'NO', 0, 0, 'varchar', "'unset'"),
            $this->column('reference_id', 'YES'),
        ];
        $connector = $this->metadataConnector($rows, 2);

        $fields = $connector->getFields('[Sales].[Entry]');

        $this->assertSame(['tenant_id', 'entry_id', 'code', 'reference_id'], array_keys($fields));
        $this->assertSame([true, true, false, false], array_column($fields, 'primary'));
        $this->assertSame([true, true, true, false], array_column($fields, 'notnull'));
        $this->assertSame('varchar', $fields['code']['type']);
        $this->assertSame("'unset'", $fields['code']['default']);
        $this->assertSame(['tenant_id', 'entry_id'], $connector->getTableInfo('[Sales].[Entry]', 'pk'));
    }

    public function testReportsIdentityIndependentlyOfPrimaryKeys(): void
    {
        $connector = $this->metadataConnector([
            $this->column('generated_id', 'NO', 0, 1),
            $this->column('unique_code', 'NO'),
            $this->column('foreign_value', 'YES'),
        ], 2);

        $fields = $connector->getFields('[Sales].[Entry]');

        $this->assertSame([false, false, false], array_column($fields, 'primary'));
        $this->assertSame([true, false, false], array_column($fields, 'autoinc'));
        $this->assertSame('generated_id', $connector->getTableInfo('[Sales].[Entry]', 'autoinc'));
        $this->assertNull($connector->getTableInfo('[Sales].[Entry]', 'pk'));
    }

    public function testMissingTableReturnsEmptyFields(): void
    {
        $this->assertSame([], $this->metadataConnector([])->getFields('[Sales].[Entry]'));
    }

    public function testReturnsDiscoveredIdentityAsStringAndKeepsExplicitOtherFieldType(): void
    {
        $connector = $this->metadataConnector([
            $this->column('generated_id', 'NO', 1, 1),
            $this->column('explicit_id', 'YES'),
        ]);
        $connector->method('getAutoID')->willReturn('123');

        $query = $connector->newQuery()->table('[Sales].[Entry]');
        $this->assertSame('123', $connector->getLastInsID($query));
        $this->assertSame('generated_id', $query->getAutoInc());

        $query = $connector->newQuery()->table('[Sales].[Entry]')->autoinc('explicit_id');
        $this->assertSame(123, $connector->getLastInsID($query));
    }

    private function metadataConnector(array $rows, int $reads = 1): KingbaseSqlsrv
    {
        $statement = $this->createMock(PDOStatement::class);
        $statement->expects($this->exactly($reads))->method('fetchAll')->with(PDO::FETCH_ASSOC)->willReturn($rows);
        $statement->expects($this->exactly($reads))->method('closeCursor')->willReturn(true);
        $resolved = $this->createConfiguredMock(PDOStatement::class, [
            'fetch' => ['Sales', 'Entry', '731', 'test_db'],
            'closeCursor' => true,
        ]);

        $connector = $this->getMockBuilder(KingbaseSqlsrv::class)
            ->setConstructorArgs([['type' => 'kingbaseSqlsrv']])
            ->onlyMethods(['getPDOStatement', 'getAutoID'])
            ->getMock();
        $connector->method('getPDOStatement')->willReturnCallback(
            function (string $sql, array $bind) use ($statement, $resolved): PDOStatement {
                if (isset($bind['relation'])) {
                    $this->assertSame([['[Sales].[Entry]', PDO::PARAM_STR]], array_values($bind));

                    return $resolved;
                }
                $this->assertSame([
                    'schema_name' => ['Sales', PDO::PARAM_STR],
                    'table_name' => ['Entry', PDO::PARAM_STR],
                ], $bind);
                $this->assertStringContainsString('t.table_schema = :schema_name AND t.table_name = :table_name', $sql);
                $this->assertStringContainsString("pk.conrelid = rel.oid AND pk.contype = 'p' AND a.attnum = ANY(pk.conkey)", $sql);
                $this->assertStringContainsString("a.attidentity <> ''", $sql);
                $this->assertStringContainsString('pg_catalog.pg_get_serial_sequence(', $sql);

                return $statement;
            }
        );

        return $connector;
    }

    private function column(string $name, string $nullable, int $primary = 0, int $autoinc = 0, string $type = 'integer', ?string $default = null): array
    {
        return [
            'COLUMN_NAME' => $name,
            'DATA_TYPE' => $type,
            'COLUMN_DEFAULT' => $default,
            'IS_NULLABLE' => $nullable,
            'IS_PRIMARY' => (string) $primary,
            'IS_AUTOINC' => (string) $autoinc,
        ];
    }
}
