<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

/**
 * ThinkORM 4原框架功能回归：本类固定框架，模式与数据库目标由运行参数指定。
 */
class SqlServerPaginationTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    protected function fixture()
    {
        $context = $this->context();
        $table = $context->uniqueName('page');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' (id INT PRIMARY KEY, label VARCHAR(30))');
        $context->trackObject('TABLE', $table);
        for ($id = 1; $id <= 5; $id++) $context->tableQuery($table)->insert(array('id' => $id, 'label' => 'row-' . $id));
        return $table;
    }

    protected function pageRows($table, $ordered)
    {
        $context = $this->context();
        $query = $context->tableQuery($table);
        if ($ordered) $query->order('id', 'asc');
        $rows = $query->page(2, 2)->select();
        if (is_object($rows) && method_exists($rows, 'toArray')) $rows = $rows->toArray();
        $this->log('pagination_sql', array('ordered' => $ordered, 'sql' => $context->getLastSql(), 'rows' => $rows));
        return $rows;
    }

    public function testPaginationWithOrder()
    {
        $table = $this->fixture();
        $rows = $this->pageRows($table, true);
        $this->assertCount(2, $rows);
        $this->assertEquals(3, $rows[0]['id']);
        $this->assertEquals(4, $rows[1]['id']);
    }

    public function testPaginationWithoutOrder()
    {
        $table = $this->fixture();
        $rows = $this->pageRows($table, false);
        $this->assertCount(2, $rows);
        $this->assertFalse((string) $rows[0]['id'] === (string) $rows[1]['id'], 'A page must not repeat the same record');
        foreach ($rows as $row) $this->assertTrue((int) $row['id'] >= 1 && (int) $row['id'] <= 5);
    }
}
