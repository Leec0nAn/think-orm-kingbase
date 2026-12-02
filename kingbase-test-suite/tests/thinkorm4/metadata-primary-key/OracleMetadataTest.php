<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class OracleMetadataTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    protected function fixture($suffix)
    {
        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' ("id" NUMBER(10) PRIMARY KEY, "name" VARCHAR2(40) NULL)');
        $context->trackObject('TABLE', $table);
        return $table;
    }

    public function testNullableFlags()
    {
        $fields = $this->context()->connection()->getFields($this->fixture('nullable'));
        $this->log('oracle_nullable_metadata', $fields);
        $this->assertTrue((bool) $fields['id']['notnull']);
        $this->assertFalse((bool) $fields['name']['notnull']);
    }

    public function testPrimaryKeyFlags()
    {
        $fields = $this->context()->connection()->getFields($this->fixture('primary'));
        $this->log('oracle_primary_metadata', $fields);
        $this->assertSame(array('id', 'name'), array_keys($fields));
        $this->assertTrue((bool) $fields['id']['primary']);
        $this->assertFalse((bool) $fields['name']['primary']);
        $this->assertTrue((bool) preg_match('/(?:\bvarchar2?\b|\bcharacter\s+varying\b)/i', $fields['name']['type']), 'The name field must retain a variable-length character type');
        $this->assertSame(null, $fields['name']['default']);
    }

}
