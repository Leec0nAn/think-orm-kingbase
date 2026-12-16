<?php

declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use think\db\exception\DbException;

/** Oracle 兼容模式：批量写入按字段名匹配同批各行。 */
class OracleBatchInsertColumnOrderTest extends ThinkORM4TestCase
{
    public function testAlignsRowFieldsAndPreservesNull(): void
    {
        $table = $this->createBatchTable();
        $context = $this->context();
        $rows = [
            ['id' => 101, 'recipient' => 'alice', 'city' => 'Beijing'],
            ['id' => 102, 'city' => 'Shanghai', 'recipient' => 'bob'],
            ['id' => 103, 'city' => null, 'recipient' => 'carol'],
        ];

        $this->assertSame(3, $context->tableQuery($table)->insertAll($rows));

        // 从独立连接读回，两个文本列错位时不会靠类型错误替测试兜底。
        $stored = $context->observe('SELECT "id", "recipient", "city" FROM '
            . $context->quoteIdentifier($table) . ' ORDER BY "id"');
        $actual = [];
        foreach ($stored as $row) {
            $row = array_change_key_case($row);
            $actual[] = [(int) $row['id'], $row['recipient'], $row['city']];
        }
        $this->assertSame([
            [101, 'alice', 'Beijing'],
            [102, 'bob', 'Shanghai'],
            [103, 'carol', null],
        ], $actual);
    }

    public function testRejectsMissingOrExtraKnownFieldsBeforeWriting(): void
    {
        $table = $this->createBatchTable();
        $context = $this->context();
        $first = ['id' => 101, 'recipient' => 'alice', 'city' => 'Beijing'];
        $invalidRows = [
            '缺列' => ['id' => 102, 'recipient' => 'bob'],
            // memo 是真实的允许字段，只是没有在首行提交。
            '多列' => ['id' => 102, 'recipient' => 'bob', 'city' => 'Shanghai', 'memo' => 'memo'],
        ];
        foreach ($invalidRows as $scenario => $row) {
            $query = $context->tableQuery($table);
            $failure = $this->assertThrows(DbException::class, static function () use ($query, $first, $row) {
                $query->insertAll([$first, $row]);
            }, $scenario . '应在生成批量语句时报告列集合不一致');
            $this->assertTrue(str_contains($failure->getMessage(), 'row 2 must have the same writable fields'),
                $scenario . '应指出列集合不一致的行');
            $stored = $context->observe('SELECT "id" FROM ' . $context->quoteIdentifier($table));
            $this->assertSame([], $stored, $scenario . '不应使批量操作写入任一行');
        }
    }

    private function createBatchTable(): string
    {
        if ('oracle' !== $this->mode() || 'kingbase' !== $this->backend()) {
            $this->notApplicable('此用例验证金仓 Oracle 兼容模式的批量字段匹配。');
        }

        $context = $this->context();
        $table = $context->uniqueName('batch_order');
        $context->executeTrackedDdl('TABLE', $table, 'CREATE TABLE ' . $context->quoteIdentifier($table)
            . ' ("id" NUMBER(10) PRIMARY KEY, "recipient" VARCHAR2(30), "city" VARCHAR2(30), "memo" VARCHAR2(30))');

        return $table;
    }
}
