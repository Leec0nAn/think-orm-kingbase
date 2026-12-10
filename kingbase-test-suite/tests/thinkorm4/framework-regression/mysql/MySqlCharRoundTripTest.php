<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\thinkorm4\fixtures\MySqlPayloadRoundTripFixture;
use KingbaseTestSuite\Support\TypeRoundTripTestCase;

/** 验证金仓 MySQL 模式下查询接口的类型读写，独立连接核对落库值。 */
class MySqlCharRoundTripTest extends TypeRoundTripTestCase
{
    use MySqlPayloadRoundTripFixture;

    public function testCharRoundTrip()
    {
        $input = 'hello';
        $this->assertCharRoundTrip($input, $input, function ($valueToWrite) {
            $table = $this->writeFixture('CHAR(8)', $valueToWrite);
            $context = $this->context();
            $writerMode = $this->readSqlMode($context->rawPDO());
            $observerMode = $this->readSqlMode($context->observerPDO());
            $this->log('CHAR_SQL_MODE', ['writer' => $writerMode, 'observer' => $observerMode]);

            $value = $this->readFrameworkValue($table);
            $row = $this->readStoredValue($table, '`payload`, OCTET_LENGTH(`payload`) AS `read_length`');
            $this->assertSame(strlen($valueToWrite), (int) $row['read_length'], '默认会话下读回字节长度应与输入一致');
            $this->log('CHAR_READ', ['value' => $row['payload'], 'php_type' => gettype($row['payload']),
                'hex' => bin2hex($row['payload']), 'read_length' => $row['read_length']]);
            return [$value, $row['payload']];
        }, '默认会话下查询接口应读回原始字符', '默认会话下独立连接应读回相同的 CHAR 值');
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
