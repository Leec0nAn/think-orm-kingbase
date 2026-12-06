<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use think\db\connector;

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
            $connectors = array('mysql' => connector\KingbaseMysql::class,
                'oracle' => connector\KingbaseOracle::class, 'sqlserver' => connector\KingbaseSqlsrv::class);
            $this->assertSame($connectors[$context->mode()], get_class($context->connection()),
                '直接配置模式连接器时，应加载相应的 Kingbase 连接器类。');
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
        $connector = $context->driver();
        $first = $connector->connect();
        $this->assertEquals(1, $this->firstValue($context->query($this->scalarSql($context))));
        $second = $connector->getPdo();
        $this->assertEquals(1, $this->firstValue($context->query($this->scalarSql($context))));
        // getPdo() 读取连接器实际执行查询使用的 PDO，而不是测试 Context 缓存的引用。
        $this->assertSame($first, $second, 'Repeated operations must reuse the original physical connection');
        $this->assertSame($first, $connector->getPdo());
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

    public function testReconnectRejectsMismatchedServerMode()
    {
        $context = $this->context();
        if ($context->backend() !== 'kingbase') {
            $this->notApplicable('仅验证 KingbaseES 建立新物理连接时的兼容模式校验');
        }

        $expected = $context->mode();
        $alternates = array('mysql' => 'oracle', 'oracle' => 'sqlserver', 'sqlserver' => 'mysql');
        $different = $alternates[$expected];
        $connector = $context->driver();
        $old = $context->rawPDO();
        $this->assertSame($expected, $this->readServerMode($old));
        $this->assertSame($expected, $connector->getKingbaseMode());

        // 独立确认备用端点正常、模式不同；只覆盖本次连接参数，不替换连接器。
        $other = new \KingbaseTestSuite\Support\Context($context->framework(), $different, 'kingbase');
        $this->assertSame($different, $this->readServerMode($other->observerPDO()));
        $endpoint = $other->config();
        $replacement = array_intersect_key($endpoint, array_flip(array(
            'hostname', 'hostport', 'database', 'username', 'password',
        )));
        $replacement['dsn'] = $other->dsn();
        unset($endpoint, $other);

        $context->close();
        try {
            $error = $this->assertThrows('UnexpectedValueException', function () use ($connector, $replacement) {
                $connector->connect($replacement);
            }, '同一连接器在关闭后建立新连接时必须再次校验兼容模式');
            $this->assertSame('KES compatibility mode mismatch: configured ' . $expected . ', server ' . $different,
                $error->getMessage());
        } finally {
            $context->close();
        }

        $new = $context->rawPDO();
        $this->assertFalse($old === $new, '恢复原端点时应建立新的物理连接');
        $this->assertSame($expected, $this->readServerMode($new));
    }

    private function readServerMode(\PDO $pdo)
    {
        $statement = $pdo->query("SELECT current_setting('database_mode', true)");
        try {
            return strtolower((string) $statement->fetchColumn());
        } finally {
            $statement->closeCursor();
        }
    }
}
