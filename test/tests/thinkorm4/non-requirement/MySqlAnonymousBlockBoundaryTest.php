<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;
require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class MySqlAnonymousBlockBoundaryTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testMySqlStandaloneAnonymousBlockBoundary()
    {
        $this->programRequireMode('mysql');
        $ctx=$this->context(); $table=$this->programCreateTable('anon_t');
        $sql='BEGIN INSERT INTO '.$ctx->quoteIdentifier($table).' ('.$ctx->quoteIdentifier('id').','.$ctx->quoteIdentifier('label')
            .") VALUES (1,'standalone'); END;";
        $error=null; $returned=null;
        try { $returned=$ctx->execute($sql); }
        catch(\Exception $caught) { $error=array('class'=>get_class($caught),'code'=>(string)$caught->getCode(),'message'=>$caught->getMessage()); }
        if($ctx->rawPDO()->inTransaction()) $ctx->rollback();
        $actual=$ctx->observe('SELECT '.$ctx->quoteIdentifier('id').','.$ctx->quoteIdentifier('label').' FROM '.$ctx->quoteIdentifier($table));
        $observation=array('sql'=>$sql,'return'=>$returned,'error'=>$error,'stored_rows'=>$this->programRows($actual));
        if($this->acceptsVariant('mysql-standalone-block-write')) {
            $this->log('STANDALONE_BLOCK_EXECUTION',$observation);
            $this->assertSame(null,$error,'Standalone block must execute without an exception.');
            $this->assertTrue($returned!==false && $returned!==null,'Standalone block execution must not fail.');
            $this->assertSame(array(array('1','standalone')),$observation['stored_rows'],'An independent connection must see the row written by the block.');
            return;
        }
        $this->log('STANDALONE_BLOCK_BOUNDARY',$observation);
        if($error!==null || $returned===false) {
            $this->assertSame(array(),$this->programRows($actual),'A rejected independent block must not leave a partial write.');
            $this->recordLimitation('MySQL independent anonymous block was rejected',$observation);
        } else {
            $this->assertSame(array(array('1','standalone')),$this->programRows($actual));
            $this->recordLimitation('Independent block was accepted; compare this capability with the native MySQL baseline',$observation);
        }
    }
}
