<?php
namespace KingbaseTestSuite\Support;

use PDO;

/** 金仓 MySQL 上游核心用例的隔离测试会话，不改变数据库默认设置。 */
final class KingbaseMysqlCoreSession
{
    // 已验证的官方用例配置：兼容上游用双引号表示字符串的 SQL。
    private const SQL_MODE = 'ONLY_FULL_GROUP_BY,NO_ZERO_DATE';

    public static function createIsolationDatabase(array $target, string $name): void
    {
        self::isolatedDsn($target, $name);
        $pdo = self::sourceConnection($target);
        if (self::databaseExists($pdo, $name)) {
            throw new EnvironmentException('隔离数据库已存在，禁止自动复用');
        }
        // 只在 CREATE 成功后返回，由父进程记录本轮创建的隔离库并负责清理。
        $pdo->exec('CREATE DATABASE "' . $name . '"');
    }

    public static function dropIsolationDatabase(array $target, string $name): void
    {
        self::isolatedDsn($target, $name);
        $pdo = self::sourceConnection($target);
        if (self::databaseExists($pdo, $name)) {
            $pdo->exec('DROP DATABASE "' . $name . '"');
        }
        if (self::databaseExists($pdo, $name)) {
            throw new EnvironmentException('本轮创建的隔离数据库仍然存在');
        }
    }

    private static function sourceConnection(array $target): PDO
    {
        Bootstrap::driverGuard();
        $database = $target['database'] ?? '';
        if (!is_string($database) || !preg_match('/^[A-Za-z0-9_.-]+$/D', $database)) {
            throw new EnvironmentException('Kingbase MySQL 来源数据库名称无效');
        }
        $pdo = new PDO('kdb:host=' . $target['hostname'] . ';port=' . $target['hostport'] . ';dbname=' . $database,
            $target['username'], $target['password'], array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
        self::verifyDatabase($pdo, $database);
        return $pdo;
    }

    private static function databaseExists(PDO $pdo, string $name): bool
    {
        $statement = $pdo->prepare('SELECT COUNT(*) FROM pg_database WHERE datname=:name');
        $statement->execute(array('name' => $name));
        return (int) $statement->fetchColumn() !== 0;
    }

    private static function verifyDatabase(PDO $pdo, string $database): void
    {
        if ((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'kdb'
            || (string) $pdo->query('SELECT current_database()')->fetchColumn() !== $database
            || !in_array(strtolower(trim((string) $pdo->query("SELECT current_setting('database_mode', true)")
                ->fetchColumn())), array('mysql', 'kingbasemysql'), true)) {
            throw new EnvironmentException('隔离库操作要求指定的 Kingbase MySQL 兼容模式数据库');
        }
    }

    public static function writeIsolationOwner(array $target, string $name, string $ownerFile): void
    {
        self::checkOwnerPath($ownerFile);
        $marker = self::owner($target, $name);
        $stream = fopen($ownerFile, 'x');
        if (!$stream) throw new EnvironmentException('无法记录本轮隔离数据库');
        try {
            $bytes = json_encode($marker) . PHP_EOL;
            if (fwrite($stream, $bytes) !== strlen($bytes)) {
                throw new EnvironmentException('无法完整记录本轮隔离数据库');
            }
        } finally {
            fclose($stream);
        }
    }

    public static function assertIsolationOwner(array $target, string $name, string $ownerFile): void
    {
        self::checkOwnerPath($ownerFile);
        if (!is_file($ownerFile) || realpath($ownerFile) !== $ownerFile
            || json_decode(file_get_contents($ownerFile), true) !== self::owner($target, $name)) {
            throw new EnvironmentException('禁止使用未确认由本轮创建的隔离数据库');
        }
    }

    private static function checkOwnerPath(string $file): void
    {
        $results = realpath(Bootstrap::root() . '/results');
        $directory = dirname($file);
        if ($results === false || dirname($directory) !== $results || basename($file) !== 'isolation.json'
            || !preg_match('/^phpunit-[A-Za-z0-9_.-]+$/D', basename($directory))
            || realpath($directory) !== $directory) {
            throw new EnvironmentException('隔离库记录不属于本轮测试结果目录');
        }
    }

    private static function owner(array $target, string $name): array
    {
        self::isolatedDsn($target, $name);
        return array('database' => $name, 'target' => hash('sha256', serialize(array(
            $target['hostname'], (int) $target['hostport'], $target['database'], $target['username'],
        ))));
    }

    public static function isolatedDsn(array $target, string $database): string
    {
        if (!preg_match('/^ksuite_[A-Za-z0-9_]{1,48}$/D', $database)
            || $database === ($target['database'] ?? null)) {
            throw new EnvironmentException('Kingbase 核心测试必须使用单独的 ksuite_* 隔离库');
        }

        // 固定表名的测试不能沿用来源库 DSN，即使数据库配置字段已切换。
        // 不猜测或静默覆盖自定义 options；隔离入口只使用下列结构化配置。
        if (!empty($target['dsn'])) {
            throw new EnvironmentException('Kingbase MySQL 核心测试不接受自定义 DSN，请配置独立的 hostname 和 hostport');
        }
        $host = $target['hostname'] ?? '';
        $port = $target['hostport'] ?? '';
        if (!is_string($host) || !preg_match('/^[A-Za-z0-9_.:-]+$/D', $host)
            || !(is_string($port) || is_int($port)) || !preg_match('/^[0-9]{1,5}$/D', (string) $port)
            || (int) $port < 1 || (int) $port > 65535) {
            throw new EnvironmentException('Kingbase MySQL 隔离测试库的 hostname 或 hostport 无效');
        }

        return 'kdb:host=' . $host . ';port=' . $port . ';dbname=' . $database
            . ";options='-c sql_mode=" . self::SQL_MODE . "'";
    }

    public static function verify(PDO $pdo, string $connection, string $database): void
    {
        self::verifyDatabase($pdo, $database);
        $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $actualDatabase = (string) $pdo->query('SELECT current_database()')->fetchColumn();
        $actualMode = (string) $pdo->query('SHOW sql_mode')->fetchColumn();
        Bootstrap::log('ACTUAL_TEST_SESSION', array(
            'connection' => $connection, 'driver' => $driver, 'database' => $actualDatabase,
            'requested_sql_mode' => self::SQL_MODE, 'actual_sql_mode' => $actualMode,
        ));
        if ($driver !== 'kdb' || $actualDatabase !== $database
            || self::flags($actualMode) !== self::flags(self::SQL_MODE)) {
            throw new EnvironmentException('Kingbase MySQL 核心测试会话不是指定隔离库或 sql_mode 与预期不一致：' . $connection);
        }
    }

    private static function flags(string $mode): array
    {
        $flags = array_map('trim', explode(',', strtoupper($mode)));
        sort($flags, SORT_STRING);
        return $flags;
    }
}
