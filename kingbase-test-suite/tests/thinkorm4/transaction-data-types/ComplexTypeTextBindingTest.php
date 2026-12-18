<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;

/**
 * Issue #7：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认
 * 验证三种模式下几何、整数数组和范围类型采用文本绑定，写入内容与回读结果一致。
 */
final class ComplexTypeTextBindingTest extends ThinkORM4TestCase
{
    public function testComplexTypesBoundWriteRoundTrip(): void
    {
        $context = $this->context();
        $quote = static fn (string $column): string => $context->quoteIdentifier($column);
        $types = [
            'point_value' => 'POINT',
            'polygon_value' => 'POLYGON',
            // 金仓 SQL Server 模式接受 ARRAY 形式的声明。
            'array_value' => 'sqlserver' === $this->mode() ? 'INTEGER ARRAY' : 'INTEGER[]',
            'range_value' => 'INT4RANGE',
        ];
        $data = [
            'id' => 123,
            'point_value' => '(1.5,2.5)',
            'polygon_value' => '((1,1),(3,1),(3,4))',
            'array_value' => '{1,-2,3}',
            'range_value' => '[1,10)',
        ];
        [$table, $name] = $this->createFixture('complex_type_binding', $types);

        $bind = array_change_key_case($context->connection()->getTableInfo($table, 'bind'));
        foreach (array_keys($types) as $column) {
            $this->assertSame(PDO::PARAM_STR, $bind[$column] ?? null, "$column 应按文本绑定。");
        }
        $this->insertFixture($table, $data);

        $projection = [];
        foreach (array_keys($types) as $column) {
            $identifier = $quote($column);
            $projection[] = 'CAST(' . $identifier . ' AS TEXT) AS ' . $identifier;
        }
        $rows = $context->observe('SELECT ' . implode(', ', $projection)
            . ' FROM ' . $name . ' WHERE ' . $quote('id') . ' = 123');
        $this->assertCount(1, $rows);
        $actual = array_change_key_case($rows[0]);
        foreach (array_keys($types) as $column) {
            $this->assertSame($data[$column], $actual[$column] ?? null, "$column 实际存值应与输入一致。");
        }
    }

    private function createFixture(string $suffix, array $types): array
    {
        if ('kingbase' !== $this->backend()) {
            $this->notApplicable('验证 KingbaseES 复杂类型在三种兼容模式下的文本绑定。');
        }

        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $name = $context->quoteIdentifier($table);
        $definition = [$context->quoteIdentifier('id') . ' INT PRIMARY KEY'];
        foreach ($types as $column => $type) {
            $definition[] = $context->quoteIdentifier($column) . ' ' . $type;
        }
        $context->executeTrackedDdl('TABLE', $table, 'CREATE TABLE ' . $name . ' (' . implode(', ', $definition) . ')');

        return [$table, $name];
    }

    private function insertFixture(string $table, array $data): void
    {
        $context = $this->context();
        try {
            // 由框架根据表字段自行选择参数类型。
            $this->assertSame(1, $context->tableQuery($table)->insert($data));
        } finally {
            $context->releaseStatement();
        }
    }
}
