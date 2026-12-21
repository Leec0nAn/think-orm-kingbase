<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\thinkorm4\fixtures\MetadataFixtures;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class OracleMetadataTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use MetadataFixtures;

    protected function fixture($suffix)
    {
        [$table] = $this->createMetadataTable($suffix, '"id" NUMBER(10) PRIMARY KEY, "name" VARCHAR2(40) NULL');
        return $table;
    }

    public function testNullableFlags()
    {
        $fields = $this->context()->connection()->getFields($this->fixture('nullable'));
        $this->log('oracle_nullable_metadata', $fields);
        $this->assertTrue((bool) $fields['id']['notnull']);
        $this->assertFalse((bool) $fields['name']['notnull']);
    }

    /** 一次读取带引号的小写列，同时核对列结构和各项字段属性。 */
    public function testPrimaryKeyFlags()
    {
        $fields = $this->context()->connection()->getFields($this->fixture('column_metadata'));
        $this->log('oracle_column_metadata', $fields);
        $this->assertSame(array('id', 'name'), array_keys($fields));
        $this->assertTrue((bool) $fields['id']['notnull']);
        $this->assertFalse((bool) $fields['name']['notnull']);
        $this->assertTrue((bool) $fields['id']['primary']);
        $this->assertFalse((bool) $fields['name']['primary']);
        $this->assertTrue((bool) preg_match('/(?:\bvarchar2?\b|\bcharacter\s+varying\b)/i', $fields['name']['type']), 'The name field must retain a variable-length character type');
        $this->assertSame(null, $fields['name']['default']);
    }

    public function testExplicitDefaultMetadata()
    {
        if ($this->mode() !== 'oracle' || $this->backend() !== 'kingbase') {
            $this->notApplicable('只验证 KingbaseES Oracle 模式显式默认值的元数据');
        }

        $context = $this->context();
        [$table, $quoted] = $this->createMetadataTable('explicit_defaults',
            '"id" NUMBER(10) PRIMARY KEY, "numv" NUMBER(10) DEFAULT 17, "textv" VARCHAR2(40) DEFAULT \'ready\'');
        $fields = array_change_key_case($context->connection()->getFields($table), CASE_LOWER);
        $catalog = $context->observe(
            'SELECT column_name, column_default FROM information_schema.columns'
            . ' WHERE lower(table_name) = lower(:fixture_table)',
            array('fixture_table' => $table)
        );
        $this->assertCount(3, $catalog);
        $defaults = array();
        foreach ($catalog as $column) {
            $column = array_change_key_case($column, CASE_LOWER);
            $defaults[strtolower($column['column_name'])] = $column['column_default'];
        }
        $this->assertTrue($defaults['numv'] !== null);
        $this->assertTrue($defaults['textv'] !== null);
        $this->assertSame(null, $fields['id']['default']);
        $this->assertSame($defaults['numv'], $fields['numv']['default']);
        $this->assertSame($defaults['textv'], $fields['textv']['default']);

        $context->execute('INSERT INTO ' . $quoted . ' ("id") VALUES (1)');
        $stored = $context->observe('SELECT "numv","textv" FROM ' . $quoted);
        $this->assertCount(1, $stored);
        $row = array_change_key_case($stored[0], CASE_LOWER);
        $this->assertSame(17, (int) $row['numv']);
        $this->assertSame('ready', $row['textv']);
        $this->log('explicit_oracle_defaults', array('catalog_defaults' => $defaults, 'stored' => $row));
    }
}
