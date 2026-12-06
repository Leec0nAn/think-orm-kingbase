<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class TransactionControlTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    protected function fixture()
    {
        $context = $this->context();
        $table = $context->uniqueName('transaction');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' (' . $context->quoteIdentifier('id') . ' INT PRIMARY KEY, ' . $context->quoteIdentifier('label') . ' VARCHAR(40))');
        $context->trackObject('TABLE', $table);
        $context->tableQuery($table)->insert(array('id' => 99, 'label' => 'existing'));
        return $table;
    }

    public function testCommitTransaction()
    {
        $context = $this->context();
        $table = $this->fixture();
        $context->connection()->startTrans();
        $context->tableQuery($table)->insert(array('id' => 1, 'label' => 'committed'));
        $context->connection()->commit();
        $rows = $context->observe('SELECT ' . $context->quoteIdentifier('id') . ',' . $context->quoteIdentifier('label') . ' FROM ' . $context->quoteIdentifier($table) . ' WHERE ' . $context->quoteIdentifier('id') . '=1');
        $this->assertCount(1, $rows);
        $values = array_values($rows[0]);
        $this->assertEquals(1, $values[0]);
        $this->assertSame('committed', $values[1]);
    }

    public function testRollbackTransaction()
    {
        $context = $this->context();
        $table = $this->fixture();
        $context->connection()->startTrans();
        $context->tableQuery($table)->insert(array('id' => 2, 'label' => 'rolled_back'));
        $context->connection()->rollback();
        $rows = $context->observe('SELECT ' . $context->quoteIdentifier('id') . ',' . $context->quoteIdentifier('label') . ' FROM ' . $context->quoteIdentifier($table) . ' ORDER BY ' . $context->quoteIdentifier('id'));
        $this->assertCount(1, $rows);
        $values = array_values($rows[0]);
        $this->assertEquals(99, $values[0]);
        $this->assertSame('existing', $values[1]);
    }

    public function testMysqlFailedWriteRollback(): void
    {
        if ($this->mode() !== 'mysql') {
            $this->notApplicable('只验证 MySQL 模式下写入失败后的事务回滚');
        }

        $context = $this->context();
        $table = $this->fixture();
        $connection = $context->connection();
        $connection->startTrans();

        try {
            $this->assertSame(1, $context->tableQuery($table)->insert(['id' => 2, 'label' => 'pending']));
            $pending = $context->tableQuery($table)->where('id', 2)->value('label');
            $this->assertSame('pending', $pending, '回滚前，事务连接应能读取本次新增。');

            $exception = $this->assertThrows(\think\db\exception\PDOException::class, function () use ($context, $table): void {
                $context->tableQuery($table)->insert(['id' => 99, 'label' => 'duplicate']);
            });
            $this->assertSame(1, preg_match('/\b(?:23505|1062)\b|duplicate\s+(?:key|entry)|重复键/ui', $exception->getMessage()),
                '第二次新增应因主键重复而失败：' . $exception->getMessage());
        } finally {
            $connection->rollback();
        }

        $rows = $context->observe('SELECT id,label FROM ' . $context->quoteIdentifier($table) . ' ORDER BY id');
        $this->assertCount(1, $rows);
        $values = array_values($rows[0]);
        $this->assertEquals(99, $values[0]);
        $this->assertSame('existing', $values[1]);
    }

    public function testTransactionCallbackCommit(): void
    {
        $context = $this->context();
        $table = $this->fixture();
        $result = $context->tableQuery($table)->transaction(function ($connection) use ($table) {
            $connection->table($table)->insert(['id' => 1, 'label' => 'callback_committed']);
            return 'callback_result';
        });

        $this->assertSame('callback_result', $result);
        $quote = fn (string $name) => $context->quoteIdentifier($name);
        $rows = $context->observe('SELECT ' . $quote('label') . ' FROM ' . $quote($table)
            . ' WHERE ' . $quote('id') . '=1');
        $this->assertCount(1, $rows);
        $this->assertSame(['callback_committed'], array_values($rows[0]));
    }

    public function testTransactionCallbackRollback(): void
    {
        $context = $this->context();
        $table = $this->fixture();
        $failure = new \RuntimeException('callback_failure');
        $caught = null;
        try {
            $context->tableQuery($table)->transaction(function ($connection) use ($table, $failure) {
                $connection->table($table)->insert(['id' => 2, 'label' => 'callback_rolled_back']);
                throw $failure;
            });
        } catch (\RuntimeException $exception) {
            $caught = $exception;
        }

        $quote = fn (string $name) => $context->quoteIdentifier($name);
        $rows = $context->observe('SELECT ' . $quote('label') . ' FROM ' . $quote($table));
        $this->assertCount(1, $rows);
        $this->assertSame(['existing'], array_values($rows[0]));
        $this->assertSame($failure, $caught, '事务回滚后应将原异常交还给业务代码');
    }

    public function testOracleSavepointRollbackAndOuterCommit(): void
    {
        if ($this->mode() !== 'oracle') {
            $this->notApplicable('只验证 Oracle 模式的嵌套事务保存点。');
        }

        $context = $this->context();
        $table = $this->fixture();
        $context->tableQuery($table)->insert(['id' => 100, 'label' => 'inner_original']);
        $connection = $context->connection();
        $readLabel = static fn (int $id) => $context->tableQuery($table)->where('id', $id)->value('label');
        $quote = static fn (string $name) => $context->quoteIdentifier($name);
        $sql = 'SELECT ' . $quote('label') . ' FROM ' . $quote($table) . ' ORDER BY ' . $quote('id');
        $observeLabels = static fn () => array_map(static fn (array $row) => reset($row), $context->observe($sql));

        $committed = false;
        try {
            $connection->startTrans();
            $this->assertSame(1, $context->tableQuery($table)->where('id', 99)->update(['label' => 'outer_updated']));
            $connection->startTrans();
            $this->assertSame(1, $context->tableQuery($table)->where('id', 100)->update(['label' => 'inner_updated']));
            $this->assertSame('inner_updated', $readLabel(100));

            $connection->rollback();
            $this->assertSame('inner_original', $readLabel(100), '回滚到保存点应撤销内层修改。');
            $this->assertSame('outer_updated', $readLabel(99), '回滚到保存点不应撤销外层修改。');
            $this->assertSame(['existing', 'inner_original'], $observeLabels(), '提交前独立连接不应读取到修改。');

            $connection->commit();
            $committed = true;
            $this->assertSame(['outer_updated', 'inner_original'], $observeLabels(), '提交后只应保留外层修改。');
        } finally {
            if (!$committed) {
                // 断言失败时释放写连接，确保未结束的事务不影响清理测试表。
                $context->close();
            }
        }
    }
}
