<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class OracleOrderingPaginationTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    use \KingbaseTestSuite\Support\QueryScenarioTemplate;
    const TEST_MODE = 'oracle';
    const READ_ONLY_QUERY_CASES = true;

    /** 按主键升序读取。 */
    public function testAscendingOrder()
    {
        $this->assertOracleOrderedRows(__FUNCTION__, 'ID ASC', array(1, 2, 3));
    }

    /** 按年龄倒序读取。 */
    public function testDescendingOrder()
    {
        $this->assertOracleOrderedRows(__FUNCTION__, 'AGE DESC', array(3, 2, 1));
    }

    /** 使用偏移和长度分页。 */
    public function testLimitOffset()
    {
        $this->assertOracleOrderedRows('limitFirstTwo', 'AGE DESC', [3, 2], static function ($query) {
            return $query->limit(0, 2);
        });
        $this->assertOracleOrderedRows(__FUNCTION__, 'ID ASC', array(2), function ($query) {
            return $query->limit(1,1);
        });
    }

    /** 指定每页两条读取第二页。 */
    public function testPageTwo()
    {
        $this->assertOracleOrderedRows(__FUNCTION__, 'AGE DESC', [1], function ($query) {
            return $query->page(2,2);
        });
        $this->verifyPaginator(fn () => $this->modeTable($this->table)->order('AGE DESC'), 'ID');
    }

    private function assertOracleOrderedRows($tag, $order, array $expected, callable $window = null)
    {
        $q = $this->modeTable($this->table);
        $this->assertQueryIds(function () use ($tag, $q, $order, $window) {
            return $this->rowsCall($tag, function () use ($q, $order, $window) {
                return $this->selectQueryRows($q, $order, null, $window);
            });
        }, $expected);
    }

}
