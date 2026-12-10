<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;

require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureQueryTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;

    public function testProcedureSingleResultSet()
    {
        if ($this->mode() === 'oracle') {
            $this->runRoutineCase('basics','select-into');
            if (!$this->acceptsVariant('oracle-select-into-witness')) {
                $this->recordLimitation('Oracle server-side SELECT INTO is not a client result set',
                    array('server_witness_verified'=>true,'client_result_set_verified'=>false));
            }
            return;
        }
        $ids = $this->mode() === 'mysql' ? array('query-one','query-many','query-empty') : array('select-one','select-many','select-empty');
        $this->runRoutineCases('basics',$ids);
    }

    public function testProcedureReadsAndWritesResult(): void
    {
        $this->programRequireMode(['mysql', 'sqlserver']);
        if ($this->mode() === 'mysql') {
            $this->runRoutineCase('basics', 'select-then-insert');
        } else {
            $this->runRoutineCase('review', 'review-procedure-select-then-insert');
        }
    }
}
