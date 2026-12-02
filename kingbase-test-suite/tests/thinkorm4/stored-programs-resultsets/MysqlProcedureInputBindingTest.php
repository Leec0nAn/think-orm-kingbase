<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;

/** 单条 MySQL CALL 的普通 IN 参数；不混入 OUT 回写或结果集读取。 */
class MysqlProcedureInputBindingTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    public function testMysqlCallBindsNamedInputs()
    {
        $this->requireMysql();
        $this->runRoutineCase('review', 'review-mysql-call-named-in');
    }

    public function testMysqlCallBindsPositionalInputs()
    {
        $this->requireMysql();
        $this->runRoutineCase('review', 'review-mysql-call-positional-in');
    }

    public function testMysqlCallIgnoresHashComment()
    {
        $this->requireMysql();
        $this->runRoutineCase('review', 'review-mysql-call-hash-comment');
    }

    private function requireMysql()
    {
        if ($this->mode() !== 'mysql') {
            $this->notApplicable('此用例只适用 MySQL 模式。');
        }
    }
}
