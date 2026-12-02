<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** 只补充原框架已有Oracle关联能力；每个方法最多使用三张本轮表。 */
class OracleRelationSupplementTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';

    protected function relationChildTable($many=true)
    {
        $table=$this->modeCreateTable('rel_children','"ID" NUMBER(10) PRIMARY KEY,"NAME" VARCHAR2(60),"GROUP_ID" NUMBER(10)');
        $rows=array(array('id'=>10,'name'=>'profile-a','group_id'=>1),array('id'=>11,'name'=>'profile-b','group_id'=>2));
        if($many) $rows[]=array('id'=>12,'name'=>'second-a','group_id'=>1);
        $this->modeSeed($table,$rows); return $table;
    }
    protected function relationPivotTable()
    {
        $table=$this->modeCreateTable('rel_pivot','"ID" NUMBER(10) PRIMARY KEY,"PARENT_ID" NUMBER(10),"ROLE_ID" NUMBER(10),"ACTIVE" NUMBER(1)');
        $this->modeSeed($table,array(array('id'=>1,'parent_id'=>1,'role_id'=>10,'active'=>1),
            array('id'=>2,'parent_id'=>1,'role_id'=>12,'active'=>0),array('id'=>3,'parent_id'=>2,'role_id'=>11,'active'=>1)));
        return $table;
    }
    protected function treeTable()
    {
        $table=$this->modeCreateTable('rel_tree','"ID" NUMBER(10) PRIMARY KEY,"NAME" VARCHAR2(60),"GROUP_ID" NUMBER(10)');
        $this->modeSeed($table,array(array('id'=>1,'name'=>'root','group_id'=>0),array('id'=>2,'name'=>'branch-a','group_id'=>1),
            array('id'=>3,'name'=>'branch-b','group_id'=>1),array('id'=>4,'name'=>'leaf-a','group_id'=>2),array('id'=>5,'name'=>'leaf-b','group_id'=>2)));
        return $table;
    }

    protected function linked($child,$pivot=null,$table=null)
    {
        $table=$table===null?$this->table:$table;
        $parentOptions=$this->modeModelOptions($table,array('pk'=>'ID','autoWriteTimestamp'=>false));
        $childOptions=$this->modeModelOptions($child,array('pk'=>'ID','autoWriteTimestamp'=>false));
        OracleSupplementOwnerModel::$oraclePivotTable=$pivot;
        OracleSupplementOwnerModel::$caseOptions=$parentOptions;
        OracleSupplementSelfModel::$caseOptions=$parentOptions;
        OracleSupplementChildModel::$caseOptions=$childOptions;
        if ($pivot!==null) {
            // 中间表是实际大写表名，不把它当成需要snake转换的模型名称。
            OracleSupplementPivotModel::$caseOptions=$this->modeModelOptions($pivot,array('pk'=>'ID','autoWriteTimestamp'=>false));
        }
        $model=$table===$child?new OracleSupplementSelfModel():new OracleSupplementOwnerModel();
        $model->setOptions($parentOptions); return $model;
    }

    /** 按主记录读取多对多关联。 */
    public function testManyToManyByParent()
    {
        $child=$this->relationChildTable(); $pivot=$this->relationPivotTable(); $m=$this->linked($child,$pivot);
        foreach(array(1=>array(10,12),2=>array(11)) as $id=>$expected) {
            $found=$this->modeCall('many_to_many_parent_'.$id,function() use($m,$id) { return $m->where('ID',$id)->find(); });
            $roles=$this->modeCall('many_to_many_roles_'.$id,function() use($found,$child) { return $found->roles()->order($child.'.ID ASC')->select(); });
            $this->modeRecord('roles_raw',$roles); $rows=$this->modeRows($roles); $ids=$this->ids($rows); sort($ids); $this->assertSame($expected,$ids);
        }
    }

    /** 以中间表条件筛选关联。 */
    public function testManyToManyPivotCondition()
    {
        $child=$this->relationChildTable(); $pivot=$this->relationPivotTable(); $m=$this->linked($child,$pivot);
        $found=$this->modeCall('pivot_parent',function() use($m) { return $m->where('ID',1)->find(); });
        $roles=$this->modeCall('pivot_condition',function() use($found) { return $found->roles()->wherePivot('ACTIVE',1)->select(); });
        $this->modeRecord('roles_filtered_raw',$roles); $this->assertSame(array(10),$this->ids($this->modeRows($roles)));
    }

    /** 一对多读取含无关联记录。 */
    public function testHasManyIncludingEmpty()
    {
        $child=$this->relationChildTable(); $m=$this->linked($child);
        foreach(array(1=>array(10,12),2=>array(11),3=>array()) as $id=>$expected) {
            $found=$this->modeCall('has_many_parent_'.$id,function() use($m,$id) { return $m->where('ID',$id)->find(); });
            $children=$this->modeCall('has_many_'.$id,function() use($found) { return $found->children()->order('ID ASC')->select(); });
            $this->modeRecord('children_raw',$children); $this->assertSame($expected,$this->ids($this->modeRows($children)));
        }
    }

    /** 关联姓名展开为主记录字段。 */
    public function testBindRelatedName()
    {
        $child=$this->relationChildTable(false); $m=$this->linked($child);
        $found=$this->modeCall('bound_parent',function() use($m) { return $m->where('ID',1)->find(); });
        $bound=$this->modeCall('bind_related_name',function() use($found) { return $found->bindAttr('profile',array('profile_name'=>'NAME')); });
        $this->modeRecord('bound_model_raw',$bound); $this->assertSame('profile-a',$bound->profile_name); $this->assertSame('alice',$bound->NAME);
    }

    /** 读取一对一关联。 */
    public function testOneToOneRelation()
    {
        $child=$this->relationChildTable(false); $m=$this->linked($child);
        $found=$this->modeCall('has_one_parent',function() use($m) { return $m->where('ID',1)->find(); });
        $profile=$this->modeCall('has_one_profile',function() use($found) { return $found->profile; });
        $this->modeRecord('profile_raw',$profile); $rows=$this->modeRows(array($profile));
        $this->assertSame(10,(int)$rows[0]['id']); $this->assertSame('profile-a',$rows[0]['name']);
    }

    /** 多条主记录读取一层关联。 */
    public function testMultipleParentsWithOneLevelRelation()
    {
        $child=$this->relationChildTable(false); $m=$this->linked($child);
        $rows=$this->rowsCall('multiple_parents_one_level',function() use($m) { return $m->with('profile')->order('ID ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows));
        $first=$this->modeRows(array($rows[0]['profile'])); $second=$this->modeRows(array($rows[1]['profile']));
        $this->assertSame('profile-a',$first[0]['name']); $this->assertSame('profile-b',$second[0]['name']); $this->assertTrue(empty($rows[2]['profile']));
    }

    /** 自关联读取子节点。 */
    public function testSelfChildren()
    {
        $tree=$this->treeTable(); $m=$this->linked($tree,null,$tree);
        $found=$this->modeCall('self_node',function() use($m) { return $m->where('ID',2)->find(); });
        $children=$this->modeCall('self_children',function() use($found) { return $found->children()->order('ID ASC')->select(); });
        $this->modeRecord('children_raw',$children); $this->assertSame(array(4,5),$this->ids($this->modeRows($children)));
    }

    /** 自关联读取父节点。 */
    public function testSelfParent()
    {
        $tree=$this->treeTable(); $m=$this->linked($tree,null,$tree);
        $found=$this->modeCall('self_node',function() use($m) { return $m->where('ID',4)->find(); });
        $parent=$this->modeCall('self_parent',function() use($found) { return $found->parent; });
        $this->modeRecord('parent_raw',$parent); $rows=$this->modeRows(array($parent));
        $this->assertSame(2,(int)$rows[0]['id']); $this->assertSame('branch-a',$rows[0]['name']);
    }

    /** 根节点读取一层子节点。 */
    public function testRootWithOneLevelChildren()
    {
        $tree=$this->treeTable(); $m=$this->linked($tree,null,$tree);
        $rows=$this->rowsCall('self_root_children',function() use($m) {
            return $m->with(array('children'=>function($query) { $query->order('ID ASC'); }))->where('GROUP_ID',0)->select();
        });
        $this->assertCount(1,$rows); $this->assertSame(1,(int)$rows[0]['id']);
        $this->assertSame(array(2,3),$this->ids($this->modeRows($rows[0]['children'])));
    }

    /** 通过Model统计年龄和记录数。 */
    public function testModelAggregate()
    {
        $m=$this->modeModel($this->table);
        $count=$this->modeCall('model_count',function() use($m) { return $m->count(); });
        $sum=$this->modeCall('model_sum_age',function() use($m) { return $m->sum('AGE'); });
        $max=$this->modeCall('model_max_age',function() use($m) { return $m->max('AGE'); });
        $this->assertSame(3,(int)$count); $this->assertSame(91,(int)$sum); $this->assertSame(40,(int)$max);
    }

    /** 右连接保留无匹配分组。 */
    public function testRightJoin()
    {
        $groups=$this->groupTable(); $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('right_join',function() use($q,$groups) { return $q->alias('U')->join($groups.' G','U.GROUP_ID=G.ID','RIGHT')->field('G.ID,U.NAME')->order('G.ID ASC,U.ID ASC')->select(); });
        $this->assertCount(4,$rows); $this->assertSame(3,(int)$rows[3]['id']); $this->assertSame(null,$rows[3]['name']);
    }

    /** 联表ON和WHERE条件组合。 */
    public function testJoinOnAndWhere()
    {
        $groups=$this->groupTable(); $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('join_on_and_where',function() use($q,$groups) { return $q->alias('U')->join($groups.' G','U.GROUP_ID=G.ID AND G.ID=1','INNER')->where('U.AGE','>=',25)->field('U.ID,U.NAME,G.NAME AS "GROUP_NAME"')->select(); });
        $this->assertSame(array(2),$this->ids($rows)); $this->assertSame('bob',$rows[0]['name']); $this->assertSame('first',$rows[0]['group_name']);
    }
}

class OracleSupplementOwnerModel extends \think\Model
{
    public static $caseOptions=array();
    protected function getOptions(): array { return self::$caseOptions; }
    public static $oraclePivotTable;
    public function children() { return $this->hasMany(OracleSupplementChildModel::class,'GROUP_ID','ID'); }
    public function profile() { return $this->hasOne(OracleSupplementChildModel::class,'GROUP_ID','ID'); }
    public function roles() { return $this->belongsToMany(OracleSupplementChildModel::class,OracleSupplementPivotModel::class,'ROLE_ID','PARENT_ID'); }
}
class OracleSupplementChildModel extends \think\Model
{
    public static $caseOptions=array();
    protected function getOptions(): array { return self::$caseOptions; }
}
class OracleSupplementPivotModel extends \think\model\Pivot
{
    public static $caseOptions=array();
    protected function getOptions(): array { return self::$caseOptions; }
}
class OracleSupplementSelfModel extends \think\Model
{
    public static $caseOptions=array();
    protected function getOptions(): array { return self::$caseOptions; }
    public function children() { return $this->hasMany(self::class,'GROUP_ID','ID'); }
    public function parent() { return $this->belongsTo(self::class,'GROUP_ID','ID'); }
}
