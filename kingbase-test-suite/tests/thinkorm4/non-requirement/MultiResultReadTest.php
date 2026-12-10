<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;
require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class MultiResultReadTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testReadTwoResultSets() { $this->verifyMultiFixture('two'); }
    public function testResultSetRowsAndColumns() { $this->verifyMultiFixture('columns'); }
    public function testReadAfterEmptyResultSet() { $this->verifyMultiFixture('empty'); }
    public function testNestedProcedureResultSets() { $this->verifyMultiFixture('nested'); }

    private function verifyMultiFixture($kind)
    {
        $sets = $this->programCheckMultiFixture($kind);
        if($sets===null) return;
        if($kind==='columns') {
            $nonempty=array(); foreach($sets as $set) if($set) $nonempty[]=$set;
            $this->assertSame(array('id','name'),array_keys($nonempty[0][0]));
            $this->assertSame(array('order_id','amount'),array_keys($nonempty[1][0]));
        }
        if($kind==='empty') $this->log('EMPTY_RESULT_SETS',array('returned_groups'=>count($sets),'non_empty_groups'=>count($this->programNonEmptySets($sets))));
    }

    public function testWritesMixedWithQueryResults()
    {
        $this->programCheckMultiFixture('writes', function ($table) {
            $this->programAssertWritten($table);
        });
    }

    public function testQueryAfterResultSetRead()
    {
        $this->programCheckMultiFixture('two', function () {
            $rows=$this->context()->query($this->programSelect('42'));
            $this->assertSame(array(array('42')),$this->programRows($rows));
        });
    }
}
