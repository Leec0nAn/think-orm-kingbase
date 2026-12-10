<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

/**
 * ThinkORM 4原框架功能回归：本类固定框架，模式与数据库目标由运行参数指定。
 */
class MySqlTableListTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    protected function fixture($columns, $suffix)
    {
        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' (' . $columns . ')');
        $context->trackObject('TABLE', $table);
        return $table;
    }

    public function testReadTableNames()
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('只验证 KingbaseES MySQL 模式的表名列表');
        }

        $table = $this->fixture('`id` INT PRIMARY KEY', 'tablelist');
        $missing = $this->context()->uniqueName('not_created');
        $tables = $this->context()->connection()->getTables();
        $this->assertTrue(in_array($table, $tables, true), '表名列表应包含刚刚建好的表');
        $this->assertFalse(in_array($missing, $tables, true), '表名列表不应包含未创建的名称');
        $this->log('mysql_table_listing', array('created' => $table, 'matched' => array_values(array_intersect($tables, array($table, $missing)))));
    }

    private function requireKingbaseMysqlMetadata()
    {
        if ($this->backend() !== 'kingbase' || $this->mode() !== 'mysql') {
            $this->notApplicable('只验证 KingbaseES MySQL 模式的字段结构与默认值');
        }
    }
}
