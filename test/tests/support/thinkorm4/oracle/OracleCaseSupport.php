<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;

/** Oracle专用准备和断言工具，不在工具中放置公共test方法。 */
trait OracleCaseSupport
{
    use \KingbaseTestSuite\Support\ModeFixtures;
    protected $table;

    protected function setUp()
    {
        $this->modeSetUp();
        $this->table=$this->modeCreateTable('oracle_core');
        $this->modeSeed($this->table,array(
            array('id'=>1,'name'=>'alice','age'=>21,'score'=>'10.50','status'=>1,'group_id'=>1,'payload'=>'first'),
            array('id'=>2,'name'=>'bob','age'=>30,'score'=>'20.25','status'=>0,'group_id'=>1,'payload'=>null),
            array('id'=>3,'name'=>'carol','age'=>40,'score'=>'30.25','status'=>1,'group_id'=>2,'payload'=>'third')));
    }
    protected function rowsCall($tag,$operation)
    {
        $value=$this->modeCall($tag,$operation);
        // 先保留真实返回类型和字段键，再仅在业务值断言中规范化键名。
        $this->modeRecord($tag.'_raw',$value);
        return $this->modeRows($value);
    }
    protected function ids($rows,$field='id')
    {
        $out=array(); foreach($rows as $row) $out[]=(int)$row[$field]; return $out;
    }
    protected function fieldData($data)
    {
        $out=array(); foreach($data as $name=>$value) $out[$this->modeField($name)]=$value; return $out;
    }
    protected function assertStoredName($id,$expected)
    {
        $rows=$this->modeStored($this->table); $actual=null;
        foreach($rows as $row) if((int)$row['id']===$id) $actual=$row['name'];
        $this->assertSame($expected,$actual);
    }
    protected function assertOperationFails($tag,$operation)
    {
        $failed=false;
        try { $failed=$this->modeCall($tag,$operation)===false; }
        catch(\BadMethodCallException $error) { throw $error; }
        catch(\Exception $error) { $failed=true; $this->log('EXPECTED_SQL_ERROR',array('class'=>get_class($error),'message'=>$error->getMessage())); }
        catch(\Throwable $error) { throw $error; }
        $this->modeRecord($tag.'_failed',$failed);
        $this->assertTrue($failed,'预期执行失败；不能把无异常但失败的语句记为成功。');
    }
    protected function businessModel($extra=array())
    {
        // newInstance会重新构造模型，连接及主键选项必须在构造时可恢复。
        OracleBusinessModel::$caseOptions=$this->modeModelOptions($this->table,array_merge(array('pk'=>'ID','autoWriteTimestamp'=>false),$extra));
        return new OracleBusinessModel();
    }
    protected function groupTable()
    {
        $table=$this->modeCreateTable('oracle_groups','"ID" NUMBER(10) PRIMARY KEY,"NAME" VARCHAR2(40)');
        $this->modeSeed($table,array(array('id'=>1,'name'=>'first'),array('id'=>2,'name'=>'second'),array('id'=>3,'name'=>'empty')));
        return $table;
    }
}

/** 回调只记录原框架已触发的事件，连接仍由真实测试配置决定。 */
class OracleBusinessModel extends \think\Model
{
    public static $caseOptions=array();
    protected function getOptions(): array { return self::$caseOptions; }
    public $oracleEvents=array();
    public function onBeforeWrite($model) { $model->oracleEvents[]='before_write'; }
    public function onBeforeInsert($model) { $model->oracleEvents[]='before_insert'; }
    public function onAfterInsert($model) { $model->oracleEvents[]='after_insert'; }
    public function onBeforeUpdate($model) { $model->oracleEvents[]='before_update'; }
    public function onAfterUpdate($model) { $model->oracleEvents[]='after_update'; }
    public function onBeforeDelete($model) { $model->oracleEvents[]='before_delete'; }
    public function onAfterDelete($model) { $model->oracleEvents[]='after_delete'; }
}
class OracleParentModel extends \think\Model
{
    public function children() { return $this->hasMany(OracleChildModel::class,'GROUP_ID','ID')->order('ID ASC'); }
}
class OracleChildModel extends \think\Model {}
