<?php
namespace KingbaseTestSuite\Support\thinkorm4\fixtures;

/** 元数据用例共用的测试表和同名表预期，不改变原方言的 DDL 或读取方式。 */
trait MetadataFixtures
{
    use \KingbaseTestSuite\Support\ScopedMetadataFixtures;

    protected function createMetadataTable($suffix, $columns)
    {
        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $quoted = $context->quoteIdentifier($table);
        $context->executeTrackedDdl('TABLE', $table, 'CREATE TABLE ' . $quoted . ' (' . $columns . ')');
        return array($table, $quoted);
    }

    protected function readCurrentMetadataSchema()
    {
        $statement = $this->context()->rawPDO()->query('SELECT current_schema()');
        try {
            return $statement->fetchColumn();
        } finally {
            $statement->closeCursor();
        }
    }

    protected function sameNameTablePrimaryFlags($currentTable, $otherTable)
    {
        return array(
            $currentTable => array('id' => true, 'local_only' => false, 'ref_id' => false),
            $otherTable => array('id' => false, 'other_only' => false, 'ref_id' => true),
        );
    }
}
