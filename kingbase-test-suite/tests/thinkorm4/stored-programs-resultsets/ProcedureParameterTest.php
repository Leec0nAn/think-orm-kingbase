<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;

require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureParameterTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;

    public function testProcedureOutParameter()
    {
        $ids = array('mysql'=>array('out-integer','out-string','out-null'),
            'oracle'=>array('out-int-witness','out-string-witness','out-null-witness'),
            'sqlserver'=>array('out-int-sql','out-string-sql','out-null-sql'));
        $selected = $ids[$this->mode()];
        $phpIds = array('mysql'=>array('out-bind-integer'), 'oracle'=>array('out-int-php','out-string-php','out-null-php'),
            'sqlserver'=>array('out-int-php','out-string-php','out-null-php'));
        $selected = array_merge($selected, $phpIds[$this->mode()]);
        $this->runRoutineCases('basics', $selected);
    }

    public function testProcedureInOutParameter()
    {
        $ids = array('mysql'=>array('inout-integer','inout-string'),
            'oracle'=>array('inout-int-witness','inout-string-witness'),
            'sqlserver'=>array('inout-int-sql','inout-string-sql'));
        $selected = $ids[$this->mode()];
        $phpIds = array('mysql'=>array('inout-bind-integer'), 'oracle'=>array('inout-int-php','inout-string-php'),
            'sqlserver'=>array('inout-int-php','inout-string-php'));
        $selected = array_merge($selected, $phpIds[$this->mode()]);
        $this->runRoutineCases('basics', $selected);
    }

    public function testSqlServerOutputValueStored(): void
    {
        $this->programRequireMode('sqlserver');
        $this->runRoutineCase('basics', 'out-int-witness');
    }

    public function testSqlServerInOutValueStored(): void
    {
        $this->programRequireMode('sqlserver');
        $this->runRoutineCase('basics', 'inout-int-witness');
    }
}
