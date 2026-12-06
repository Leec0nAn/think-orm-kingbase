<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;

/** 验证固定字段批量接口的值与字段对应，不要求两种模式生成相同的 SQL。 */
class ModeFixedFieldsBatchTest extends ThinkORM4TestCase
{
    public function testInsertAllByKeysPreservesColumnOrder(): void
    {
        $context = $this->context();
        $table = $context->uniqueName('fixed_fields');
        $qualified = $context->quoteIdentifier($table);
        $id = $context->quoteIdentifier('id');
        $qty = $context->quoteIdentifier('qty');
        $payload = $context->quoteIdentifier('payload');

        $context->execute('CREATE TABLE ' . $qualified . ' ('
            . $id . ' INT PRIMARY KEY, ' . $qty . ' INT NOT NULL, ' . $payload . ' VARCHAR(30) NOT NULL)');
        $context->trackObject('TABLE', $table);

        // 字段顺序与建表顺序不同，两行的主键、数量和文本均不同。
        $keys = ['payload', 'id', 'qty'];
        $values = [['fixed-a', 11, 31], ["fixed-b's", 29, 72]];
        $written = $context->tableQuery($table)->insertAllByKeys($keys, $values);
        $this->assertSame(2, $written);

        $actual = [];
        foreach ($context->observe('SELECT ' . $id . ', ' . $qty . ', ' . $payload
            . ' FROM ' . $qualified . ' ORDER BY ' . $id) as $row) {
            $row = array_change_key_case($row);
            $actual[] = [(int) $row['id'], (int) $row['qty'], $row['payload']];
        }
        $this->assertSame([[11, 31, 'fixed-a'], [29, 72, "fixed-b's"]], $actual);
    }
}
