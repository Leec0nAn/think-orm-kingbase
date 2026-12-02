<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class MysqlModelBooleanTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    public function testBooleanToIntegerColumn()
    {
        $context = $this->context();
        $table = $context->uniqueName('model_bool');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' (`id` INT PRIMARY KEY, `enabled` TINYINT(1) NULL, `realflag` BOOLEAN NULL)');
        $context->trackObject('TABLE', $table);
        foreach (array(1 => true, 2 => false, 3 => null) as $id => $value) {
            $model = $context->makeModel($table, array('pk' => 'id', 'autoWriteTimestamp' => false, 'type' => array('enabled' => 'bool', 'realflag' => 'bool')));
            $this->assertSame(true, $model->save(array('id' => $id, 'enabled' => $value, 'realflag' => $value)));
            $this->log('model_boolean_write', array('id' => $id, 'input_type' => gettype($value), 'sql' => $context->getLastSql()));
        }
        $rows = $context->observe('SELECT `id`,`enabled`,CASE WHEN `realflag` THEN 1 ELSE 0 END AS `truthv`,CASE WHEN `realflag` IS NULL THEN 1 ELSE 0 END AS `nullv` FROM ' . $context->quoteIdentifier($table) . ' ORDER BY `id`');
        $this->assertCount(3, $rows);
        $this->assertEquals(1, $rows[0]['enabled']);
        $this->assertEquals(0, $rows[1]['enabled']);
        $this->assertSame(null, $rows[2]['enabled']);
        $this->assertEquals(1, $rows[0]['truthv']);
        $this->assertEquals(0, $rows[1]['truthv']);
        $this->assertEquals(0, $rows[1]['nullv'], 'false 输入必须保存为假，不能误存为 NULL');
        $this->assertEquals(1, $rows[2]['nullv']);
        $this->log('model_boolean_independent_storage', $rows);
    }
}
