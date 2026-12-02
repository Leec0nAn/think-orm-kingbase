<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureQueryTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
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
}
