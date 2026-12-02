<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;
require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureCallTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;

    public function testProcedureWithoutParameters()
    {
        $this->runRoutineCase('basics', 'noargs');
    }

    public function testProcedureInputParameters()
    {
        $ids = array('mysql' => array('in-integer','in-string','in-decimal','in-null','in-multiple'),
            'oracle' => array('in-integer','in-multiple-types'), 'sqlserver' => array('in-multiple'));
        $this->runRoutineCases('basics', $ids[$this->mode()]);
    }

    public function testProcedureRepeatedCalls()
    {
        $ctx = $this->context();
        $table = $this->programCreateTable('repeat_t');
        $qtable = $ctx->quoteIdentifier($table);
        $parameter = $this->mode() === 'sqlserver' ? '@p_id' : 'p_id';
        $definition = $this->mode() === 'mysql' ? 'IN p_id INT'
            : ($this->mode() === 'oracle' ? 'p_id IN NUMBER' : '@p_id INT');
        $body = 'INSERT INTO ' . $qtable . ' (' . $ctx->quoteIdentifier('id') . ',' . $ctx->quoteIdentifier('label')
            . ') VALUES (' . $parameter . ',\'repeat\');';
        $procedure = $this->programCreateProcedure('repeat_p', $body, $definition);
        $ctx->execute($this->programCall($procedure,'1'));
        $first = $ctx->observe('SELECT ' . $ctx->quoteIdentifier('id') . ' FROM ' . $qtable . ' ORDER BY ' . $ctx->quoteIdentifier('id'));
        $this->assertSame(array(array('1')), $this->programRows($first));
        $ctx->execute($this->programCall($procedure,'2'));
        $second = $ctx->observe('SELECT ' . $ctx->quoteIdentifier('id') . ' FROM ' . $qtable . ' ORDER BY ' . $ctx->quoteIdentifier('id'));
        $this->assertSame(array(array('1'),array('2')), $this->programRows($second));
    }
}
