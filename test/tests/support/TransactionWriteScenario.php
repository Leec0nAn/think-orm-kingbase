<?php
namespace KingbaseTestSuite\Support;

/** 普通写入事务的场景模板：事务结束后，再用独立连接核对实际存值。 */
trait TransactionWriteScenario
{
    protected function fixture()
    {
        $context = $this->context();
        $table = $context->uniqueName('transaction');
        $context->executeTrackedDdl('TABLE', $table, 'CREATE TABLE ' . $context->quoteIdentifier($table)
            . ' (' . $context->quoteIdentifier('id') . ' INT PRIMARY KEY, ' . $context->quoteIdentifier('label') . ' VARCHAR(40))');
        $context->insert($table, array('id' => 99, 'label' => 'existing'));
        return $table;
    }

    final protected function verifyTransactionWrite($commit)
    {
        $context = $this->context();
        $table = $this->fixture();
        $context->begin();
        $context->insert($table, $commit ? array('id' => 1, 'label' => 'committed')
            : array('id' => 2, 'label' => 'rolled_back'));
        if ($commit) {
            $context->commit();
        } else {
            $context->rollback();
        }

        $id = $context->quoteIdentifier('id');
        $sql = 'SELECT ' . $id . ',' . $context->quoteIdentifier('label')
            . ' FROM ' . $context->quoteIdentifier($table);
        if ($commit) {
            $this->assertObservedTransactionRow($sql . ' WHERE ' . $id . '=1', 1, 'committed');
        } else {
            $this->assertObservedTransactionRow($sql . ' ORDER BY ' . $id, 99, 'existing');
        }
    }

    protected function assertObservedTransactionRow($sql, $expectedId, $expectedLabel)
    {
        $rows = $this->context()->observe($sql);
        $this->assertCount(1, $rows);
        $values = array_values($rows[0]);
        $this->assertEquals($expectedId, $values[0]);
        $this->assertSame($expectedLabel, $values[1]);
    }
}
