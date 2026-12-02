<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class ConnectionMetadataTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';

    /** 建立Oracle连接。 */
    public function testConnectionCreation()
    {
        $c=$this->context();
        $connected=$this->modeCall('connection_available',function() use($c) {
            $pdo=$c->driver()->connect();
            $this->log('CONNECTION_DIAGNOSTIC',array('pdo_class'=>get_class($pdo),'pdo_driver'=>$pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)));
            return $pdo instanceof \PDO;
        });
        $this->assertTrue($connected);
        $rows=$this->rowsCall('select_dual',function() use($c) { return $c->connection()->query('SELECT 1 AS "PROBE" FROM dual'); });
        $this->assertSame(1,(int)$rows[0]['probe']);
    }

    /** 连续查询复用Oracle连接。 */
    public function testConnectionReuse()
    {
        $c=$this->context(); $first=$c->rawPDO();
        $this->rowsCall('reuse_1',function() use($c) { return $c->connection()->query('SELECT 1 AS "PROBE" FROM dual'); });
        $this->rowsCall('reuse_2',function() use($c) { return $c->connection()->query('SELECT 2 AS "PROBE" FROM dual'); });
        $this->assertTrue($first===$c->rawPDO());
    }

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

    /** 通过原公开接口查询记录。 */
    public function testExecuteQuery()
    {
        $q=$this->modeTable($this->table);
        $rows=$this->rowsCall('select_all',function() use($q) { return $q->order('ID ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows)); $this->assertSame('bob',$rows[1]['name']);
    }

    /** 读取Oracle表名列表。 */
    public function testReadTableNames()
    {
        $driver=$this->context()->connection();
        $table=$this->table;
        $present=$this->modeCall('get_tables_contains_current',function() use($driver,$table) {
            $tables=$driver->getTables();
            // 全列表只作原始日志；业务对照只比较本轮对象是否被枚举。
            $this->log('RAW_GET_TABLES',array('php_type'=>gettype($tables),'value'=>$tables));
            return in_array(strtoupper($table),array_map('strtoupper',$tables),true);
        });
        $this->assertTrue($present);
    }

    /** 读取Oracle字段名及类型。 */
    public function testReadFieldNames()
    {
        $driver=$this->context()->connection(); $table=$this->table;
        $raw=$this->modeCall('get_fields',function() use($driver,$table) { return $driver->getFields($table); });
        $this->modeRecord('fields_raw',$raw); $fields=array_change_key_case($raw,CASE_LOWER);
        foreach(array('id','name','age','score','status','group_id') as $name) $this->assertTrue(isset($fields[$name]));
        $this->assertTrue(is_string($fields['age']['type']) && $fields['age']['type']!=='');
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
