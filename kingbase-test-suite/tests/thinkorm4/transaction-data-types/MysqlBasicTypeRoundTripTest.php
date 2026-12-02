<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;

/** 验证金仓 MySQL 模式下查询接口的类型读写，独立连接核对落库值。 */
class MysqlBasicTypeRoundTripTest extends ThinkORM4TestCase
{
    public function testBinaryRoundTrip()
    {
        $this->assertBinaryRoundTrip('BINARY(8)', "A\x00B", '4100420000000000', 'sys.binarysend(`payload`)');
    }

    public function testVarbinaryRoundTrip()
    {
        $this->assertBinaryRoundTrip('VARBINARY(8)', "A\x00B", '410042', 'CAST(`payload` AS BYTEA)');
    }

    public function testCharRoundTrip()
    {
        $input = 'hello';
        $table = $this->writeFixture('CHAR(8)', $input);
        $context = $this->context();
        $writerMode = $this->readSqlMode($context->rawPDO());
        $observerMode = $this->readSqlMode($context->observerPDO());
        $this->log('CHAR_SQL_MODE', ['writer' => $writerMode, 'observer' => $observerMode]);

        $value = $this->readFrameworkValue($table);
        $row = $this->readStoredValue($table, '`payload`, OCTET_LENGTH(`payload`) AS `read_length`');
        $this->assertSame($input, $value, '默认会话下查询接口应读回原始字符');
        $this->assertSame($input, $row['payload'], '默认会话下独立连接应读回相同的 CHAR 值');
        $this->assertSame(strlen($input), (int) $row['read_length'], '默认会话下读回字节长度应与输入一致');
        $this->log('CHAR_READ', ['value' => $row['payload'], 'php_type' => gettype($row['payload']),
            'hex' => bin2hex($row['payload']), 'read_length' => $row['read_length']]);
    }

    private function assertBinaryRoundTrip($type, $input, $expectedHex, $expression)
    {
        $table = $this->writeFixture($type, $input);
        $value = $this->readFrameworkValue($table);
        $row = $this->readStoredValue($table, "encode(" . $expression . ", 'hex') AS `stored_hex`");
        // 二进制列可通过 0x 前缀的十六进制文本显示；独立连接另取实际字节。
        $isHex = preg_match('/\A0x(?:[0-9a-f]{2})+\z/i', $value) === 1;
        $readHex = $isHex ? strtolower(substr($value, 2)) : bin2hex($value);
        $this->log('BINARY_BYTES', ['type' => $type, 'input_hex' => bin2hex($input), 'framework_hex' => $readHex,
            'stored_hex' => $row['stored_hex'], 'storage_bytes' => strlen($row['stored_hex']) / 2,
            'framework_format' => $isHex ? '十六进制文本' : '字节字符串']);
        $this->assertSame($expectedHex, $readHex, '查询接口返回值应包含完整字节及该类型约定的填充');
        $this->assertSame($expectedHex, strtolower($row['stored_hex']), '独立连接核对实际字节及该类型约定的填充');
    }

    private function writeFixture($type, $input)
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('仅验证金仓 MySQL 兼容模式');
        }
        $context = $this->context();
        $table = $context->uniqueName('mysql_type');
        $quoted = $context->quoteIdentifier($table);
        $ddl = 'CREATE TABLE ' . $quoted . ' (`id` INT NOT NULL PRIMARY KEY, `payload` ' . $type . ' NOT NULL)';
        $this->log('FIXTURE_SQL', $ddl);
        $context->observerPDO()->exec($ddl);
        $context->trackObject('TABLE', $table);
        $this->log('FRAMEWORK_INPUT', ['api' => 'Query::insert()', 'sql_type' => $type, 'value' => $input,
            'php_type' => gettype($input), 'hex' => bin2hex($input)]);
        $result = $context->tableQuery($table)->insert(['id' => 1, 'payload' => $input]);
        $this->log('FRAMEWORK_INSERT', ['sql' => $context->getLastSql(), 'return' => $result, 'php_type' => gettype($result)]);
        $this->assertSame(1, $result, 'Query::insert() 应报告写入一条记录');
        return $table;
    }

    private function readFrameworkValue($table)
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

    private function readStoredValue($table, $projection)
    {
        $context = $this->context();
        $rows = $context->observe('SELECT `id`, ' . $projection . ' FROM ' . $context->quoteIdentifier($table) . ' WHERE `id`=1');
        $this->assertCount(1, $rows, '独立连接应读到一条目标记录');
        $this->assertSame(1, (int) $rows[0]['id']);
        return $rows[0];
    }

    private function readSqlMode(\PDO $pdo)
    {
        $statement = $pdo->query('SHOW sql_mode');
        try {
            return (string) $statement->fetchColumn();
        } finally {
            $statement->closeCursor();
        }
    }
}
