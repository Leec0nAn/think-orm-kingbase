<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class ConnectionLifecycleTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    protected function firstValue($rows)
    {
        $this->assertNotEmpty($rows, 'Connection query must return a row');
        $values = array_values($rows[0]);
        return $values[0];
    }

    protected function scalarSql($context)
    {
        return $context->mode() === 'oracle' ? 'SELECT 1 FROM dual' : 'SELECT 1';
    }

    public function testConnectDatabase()
    {
        $context = $this->context();
        $pdo = $context->rawPDO();
        $config = $context->config();
        if ($context->backend() === 'kingbase') {
            $database = $this->firstValue($context->query('SELECT current_database()'));
            $mode = $this->firstValue($context->query("SELECT current_setting('database_mode', true)"));
            $this->assertSame('kdb', $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME));
            $this->assertSame($context->mode(), strtolower((string) $mode));
        } else {
            $sql = array('mysql' => 'SELECT DATABASE()', 'oracle' => "SELECT SYS_CONTEXT('USERENV','CON_NAME') FROM dual", 'sqlserver' => 'SELECT DB_NAME()');
            $database = $this->firstValue($context->query($sql[$context->mode()]));
        }
        $expected = isset($config['database']) ? $config['database'] : (isset($config['DB_NAME']) ? $config['DB_NAME'] : '');
        $this->assertNotEmpty($expected, 'The selected configuration must name a database');
        $this->assertSame(strtolower((string) $expected), strtolower((string) $database));
        $this->log('connected_database', array('database' => $database, 'mode' => $context->mode(), 'driver' => $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)));
    }

    public function testReuseConnection()
    {
        $context = $this->context();
        $first = $context->rawPDO();
        $this->assertEquals(1, $this->firstValue($context->query($this->scalarSql($context))));
        $second = $context->rawPDO();
        $this->assertEquals(1, $this->firstValue($context->query($this->scalarSql($context))));
        $this->assertSame($first, $second, 'Repeated operations must reuse the original physical connection');
        $this->assertSame($first, $context->rawPDO());
        $this->log('connection_reuse', array('first' => spl_object_hash($first), 'second' => spl_object_hash($second)));
    }

    public function testReconnectAfterClose()
    {
        $context = $this->context();
        $old = $context->rawPDO();
        $context->close();
        $new = $context->rawPDO();
        $this->assertFalse($old === $new, 'close() must not return the same old PDO instance');
        $this->assertEquals(1, $this->firstValue($context->query($this->scalarSql($context))));
        if ($context->backend() === 'kingbase') {
            $mode = $this->firstValue($context->query("SELECT current_setting('database_mode', true)"));
            $this->assertSame($context->mode(), strtolower((string) $mode));
        }
        $this->log('connection_reopened', array('before' => spl_object_hash($old), 'after' => spl_object_hash($new)));
    }
}
