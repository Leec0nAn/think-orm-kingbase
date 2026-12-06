<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class WriteTransactionTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';

    /** 显式主键新增记录。 */
    public function testInsertExplicitPrimaryKey()
    {
        $q=$this->modeTable($this->table); $data=$this->fieldData(array('id'=>4,'name'=>'new-row','age'=>24));
        $returned=$this->modeCall('insert_explicit',function() use($q,$data) { return $q->insert($data); });
        $this->assertTrue($returned!==false); $this->assertStoredName(4,'new-row');
    }

    /** 按主键条件修改姓名。 */
    public function testUpdateByCondition()
    {
        $q=$this->modeTable($this->table);
        $returned=$this->modeCall('update_condition',function() use($q) { return $q->where('ID',2)->update(array('NAME'=>'changed')); });
        $this->assertSame(1,(int)$returned); $this->assertStoredName(2,'changed'); $this->assertStoredName(1,'alice');
    }

    /** 删除指定主键记录。 */
    public function testDeleteByPrimaryKey()
    {
        $q=$this->modeTable($this->table);
        $returned=$this->modeCall('delete_id',function() use($q) { return $q->where('ID',2)->delete(); });
        $this->assertSame(1,(int)$returned); $this->assertSame(array(1,3),$this->ids($this->modeStored($this->table)));
    }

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
        $driver = $this->context()->driver();
        $statementProperty = new \ReflectionProperty($driver, 'PDOStatement');
        $statementProperty->setAccessible(true);
        $statement = $statementProperty->getValue($driver);
        $this->assertTrue($statement instanceof \PDOStatement, '批量新增应留下实际执行的 PDOStatement。');
        $sql = $statement->queryString;

        $bindProperty = new \ReflectionProperty($driver, 'bind');
        $bindProperty->setAccessible(true);
        $bind = $bindProperty->getValue($driver);
        $this->log('ORACLE_BATCH_PREPARED', array('sql' => $sql, 'bindings' => $bind));

        $placeholder = ':([A-Za-z_][A-Za-z0-9_]*)';
        $row = '\(\s*' . $placeholder . '\s*,\s*' . $placeholder . '\s*\)';
        $this->assertSame(0, preg_match('/\bSELECT\b|\bUNION\s+ALL\b/i', $sql),
            '金仓 Oracle 批量新增不应生成 SELECT / UNION ALL。');
        $this->assertSame(1, preg_match('/\A\s*INSERT\s+INTO\s+.+?\bVALUES\s*'
            . $row . '\s*,\s*' . $row . '\s*\z/is', $sql, $matches),
            '实际执行的 INSERT 应为两组 VALUES，每组两个命名占位符。');

        $keys = array_slice($matches, 1);
        $this->assertCount(4, array_unique($keys));
        $this->assertCount(4, $bind);
        $this->assertSame([], array_diff($keys, array_keys($bind)), '每个占位符都应具有对应的绑定项。');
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

    /** 使用原表达式规则修改数值。 */
    public function testExpressionUpdate()
    {
        $q=$this->modeTable($this->table);
        $returned=$this->modeCall('update_expression',function() use($q) { return $q->where('ID',1)->update(array('AGE'=>new \think\db\Raw('AGE+5'))); });
        $this->assertSame(1,(int)$returned); $rows=$this->modeStored($this->table); $this->assertSame(26,(int)$rows[0]['age']);
    }

    /** 事务提交保留修改。 */
    public function testCommit()
    {
        $c=$this->context()->connection();
        $this->modeCall('start_transaction',function() use($c) { return $c->startTrans(); });
        try {
            $q=$this->modeTable($this->table);
            $this->modeCall('transaction_update',function() use($q) { return $q->where('ID',1)->update(array('AGE'=>55)); });
            $this->modeCall('transaction_commit',function() use($c) { return $c->commit(); });
        } catch(\Exception $error) { $c->rollback(); throw $error; }
        $rows=$this->modeStored($this->table); $this->assertSame(55,(int)$rows[0]['age']);
    }

    /** 事务回滚撤销修改。 */
    public function testRollback()
    {
        $c=$this->context()->connection();
        $this->modeCall('start_transaction',function() use($c) { return $c->startTrans(); });
        try {
            $q=$this->modeTable($this->table);
            $this->modeCall('transaction_update',function() use($q) { return $q->where('ID',1)->update(array('AGE'=>55)); });
            $this->modeCall('transaction_rollback',function() use($c) { return $c->rollback(); });
        } catch(\Exception $error) { $c->rollback(); throw $error; }
        $rows=$this->modeStored($this->table); $this->assertSame(21,(int)$rows[0]['age']);
    }

    /** 事务内重复主键失败后回滚。 */
    public function testRollbackOnDuplicateKey()
    {
        $c=$this->context()->connection();
        $this->modeCall('start_transaction',function() use($c) { return $c->startTrans(); });
        try {
            $q=$this->modeTable($this->table);
            $this->modeCall('update_before_failure',function() use($q) { return $q->where('ID',1)->update(array('AGE'=>99)); });
            $q=$this->modeTable($this->table); $data=$this->fieldData(array('id'=>1,'name'=>'duplicate'));
            $this->assertOperationFails('duplicate_in_transaction',function() use($q,$data) { return $q->insert($data); });
        } finally { $this->modeCall('rollback_after_failure',function() use($c) { return $c->rollback(); }); }
        $rows=$this->modeStored($this->table); $this->assertSame(21,(int)$rows[0]['age']); $this->assertCount(3,$rows);
    }

    /** 执行失败后继续有效查询。 */
    public function testFailureRecovery()
    {
        $c=$this->context()->connection(); $table=$this->context()->quoteIdentifier($this->table);
        $this->assertOperationFails('invalid_update',function() use($c,$table) { return $c->execute('UPDATE '.$table.' SET "NO_SUCH_COLUMN"=1'); });
        $rows=$this->rowsCall('query_after_failure',function() use($c) { return $c->query('SELECT 9 AS "PROBE" FROM dual'); });
        $this->assertSame(9,(int)$rows[0]['probe']); $this->assertCount(3,$this->modeStored($this->table));
    }

    /** 查询不存在字段时报告失败。 */
    public function testInvalidQuery()
    {
        $c=$this->context()->connection(); $table=$this->context()->quoteIdentifier($this->table);
        $this->assertOperationFails('invalid_query',function() use($c,$table) { return $c->query('SELECT "NO_SUCH_COLUMN" FROM '.$table); });
        $this->assertCount(3,$this->modeStored($this->table));
    }

    /** 命名参数查询。 */
    public function testParameterBinding()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('named_binding',function() use($q) { return $q->whereRaw('ID=:wanted',array('wanted'=>2))->select(); });
        $this->assertSame(array(2),$this->ids($rows)); $this->assertSame('bob',$rows[0]['name']);
    }

    /** 缺少占位符绑定时报告失败。 */
    public function testBindingFailure()
    {
        $c=$this->context()->connection();
        $this->assertOperationFails('missing_binding',function() use($c) { return $c->query('SELECT :missing_value AS "PROBE" FROM dual'); });
        $this->assertCount(3,$this->modeStored($this->table));
    }

}
