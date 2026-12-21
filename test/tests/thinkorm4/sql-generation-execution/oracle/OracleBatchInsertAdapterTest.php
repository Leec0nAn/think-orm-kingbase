<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;

use KingbaseTestSuite\Support\thinkorm4\fixtures\OraclePreparedBatchFixture;

require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class OracleBatchInsertAdapterTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    use OraclePreparedBatchFixture;
    const TEST_MODE = 'oracle';

    /** 普通批量接口插入两行，兼顾金仓的 SQL 生成和实际存值。 */
    public function testBatchInsertExplicitKeys()
    {
        $q=$this->modeTable($this->table);
        $data=array($this->fieldData(array('id'=>4,'name'=>'batch-a')),$this->fieldData(array('id'=>5,'name'=>'batch-b')));
        $returned=$this->modeCall('batch_original_api',function() use($q,$data) { return $q->insertAll($data); });
        $this->assertTrue($returned!==false);
        if ($this->backend() === 'kingbase') {
            $this->assertKingbaseBatchValues(array(4, 'batch-a', 5, 'batch-b'));
        }
        $this->assertBatchStored(array('batch-a', 'batch-b'));
    }

    /** 固定字段批量接口按列顺序绑定参数并插入两行。 */
    public function testBatchInsertByKeys()
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('此用例验证金仓 Oracle 兼容模式的固定字段批量写入。');
        }

        $q = $this->modeTable($this->table);
        $keys = array($this->modeField('id'), $this->modeField('name'));
        $names = array('fixed-a', "fixed-b's");
        $values = array(array(4, $names[0]), array(5, $names[1]));
        $returned = $this->modeCall('batch_fixed_fields_api', function () use ($q, $keys, $values) {
            return $q->insertAllByKeys($keys, $values);
        });

        $this->assertSame(2, $returned);
        $this->assertKingbaseBatchValues(array(4, $names[0], 5, $names[1]));
        $this->assertBatchStored($names);
    }

    private function assertKingbaseBatchValues(array $expectedValues)
    {
        // 读取实际执行时的预处理语句，而不是 getLastSql() 中已替换占位符的显示文本。
        [$sql, $bind] = $this->readPreparedBatch('批量新增应留下实际执行的 PDOStatement。');
        $this->log('ORACLE_BATCH_PREPARED', array('sql' => $sql, 'bindings' => $bind));

        $keys = $this->assertTwoRowValuesBindings($sql, $bind,
            '金仓 Oracle 批量新增不应生成 SELECT / UNION ALL。',
            '实际执行的 INSERT 应为两组 VALUES，每组两个命名占位符。',
            '每个占位符都应具有对应的绑定项。');
        $this->assertSame($expectedValues, array_map(function ($key) use ($bind) {
            return $bind[$key][0];
        }, $keys), '四个占位符应依次绑定两行的 ID 和文本。');
    }

    private function assertBatchStored(array $names)
    {
        $rows = $this->modeStored($this->table);
        $this->assertSame(array(1, 2, 3, 4, 5), $this->ids($rows));
        $this->assertSame($names, array_column(array_slice($rows, -2), 'name'));
    }

}
