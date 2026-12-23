<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

/**
 * ThinkORM 4原框架功能回归：本类固定框架，模式与数据库目标由运行参数指定。
 */
class TransactionControlTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\Support\TransactionWriteScenario;

    public function testCommitTransaction()
    {
        $this->verifyTransactionWrite(true);
    }

    public function testRollbackTransaction()
    {
        $this->verifyTransactionWrite(false);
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
}
