<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\thinkorm4\fixtures\ConnectionModeFixtures;
use PDO;
use PDOStatement;
use ReflectionProperty;
use WeakReference;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class ConnectionLifecycleTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use ConnectionModeFixtures;
    use \KingbaseTestSuite\Support\ConnectionLifecycleScenarios;

    public function testConnectDatabase()
    {
        $this->verifyPhysicalDatabaseConnection(function ($context) {
            $this->assertSame($this->expectedKingbaseConnector($context->mode()), get_class($context->connection()),
                '直接配置模式连接器时，应加载相应的 Kingbase 连接器类。');
        });
    }

    public function testReconnectAfterClose()
    {
        $this->verifyReopenAfterClose();
    }

    public function testReconnectRejectsMismatchedServerMode()
    {
        $this->verifyReconnectRejectsDifferentMode(function ($connection) {
            return $connection->getKingbaseMode();
        }, '同一连接器在关闭后建立新连接时必须再次校验兼容模式');
    }

    public function testInitializationFollowsPdoLifetime(): void
    {
        $class = $this->expectedKingbaseConnector($this->mode());
        $connector = new $class(['type' => substr(strrchr($class, '\\'), 1)]);
        $links = new ReflectionProperty($connector, 'links');
        $initialized = new ReflectionProperty($connector, 'kingbaseInitializedLinks');
        $links->setAccessible(true);
        $initialized->setAccessible(true);

        $pdo = $this->sessionPdo($this->mode());
        $links->setValue($connector, [0 => $pdo]);
        $this->assertSame($pdo, $connector->connect());
        $this->assertSame(2, $pdo->sessionReads);
        $this->assertSame($pdo, $connector->connect());
        $this->assertSame(2, $pdo->sessionReads, '同一物理连接仅校验一次');
        $this->assertCount(1, $initialized->getValue($connector));

        // 模拟物理连接引用被释放、连接器仍存在，不调用 close()。
        $reference = WeakReference::create($pdo);
        $links->setValue($connector, []);
        unset($pdo);
        $this->assertSame(null, $reference->get());
        $this->assertCount(0, $initialized->getValue($connector), '已释放连接的初始化记录必须自动消失');

        $pdo = $this->sessionPdo($this->mode());
        $links->setValue($connector, [0 => $pdo]);
        $this->assertSame($pdo, $connector->connect());
        $this->assertSame(2, $pdo->sessionReads, '新 PDO 必须重新校验');

        $wrong = $this->sessionPdo($this->mode() === 'mysql' ? 'oracle' : 'mysql');
        $links->setValue($connector, [0 => $pdo, 1 => $wrong]);
        $this->assertThrows(\UnexpectedValueException::class, function () use ($connector): void {
            $connector->connect([], 1);
        });
        $this->assertFalse(isset($links->getValue($connector)[1]), '校验失败的 PDO 不能缓存');
        $this->assertCount(1, $initialized->getValue($connector), '校验失败不应留下初始化记录');
        $connector->close();
        $this->assertCount(0, $initialized->getValue($connector) ?? []);
        $links->setValue($connector, [0 => $pdo]);
        $this->assertSame($pdo, $connector->connect());
        $this->assertSame(4, $pdo->sessionReads, '关闭后须重新校验物理连接');
    }

    private function sessionPdo(string $mode): PDO
    {
        return new class($mode) extends PDO {
            public int $sessionReads = 0;

            public function __construct(private string $mode) {}

            public function getAttribute(int $attribute): mixed
            {
                return 'kdb';
            }

            public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
            {
                ++$this->sessionReads;
                $value = match ($query) {
                    "SELECT current_setting('database_mode', true)" => $this->mode,
                    'SELECT current_schema()' => 'public',
                    default => throw new \LogicException('Unexpected session query: ' . $query),
                };

                return new class($value) extends PDOStatement {
                    public function __construct(private string $value) {}

                    public function fetchColumn(int $column = 0): mixed
                    {
                        return $this->value;
                    }
                };
            }
        };
    }
}
