<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;
require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class SqlServerNoCountResultTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testSqlServerNoCountSettings()
    {
        $this->programRequireMode('sqlserver');
        $ctx=$this->context(); $limits=array();
        foreach(array(false,true) as $on) {
            list($procedure,$expected,$table)=$this->programMultiFixture('writes',$on);
            foreach(array('public','internal') as $route) {
                $ctx->execute('DELETE FROM '.$ctx->quoteIdentifier($table));
                $label=($on?'ON':'OFF').'/'.$route;
                try {
                    $sets=$ctx->readResultSets($this->programCall($procedure),array(),$route);
                    $this->assertSame($expected,$this->programNonEmptySets($sets));
                    $this->log('NOCOUNT_RESULT',array('setting'=>$label,'groups'=>count($sets)));
                } catch(\Exception $error) {
                    if(!$this->programKnownReadLimit($error)) throw $error;
                    $limits[]=array('setting'=>$label,'code'=>(string)$error->getCode(),'message'=>$error->getMessage());
                    $this->log('NOCOUNT_READ_LIMIT',end($limits));
                }
                $this->programAssertWritten($table);
            }
        }
        if($limits) $this->recordLimitation('NOCOUNT results are not identical to query rowsets',$limits);
    }
}
