<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class OracleQueryExpressionTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    use \KingbaseTestSuite\Support\QueryScenarioTemplate;
    const TEST_MODE = 'oracle';

    /** 按主键读取记录。 */
    public function testFindByPrimaryKey()
    {
        $q=$this->modeTable($this->table);
        $raw=$this->modeCall('testFindByPrimaryKey',function() use($q) { return $q->where('ID',2)->order('ID ASC')->find(); });
        $this->modeRecord('find_raw',$raw); $rows=$this->modeRows(array($raw));
        $this->assertSame('bob',$rows[0]['name']);
    }

    /** 仅查询指定字段。 */
    public function testSelectProjection()
    {
        $q=$this->modeTable($this->table);
        $this->assertQueryIds(function () use ($q) {
            return $this->rowsCall('testSelectProjection', function () use ($q) {
                return $this->selectQueryRows($q->field('ID,NAME'), 'ID ASC');
            });
        }, array(1, 2, 3), function ($rows) {
            $this->assertFalse(array_key_exists('age', $rows[0]));
        });
    }

    /** 查询字段使用显式别名。 */
    public function testFieldAlias()
    {
        $q=$this->modeTable($this->table);
        $this->assertQueryAliases(function () use ($q) {
            $rows = $this->rowsCall('testFieldAlias', function () use ($q) {
                return $this->selectQueryRows($q->field('ID AS "PUBLIC_ID",NAME AS "DISPLAY_NAME"'), 'ID ASC');
            });
            return $rows[0];
        }, 'public_id', 1, 'display_name', 'alice');
    }

    /** 等值条件查询。 */
    public function testWhereEqual()
    {
        $this->assertFilteredIds(__FUNCTION__, function ($query) {
            return $query->where('NAME','bob');
        }, array(2));
    }

    /** 年龄范围条件。 */
    public function testWhereGreaterThan()
    {
        $this->assertFilteredIds(__FUNCTION__, function ($query) {
            return $query->where('AGE','>',25);
        }, array(2, 3));
    }

    /** IN列表条件。 */
    public function testWhereIn()
    {
        $this->assertFilteredIds(__FUNCTION__, function ($query) {
            return $query->where('ID','in',array(1,3));
        }, array(1, 3));
    }

    /** NOT IN列表条件。 */
    public function testWhereNotIn()
    {
        $this->assertFilteredIds(__FUNCTION__, function ($query) {
            return $query->where('ID','not in',array(1,3));
        }, array(2));
    }

    /** BETWEEN区间条件。 */
    public function testWhereBetween()
    {
        $this->assertFilteredIds(__FUNCTION__, function ($query) {
            return $query->where('AGE','between',array(25,40));
        }, array(2, 3));
    }

    /** LIKE匹配姓名。 */
    public function testWhereLike()
    {
        $this->assertFilteredIds(__FUNCTION__, function ($query) {
            return $query->where('NAME','like','bo%');
        }, array(2));
    }

    /** IS NULL条件查询。 */
    public function testWhereNull()
    {
        $this->assertFilteredIds(__FUNCTION__, function ($query) {
            return $query->whereNull('PAYLOAD');
        }, array(2));
    }

    /** IS NOT NULL条件查询。 */
    public function testWhereNotNull()
    {
        $this->assertFilteredIds(__FUNCTION__, function ($query) {
            return $query->whereNotNull('PAYLOAD');
        }, array(1, 3));
    }

    /** AND组合条件。 */
    public function testWhereAnd()
    {
        $this->assertFilteredIds(__FUNCTION__, function ($query) {
            return $query->where('STATUS',1)->where('GROUP_ID',1);
        }, array(1));
    }

    /** OR组合条件。 */
    public function testWhereOr()
    {
        $this->assertFilteredIds(__FUNCTION__, function ($query) {
            return $query->where('ID',1)->whereOr('NAME','carol');
        }, array(1, 3));
    }

    /** 查询数值计算表达式。 */
    public function testRawExpression()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testRawExpression',function() use($q) { return $q->field('ID,AGE+1 AS "NEXT_AGE"')->order('ID ASC')->select(); });
        $this->assertSame(22,(int)$rows[0]['next_age']);
    }

    /** 无匹配记录返回。 */
    public function testNoMatchingRows()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testNoMatchingRows',function() use($q) { return $q->where('ID',99)->order('ID ASC')->select(); });
        $this->assertSame(array(),$rows);
    }

    private function assertFilteredIds($tag, callable $filter, array $expected)
    {
        $q = $this->modeTable($this->table);
        $this->assertQueryIds(function () use ($tag, $q, $filter) {
            return $this->rowsCall($tag, function () use ($q, $filter) {
                return $this->selectQueryRows($q, 'ID ASC', $filter);
            });
        }, $expected);
    }

}
