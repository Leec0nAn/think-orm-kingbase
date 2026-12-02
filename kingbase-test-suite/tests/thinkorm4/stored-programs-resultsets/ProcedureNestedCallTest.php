<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;
require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class ProcedureNestedCallTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testTwoLevelProcedureWrites() { $this->verifyNestedWrites(2); }
    public function testThreeLevelProcedureWrites() { $this->verifyNestedWrites(3); }

    private function verifyNestedWrites($levels)
    {
        $ctx = $this->context(); $table = $this->programCreateTable('nested_t'); $next = null;
        for ($level=$levels; $level>=1; --$level) {
            $body='INSERT INTO '.$ctx->quoteIdentifier($table).' ('.$ctx->quoteIdentifier('id').','.$ctx->quoteIdentifier('label').') ';
            if($level===1) $body.="VALUES (1,'level1'); ";
            else $body.="SELECT ".$level.",'level".$level."' FROM ".$ctx->quoteIdentifier($table)
                .' WHERE '.$ctx->quoteIdentifier('id').'='.($level-1).'; ';
            if ($next !== null) $body .= $this->mode()==='oracle' ? $ctx->quoteIdentifier($next).'();' : $this->programCall($next).';';
            $next = $this->programCreateProcedure('level'.$level,$body,'');
        }
        $ctx->execute($this->programCall($next));
        $actual = $ctx->observe('SELECT '.$ctx->quoteIdentifier('id').','.$ctx->quoteIdentifier('label').' FROM '
            .$ctx->quoteIdentifier($table).' ORDER BY '.$ctx->quoteIdentifier('id'));
        $expected=array(); for($i=1;$i<=$levels;++$i) $expected[]=array((string)$i,'level'.$i);
        $this->assertSame($expected,$this->programRows($actual));
    }
}
