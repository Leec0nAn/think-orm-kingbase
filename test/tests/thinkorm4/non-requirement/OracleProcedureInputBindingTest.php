<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;

/** 单条 Oracle CALL 的普通 IN 参数，不通过匿名块或 OUT 参数代测。 */
class OracleProcedureInputBindingTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    public function testOracleCallBindsNamedInputs()
    {
        if ($this->mode() !== 'oracle') {
            $this->notApplicable('此用例只适用 Oracle 模式。');
        }
        $this->runRoutineCase('review', 'review-oracle-call-named-in');
    }
}
