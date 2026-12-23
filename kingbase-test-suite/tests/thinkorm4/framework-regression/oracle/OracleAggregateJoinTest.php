<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class OracleAggregateJoinTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    use \KingbaseTestSuite\Support\QueryScenarioTemplate;
    const TEST_MODE = 'oracle';
    const READ_ONLY_QUERY_CASES = true;

    /** 统计记录数。 */
    public function testCount()
    {
        $q=$this->modeTable($this->table);
        $value=$this->modeCall('aggregate_count',function() use($q) { return $q->count(); });
        $this->assertSame(3,(int)$value);
    }

    /** 统计年龄总和。 */
    public function testSum()
    {
        $q=$this->modeTable($this->table);
        $value=$this->modeCall('aggregate_sum',function() use($q) { return $q->sum('AGE'); });
        $this->assertSame(91,(int)$value);
    }

    /** 统计平均年龄。 */
    public function testAverage()
    {
        $q=$this->modeTable($this->table);
        $value=$this->modeCall('aggregate_avg',function() use($q) { return $q->avg('AGE'); });
        $this->assertTrue(abs((float)$value-(91.0/3))<0.00001);
    }

    /** 统计最小年龄。 */
    public function testMinimum()
    {
        $q=$this->modeTable($this->table);
        $value=$this->modeCall('aggregate_min',function() use($q) { return $q->min('AGE'); });
        $this->assertSame(21,(int)$value);
    }

    /** 统计最大年龄。 */
    public function testMaximum()
    {
        $q=$this->modeTable($this->table);
        $value=$this->modeCall('aggregate_max',function() use($q) { return $q->max('AGE'); });
        $this->assertSame(40,(int)$value);
    }

    /** 分组聚合及HAVING过滤。 */
    public function testGroupHaving()
    {
        $q=$this->modeTable($this->table);
        $this->assertQueryGroups(function () use ($q) {
            return $this->rowsCall('group_having', function () use ($q) {
                return $q->field('GROUP_ID,COUNT(*) AS "TOTAL",SUM(AGE) AS "AGE_SUM"')
                    ->group('GROUP_ID')->having('COUNT(*)>1')->select();
            });
        }, array(array('group_id' => 1, 'total' => 2, 'age_sum' => 51)));
    }

    /** 去重查询分组编号。 */
    public function testDistinct()
    {
        $q=$this->modeTable($this->table);
        $this->assertQueryIds(function () use ($q) {
            return $this->rowsCall('distinct', function () use ($q) {
                return $this->selectQueryRows($q->distinct(true)->field('GROUP_ID'), 'GROUP_ID ASC');
            });
        }, array(1, 2), null, 'group_id');
    }

    /** 内连接读取分组名称。 */
    public function testInnerJoin()
    {
        $groups=$this->groupTable(); $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('inner_join',function() use($q,$groups) { return $q->alias('U')->join($groups.' G','U.GROUP_ID=G.ID','INNER')->field('U.ID,U.NAME,G.NAME AS "GROUP_NAME"')->order('U.ID ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows)); $this->assertSame('second',$rows[2]['group_name']);
    }

    /** 左连接保留无匹配分组。 */
    public function testLeftJoin()
    {
        $groups=$this->groupTable(); $users=$this->table; $q=$this->modeTable($groups);
        $rows=$this->rowsCall('left_join',function() use($q,$users) { return $q->alias('G')->join($users.' U','G.ID=U.GROUP_ID','LEFT')->field('G.ID,U.NAME')->order('G.ID ASC,U.ID ASC')->select(); });
        $this->assertCount(4,$rows); $this->assertSame(3,(int)$rows[3]['id']); $this->assertSame(null,$rows[3]['name']);
    }

    /** 同时关联分组表与成绩表。 */
    public function testMultipleJoins()
    {
        $groups=$this->groupTable();
        $scores=$this->modeCreateTable('scores','"ID" NUMBER(10) PRIMARY KEY,"USER_ID" NUMBER(10),"POINTS" NUMBER(10)');
        $this->modeSeed($scores,array(array('id'=>1,'user_id'=>1,'points'=>90),array('id'=>2,'user_id'=>3,'points'=>80)));
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('multiple_joins',function() use($q,$groups,$scores) { return $q->alias('U')->join($groups.' G','U.GROUP_ID=G.ID','INNER')->join($scores.' S','U.ID=S.USER_ID','INNER')->field('U.ID,S.POINTS')->order('U.ID ASC')->select(); });
        $this->assertSame(array(1,3),$this->ids($rows)); $this->assertSame(90,(int)$rows[0]['points']);
    }

    /** 生成并执行Oracle子查询。 */
    public function testSubQuery()
    {
        $q=$this->modeTable($this->table);
        $sql=$this->modeCall('build_subquery',function() use($q) { return $q->where('AGE','>',25)->field('ID,NAME')->buildSql(); });
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('select_subquery',function() use($q,$sql) { return $q->table($sql.' S')->field('ID,NAME')->order('ID ASC')->select(); });
        $this->assertSame(array(2,3),$this->ids($rows));
    }

    /** 执行Oracle UNION ALL查询。 */
    public function testUnionAll()
    {
        $c=$this->context()->connection(); $table=$this->context()->quoteIdentifier($this->table);
        $sql='SELECT "ID","NAME" FROM '.$table.' WHERE "ID"=1 UNION ALL SELECT "ID","NAME" FROM '.$table.' WHERE "ID"=3';
        $rows=$this->rowsCall('union_all_sql',function() use($c,$sql) { return $c->query($sql); });
        $ids=$this->ids($rows); sort($ids); $this->assertSame(array(1,3),$ids);
    }

}
