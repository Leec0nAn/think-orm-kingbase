<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;
require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureTransactionTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testCommitProcedureWrites() { $this->verifyProcedureTransaction(true); }
    public function testRollbackProcedureWrites() { $this->verifyProcedureTransaction(false); }

    private function verifyProcedureTransaction($commit)
    {
        $ctx=$this->context(); $table=$this->programCreateTable('tx_t');
        $body='INSERT INTO '.$ctx->quoteIdentifier($table).' ('.$ctx->quoteIdentifier('id').','.$ctx->quoteIdentifier('label').") VALUES (1,'transaction');";
        $procedure=$this->programCreateProcedure('tx_p',$body,'');
        $ctx->begin();
        try {
            $ctx->execute($this->programCall($procedure));
            if($commit) $ctx->commit(); else $ctx->rollback();
        } catch(\Exception $error) { $ctx->rollback(); throw $error; }
        $actual=$ctx->observe('SELECT '.$ctx->quoteIdentifier('id').','.$ctx->quoteIdentifier('label').' FROM '.$ctx->quoteIdentifier($table));
        $this->assertSame($commit ? array(array('1','transaction')) : array(), $this->programRows($actual));
    }
}
