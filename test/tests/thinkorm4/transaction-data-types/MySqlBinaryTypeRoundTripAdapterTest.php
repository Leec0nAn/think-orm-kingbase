<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\thinkorm4\fixtures\MySqlPayloadRoundTripFixture;
use KingbaseTestSuite\Support\TypeRoundTripTestCase;

/** 验证金仓 MySQL 模式下查询接口的类型读写，独立连接核对落库值。 */
class MySqlBinaryTypeRoundTripAdapterTest extends TypeRoundTripTestCase
{
    use MySqlPayloadRoundTripFixture;

    public function testBinaryRoundTrip()
    {
        $this->assertBinaryRoundTrip('BINARY(8)', "A\x00B", '4100420000000000', 'sys.binarysend(`payload`)');
    }

    public function testVarbinaryRoundTrip()
    {
        $this->assertBinaryRoundTrip('VARBINARY(8)', "A\x00B", '410042', 'CAST(`payload` AS BYTEA)');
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
}
