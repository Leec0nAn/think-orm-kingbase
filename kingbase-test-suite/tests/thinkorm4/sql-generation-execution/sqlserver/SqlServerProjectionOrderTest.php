<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\ThinkORM4TestCase;

class SqlServerProjectionOrderTest extends ThinkORM4TestCase
{
    public function testOrderByUnselectedField(): void
    {
        if ('kingbase' !== $this->backend() || 'sqlserver' !== $this->mode()) {
            $this->notApplicable('此用例验证金仓 SQL Server 模式的非投影字段排序。');
        }
        $ctx = $this->context();
        $table = $ctx->uniqueName('projection_order');
        $quoted = $ctx->quoteIdentifier($table);
        $ctx->execTrackedDdlOnObserver('TABLE', $table, 'CREATE TABLE ' . $quoted . ' (id INT PRIMARY KEY, label VARCHAR(40))');
        $ctx->observerPDO()->exec('INSERT INTO ' . $quoted . " VALUES (123,'first'),(456,'second'),(789,'third')");

        $query = fn () => $ctx->tableQuery($table)->field('label')->order('id');
        $rows = array_map('array_change_key_case', $query()->select()->toArray());
        $this->assertSame([['label'=>'first'], ['label'=>'second'], ['label'=>'third']], $rows);
        $rows = array_map('array_change_key_case', $query()->limit(1, 1)->select()->toArray());
        $this->assertSame([['label'=>'second']], $rows);

        $rows = $ctx->tableQuery($table)->field(['label'=>'display_name'])->order('id', 'desc')->limit(1, 1)->select()->toArray();
        $this->assertSame([['display_name'=>'second']], array_map('array_change_key_case', $rows));
    }
}
