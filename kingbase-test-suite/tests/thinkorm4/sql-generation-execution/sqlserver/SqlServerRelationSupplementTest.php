<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\SqlServer;
\KingbaseTestSuite\Support\Bootstrap::loadFramework('thinkorm4');

/** 补充真实的SQL Server关联与统计场景；三条来源路线不分支修改业务预期。 */
class SqlServerRelationSupplementTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\Support\ModeFixtures;
    const TEST_MODE='sqlserver';
    protected $table;

    protected function setUp()
    {
        $this->modeSetUp(); $this->modeConfigureApplication();
        $this->table=$this->modeCreateTable('supp_users');
        $this->modeSeed($this->table,array(
            array('id'=>1,'name'=>'alice','age'=>21,'score'=>'10.50','status'=>1,'group_id'=>1),
            array('id'=>2,'name'=>'bob','age'=>30,'score'=>'20.25','status'=>0,'group_id'=>1),
            array('id'=>3,'name'=>'carol','age'=>40,'score'=>'30.25','status'=>1,'group_id'=>2)));
    }
    protected function qt($name) { return $this->context()->quoteIdentifier($name); }
    protected function rows($tag,$operation)
    {
        $raw=$this->modeCall($tag,$operation);
        return $this->modeRows($raw);
    }
    protected function ids($rows,$field='id')
    {
        $ids=array(); foreach($rows as $row) $ids[]=(int)$row[$field]; return $ids;
    }
    protected function childrenFixture()
    {
        $child=$this->modeCreateTable('supp_children');
        $this->modeSeed($child,array(
            array('id'=>10,'group_id'=>1,'name'=>'profile-a'),
            array('id'=>11,'group_id'=>2,'name'=>'profile-b'),
            array('id'=>12,'group_id'=>1,'name'=>'extra-a')));
        return $child;
    }
    protected function manyFixture()
    {
        $roles=$this->modeCreateTable('supp_roles');
        $this->modeSeed($roles,array(array('id'=>10,'name'=>'reader'),array('id'=>11,'name'=>'writer'),array('id'=>12,'name'=>'admin')));
        $pivot=$this->modeCreateTable('supp_pivot',$this->modeQ('id').' INT PRIMARY KEY,'
            .$this->modeQ('parent_id').' INT,'.$this->modeQ('role_id').' INT,'.$this->modeQ('active').' INT');
        $this->modeSeed($pivot,array(array('id'=>1,'parent_id'=>1,'role_id'=>10,'active'=>1),
            array('id'=>2,'parent_id'=>1,'role_id'=>12,'active'=>0),array('id'=>3,'parent_id'=>2,'role_id'=>11,'active'=>1)));
        return array($roles,$pivot);
    }
    protected function treeFixture()
    {
        $tree=$this->modeCreateTable('supp_tree');
        $this->modeSeed($tree,array(array('id'=>1,'name'=>'root','group_id'=>0),
            array('id'=>2,'name'=>'branch-a','group_id'=>1),array('id'=>3,'name'=>'branch-b','group_id'=>1),
            array('id'=>4,'name'=>'leaf-a','group_id'=>2),array('id'=>5,'name'=>'leaf-b','group_id'=>2)));
        return $tree;
    }
    protected function groupsFixture()
    {
        $groups=$this->modeCreateTable('supp_groups',$this->modeQ('id').' INT PRIMARY KEY,'.$this->modeQ('name').' NVARCHAR(100) NOT NULL');
        $this->modeSeed($groups,array(array('id'=>1,'name'=>'alpha'),array('id'=>2,'name'=>'beta'),array('id'=>3,'name'=>'empty')));
        return $groups;
    }

    protected function profileModel($child,$flatten=false)
    {
        SupplementParentModel::$caseOptions=$this->modeModelOptions($this->table);
        SupplementChildModel::$caseOptions=$this->modeModelOptions($child);
        return new SupplementParentModel();
    }
    protected function manyModel($roles,$pivot,$condition='')
    {
        SupplementParentModel::$caseOptions=$this->modeModelOptions($this->table);
        SupplementRoleModel::$caseOptions=$this->modeModelOptions($roles);
        SupplementPivotModel::$caseOptions=$this->modeModelOptions($pivot);
        return new SupplementParentModel();
    }
    protected function treeModel($tree)
    {
        SupplementTreeModel::$caseOptions=$this->modeModelOptions($tree);
        return new SupplementTreeModel();
    }


    /** 按两条主记录分别读取多对多关联。 */
    public function testManyToManyByPrimaryRecord()
    {
        list($roles,$pivot)=$this->manyFixture(); $m=$this->manyModel($roles,$pivot);
        $first=$this->modeCall('many_first_parent',function() use($m) { return $m->where('id',1)->find(); });
        $firstRows=$this->rows('many_first_roles',function() use($first) { return $first->roles()->order('id ASC')->select(); });
        $this->assertSame(array(10,12),$this->ids($firstRows)); $this->assertSame('reader',$firstRows[0]['name']);
        $m=$this->manyModel($roles,$pivot);
        $second=$this->modeCall('many_second_parent',function() use($m) { return $m->where('id',2)->find(); });
        $secondRows=$this->rows('many_second_roles',function() use($second) { return $second->roles()->order('id ASC')->select(); });
        $this->assertSame(array(11),$this->ids($secondRows)); $this->assertSame('writer',$secondRows[0]['name']);
    }

    /** 限定中间表条件读取多对多关联。 */
    public function testManyToManyPivotCondition()
    {
        list($roles,$pivot)=$this->manyFixture(); $m=$this->manyModel($roles,$pivot);
        $parent=$this->modeCall('many_parent',function() use($m) { return $m->where('id',1)->find(); });
        $rows=$this->rows('many_pivot_condition',function() use($parent) { return $parent->roles()->wherePivot('active',1)->order('id ASC')->select(); });
        $this->assertSame(array(10),$this->ids($rows)); $this->assertSame('reader',$rows[0]['name']);
    }

    /** 一对多关联保留没有子记录的主记录。 */
    public function testOneToManyIncludesEmpty()
    {
        $child=$this->childrenFixture(); $m=$this->profileModel($child);
        $rows=$this->rows('one_many_all',function() use($m) { return $m->with('children')->order('id ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows));
        $this->assertSame(array(10,12),$this->ids($rows[0]['children'])); $this->assertSame(array(11),$this->ids($rows[1]['children'])); $this->assertSame(array(),$rows[2]['children']);
    }

    /** 将关联记录姓名展开为主记录属性。 */
    public function testOneToOneNamesExpanded()
    {
        $child=$this->childrenFixture(); $m=$this->profileModel($child);
        $row=$this->modeCall('profile_parent',function() use($m) { return $m->where('id',1)->find(); });
        $result=$this->modeCall('profile_flatten',function() use($row) { return $row->bindAttr('profile',array('profile_name'=>'name')); });
        $this->assertSame('alice',$result->name); $this->assertSame('profile-a',$result->profile_name);
    }

    /** 只加载指定的一对一关联。 */
    public function testOneToOneSelectedRelation()
    {
        $child=$this->childrenFixture(); $m=$this->profileModel($child);
        $row=$this->modeCall('selected_profile',function() use($m) { return $m->with('profile')->where('id',1)->find(); });
        $array=$row->toArray(); $this->assertSame('alice',$array['name']); $this->assertSame(10,(int)$array['profile']['id']);
        $this->assertSame('profile-a',$array['profile']['name']); $this->assertFalse(array_key_exists('children',$array));
    }

    /** 多条主记录同时返回第一层一对一关联。 */
    public function testMultipleParentsFirstLevelRelation()
    {
        $child=$this->childrenFixture(); $m=$this->profileModel($child);
        $rows=$this->rows('profiles_multiple_parents',function() use($m) { return $m->with('profile')->order('id ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows)); $this->assertSame('profile-a',$rows[0]['profile']['name']); $this->assertSame('profile-b',$rows[1]['profile']['name']);
        $this->assertTrue(empty($rows[2]['profile']));
    }

    /** 自关联分别取得根及分支的直接子记录。 */
    public function testSelfChildren()
    {
        $tree=$this->treeFixture(); $m=$this->treeModel($tree);
        $root=$this->modeCall('self_root',function() use($m) { return $m->where('id',1)->find(); });
        $rootRows=$this->rows('self_root_children',function() use($root) { return $root->children; }); $this->assertSame(array(2,3),$this->ids($rootRows));
        $m=$this->treeModel($tree); $branch=$this->modeCall('self_branch',function() use($m) { return $m->where('id',2)->find(); });
        $branchRows=$this->rows('self_branch_children',function() use($branch) { return $branch->children; }); $this->assertSame(array(4,5),$this->ids($branchRows));
    }

    /** 自关联取得叶子和分支的直接父记录。 */
    public function testSelfParent()
    {
        $tree=$this->treeFixture(); $m=$this->treeModel($tree);
        $leaf=$this->modeCall('self_leaf',function() use($m) { return $m->where('id',4)->find(); });
        $parent=$this->modeCall('self_leaf_parent',function() use($leaf) { return $leaf->parent; });
        $this->assertSame(2,(int)$parent->id); $this->assertSame('branch-a',$parent->name);
        $root=$this->modeCall('self_branch_parent',function() use($parent) { return $parent->parent; });
        $this->assertSame(1,(int)$root->id); $this->assertSame('root',$root->name);
    }

    /** 筛选根记录并加载一层直接子记录。 */
    public function testSelfRootFirstLevelChildren()
    {
        $tree=$this->treeFixture(); $m=$this->treeModel($tree);
        $rows=$this->rows('self_root_with_children',function() use($m) { return $m->with('children')->where('group_id',0)->order('id ASC')->select(); });
        $this->assertSame(array(1),$this->ids($rows)); $this->assertSame(array(2,3),$this->ids($rows[0]['children']));
        $this->assertSame('branch-a',$rows[0]['children'][0]['name']); $this->assertFalse(array_key_exists('children',$rows[0]['children'][0]));
    }

    /** 通过Model统计记录总数及年龄聚合。 */
    public function testModelStatistics()
    {
        $self=$this;
        $count=$this->modeCall('model_count',function() use($self) { return $self->modeModel($self->table)->count(); });
        $sum=$this->modeCall('model_sum',function() use($self) { return $self->modeModel($self->table)->sum('age'); });
        $avg=$this->modeCall('model_avg',function() use($self) { return $self->modeModel($self->table)->avg('score'); });
        $min=$this->modeCall('model_min',function() use($self) { return $self->modeModel($self->table)->min('age'); });
        $max=$this->modeCall('model_max',function() use($self) { return $self->modeModel($self->table)->max('age'); });
        $this->assertSame(3,(int)$count); $this->assertSame(91,(int)$sum); $this->assertTrue(abs((float)$avg-61/3)<0.0001);
        $this->assertSame(21,(int)$min); $this->assertSame(40,(int)$max);
    }

    /** RIGHT JOIN保留右表没有匹配主记录的行。 */
    public function testRightJoin()
    {
        $self=$this; $g=$this->groupsFixture();
        $rows=$this->rows('right_join',function() use($self,$g) { return $self->modeTable($self->table)->alias('u')->rightJoin(array($g=>'g'),'u.group_id=g.id')->field('g.id AS group_key,u.id AS user_id,u.name')->order('group_key ASC,user_id ASC')->select(); });
        $this->assertCount(4,$rows); $this->assertSame(3,(int)$rows[3]['group_key']); $this->assertSame(null,$rows[3]['user_id']); $this->assertSame(null,$rows[3]['name']);
    }

    /** JOIN的ON条件与WHERE条件同时生效。 */
    public function testJoinOnAndWhere()
    {
        $self=$this; $g=$this->groupsFixture();
        $rows=$this->rows('join_on_where',function() use($self,$g) { return $self->modeTable($self->table)->alias('u')->join(array($g=>'g'),'u.group_id=g.id AND u.status=1')->where('g.name','alpha')->field('u.id,u.name,g.name AS group_name')->order('id ASC')->select(); });
        $this->assertSame(array(1),$this->ids($rows)); $this->assertSame('alice',$rows[0]['name']); $this->assertSame('alpha',$rows[0]['group_name']);
    }
}

class SupplementParentModel extends \think\Model
{
    public static array $caseOptions=[];
    protected function getOptions(): array { return self::$caseOptions; }
    public function profile() { return $this->hasOne(SupplementChildModel::class,'group_id','id')->whereIn('id',[10,11]); }
    public function children() { return $this->hasMany(SupplementChildModel::class,'group_id','id')->order('id ASC'); }
    public function roles() { return $this->belongsToMany(SupplementRoleModel::class,SupplementPivotModel::class,'role_id','parent_id'); }
}
class SupplementChildModel extends \think\Model
{
    public static array $caseOptions=[];
    protected function getOptions(): array { return self::$caseOptions; }
}
class SupplementRoleModel extends \think\Model
{
    public static array $caseOptions=[];
    protected function getOptions(): array { return self::$caseOptions; }
}
class SupplementPivotModel extends \think\model\Pivot
{
    public static array $caseOptions=[];
    protected function getOptions(): array { return self::$caseOptions; }
}
class SupplementTreeModel extends \think\Model
{
    public static array $caseOptions=[];
    protected function getOptions(): array { return self::$caseOptions; }
    public function children() { return $this->hasMany(self::class,'group_id','id')->order('id ASC'); }
    public function parent() { return $this->belongsTo(self::class,'group_id','id'); }
}

