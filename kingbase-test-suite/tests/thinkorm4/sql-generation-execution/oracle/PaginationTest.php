<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class PaginationTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';

    /** 按主键升序读取。 */
    public function testAscendingOrder()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testAscendingOrder',function() use($q) { return $q->order('ID ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows));
    }

    /** 按年龄倒序读取。 */
    public function testDescendingOrder()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testDescendingOrder',function() use($q) { return $q->order('AGE DESC')->select(); });
        $this->assertSame(array(3,2,1),$this->ids($rows));
    }

    /** 使用偏移和长度分页。 */
    public function testLimitOffset()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testLimitOffset',function() use($q) { return $q->order('ID ASC')->limit(1,1)->select(); });
        $this->assertSame(array(2),$this->ids($rows));
    }

    /** 指定每页两条读取第二页。 */
    public function testPageTwo()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('testPageTwo',function() use($q) { return $q->order('ID ASC')->page(2,2)->select(); });
        $this->assertSame(array(3),$this->ids($rows));
    }

}
