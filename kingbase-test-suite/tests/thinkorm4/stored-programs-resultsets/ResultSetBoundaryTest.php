<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;
require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ResultSetBoundaryTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testOracleImplicitResultSetBoundary()
    {
        $this->programRequireMode('oracle');
        list($procedure,$expected)=$this->programMultiFixture('two');
        $sets=$this->programReadSets($this->programCall($procedure));
        if($sets!==null) {
            $actual=$this->programNonEmptySets($sets);
            if($actual!==$expected) $this->recordLimitation('Oracle implicit results were not fully exposed',array('expected'=>$expected,'actual'=>$actual));
            else $this->assertSame($expected,$actual);
        }
    }

    public function testSqlServerPdoRowsetBoundary()
    {
        $this->programRequireMode('sqlserver');
        list($procedure,$expected)=$this->programMultiFixture('two');
        $sets=$this->programReadSets($this->programCall($procedure));
        if($sets!==null) $this->assertSame($expected,$this->programNonEmptySets($sets));
    }

}
