<?php

declare(strict_types=1);

namespace tests\kingbase\unit;

use InvalidArgumentException;
use PDO;
use PDOException;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use think\db\connector\KingbaseOracle;
use think\DbManager;
use UnexpectedValueException;

class KingbaseConnectionInitializationTest extends TestCase
{
    public function testModeMismatchClearsOnlyFailedConnectionAndAllowsRetry(): void
    {
        $existing = $this->session('oracle');
        $invalid = $this->session('mysql');
        $replacement = $this->session('oracle');
        $connector = $this->connector($existing, $invalid, $replacement);
        $manager = new DbManager();
        $manager->event('after_connect', static function (PDO $pdo) use ($connector, $invalid, $existing): void {
            if ($pdo === $invalid) {
                $connector->pointToLinks($invalid, $existing);
            }
        });
        $connector->setDb($manager);

        self::assertSame($existing, $connector->connect(['dsn' => 'kdb:dbname=existing'], 1));
        try {
            $connector->connect(['dsn' => 'kdb:dbname=wrong_mode'], 2);
            self::fail('The connector accepted an incompatible session.');
        } catch (UnexpectedValueException $e) {
            self::assertStringContainsString('configured oracle, server mysql', $e->getMessage());
        }

        self::assertSame([null, null, $existing], $connector->linkAliases());
        self::assertSame($existing, $connector->connect([], 1));
        self::assertSame($replacement, $connector->connect(['dsn' => 'kdb:dbname=correct_mode'], 2));
        self::assertSame($replacement, $connector->connect([], 2));
        self::assertSame([
            'kdb:dbname=existing',
            'kdb:dbname=wrong_mode',
            'kdb:dbname=correct_mode',
        ], $connector->attemptedDsns);
    }

    public function testPdoInitializationErrorStillRedactsAndAllowsRetry(): void
    {
        $invalid = $this->createMock(PDO::class);
        $invalid->method('getAttribute')->with(PDO::ATTR_DRIVER_NAME)->willReturn('kdb');
        $invalid->method('query')->willThrowException(new PDOException('Cannot inspect session with test-secret'));
        $replacement = $this->session('oracle');
        $connector = $this->connector($invalid, $replacement);

        try {
            $connector->connect(['dsn' => 'kdb:dbname=first_attempt', 'password' => 'test-secret']);
            self::fail('The connector accepted a failed initialization query.');
        } catch (PDOException $e) {
            self::assertStringContainsString('KES connection failed', $e->getMessage());
            self::assertStringNotContainsString('test-secret', (string) $e);
        }

        self::assertSame($replacement, $connector->connect(['dsn' => 'kdb:dbname=retry']));
    }

    /** @dataProvider failedSessionQueries */
    public function testSilentSessionQueryFailureClearsConnectionAndAllowsRetry(string $query, string $name): void
    {
        $mode = $this->createConfiguredMock(PDOStatement::class, ['fetchColumn' => 'oracle']);
        $failed = $this->createMock(PDO::class);
        $failed->method('getAttribute')->with(PDO::ATTR_DRIVER_NAME)->willReturn('kdb');
        $failed->method('query')->willReturnCallback(static fn (string $sql) => $sql === $query ? false : $mode);
        $failed->method('errorInfo')->willReturn(['42501', 7, 'Cannot inspect session with test-secret']);
        $replacement = $this->session('oracle');
        $connector = $this->connector($failed, $replacement);

        try {
            $connector->connect(['dsn' => 'kdb:dbname=first_attempt', 'password' => 'test-secret',
                'params' => [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]]);
            self::fail('The connector accepted a failed initialization query.');
        } catch (PDOException $e) {
            self::assertStringContainsString('KES ' . $name . ' query failed [42501]', $e->getMessage());
            self::assertSame(['42501', 7, 'Cannot inspect session with ***'], $e->errorInfo);
            self::assertStringNotContainsString('test-secret', (string) $e);
        }

        self::assertSame(0, $connector->initializedCount());
        self::assertSame($replacement, $connector->connect(['dsn' => 'kdb:dbname=retry']));
        self::assertSame(['kdb:dbname=first_attempt', 'kdb:dbname=retry'], $connector->attemptedDsns);
    }

    public static function failedSessionQueries(): array
    {
        return [
            'mode' => ["SELECT current_setting('database_mode', true)", 'mode'],
            'schema' => ['SELECT current_schema()', 'current schema'],
        ];
    }

    /**
     * @dataProvider invalidImplicitDsnConfigurations
     */
    public function testImplicitDsnRejectsMissingRequiredConfiguration(array $config, string $field): void
    {
        $connector = $this->connector();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('KDB ' . $field . ' is required');
        $connector->connect($config);
    }

    public static function invalidImplicitDsnConfigurations(): array
    {
        return [
            'missing hostname' => [['database' => 'test_db'], 'hostname'],
            'missing database' => [['hostname' => 'localhost'], 'database'],
            'blank database' => [['hostname' => 'localhost', 'database' => '   '], 'database'],
        ];
    }

    public function testExplicitDsnDoesNotRequireHostAndDatabaseOptions(): void
    {
        $session = $this->session('oracle');
        $connector = $this->connector($session);
        $dsn = 'kdb:host=/var/run/kes;dbname=test_db';

        self::assertSame($session, $connector->connect(['dsn' => $dsn]));
        self::assertSame([$dsn], $connector->attemptedDsns);
    }

    public function testInitializationTracksLivePdoObjectsAndClearsOnClose(): void
    {
        $connector = $this->connector();
        $session = $this->untrackedSession();
        $reference = \WeakReference::create($session);

        $connector->initializeForTest($session);
        $connector->initializeForTest($session);
        self::assertSame(1, $session->driverChecks);
        self::assertSame(1, $connector->initializedCount());

        // 所有强引用都释放后，已初始化标记必须随 PDO 对象自动消失。
        unset($session);
        gc_collect_cycles();
        self::assertNull($reference->get());
        self::assertSame(0, $connector->initializedCount());

        $replacement = $this->untrackedSession();
        $connector->initializeForTest($replacement);
        self::assertSame(1, $replacement->driverChecks);
        self::assertSame(1, $connector->initializedCount());

        $connector->close();
        self::assertSame(0, $connector->initializedCount());
        $connector->initializeForTest($replacement);
        self::assertSame(2, $replacement->driverChecks);
    }

    private function untrackedSession(): PDO
    {
        // 不使用 PHPUnit 的 PDO mock，避免测试运行器持有对象强引用。
        $modeStatement = $this->createConfiguredMock(PDOStatement::class, ['fetchColumn' => 'oracle']);
        $schemaStatement = $this->createConfiguredMock(PDOStatement::class, ['fetchColumn' => 'test_schema']);

        return new class ($modeStatement, $schemaStatement) extends PDO {
            public int $driverChecks = 0;

            public function __construct(
                private PDOStatement $modeStatement,
                private PDOStatement $schemaStatement
            ) {
            }

            public function getAttribute(int $attribute): mixed
            {
                ++$this->driverChecks;

                return 'kdb';
            }

            public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
            {
                return match ($query) {
                    "SELECT current_setting('database_mode', true)" => $this->modeStatement,
                    'SELECT current_schema()' => $this->schemaStatement,
                };
            }
        };
    }

    private function session(string $mode): PDO
    {
        $modeStatement = $this->createConfiguredMock(PDOStatement::class, ['fetchColumn' => $mode]);
        $schemaStatement = $this->createConfiguredMock(PDOStatement::class, ['fetchColumn' => 'test_schema']);
        $pdo = $this->createMock(PDO::class);
        $pdo->expects(self::once())->method('getAttribute')->with(PDO::ATTR_DRIVER_NAME)->willReturn('kdb');
        $pdo->method('query')->willReturnCallback(static fn (string $sql) => match ($sql) {
            "SELECT current_setting('database_mode', true)" => $modeStatement,
            'SELECT current_schema()' => $schemaStatement,
        });

        return $pdo;
    }

    private function connector(PDO ...$sessions): KingbaseOracle
    {
        $connector = new class (['type' => 'kingbaseOracle', 'trigger_sql' => false]) extends KingbaseOracle {
            public array $pending = [];
            public array $attemptedDsns = [];

            protected function createPdo($dsn, $username, $password, $params): PDO
            {
                $this->attemptedDsns[] = $dsn;

                return array_shift($this->pending) ?? throw new UnexpectedValueException('Unexpected connection attempt');
            }

            public function pointToLinks(PDO $failed, PDO $existing): void
            {
                $this->linkID = $this->linkRead = $failed;
                $this->linkWrite = $existing;
            }

            public function linkAliases(): array
            {
                return [$this->linkID, $this->linkRead, $this->linkWrite];
            }

            public function initializeForTest(PDO $pdo): void
            {
                $this->initializeKingbaseSession($pdo);
            }

            public function initializedCount(): int
            {
                return null === $this->kingbaseInitializedLinks ? 0 : count($this->kingbaseInitializedLinks);
            }
        };
        $connector->pending = $sessions;
        $connector->setDb(new DbManager());

        return $connector;
    }
}
