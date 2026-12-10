<?php
namespace KingbaseTestSuite\Support\thinkorm4\fixtures;

/** CHAR 回归和二进制适配测试共用的框架读写，不携带任何测试入口或类型预期。 */
trait MySqlPayloadRoundTripFixture
{
    protected function writeFixture($type, $input)
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('仅验证金仓 MySQL 兼容模式');
        }
        $context = $this->context();
        [$table] = $this->createTypeRoundTripTable('mysql_type',
            '`id` INT NOT NULL PRIMARY KEY, `payload` ' . $type . ' NOT NULL');
        $this->log('FRAMEWORK_INPUT', ['api' => 'Query::insert()', 'sql_type' => $type, 'value' => $input,
            'php_type' => gettype($input), 'hex' => bin2hex($input)]);
        $result = $context->tableQuery($table)->insert(['id' => 1, 'payload' => $input]);
        $this->log('FRAMEWORK_INSERT', ['sql' => $context->getLastSql(), 'return' => $result, 'php_type' => gettype($result)]);
        $this->assertSame(1, $result, 'Query::insert() 应报告写入一条记录');
        return $table;
    }

    protected function readFrameworkValue($table)
    {
        $context = $this->context();
        $row = $context->tableQuery($table)->where('id', 1)->find();
        $value = is_array($row) && isset($row['payload']) ? $row['payload'] : null;
        $this->log('FRAMEWORK_FIND', ['api' => 'Query::find()', 'sql' => $context->getLastSql(), 'row' => $row,
            'payload_php_type' => gettype($value), 'payload_hex' => is_string($value) ? bin2hex($value) : null]);
        $this->assertTrue(is_array($row) && isset($row['id']), 'Query::find() 应返回目标记录');
        $this->assertSame(1, (int) $row['id']);
        $this->assertTrue(is_string($value), '框架接口应返回非空字符串值');
        return $value;
    }

    protected function readStoredValue($table, $projection)
    {
        $context = $this->context();
        $rows = $context->observe('SELECT `id`, ' . $projection . ' FROM ' . $context->quoteIdentifier($table) . ' WHERE `id`=1');
        $this->assertCount(1, $rows, '独立连接应读到一条目标记录');
        $this->assertSame(1, (int) $rows[0]['id']);
        return $rows[0];
    }
}
