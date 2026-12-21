<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use KingbaseTestSuite\Support\TransactionWriteScenario;

class OracleSavepointRollbackTest extends ThinkORM4TestCase
{
    use TransactionWriteScenario;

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
