<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;

require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** 区分框架组装 UNION ALL 与执行手写的 UNION ALL。 */
class OracleUnionBuilderTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';

    public function testUnionAllIncludesBothQueries()
    {
        $table = $this->table;
        $query = $this->modeTable($table)->field('ID,NAME')->where('ID', 1)
            ->unionAll(function ($other) use ($table) {
                $other->table($table)->field('ID,NAME')->where('ID', 3);
            });
        $rows = $this->rowsCall('framework_union_all', function () use ($query) {
            return $query->select();
        });
        $sql = $this->context()->getLastSql();
        $ids = $this->ids($rows);
        sort($ids);
        $this->log('union_builder_result', array('sql' => $sql, 'ids' => $ids));
        $this->assertSame(array(true, array(1, 3)),
            array((bool) preg_match('/\bUNION\s+ALL\b/i', $sql), $ids),
            '框架实际执行的 SQL 应包含 UNION ALL，且返回两段查询各自的记录。');
    }
}
