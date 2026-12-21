<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\Context;
use KingbaseTestSuite\Support\EnvironmentException;
use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;

/** 金仓 MySQL 模式的事务与重连功能，不依赖官方用例的 CONNECTION_ID()。 */
class MySqlTransactionRecoveryTest extends ThinkORM4TestCase
{
    public function testReconnectAfterOwnedSessionDisconnect(): void
    {
        [$fixture, $writer, $table] = $this->fixture();
        try {
            // 原场景先由该业务连接访问测试表，再断线；先确认字段读取不混入重连断言。
            $this->assertSame('seed-2', $this->label($writer, $table, 2));
            $first = $this->disconnectOwnedSession($fixture, $writer);
            // 不手动关闭、重建连接；查询本身必须触发重连并得到原有记录。
            $this->assertSame('seed-2', $this->label($writer, $table, 2));
            $second = $this->disconnectOwnedSession($fixture, $writer);
            $this->assertTrue($first !== $second, '断线查询应切换到新的物理会话');

            // 事务开始时如遇连接已断开，应先重连再开始事务。
            $writer->begin();
            $this->assertTrue($second !== $this->sessionPid($writer), '事务开始应切换到新的物理会话');
            $this->update($writer, $table, 2, 'after-reconnect');
            $this->assertStored($fixture, $table, ['seed-1', 'seed-2', 'seed-3']);
            $writer->commit();
            $this->assertStored($fixture, $table, ['seed-1', 'after-reconnect', 'seed-3']);

            // 普通事务中断时，不应在新会话中重试未提交的写入。
            [$pid, $marker, $started] = $this->markOwnedSession($fixture, $writer);
            $writer->begin();
            $this->update($writer, $table, 2, 'uncommitted');
            $this->terminateMarkedSession($fixture->observerPDO(), $pid, $marker, $started);
            $this->assertDisconnectReportsFailure(function () use ($writer, $table): void {
                $this->update($writer, $table, 3, 'must-not-replay');
            });
            $this->assertStored($fixture, $table, ['seed-1', 'after-reconnect', 'seed-3']);
            $this->rollbackDisconnectedTransaction($writer);
            $this->assertSame('after-reconnect', $this->label($writer, $table, 2));
        } finally {
            $writer->close();
        }
    }

    public function testSavepointRollbackAndOuterTransaction(): void
    {
        [$fixture, $writer, $table] = $this->fixture();
        try {
            $writer->begin();
            $this->update($writer, $table, 1, 'outer-commit');
            $writer->begin();
            $this->update($writer, $table, 2, 'inner-rollback');
            $this->assertSame('inner-rollback', $this->label($writer, $table, 2));
            $writer->rollback();
            $this->assertSame('seed-2', $this->label($writer, $table, 2), '回滚保存点只应撤销对应内层修改');
            $this->assertSame('outer-commit', $this->label($writer, $table, 1), '外层修改仍在当前事务内');

            $writer->begin();
            $this->update($writer, $table, 3, 'inner-commit');
            $writer->commit();
            $this->assertStored($fixture, $table, ['seed-1', 'seed-2', 'seed-3']);
            $writer->commit();
            $this->assertStored($fixture, $table, ['outer-commit', 'seed-2', 'inner-commit']);

            $writer->begin();
            $this->update($writer, $table, 1, 'outer-rollback');
            $writer->begin();
            $this->update($writer, $table, 2, 'inner-cannot-escape');
            $writer->commit();
            $this->assertStored($fixture, $table, ['outer-commit', 'seed-2', 'inner-commit']);
            $writer->rollback();
            $this->assertStored($fixture, $table, ['outer-commit', 'seed-2', 'inner-commit']);

            // 同时保留原用例的 transaction() 回调中连续提交两个内层事务的场景。
            $writer->tableQuery($table)->transaction(function () use ($fixture, $writer, $table): void {
                $writer->begin();
                $this->update($writer, $table, 2, 'callback-inner-1');
                $writer->commit();
                $writer->begin();
                $this->update($writer, $table, 3, 'callback-inner-2');
                $writer->commit();
                $this->assertStored($fixture, $table, ['outer-commit', 'seed-2', 'inner-commit']);
            });
            $this->assertStored($fixture, $table, ['outer-commit', 'callback-inner-1', 'callback-inner-2']);
        } finally {
            $writer->close();
        }
    }

    public function testDisconnectInSavepointDoesNotReplayTransaction(): void
    {
        [$fixture, $writer, $table] = $this->fixture();
        try {
            // 在事务外标记此物理连接；避免应用标记随事务一起回滚。
            [$pid, $marker, $started] = $this->markOwnedSession($fixture, $writer);
            $writer->begin();
            $this->update($writer, $table, 1, 'uncommitted-outer');
            $writer->begin();
            $this->update($writer, $table, 2, 'uncommitted-inner');
            $this->assertSame('uncommitted-inner', $this->label($writer, $table, 2));
            $this->assertStored($fixture, $table, ['seed-1', 'seed-2', 'seed-3']);
            $this->terminateMarkedSession($fixture->observerPDO(), $pid, $marker, $started);

            // 首次断线后的写入必须报告连接失败，不能被当作新会话中的隐式提交。
            $this->assertDisconnectReportsFailure(function () use ($fixture, $writer, $table): void {
                $writer->connection()->execute(
                    'UPDATE ' . $fixture->quoteIdentifier($table) . " SET label='must-not-replay' WHERE id=3"
                );
            });
            $this->assertStored($fixture, $table, ['seed-1', 'seed-2', 'seed-3']);

            // 应用在捕获异常后先结束失效事务，再使用同一框架连接对象恢复业务。
            $this->rollbackDisconnectedTransaction($writer);
            $this->assertSame('seed-2', $this->label($writer, $table, 2));
            $writer->begin();
            $this->assertTrue($pid !== $this->sessionPid($writer), '后续事务应使用新物理会话');
            $this->update($writer, $table, 3, 'new-transaction');
            $this->assertStored($fixture, $table, ['seed-1', 'seed-2', 'seed-3']);
            $writer->commit();
            $this->assertStored($fixture, $table, ['seed-1', 'seed-2', 'new-transaction']);

            // 原用例在首次内层提交后断线，再试图建立第二个保存点。
            [$pid, $marker, $started] = $this->markOwnedSession($fixture, $writer);
            $writer->begin();
            $writer->begin();
            $this->update($writer, $table, 2, 'uncommitted-inner-commit');
            $writer->commit();
            $this->assertSame('uncommitted-inner-commit', $this->label($writer, $table, 2));
            $this->assertStored($fixture, $table, ['seed-1', 'seed-2', 'new-transaction']);
            $this->terminateMarkedSession($fixture->observerPDO(), $pid, $marker, $started);
            $this->assertDisconnectReportsFailure(function () use ($writer): void {
                $writer->begin();
            });
            $this->assertStored($fixture, $table, ['seed-1', 'seed-2', 'new-transaction']);
            $this->rollbackDisconnectedTransaction($writer);
        } finally {
            $writer->close();
        }
    }

    private function fixture(): array
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('仅验证金仓 MySQL 模式');
        }
        $fixture = $this->context();
        $table = $fixture->uniqueName('tx_recovery');
        $fixture->execute('CREATE TABLE ' . $fixture->quoteIdentifier($table)
            . ' (id INT PRIMARY KEY, label VARCHAR(40) NOT NULL)');
        $fixture->trackObject('TABLE', $table);
        foreach ([1, 2, 3] as $id) {
            $fixture->insert($table, ['id' => $id, 'label' => 'seed-' . $id]);
        }
        $params = $fixture->config()['params'];
        $params[PDO::ATTR_PERSISTENT] = false;
        $writer = $fixture->newContext([
            'params' => $params, 'deploy' => 0, 'break_reconnect' => true,
            // 同样使用框架公开的断线匹配配置，以 SQLSTATE 避免依赖服务器消息语言。
            'break_match_str' => ['SQLSTATE[57P01]', 'SQLSTATE[08006]', 'SQLSTATE[08003]'],
        ]);
        $this->assertStored($fixture, $table, ['seed-1', 'seed-2', 'seed-3']);
        return [$fixture, $writer, $table];
    }

    private function update(Context $writer, string $table, int $id, string $label): void
    {
        $this->assertSame(1, $writer->tableQuery($table)->where('id', $id)->update(['label' => $label]));
    }

    private function label(Context $writer, string $table, int $id)
    {
        return $writer->tableQuery($table)->where('id', $id)->value('label');
    }

    private function assertStored(Context $fixture, string $table, array $labels): void
    {
        $rows = $fixture->observe('SELECT id,label FROM ' . $fixture->quoteIdentifier($table) . ' ORDER BY id');
        $this->assertSame([1, 2, 3], array_map('intval', array_column($rows, 'id')), '独立连接读取的主键集合');
        $this->assertSame($labels, array_column($rows, 'label'), '独立连接读取的已提交记录');
    }

    private function sessionPid(Context $writer): int
    {
        $rows = $writer->connection()->query('SELECT pg_backend_pid() AS pid');
        $pid = (int) ($rows[0]['pid'] ?? 0);
        $this->assertTrue($pid > 0, '框架应报告当前有效的物理会话');
        return $pid;
    }

    private function disconnectOwnedSession(Context $fixture, Context $writer): int
    {
        [$pid, $marker, $started] = $this->markOwnedSession($fixture, $writer);
        $this->terminateMarkedSession($fixture->observerPDO(), $pid, $marker, $started);
        return $pid;
    }

    private function markOwnedSession(Context $fixture, Context $writer): array
    {
        try {
            // 只从本类刚创建的 writer 对象取 PDO，不接受外部 PID 或聚合筛选。
            $owned = $writer->driver()->connect();
            $manager = $fixture->observerPDO();
            $session = 'SELECT pg_backend_pid() AS pid, current_database() AS db_name, current_user AS user_name';
            $own = $owned->query($session)->fetch(PDO::FETCH_ASSOC);
            $control = $manager->query($session)->fetch(PDO::FETCH_ASSOC);
            if (!$own || !$control || (int) $own['pid'] <= 0 || (int) $control['pid'] <= 0
                || (int) $own['pid'] === (int) $control['pid']
                || $own['db_name'] !== $fixture->config()['database'] || $own['db_name'] !== $control['db_name']
                || $own['user_name'] !== $control['user_name']
                || $owned->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'kdb'
                || $manager->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'kdb') {
                throw new EnvironmentException('无法确认断线操作只影响同库本用例业务连接');
            }

            $marker = 'ks_tx_test_' . bin2hex(random_bytes(12));
            $set = $owned->prepare("SELECT set_config('application_name', :marker, false)");
            $set->execute(['marker' => $marker]);
            if ($set->fetchColumn() !== $marker) {
                throw new EnvironmentException('无法标记本用例业务连接');
            }
            $set->closeCursor();
            $started = $owned->query('SELECT CAST(backend_start AS text) FROM pg_stat_activity WHERE pid=pg_backend_pid()')
                ->fetchColumn();
            $pid = (int) $own['pid'];
            if (!is_string($started) || $started === '' || $pid !== $this->sessionPid($writer)) {
                throw new EnvironmentException('无法确认框架正在使用本用例标记的物理连接');
            }
            return [$pid, $marker, $started];
        } catch (\PDOException $error) {
            throw new EnvironmentException('金仓测试连接无法核验独立会话身份', 0, $error);
        }
    }

    private function terminateMarkedSession(PDO $manager, int $pid, string $marker, string $started): void
    {
        // 读核验和实际断开使用同一精确谓词。PID 即使被重用，标签与后端启动时间也必须相符；
        // 不允许断开控制连接，不按应用标签或用户批量操作。
        $target = ' FROM pg_stat_activity WHERE pid=:pid AND pid<>pg_backend_pid()'
            . ' AND application_name=:marker AND CAST(backend_start AS text)=:started'
            . ' AND datname=current_database() AND usename=current_user';
        try {
            $check = $manager->prepare('SELECT pid' . $target);
            $bind = ['pid' => $pid, 'marker' => $marker, 'started' => $started];
            $check->execute($bind);
            $matches = $check->fetchAll(PDO::FETCH_COLUMN);
            $check->closeCursor();
            if (count($matches) !== 1 || (int) $matches[0] !== $pid) {
                throw new EnvironmentException('未能唯一核验本用例的待断开连接，已停止');
            }

            $terminate = $manager->prepare('SELECT CASE WHEN pg_terminate_backend(pid) THEN 1 ELSE 0 END' . $target);
            $terminate->execute($bind);
            $sent = $terminate->fetchColumn();
            $terminate->closeCursor();
            if ((int) $sent !== 1) {
                throw new EnvironmentException('未能对本用例连接发送断开信号');
            }
            // 函数返回成功仅表示信号送达；等自己的连接确实退出后再执行重连断言。
            $deadline = microtime(true) + 3;
            do {
                $check->execute($bind);
                $stillExists = $check->fetchColumn() !== false;
                $check->closeCursor();
                if (!$stillExists) {
                    $this->log('OWNED_SESSION_DISCONNECTED', ['pid' => $pid, 'marker' => $marker]);
                    return;
                }
                usleep(20000);
            } while (microtime(true) < $deadline);
            throw new EnvironmentException('发送断开信号后未确认测试会话退出');
        } catch (\PDOException $error) {
            throw new EnvironmentException('金仓测试账号无法断开本用例独立会话', 0, $error);
        }
    }

    private function isDisconnect(\Throwable $error): bool
    {
        return preg_match('/SQLSTATE\[(?:08[A-Z0-9]{3}|57P01)\]|server closed the connection unexpectedly|no connection to the server/i',
            $error->getMessage()) === 1;
    }

    private function assertDisconnectReportsFailure(callable $operation): void
    {
        $error = null;
        try {
            $operation();
        } catch (\PDOException | \think\db\exception\PDOException $caught) {
            $error = $caught;
        }
        $this->assertTrue($error !== null && $this->isDisconnect($error), '事务内断线应向应用报告断线错误');
        $this->log('TRANSACTION_DISCONNECT', $error->getMessage());
    }

    private function rollbackDisconnectedTransaction(Context $writer): void
    {
        try {
            $writer->rollback();
        } catch (\PDOException | \think\db\exception\PDOException $error) {
            if (!$this->isDisconnect($error)) {
                throw $error;
            }
            $this->log('TRANSACTION_ROLLBACK_DISCONNECT', $error->getMessage());
        }
    }
}
