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
}
