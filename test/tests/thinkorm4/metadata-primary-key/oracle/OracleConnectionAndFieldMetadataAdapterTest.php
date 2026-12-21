<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class OracleConnectionAndFieldMetadataAdapterTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';

    /** 关闭后重新执行Oracle查询。 */
    public function testReconnectAfterClose()
    {
        $c=$this->context(); $c->rawPDO();
        $this->modeCall('close',function() use($c) { return $c->driver()->close(); });
        $c->close();
        $rows=$this->rowsCall('reopen_query',function() use($c) { return $c->connection()->query('SELECT 7 AS "PROBE" FROM dual'); });
        $this->assertSame(7,(int)$rows[0]['probe']);
        $pdo=$c->rawPDO();
        $actualCase=$pdo->getAttribute(\PDO::ATTR_CASE);
        $this->assertSame($c->config()['params'][\PDO::ATTR_CASE],$actualCase,'重连后PDO大小写属性仍须符合连接配置');
        $facts=array('actual_pdo_case'=>$actualCase);
        $wanted=getenv('KS_TEST_ORACLE_UPPER_COLNAME');
        if ($this->backend()==='kingbase' && $wanted!==false && $wanted!=='') {
            $actual=$pdo->query("SELECT current_setting('enable_upper_colname', true)")->fetchColumn();
            $facts['actual_upper_colname']=$actual;
            $this->assertSame($wanted,$actual,'重连后DSN列名参数仍须生效');
        }
        $this->log('RECONNECTED_NAME_POLICY',$facts);
    }

    /** 一次读取大写列的元数据，核对字段名、数据类型及字段标记。 */
    public function testReadFieldNames()
    {
        $driver=$this->context()->connection(); $table=$this->table;
        $raw=$this->modeCall('get_fields',function() use($driver,$table) { return $driver->getFields($table); });
        $this->modeRecord('fields_raw',$raw); $fields=array_change_key_case($raw,CASE_LOWER);
        foreach(array('id','name','age','score','status','group_id','payload') as $name) $this->assertTrue(isset($fields[$name]));
        $this->assertTrue(is_string($fields['age']['type']) && $fields['age']['type']!=='');
        $this->assertTrue((bool)$fields['id']['notnull']);
        $this->assertFalse((bool)$fields['payload']['notnull']);
        $this->assertTrue((bool)$fields['id']['primary']);
        $this->assertFalse((bool)$fields['name']['primary']);
    }

    /** 读取Oracle非空及可空标记。 */
    public function testReadNullableFlags()
    {
        $driver=$this->context()->connection(); $table=$this->table;
        $raw=$this->modeCall('nullable_fields',function() use($driver,$table) { return $driver->getFields($table); });
        $this->modeRecord('nullable_raw',$raw); $fields=array_change_key_case($raw,CASE_LOWER);
        $this->assertTrue((bool)$fields['id']['notnull']); $this->assertFalse((bool)$fields['payload']['notnull']);
    }

    /** 读取Oracle主键标记。 */
    public function testReadPrimaryKey()
    {
        $driver=$this->context()->connection(); $table=$this->table;
        $raw=$this->modeCall('primary_fields',function() use($driver,$table) { return $driver->getFields($table); });
        $this->modeRecord('primary_raw',$raw); $fields=array_change_key_case($raw,CASE_LOWER);
        $this->assertTrue((bool)$fields['id']['primary']); $this->assertFalse((bool)$fields['name']['primary']);
    }

    /** 读取框架字段名称列表。 */
    public function testModelFieldList()
    {
        $q=$this->modeTable($this->table);
        $fields=$this->modeCall('query_fields',function() use($q) { return $q->getTableFields(); });
        $this->assertTrue(in_array('ID',array_map('strtoupper',$fields),true));
        $this->assertTrue(in_array('NAME',array_map('strtoupper',$fields),true));
    }

}
