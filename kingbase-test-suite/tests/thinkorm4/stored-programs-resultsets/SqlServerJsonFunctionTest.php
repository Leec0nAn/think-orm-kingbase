<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;
require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class SqlServerJsonFunctionTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testSqlServerJsonFunctions()
    {
        $this->programRequireMode('sqlserver');
        $this->runRoutineCases('review',array('review-json-modify-query','review-json-modify-literal-update'));
        $this->runRoutineCase('review','review-json-modify-bound-update');
    }
}
