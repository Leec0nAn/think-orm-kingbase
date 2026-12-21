<?php
namespace KingbaseTestSuite\Support;

/** 查询结果场景共用的夹具流程；SQL、PHP 类型和结果断言由用例决定。 */
trait ResultTypeScenarios
{
    protected function createTable($suffix, $columns)
    {
        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $context->executeTrackedDdl('TABLE', $table, 'CREATE TABLE ' . $context->quoteIdentifier($table) . ' (' . $columns . ')');
        return $table;
    }

    /** 返回表名、当前连接的限定名及原 execute() 返回值。 */
    protected function seedResultFixture($suffix, $columns, $insertClause)
    {
        $context = $this->context();
        $table = $this->createTable($suffix, $columns);
        $quoted = $context->quoteIdentifier($table);
        return array($table, $quoted, $context->execute('INSERT INTO ' . $quoted . $insertClause));
    }

    protected function queryResultFixture($suffix, $columns, $insertClause, $projection, $tail = '')
    {
        list(, $quoted) = $this->seedResultFixture($suffix, $columns, $insertClause);
        return $this->context()->query('SELECT ' . $projection . ' FROM ' . $quoted . $tail);
    }

    protected function singleResultRow($rows)
    {
        $this->assertCount(1, $rows);
        return $rows[0];
    }
}
