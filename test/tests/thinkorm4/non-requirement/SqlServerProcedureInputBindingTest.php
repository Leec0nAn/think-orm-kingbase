<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;

/** 单条 SQL Server EXEC 的普通 IN 参数，与多语句批次分开。 */
class SqlServerProcedureInputBindingTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    public function testSqlServerExecBindsNamedInputs()
    {
        if ($this->mode() !== 'sqlserver') {
            $this->notApplicable('此用例只适用 SQL Server 模式。');
        }
        $this->runRoutineCase('review', 'review-sqlserver-exec-named-in');
    }
}
