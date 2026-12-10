<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;
require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class MySqlJsonFunctionTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testJsonInsertQuery()
    {
        $this->programRequireMode('mysql');
        $this->runRoutineCases('review',array('review-json-insert-literal','review-json-insert-null-document'));
    }
    public function testJsonInsertUpdate()
    {
        $this->programRequireMode('mysql');
        $this->runRoutineCase('review','review-json-insert-update-literal');
    }
    public function testBoundJsonFunctionArguments()
    {
        $this->programRequireMode('mysql');
        $this->runRoutineCases('review',array('review-json-insert-named','review-json-insert-positional-int',
            'review-json-insert-update-bound','review-json-insert-extract-chain','review-json-array-extract'));
    }
}
