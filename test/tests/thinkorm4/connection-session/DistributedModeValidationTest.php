<?php

declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\Context;
use KingbaseTestSuite\Support\ThinkORM4TestCase;
use think\db\ConnectionInterface;
use think\DbManager;
use UnexpectedValueException;

/**
 * Issue #7：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认
 * 验证读写分离各端点独立校验兼容模式，拒绝模式错配的从库连接。
 */
final class DistributedModeValidationTest extends ThinkORM4TestCase
{
    public function testEachRoutedEndpointValidatesServerMode(): void
    {
        if ('kingbase' !== $this->backend()) {
            $this->notApplicable('仅验证金仓兼容模式的多端点校验。');
        }

        $primary = $this->context();
        $mode = $this->mode();
        $sql = "SELECT pg_backend_pid() AS session_id, current_setting('database_mode', true) AS server_mode";
        if ('oracle' === $mode) {
            $sql .= ' FROM dual';
        }

        // 两个路由可以使用同一专用库，但应通过各自的物理连接查询。
        $sameMode = $this->connectRouted($primary, $primary);
        try {
            $this->assertSame($mode, $sameMode->getKingbaseMode());
            $fromPrimary = $this->readEndpoint($sameMode, $sql, true);
            $fromReplica = $this->readEndpoint($sameMode, $sql, false);
            $this->assertSame($mode, $fromPrimary['server_mode']);
            $this->assertSame($mode, $fromReplica['server_mode']);
            $this->assertFalse($fromPrimary['session_id'] === $fromReplica['session_id'],
                '主从读取应使用独立会话');
        } finally {
            $sameMode->close();
        }

        $otherMode = ['mysql' => 'oracle', 'oracle' => 'sqlserver', 'sqlserver' => 'mysql'][$mode];
        $wrongReplica = new Context($this->framework(), $otherMode, 'kingbase');
        $mismatched = $this->connectRouted($primary, $wrongReplica);
        try {
            $this->assertSame($mode, $mismatched->getKingbaseMode());
            $primaryBefore = $this->readEndpoint($mismatched, $sql, true);
            $this->assertSame($mode, $primaryBefore['server_mode']);
            $error = $this->assertThrows(UnexpectedValueException::class, static function () use ($mismatched, $sql) {
                $mismatched->query($sql);
            });
            $this->assertSame('KES compatibility mode mismatch: configured ' . $mode . ', server ' . $otherMode,
                $error->getMessage());
            $this->assertSame($primaryBefore, $this->readEndpoint($mismatched, $sql, true),
                '拒绝读端点不能影响已校验的主连接');
        } finally {
            $mismatched->close();
        }
    }

    private function connectRouted(Context $primary, Context $replica): ConnectionInterface
    {
        $left = $primary->config();
        $right = $replica->config();
        $config = [
            'type' => 'kingbase',
            'kingbase_mode' => 'auto',
            'deploy' => 1,
            'rw_separate' => true,
            'master_num' => 1,
            'slave_no' => 1,
        ];
        foreach (['hostname', 'hostport', 'database', 'username', 'password', 'charset'] as $key) {
            $config[$key] = [$left[$key], $right[$key]];
        }
        $config['dsn'] = [$primary->dsn(), $replica->dsn()];
        $manager = new DbManager();
        $manager->setConfig(['default' => 'routed', 'connections' => ['routed' => $config]]);

        return $manager->connect();
    }

    private function readEndpoint(ConnectionInterface $connection, string $sql, bool $master): array
    {
        $rows = $connection->query($sql, [], $master);
        $this->assertCount(1, $rows);
        $row = array_change_key_case($rows[0], CASE_LOWER);
        $this->assertTrue((int) $row['session_id'] > 0);

        return ['session_id' => (int) $row['session_id'], 'server_mode' => strtolower($row['server_mode'])];
    }
}
