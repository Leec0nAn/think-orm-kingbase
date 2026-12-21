<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class OracleModelOperationsTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';
    const READ_ONLY_QUERY_CASES = array('testModelFieldProjection', 'testRelatedRecords');

    /** Model读取后修改原记录。 */
    public function testModelReadAndUpdate()
    {
        $m=$this->modeModel($this->table,array('pk'=>'ID','autoWriteTimestamp'=>false));
        $found=$this->modeCall('model_find',function() use($m) { return $m->where('ID',1)->find(); });
        $this->modeRecord('model_find_raw',$found); $this->assertTrue($found instanceof \think\Model);
        $this->modeCall('model_update',function() use($found) { return $found->save(array('NAME'=>'model-changed')); });
        $this->assertStoredName(1,'model-changed');
    }

    /** Model限定查询字段。 */
    public function testModelFieldProjection()
    {
        $m=$this->modeModel($this->table);
        $rows=$this->rowsCall('model_projection',function() use($m) { return $m->field('ID,NAME')->order('ID ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows)); $this->assertFalse(array_key_exists('age',$rows[0]));
    }

    /** 模型标量类型写入。 */
    public function testModelScalarWrite()
    {
        $m=$this->modeModel($this->table,array('pk'=>'ID','autoWriteTimestamp'=>false,'type'=>array('AGE'=>'integer','SCORE'=>'float')));
        $found=$this->modeCall('model_find_for_types',function() use($m) { return $m->where('ID',2)->find(); });
        $this->modeCall('model_scalar_write',function() use($found) { return $found->save(array('AGE'=>'35','SCORE'=>'12.50')); });
        $rows=$this->modeStored($this->table); $this->assertSame(35,(int)$rows[1]['age']);
        $this->assertTrue(abs((float)$rows[1]['score']-12.5)<0.00001);
    }

    /** 模型自动完成字段写入。 */
    public function testModelAutoField()
    {
        $this->table=$this->modeCreateTable('auto_field','"ID" NUMBER(10) PRIMARY KEY,"NAME" VARCHAR2(60),"AUTO_MARK" VARCHAR2(20)');
        $m=$this->modeModel($this->table,array('pk'=>'ID','autoWriteTimestamp'=>false,'insert'=>array('AUTO_MARK'=>'created')));
        $this->modeCall('model_save_auto',function() use($m) { return $m->save(array('ID'=>4,'NAME'=>'auto-name')); });
        $rows=$this->modeStored($this->table); $this->assertSame('created',$rows[0]['auto_mark']); $this->assertSame('auto-name',$rows[0]['name']);
    }

    /** 新增模型事件。 */
    public function testModelInsertEvents()
    {
        $m=$this->businessModel();
        $this->modeCall('model_insert_events',function() use($m) { return $m->save(array('ID'=>4,'NAME'=>'events')); });
        $this->modeRecord('events_raw',$m->oracleEvents);
        $this->assertSame(array('before_write','before_insert','after_insert'),$m->oracleEvents);
        $this->assertStoredName(4,'events');
    }

    /** 更新模型事件。 */
    public function testModelUpdateEvents()
    {
        $m=$this->businessModel();
        $found=$this->modeCall('model_event_find',function() use($m) { return $m->where('ID',1)->find(); });
        $this->modeCall('model_update_events',function() use($found) { return $found->save(array('NAME'=>'events-updated')); });
        $this->modeRecord('events_raw',$found->oracleEvents);
        $this->assertSame(array('before_write','before_update','after_update'),$found->oracleEvents);
        $this->assertStoredName(1,'events-updated');
    }

    /** 删除模型事件。 */
    public function testModelDeleteEvents()
    {
        $m=$this->businessModel();
        $found=$this->modeCall('model_event_find',function() use($m) { return $m->where('ID',2)->find(); });
        $this->modeCall('model_delete_events',function() use($found) { return $found->delete(); });
        $this->modeRecord('events_raw',$found->oracleEvents);
        $this->assertSame(array('before_delete','after_delete'),$found->oracleEvents);
        $this->assertSame(array(1,3),$this->ids($this->modeStored($this->table)));
    }

    /** 读取模型一对多关联。 */
    public function testRelatedRecords()
    {
        $children=$this->modeCreateTable('relation_child','"ID" NUMBER(10) PRIMARY KEY,"NAME" VARCHAR2(60),"GROUP_ID" NUMBER(10)');
        $this->modeSeed($children,array(array('id'=>10,'name'=>'child-a','group_id'=>1),array('id'=>11,'name'=>'child-b','group_id'=>1)));
        $parentOptions=$this->modeModelOptions($this->table,array('pk'=>'ID','autoWriteTimestamp'=>false));
        $childOptions=$this->modeModelOptions($children,array('pk'=>'ID','autoWriteTimestamp'=>false));
        \think\Model::maker(function($model) use($parentOptions,$childOptions) {
            if($model instanceof OracleParentModel) $model->setOptions($parentOptions);
            if($model instanceof OracleChildModel) $model->setOptions($childOptions);
        });
        $m=new OracleParentModel(); $m->setOptions($parentOptions);
        $found=$this->modeCall('model_has_many',function() use($m) { return $m->with('children')->where('ID',1)->find(); });
        $this->modeRecord('relation_raw',$found); $this->modeRecord('children_raw',$found->children);
        $childRows=$this->modeRows($found->children); $this->assertSame(array(10,11),$this->ids($childRows));
        $this->assertSame('child-a',$childRows[0]['name']);
    }

}
