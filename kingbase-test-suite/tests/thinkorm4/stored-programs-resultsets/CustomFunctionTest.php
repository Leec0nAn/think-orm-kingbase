<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;
require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class CustomFunctionTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testCreateAndCallCustomFunction()
    {
        $input=$this->mode()==='mysql'?'function-parameters':'function-input';
        $this->runRoutineCases('basics',array('function-noargs',$input,'function-null'));
    }
    public function testCustomFunctionInQuery()
    {
        $ids=array('mysql'=>array('review-custom-query-table'),'oracle'=>array('review-function-lookup-select','review-function-lookup-where'),
            'sqlserver'=>array('review-function-lookup-select','review-function-in-where'));
        $this->runRoutineCases('review',$ids[$this->mode()]);
    }
    public function testCustomFunctionInWrite()
    {
        $ids=array('mysql'=>array('review-custom-insert','review-custom-update','review-custom-delete'),
            'oracle'=>array('review-function-lookup-insert','review-function-lookup-update','review-function-lookup-delete'),
            'sqlserver'=>array('review-function-in-insert','review-function-in-update','review-function-in-delete'));
        $this->runRoutineCases('review',$ids[$this->mode()]);
    }
    public function testProcedureCallsCustomFunction()
    {
        $ctx=$this->context(); $table=$this->programCreateTable('func_t'); $function=$this->programQualifiedName($ctx->uniqueName('add_one'));
        $q=$ctx->quoteIdentifier($function);
        if($this->mode()==='mysql') $sql='CREATE FUNCTION '.$q.'(p_value INT) RETURNS INT DETERMINISTIC RETURN p_value+1';
        elseif($this->mode()==='oracle') $sql='CREATE FUNCTION '.$q.'(p_value IN NUMBER) RETURN NUMBER AS BEGIN RETURN p_value+1; END;';
        else $sql='CREATE FUNCTION '.$q.'(@p_value INT) RETURNS INT AS BEGIN RETURN @p_value+1; END;';
        $ctx->execute($sql); $ctx->trackObject('FUNCTION',$function);
        $body='INSERT INTO '.$ctx->quoteIdentifier($table).' ('.$ctx->quoteIdentifier('id').','.$ctx->quoteIdentifier('label')
            .') VALUES ('.$q."(41),'function');";
        $procedure=$this->programCreateProcedure('call_func',$body,'');
        $ctx->execute($this->programCall($procedure));
        $actual=$ctx->observe('SELECT '.$ctx->quoteIdentifier('id').' FROM '.$ctx->quoteIdentifier($table));
        $this->assertSame(array(array('42')),$this->programRows($actual));
    }
}
