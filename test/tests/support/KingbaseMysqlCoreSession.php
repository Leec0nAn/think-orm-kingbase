<?php
namespace KingbaseTestSuite\Support;

use PDO;

/** 金仓 MySQL 上游核心用例的隔离测试会话，不改变数据库默认设置。 */
final class KingbaseMysqlCoreSession
{
    // 已验证的官方用例配置：兼容上游用双引号表示字符串的 SQL。
    private const SQL_MODE = 'ONLY_FULL_GROUP_BY,NO_ZERO_DATE';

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
