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

    public function testFullFieldTypesAndColumnComment()
    {
        $this->requireKingbaseMysqlMetadata();
        $table = $this->fixture(
            '`id` INT PRIMARY KEY, `title` VARCHAR(37) COMMENT \'customer title\', `amount` DECIMAL(19,5)',
            'fulltypes'
        );
        $fields = $this->context()->connection()->getFields($table);
        $this->context()->releaseStatement();
        $this->log('full_field_metadata', $fields);

        $this->assertSame(array('id', 'title', 'amount'), array_keys($fields));
        // 兼容目录可能使用等价类型名称，但必须保留字段长度、精度和小数位数。
        $this->assertSame(1, preg_match('/\A(?:varchar|character\s+varying)\s*\(\s*37\s*\)\z/i', $fields['title']['type']),
            'VARCHAR(37) 的字段元数据应保留长度 37');
        $this->assertSame(1, preg_match('/\A(?:decimal|numeric)\s*\(\s*19\s*,\s*5\s*\)\z/i', $fields['amount']['type']),
            'DECIMAL(19,5) 的字段元数据应保留精度 19、小数位数 5');
        $this->assertSame('customer title', $fields['title']['comment'], '字段注释应与建表时指定的内容一致');
    }

    public function testQuotedAndExpressionDefaults()
    {
        $this->requireKingbaseMysqlMetadata();
        $context = $this->context();
        $text = "O'Brien\\Team";
        $textLiteral = $context->observerPDO()->quote($text);
        $this->assertTrue(is_string($textLiteral), '测试连接应能引用含单引号和反斜杠的文本');
        $table = $this->fixture(
            '`id` INT PRIMARY KEY, `textv` VARCHAR(40) DEFAULT ' . $textLiteral
            . ', `createdv` TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP',
            'exprdefaults'
        );
        $fields = $context->connection()->getFields($table);
        $context->releaseStatement();
        $this->log('quoted_and_expression_defaults', $fields);
        $this->assertSame(array('id', 'textv', 'createdv'), array_keys($fields));
        $this->assertSame($text, $fields['textv']['default'], '元数据应返回原文本，而非其 SQL 字面量写法');

        $catalog = $context->observe(
            "SELECT column_default FROM information_schema.columns WHERE table_schema = current_schema() "
            . "AND table_name = :target AND column_name = 'createdv'",
            array('target' => $table)
        );
        $this->assertCount(1, $catalog);
        $expression = $catalog[0]['column_default'];
        $this->assertTrue(is_string($expression) && preg_match('/\b(?:current_timestamp|now)\b/i', $expression) === 1,
            '系统目录应保留生成当前时间的默认表达式');
        $this->assertSame($expression, $fields['createdv']['default'], '框架应原样返回默认表达式，不将其求值');

        $before = $context->observe('SELECT CURRENT_TIMESTAMP AS observed_at');
        $this->assertTrue($context->insert($table, array('id' => 1)) !== false, '省略有默认值的字段时应能新增记录');
        $stored = $context->observe(
            'SELECT `textv`, CASE WHEN `createdv` BETWEEN CAST(:before_write AS TIMESTAMP) AND CURRENT_TIMESTAMP '
            . 'THEN 1 ELSE 0 END AS in_write_window FROM ' . $context->quoteIdentifier($table) . ' WHERE `id` = 1',
            array('before_write' => $before[0]['observed_at'])
        );
        $this->assertCount(1, $stored);
        $this->assertSame($text, $stored[0]['textv'], '遗漏文本字段时，实际存值应保留单引号和反斜杠');
        $this->assertSame(1, (int) $stored[0]['in_write_window'], '遗漏时间字段时，数据库应在写入时生成当前时间');
    }

    private function requireKingbaseMysqlMetadata()
    {
        if ($this->backend() !== 'kingbase' || $this->mode() !== 'mysql') {
            $this->notApplicable('只验证 KingbaseES MySQL 模式的字段结构与默认值');
        }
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
