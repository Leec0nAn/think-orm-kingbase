<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class MysqlMetadataTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    protected function fixture($columns, $suffix)
    {
        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' (' . $columns . ')');
        $context->trackObject('TABLE', $table);
        return $table;
    }

    public function testFieldNamesAndTypes()
    {
        $table = $this->fixture('`id` INT PRIMARY KEY, `name` VARCHAR(30), `DisplayName` VARCHAR(40)', 'fieldnames');
        $fields = $this->context()->connection()->getFields($table);
        $this->log('field_metadata', $fields);
        $this->assertSame(array('id', 'name', 'DisplayName'), array_keys($fields));
        $this->assertSame('DisplayName', $fields['DisplayName']['name']);
        $this->assertTrue((bool) preg_match('/(?:int|integer)/i', $fields['id']['type']));
        // VARCHAR与CHARACTER VARYING是该字段的等价类型名称。
        $this->assertTrue((bool) preg_match('/(?:\bvarchar\b|\bcharacter\s+varying\b)/i', $fields['name']['type']), 'The name field must retain a variable-length character type');
    }

    public function testNullableFlags()
    {
        $table = $this->fixture('`id` INT NOT NULL, `name` VARCHAR(30) NULL', 'nullable');
        $fields = $this->context()->connection()->getFields($table);
        $this->log('field_metadata', $fields);
        $this->assertSame(true, $fields['id']['notnull']);
        $this->assertSame(false, $fields['name']['notnull']);
    }

    public function testDefaultValues()
    {
        $table = $this->fixture('`id` INT PRIMARY KEY, `nonev` VARCHAR(30) NULL, `zerov` INT DEFAULT 0, `textv` VARCHAR(30) DEFAULT \'ready\'', 'defaults');
        $fields = $this->context()->connection()->getFields($table);
        $this->log('field_metadata', $fields);
        $this->context()->tableQuery($table)->insert(array('id' => 1));
        $row = $this->context()->observe('SELECT `nonev`,`zerov`,`textv` FROM ' . $this->context()->quoteIdentifier($table) . ' WHERE `id`=1');
        $this->log('default_value_storage', $row);
        $this->assertSame(null, $row[0]['nonev']);
        $this->assertEquals(0, $row[0]['zerov']);
        $this->assertSame('ready', $row[0]['textv']);
        // 默认值能落库不等于公开元数据值正确，目录表达式不能冒充普通PHP字面量。
        $this->assertSame(null, $fields['nonev']['default']);
        $this->assertEquals('0', $fields['zerov']['default']);
        $this->assertSame('ready', $fields['textv']['default']);
    }

    public function testPrimaryAndAutoIncrementFlags()
    {
        $auto = $this->fixture('`id` INT AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(30)', 'auto');
        $plain = $this->fixture('`id` INT PRIMARY KEY, `name` VARCHAR(30)', 'plain');
        $automatic = $this->context()->connection()->getFields($auto);
        $ordinary = $this->context()->connection()->getFields($plain);
        $this->log('automatic_field_metadata', $automatic);
        $this->log('ordinary_field_metadata', $ordinary);
        $this->assertSame(true, $automatic['id']['primary']);
        $this->assertSame(true, $automatic['id']['autoinc']);
        $this->assertSame(true, $ordinary['id']['primary']);
        $this->assertSame(false, $ordinary['id']['autoinc']);
        $this->assertSame(false, $ordinary['name']['primary']);
        $this->assertSame(false, $ordinary['name']['autoinc']);
    }
}
