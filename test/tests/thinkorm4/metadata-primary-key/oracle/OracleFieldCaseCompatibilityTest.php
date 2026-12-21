<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle字段大小写专项：保留业务键名，不在断言前统一结果大小写。 */
class OracleFieldCaseCompatibilityTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport {
        modeStored as protected modeDefaultStored;
    }
    const TEST_MODE = 'oracle';

    protected $exactNameTables = array();

    protected function assertNaturalCase()
    {
        $this->assertSame(\PDO::CASE_NATURAL,
            $this->context()->rawPDO()->getAttribute(\PDO::ATTR_CASE),
            '专项验证不依赖全局强制大写，运行器应使用CASE_NATURAL。');
    }

    protected function exactName($name)
    {
        return '"'.str_replace('"','""',$name).'"';
    }

    protected function createExactNameTable($suffix,$pk,$name)
    {
        $table=$this->modeCreateTable($suffix,
            $this->exactName($pk).' NUMBER(10) NOT NULL PRIMARY KEY,'
            .$this->exactName($name).' VARCHAR2(60) NOT NULL');
        $this->exactNameTables[$table]=array('pk'=>$pk,'name'=>$name,'tag'=>$suffix);
        return $table;
    }

    /** 精确引用特殊大小写字段，不能让公共观察器的"ID"影响控制用例。 */
    protected function modeStored($table)
    {
        if (!isset($this->exactNameTables[$table])) {
            return $this->modeDefaultStored($table);
        }
        $names=$this->exactNameTables[$table];
        $sql='SELECT '.$this->exactName($names['pk']).','.$this->exactName($names['name'])
            .' FROM '.$this->context()->quoteIdentifier($table)
            .' ORDER BY '.$this->exactName($names['pk']);
        $raw=$this->context()->observe($sql);
        $this->log('EXACT_CASE_INDEPENDENT_ROWS',$raw);
        $rows=array();
        foreach ($raw as $row) {
            $values=array_values($row);
            $rows[]=array('id'=>$values[0]===null?null:(string)$values[0],
                'name'=>$values[1]===null?null:(string)$values[1]);
        }
        $this->modeRecord('stored:exact_'.$names['tag'],$rows);
        return $rows;
    }

    protected function requireRawKeys($model,$pk,$name,$expected)
    {
        $this->assertTrue($model instanceof \think\Model,'查询应取得Model对象。');
        $data=$model->getData();
        $this->modeRecord('model_raw_keys_'.$pk,array_keys($data));
        $this->modeRecord('model_raw_data_'.$pk,$data);
        $this->assertTrue(array_key_exists($pk,$data),'主键必须按业务使用的原始键名存在：'.$pk);
        $this->assertTrue(array_key_exists($name,$data),'字段必须按业务使用的原始键名存在：'.$name);
        $this->assertSame($expected,$data[$name]);
        return $data;
    }

    protected function exactModelInsertAndUpdate($suffix,$pk,$name)
    {
        $this->assertNaturalCase();
        $table=$this->createExactNameTable($suffix,$pk,$name);
        $model=$this->modeModel($table,array('pk'=>$pk,'autoWriteTimestamp'=>false));
        $input=array($pk=>1,$name=>'inserted');
        $created=$this->modeCall('exact_model_insert',function() use($model,$input) { return $model->save($input); });
        $this->assertSame(true,$created);
        $this->assertSame(array(array('id'=>'1','name'=>'inserted')),$this->modeStored($table),
            'Model新增返回成功时，还必须实际写入指定字段。');

        $model=$this->modeModel($table,array('pk'=>$pk,'autoWriteTimestamp'=>false));
        $found=$this->modeCall('exact_model_find',function() use($model,$pk) { return $model->where($pk,1)->find(); });
        $this->requireRawKeys($found,$pk,$name,'inserted');
        $changed=$this->modeCall('exact_model_update',function() use($found,$name) { return $found->save(array($name=>'updated')); });
        $this->assertSame(true,$changed);
        $this->assertSame(array(array('id'=>'1','name'=>'updated')),$this->modeStored($table),
            '更新必须修改同一条记录，不能只根据save返回值认定成功。');
    }

    /** 精确小写字段通过Model新增并更新，不能被大写业务修复改变名称。 */
    public function testLowercaseQuotedModelInsertAndUpdate()
    {
        $this->exactModelInsertAndUpdate('lower_case_write','id','name');
    }

    /** 精确混合大小写字段通过Model新增并更新，保留Id和DisplayName。 */
    public function testMixedCaseQuotedModelInsertAndUpdate()
    {
        $this->exactModelInsertAndUpdate('mixed_case_write','Id','DisplayName');
    }

    /** 显式别名及原生表达式按业务指定名称返回，不跟随普通字段改名。 */
    public function testExplicitAliasAndRawExpressionNamesArePreserved()
    {
        $this->assertNaturalCase();
        $model=$this->modeModel($this->table,array('pk'=>'ID','autoWriteTimestamp'=>false));
        $found=$this->modeCall('alias_and_raw_find',function() use($model) {
            return $model->field(array('ID'=>'userId','NAME'=>'displayName',
                new \think\db\Raw('AGE + 1 AS "NextAge"')))->where('ID',1)->find();
        });
        $this->assertTrue($found instanceof \think\Model);
        $data=$found->getData();
        $this->modeRecord('explicit_alias_raw_data',$data);
        foreach (array('userId','displayName','NextAge') as $name) {
            $this->assertTrue(array_key_exists($name,$data),'显式别名必须保留：'.$name);
        }
        $this->assertSame(1,(int)$data['userId']);
        $this->assertSame('alice',$data['displayName']);
        $this->assertSame(22,(int)$data['NextAge']);
        $this->assertFalse(array_key_exists('USERID',$data));
        $this->assertFalse(array_key_exists('DISPLAYNAME',$data));
        $this->assertStoredName(1,'alice');
    }

}
