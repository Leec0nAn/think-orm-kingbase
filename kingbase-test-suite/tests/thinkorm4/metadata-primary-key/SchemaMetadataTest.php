<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/** 验证 MySQL 和 Oracle 模式的元数据与实际命中的 Schema 一致，包括搜索路径切换。 */
class SchemaMetadataTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\Support\thinkorm4\fixtures\MetadataFixtures;
    use \KingbaseTestSuite\Support\PrimaryKeySchemaContract;

    public function testQualifiedSchemaSameNameTables()
    {
        $this->verifyQualifiedPrimaryKeySchema();
    }

    public function testDefaultSchemaSameNameTable()
    {
        $this->verifyDefaultPrimaryKeySchema();
    }

    protected function readDeliverySchemaFields($table)
    {
        return $this->context()->connection()->getFields($table);
    }
}
