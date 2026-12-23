<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class OracleQueryExpressionTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    use \KingbaseTestSuite\Support\QueryScenarioTemplate;
    const TEST_MODE = 'oracle';
    const READ_ONLY_QUERY_CASES = true;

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
            $this->assertSame(['alice', 'bob', 'carol'], array_column($rows, 'name'));
            foreach ($rows as $row) {
                // 原 Oracle 查询模板会另外返回行号；仅核对业务列。
                $keys = array_values(array_diff(array_keys($row), ['numrow']));
                sort($keys);
                $this->assertSame(['id', 'name'], $keys);
            }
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
        }, 'public_id', 1, 'display_name', 'alice', ['id', 'name']);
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

    /** 多值、单值和空 IN 列表。 */
    public function testWhereIn()
    {
        $this->assertOracleInListQueries(__FUNCTION__, false);
    }

    /** 多值和空 NOT IN 列表。 */
    public function testWhereNotIn()
    {
        $this->assertOracleInListQueries(__FUNCTION__, true);
    }

    private function assertOracleInListQueries(string $tag, bool $negated): void
    {
        $operator = $negated ? 'not in' : 'in';
        $this->verifyInListQueries(function ($scenario, array $values, array $expected) use ($operator) {
            $this->assertFilteredIds($scenario, static function ($query) use ($operator, $values) {
                return $query->where('ID', $operator, $values);
            }, $expected);
        }, $tag, 'ID', $negated);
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
        $this->assertFilteredIds('where_grouped_and_or', static function ($query) {
            return $query->where('STATUS', 1)->where(static function ($group) {
                $group->where('ID', 1)->whereOr('ID', 2);
            });
        }, [1]);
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

    public function testColumnReadsValuesAndIndexedRows(): void
    {
        // column() 按调用方传入的列名取 PDO 结果键，沿用默认返回的小写键。
        $table = $this->modeCreateTable('column_values',
            '"id" INT PRIMARY KEY, "name" VARCHAR2(100), "age" INT');
        $context = $this->context();
        $insert = 'INSERT INTO ' . $context->quoteIdentifier($table)
            . ' ("id","name","age") VALUES (:id,:name,:age)';
        foreach ([[1, 'alice', 21], [2, 'bob', 30], [3, 'carol', 40]] as [$id, $name, $age]) {
            $context->execute($insert, ['id' => $id, 'name' => $name, 'age' => $age]);
        }

        $query = fn () => $this->modeTable($table)->order('id ASC');
        $names = $this->modeCall('column_names', fn () => $query()->column('name'));
        $this->assertSame(['alice', 'bob', 'carol'], $names);

        $rows = $this->modeCall('column_indexed', fn () => $query()->column(['name', 'age'], 'id'));
        $this->assertSame([1, 2, 3], array_keys($rows));
        // 原 Oracle 构造器会附带行号，仅核对请求的列及索引列。
        $selected = array_flip(['name', 'age', 'id']);
        $this->assertEquals([
            1 => ['name' => 'alice', 'age' => 21, 'id' => 1],
            2 => ['name' => 'bob', 'age' => 30, 'id' => 2],
            3 => ['name' => 'carol', 'age' => 40, 'id' => 3],
        ], array_map(static fn (array $row) => array_intersect_key($row, $selected), $rows));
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
