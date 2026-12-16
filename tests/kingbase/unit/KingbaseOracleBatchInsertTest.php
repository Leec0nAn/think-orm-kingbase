<?php

declare(strict_types=1);

namespace tests\kingbase\unit;

use PDO;
use PHPUnit\Framework\TestCase;
use think\db\BaseQuery;
use think\db\connector\KingbaseOracle;
use think\db\exception\DbException;
use think\db\Raw;

class KingbaseOracleBatchInsertTest extends TestCase
{
    public function testReorderedRowKeysMatchFirstRowColumnOrder(): void
    {
        $query = $this->newQuery();

        self::assertSame(
            'INSERT INTO "orders" ("receiver" , "city") VALUES ( \'Alice\',\'Beijing\' ) , ( \'Bob\',\'Shanghai\' )',
            $this->renderInsert($query, [
                ['receiver' => 'Alice', 'city' => 'Beijing'],
                ['city' => 'Shanghai', 'receiver' => 'Bob'],
            ])
        );
    }

    public function testExplicitNullAndRawValueFollowColumnOrderAfterFieldFiltering(): void
    {
        $query = $this->newQuery()->field(['receiver', 'city'])->strict(false);

        self::assertSame(
            'INSERT INTO "orders" ("receiver" , "city") VALUES ( UPPER(\'alice\'),\'Beijing\' ) , ( \'Bob\',NULL )',
            $this->renderInsert($query, [
                ['receiver' => new Raw('UPPER(\'alice\')'), 'city' => 'Beijing'],
                ['city' => null, 'receiver' => 'Bob', 'note' => 'excluded'],
            ])
        );
    }

    /** @dataProvider incompatibleRows */
    public function testRejectsDifferentWritableFieldsWithoutLeakingBinds(array $row): void
    {
        $query = $this->newQuery();
        $originalBind = ['previous' => ['keep', PDO::PARAM_STR]];
        $query->bind($originalBind);

        $this->expectException(DbException::class);
        $this->expectExceptionMessage('row 2 must have the same writable fields as the first row');

        try {
            $this->renderInsert($query, [
                ['receiver' => 'Alice', 'city' => 'Beijing'],
                $row,
            ]);
        } finally {
            self::assertSame($originalBind, $query->getBind(false));
        }
    }

    public static function incompatibleRows(): array
    {
        return [
            'missing field' => [['receiver' => 'Bob']],
            'additional field' => [['receiver' => 'Bob', 'city' => 'Shanghai', 'note' => null]],
            'different field with same count' => [['receiver' => 'Bob', 'note' => 'Office']],
        ];
    }

    public function testRejectsFirstRowWithNoWritableFields(): void
    {
        $query = $this->newQuery()->field('receiver')->strict(false);

        $this->expectException(DbException::class);
        $this->expectExceptionMessage('row 1 has no writable fields');
        $this->renderInsert($query, [['note' => 'excluded']]);
    }

    public function testEmptyBatchBuildsNoSql(): void
    {
        $connector = new KingbaseOracle(['type' => 'kingbaseOracle']);

        self::assertSame('', $connector->getBuilder()->insertAll($connector->newQuery(), []));
    }

    private function newQuery(): BaseQuery
    {
        $connector = new KingbaseOracle(['type' => 'kingbaseOracle']);

        return $connector->newQuery()->table('orders')->setOption('field_type', [
            'receiver' => 'varchar',
            'city' => 'varchar',
            'note' => 'varchar',
        ]);
    }

    private function renderInsert(BaseQuery $query, array $rows): string
    {
        $query->parseOptions();
        $connector = $query->getConnection();
        $sql = $connector->getBuilder()->insertAll($query, $rows);

        return $connector->getRealSql($sql, $query->getBind(false));
    }
}
