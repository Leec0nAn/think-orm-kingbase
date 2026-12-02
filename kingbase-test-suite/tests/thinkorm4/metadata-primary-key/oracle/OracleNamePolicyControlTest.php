<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;

/** 大小写配置的反例控制：不把全大写业务可用误认为所有名称都可用。 */
class OracleNamePolicyControlTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\Support\ModeFixtures;
    const TEST_MODE = 'oracle';

    protected $casePk;
    protected $caseName;

    protected function setUp()
    {
        $this->modeSetUp();
        $pdo=$this->context()->rawPDO();
        $facts=array('actual_pdo_case'=>$pdo->getAttribute(\PDO::ATTR_CASE));
        if ($this->backend()==='kingbase') {
            $facts['enable_upper_colname']=$pdo->query("SELECT current_setting('enable_upper_colname', true)")->fetchColumn();
        }
        // 配置只记诊断，不把不同模式/属性值自身当成业务差异。
        $this->log('NAME_POLICY_CONFIGURATION',$facts);
    }

    protected function quotedName($name)
    {
        return '"'.str_replace('"','""',$name).'"';
    }

    protected function prepareExactNames($suffix,$pk,$name)
    {
        $this->casePk=$pk;
        $this->caseName=$name;
        $table=$this->modeCreateTable($suffix,
            $this->quotedName($pk).' NUMBER(10) NOT NULL PRIMARY KEY,'
            .$this->quotedName($name).' VARCHAR2(60) NOT NULL');
        $sql='INSERT INTO '.$this->context()->quoteIdentifier($table)
            .' ('.$this->quotedName($pk).','.$this->quotedName($name).') VALUES (:control_id,:control_name)';
        $this->log('EXACT_NAME_FIXTURE_SQL',array('sql'=>$sql,'values'=>array('control_id'=>1,'control_name'=>'before')));
        $statement=$this->context()->observerPDO()->prepare($sql);
        $statement->bindValue(':control_id',1,\PDO::PARAM_INT);
        $statement->bindValue(':control_name','before',\PDO::PARAM_STR);
        $statement->execute();
        $statement->closeCursor();
        return $table;
    }

    /** 精确引用本例主键，避免公共观察器的ORDER BY "ID"误伤小写/混合名称。 */
    protected function modeStored($table)
    {
        $sql='SELECT '.$this->quotedName($this->casePk).','.$this->quotedName($this->caseName)
            .' FROM '.$this->context()->quoteIdentifier($table)
            .' ORDER BY '.$this->quotedName($this->casePk);
        $raw=$this->context()->observe($sql);
        $this->log('EXACT_NAME_INDEPENDENT_ROWS',$raw);
        $stored=array();
        foreach ($raw as $row) {
            $values=array_values($row);
            $stored[]=array('id'=>$values[0]===null?null:(string)$values[0],
                'name'=>$values[1]===null?null:(string)$values[1]);
        }
        $this->modeRecord('stored:control',$stored);
        return $stored;
    }

    /** 小写带引号字段、主键及业务输入，读取后通过Model更新。 */
    public function testLowercaseQuotedModelUpdate()
    {
        $table=$this->prepareExactNames('lower_policy','id','name');
        $context=$this->context();
        $fields=$this->modeCall('lowercase_fields',function() use($context,$table) { return $context->getFields($table); });
        $this->modeRecord('lowercase_field_keys',array_keys($fields));
        $model=$this->modeModel($table,array('pk'=>'id','autoWriteTimestamp'=>false));
        $found=$this->modeCall('lowercase_model_find',function() use($model) { return $model->where('id',1)->find(); });
        $this->assertTrue($found instanceof \think\Model);
        $data=$found->getData();
        $this->modeRecord('lowercase_model_data',$data);
        $this->assertTrue(array_key_exists('id',$data),'原生合法的小写主键键名必须保留，不在断言前改为小写。');
        $this->assertTrue(array_key_exists('name',$data),'模型结果必须保留小写name键。');
        $this->assertSame('before',$data['name']);
        $returned=$this->modeCall('lowercase_model_save',function() use($found) { return $found->save(array('name'=>'lower-updated')); });
        $this->assertSame(true,$returned);
        $stored=$this->modeStored($table);
        $this->assertSame(array(array('id'=>'1','name'=>'lower-updated')),$stored,'save返回成功还必须实际修改同一行。');
    }

    /** 混合大小写带引号字段、主键及业务输入，不预先统一成大写或小写。 */
    public function testMixedCaseQuotedModelUpdate()
    {
        $table=$this->prepareExactNames('mixed_policy','Id','DisplayName');
        $context=$this->context();
        $fields=$this->modeCall('mixed_fields',function() use($context,$table) { return $context->getFields($table); });
        $this->modeRecord('mixed_field_keys',array_keys($fields));
        $model=$this->modeModel($table,array('pk'=>'Id','autoWriteTimestamp'=>false));
        $found=$this->modeCall('mixed_model_find',function() use($model) { return $model->where('Id',1)->find(); });
        $this->assertTrue($found instanceof \think\Model);
        $data=$found->getData();
        $this->modeRecord('mixed_model_data',$data);
        $this->assertTrue(array_key_exists('Id',$data),'原生合法的混合大小写主键Id必须按原名读取。');
        $this->assertTrue(array_key_exists('DisplayName',$data),'不能用大小写归一化掩盖混合字段名变化。');
        $this->assertSame('before',$data['DisplayName']);
        $returned=$this->modeCall('mixed_model_save',function() use($found) { return $found->save(array('DisplayName'=>'mixed-updated')); });
        $this->assertSame(true,$returned);
        $stored=$this->modeStored($table);
        $this->assertSame(array(array('id'=>'1','name'=>'mixed-updated')),$stored,'save返回成功还必须由独立连接确认存值。');
    }
}
