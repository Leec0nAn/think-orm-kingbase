<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureErrorTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    public function testInvalidProcedureCall() { $this->runRoutineCases('basics',array('missing-procedure','missing-parameter')); }
    public function testProcedureInternalSqlError()
    {
        $ids=array('mysql'=>'duplicate-key','oracle'=>'duplicate-key-error','sqlserver'=>'duplicate-error');
        $this->runRoutineCase('basics',$ids[$this->mode()]);
    }
}
