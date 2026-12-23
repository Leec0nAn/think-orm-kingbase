<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use think\db\LazyCollection;

/** 三种模式使用同一默认游标接口及断言。 */
class ModeCursorReadTest extends ThinkORM4TestCase
{
    /** @return array{0: string, 1: string} */
    private function fixture(): array
    {
        $context = $this->context();
        $table = $context->uniqueName('cursor');
        if ($context->mode() === 'oracle') {
            $columns = '"id" NUMBER(10) PRIMARY KEY, "label" VARCHAR2(30)';
            $fieldList = '"id","label"';
        } elseif ($context->mode() === 'mysql') {
            $columns = 'id INT PRIMARY KEY, label VARCHAR(30)';
            $fieldList = 'id,label';
        } else {
            $columns = '[id] INT PRIMARY KEY, [label] VARCHAR(30)';
            $fieldList = '[id],[label]';
        }

        $qualified = $context->quoteIdentifier($table);
        $context->execute('CREATE TABLE ' . $qualified . ' (' . $columns . ')');
        $context->trackObject('TABLE', $table);
        // 用明确引用列名的单条 INSERT 准备数据，不依赖模型字段映射或批量写入。
        foreach ([1 => 'first', 3 => 'third', 2 => 'second'] as $key => $value) {
            $context->execute('INSERT INTO ' . $qualified . ' (' . $fieldList . ') VALUES (:id, :label)',
                ['id' => $key, 'label' => $value]);
        }

        return [$table, 'id'];
    }

    public function testCursorReadsOrderedRows(): void
    {
        [$table, $id] = $this->fixture();
        $cursor = $this->context()->tableQuery($table)->where($id, '>', 1)->order($id, 'desc')->cursor();
        $this->assertTrue($cursor instanceof LazyCollection);

        $actual = [];
        foreach ($cursor as $row) {
            $row = array_change_key_case($row);
            $actual[] = [(int) $row['id'], $row['label']];
        }
        $this->assertSame([[3, 'third'], [2, 'second']], $actual);
    }

    public function testCursorCanStopEarly(): void
    {
        [$table, $id] = $this->fixture();
        $context = $this->context();
        $cursor = $context->tableQuery($table)->order($id, 'asc')->cursor();
        $first = [];
        foreach ($cursor as $row) {
            $row = array_change_key_case($row);
            $first[] = [(int) $row['id'], $row['label']];
            break;
        }
        unset($cursor);
        $this->assertSame([[1, 'first']], $first);

        $found = $context->tableQuery($table)->where($id, 3)->find();
        $this->assertTrue(is_array($found), '释放游标后应能通过原查询入口读取记录。');
        $found = array_change_key_case($found);
        $this->assertSame(3, (int) $found['id']);
        $this->assertSame('third', $found['label']);
    }
}
