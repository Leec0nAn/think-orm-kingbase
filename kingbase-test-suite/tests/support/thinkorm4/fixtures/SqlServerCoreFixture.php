<?php
namespace KingbaseTestSuite\Support\thinkorm4\fixtures;

/** SQL Server 行和元数据用例共用起始记录、表结构与读回工具。 */
trait SqlServerCoreFixture
{
    use \KingbaseTestSuite\Support\ModeFixtures;
    protected $table;

    protected function setUp()
    {
        $this->modeSetUp();
        $this->table=$this->modeCreateTable('sqlsrv_core');
        $this->modeSeed($this->table,array(
            array('id'=>1,'name'=>'alice','age'=>21,'score'=>'10.50','status'=>1,'group_id'=>1,'payload'=>null),
            array('id'=>2,'name'=>'bob','age'=>30,'score'=>'20.25','status'=>0,'group_id'=>1,'payload'=>'memo'),
            array('id'=>3,'name'=>'carol','age'=>40,'score'=>'30.25','status'=>1,'group_id'=>2,'payload'=>null)));
    }
    protected function qt($name) { return $this->context()->quoteIdentifier($name); }
    protected function rows($tag,$operation)
    {
        $raw=$this->modeCall($tag,$operation);
        $this->modeRecord($tag.'_original',$raw);
        return $this->modeRows($raw);
    }
    protected function ids($rows,$field='id')
    {
        $out=array(); foreach($rows as $row) $out[]=(int)$row[$field]; return $out;
    }
    protected function fields($raw)
    {
        $this->modeRecord('field_info_original',$raw);
        $out=array(); foreach($raw as $name=>$info) $out[strtolower($name)]=$info; return $out;
    }
    protected function expectFailure($tag,$operation)
    {
        $failed=false;
        try { $failed=$this->modeCall($tag,$operation)===false; }
        catch(\Exception $error) {
            if($error instanceof \BadMethodCallException || $error instanceof \BadFunctionCallException || $error instanceof \LogicException) throw $error;
            $failed=true;
        }
        $this->assertTrue($failed,'错误操作须返回false或抛异常，0或空值不自动视为正确拒绝。');
    }
    protected function groups()
    {
        $table=$this->modeCreateTable('groups',$this->modeQ('id').' INT PRIMARY KEY,'.$this->modeQ('name').' NVARCHAR(100) NOT NULL');
        $this->modeSeed($table,array(array('id'=>1,'name'=>'alpha'),array('id'=>2,'name'=>'beta'),array('id'=>3,'name'=>'empty')));
        return $table;
    }
    protected function identityTable()
    {
        return $this->modeCreateTable('identity',$this->modeQ('id').' INT IDENTITY(1,1) PRIMARY KEY,'
            .$this->modeQ('name').' NVARCHAR(100) NOT NULL');
    }
}
