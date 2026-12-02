<?php
namespace KingbaseTestSuite\Support;

use PDO;
use PDOException;

/** 专用的 PG 模式实库用例配置，不参加三种兼容模式的默认回归。 */
final class PostgresqlModeTarget
{
    public static function verifiedConfig()
    {
        $config = self::loadTarget();
        if (!is_array($config)) {
            throw new EnvironmentException('金仓 PG 模式专用连接配置不是一个数组');
        }
        foreach (array('hostname', 'hostport', 'database', 'username', 'password') as $field) {
            if (!isset($config[$field]) || !is_scalar($config[$field]) || '' === (string) $config[$field]) {
                throw new EnvironmentException('金仓 PG 模式专用连接缺少配置项：' . $field);
            }
        }
        $config['dsn'] = 'kdb:host=' . $config['hostname'] . ';port=' . $config['hostport']
            . ';dbname=' . $config['database'];
        $config['params'] = array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION);
        $config['type'] = 'kingbase';

        // 独立直连确认是真实金仓 PG 模式，防止把误连其他服务、无权限或网络错误当成正确拒绝。
        try {
            $pdo = new PDO($config['dsn'], (string) $config['username'], (string) $config['password'], $config['params']);
            $databaseMode = strtolower(trim((string) $pdo->query("SELECT current_setting('database_mode', true)")->fetchColumn()));
            $version = (string) $pdo->query('SELECT version()')->fetchColumn();
            $driver = strtolower((string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
        } catch (PDOException $error) {
            $message = str_replace((string) $config['password'], '***', $error->getMessage());
            throw new EnvironmentException('无法核验金仓 PG 模式专用连接：' . Bootstrap::sanitize($message));
        }
        if ($driver !== 'kdb' || stripos($version, 'kingbase') === false
            || !in_array($databaseMode, array('pg', 'pgsql', 'postgres', 'postgresql'), true)) {
            throw new EnvironmentException('金仓 PG 专用连接未验证为真实金仓 PG 模式，database_mode=' . $databaseMode);
        }
        Bootstrap::log('PG_MODE_OBSERVED', array('driver' => $driver, 'server_mode' => $databaseMode));
        return $config;
    }

    private static function loadTarget()
    {
        $file = getenv('KS_TEST_KES_PG_TARGET_FILE');
        if ($file !== false && $file !== '') {
            if (!is_file($file) || !is_readable($file) || (fileperms($file) & 0077) !== 0) {
                throw new EnvironmentException('金仓 PG 模式临时目标配置须为本用户可读的私有文件（权限 0600）');
            }
            return json_decode(file_get_contents($file), true);
        }
        $targets = Bootstrap::localConfig()['targets'];
        if (!isset($targets['kingbase_pg'])) {
            throw new EnvironmentException('未配置可选 targets.kingbase_pg；未执行金仓 PG 模式实库拒绝用例');
        }
        return $targets['kingbase_pg'];
    }
}
