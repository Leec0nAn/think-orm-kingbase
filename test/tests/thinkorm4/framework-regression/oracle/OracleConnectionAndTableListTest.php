<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\Oracle;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/oracle/OracleCaseSupport.php';

/** Oracle模式核心功能对照；三条源码/后端路线使用同一业务断言。 */
class OracleConnectionAndTableListTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use OracleCaseSupport;
    const TEST_MODE = 'oracle';
    const READ_ONLY_QUERY_CASES = array('testExecuteQuery');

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

}
