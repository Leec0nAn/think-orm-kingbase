<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use KingbaseTestSuite\Support\TransactionWriteScenario;

class MySqlFailedWriteRollbackTest extends ThinkORM4TestCase
{
    use TransactionWriteScenario;

    public function testMySqlFailedWriteRollback(): void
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

        $this->assertObservedTransactionRow('SELECT id,label FROM ' . $context->quoteIdentifier($table) . ' ORDER BY id', 99, 'existing');
    }
}
