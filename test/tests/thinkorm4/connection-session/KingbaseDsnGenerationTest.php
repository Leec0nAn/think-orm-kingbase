<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\Bootstrap;
use KingbaseTestSuite\Support\ThinkORM4TestCase;
use ReflectionClass;
use ReflectionMethod;
use think\db\connector;

class KingbaseDsnGenerationTest extends ThinkORM4TestCase
{
    public function testActualKdbDsnGeneration(): void
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证 PDO_KDB DSN。');
        }

        Bootstrap::loadFramework(self::FRAMEWORK);
        $connectors = [
            'mysql' => connector\KingbaseMysql::class,
            'oracle' => connector\KingbaseOracle::class,
            'sqlserver' => connector\KingbaseSqlsrv::class,
        ];
        $class = new ReflectionClass($connectors[$this->mode()]);
        $instance = $class->newInstanceWithoutConstructor();
        $connectorDsn = $class->getMethod('parseDsn');
        $connectorDsn->setAccessible(true);
        $probeDsn = new ReflectionMethod(connector\KingbaseModeDetector::class, 'buildDsn');
        $probeDsn->setAccessible(true);

        // 两条路径均调用实际生成函数。固定无凭据输入，不建立物理连接。
        $withPort = ['hostname' => '192.0.2.10', 'database' => 'dsn_probe', 'hostport' => '15421'];
        $withoutPort = ['hostname' => '192.0.2.10', 'database' => 'dsn_probe'];
        $expected = 'kdb:host=192.0.2.10;dbname=dsn_probe';
        $this->assertSame($expected . ';port=15421', $connectorDsn->invoke($instance, $withPort));
        $this->assertSame($expected, $connectorDsn->invoke($instance, $withoutPort));
        $this->assertSame($expected . ';port=15421', $probeDsn->invoke(null, $withPort));
        $this->assertSame($expected, $probeDsn->invoke(null, $withoutPort));

        $explicit = 'kdb:host=192.0.2.11;dbname=alternate;port=15422';
        $this->assertSame($explicit, $probeDsn->invoke(null, $withPort + ['dsn' => $explicit]));
    }
}
