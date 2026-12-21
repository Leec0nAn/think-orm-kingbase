<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class MySqlUnsignedIntegerTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    public function testUnsignedIntegerBinding()
    {
        $context = $this->context();
        $table = $context->uniqueName('unsigned');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' (`id` INT PRIMARY KEY, `u2` SMALLINT UNSIGNED, `u4` INT UNSIGNED, `u8` BIGINT UNSIGNED)');
        $context->trackObject('TABLE', $table);
        $fields = $context->connection()->getFields($table);
        $this->log('field_metadata', $fields);
        if ($context->backend() === 'kingbase') {
            // 新目录可能使用等价SQL类型名；先单独核对UINT识别，再核对真实绑定和存值。
            $driver = $context->driver();
            $getFieldType = new \ReflectionMethod($driver, 'getFieldType');
            $getFieldType->setAccessible(true);
            $mappings = array();
            foreach (array('uint2', 'uint4', 'uint8') as $type) {
                $logicalType = $getFieldType->invoke($driver, $type);
                $bindingType = $driver->getFieldBindType($logicalType);
                $mappings[$type] = array('logical_type' => $logicalType, 'pdo_binding_type' => $bindingType);
                $this->assertSame('bigint', $logicalType, 'UINT names must use the original large-integer mapping');
                $this->assertSame(\PDO::PARAM_STR, $bindingType, 'Unsigned decimal values must not be narrowed by integer binding');
            }
            $this->log('uint_name_binding_mappings', $mappings);
        }
        $input = array('id' => 1, 'u2' => '65535', 'u4' => '4294967295', 'u8' => '18446744073709551615');
        // 必须通过框架绑定参数写入，不能用独立PDO预置目标值。
        $context->tableQuery($table)->insert($input);
        $rows = $context->observe('SELECT `u2`,`u4`,`u8` FROM ' . $context->quoteIdentifier($table) . ' WHERE `id`=1');
        $this->assertCount(1, $rows);
        foreach (array('u2','u4','u8') as $field) {
            $this->assertSame($input[$field], (string) $rows[0][$field], 'Full unsigned decimal must be stored without integer narrowing');
        }
        $this->log('unsigned_parameter_write', array('input' => $input, 'field_metadata' => $fields, 'sql' => $context->getLastSql(), 'stored' => $rows));
    }
}
