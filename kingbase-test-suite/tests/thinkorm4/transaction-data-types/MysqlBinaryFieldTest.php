<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class MysqlBinaryFieldTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    protected function fixture()
    {
        $context = $this->context();
        $table = $context->uniqueName('binary');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' (`id` INT PRIMARY KEY, `content` BLOB NULL)');
        $context->trackObject('TABLE', $table);
        return $table;
    }

    protected function bytes($value)
    {
        return is_resource($value) ? stream_get_contents($value) : $value;
    }

    public function testBinaryValueWrite()
    {
        $context = $this->context();
        $table = $this->fixture();
        $samples = array(1 => "A\x00B", 2 => null, 3 => '');
        foreach ($samples as $id => $value) $context->tableQuery($table)->insert(array('id' => $id, 'content' => $value));
        $rows = $context->observe('SELECT `id`,OCTET_LENGTH(`content`) AS `lengthv`,HEX(`content`) AS `hexv` FROM ' . $context->quoteIdentifier($table) . ' ORDER BY `id`');
        $this->assertCount(3, $rows);
        $this->assertEquals(3, $rows[0]['lengthv']);
        $this->assertSame('410042', $rows[0]['hexv']);
        $this->assertSame(null, $rows[1]['lengthv']);
        $this->assertSame(null, $rows[1]['hexv']);
        $this->assertEquals(0, $rows[2]['lengthv']);
        $this->assertSame('', $rows[2]['hexv']);
        $this->log('independent_binary_storage', $rows);
    }

    public function testBlobQueryReturnsBytes()
    {
        $context = $this->context();
        $table = $this->fixture();
        $expected = "A\x00B";
        $context->tableQuery($table)->insert(array('id' => 1, 'content' => $expected));
        $sql = 'SELECT `id`,`content` FROM ' . $context->quoteIdentifier($table) . ' WHERE `id`=1';
        $rows = $context->query($sql);
        $found = $context->tableQuery($table)->where(array('id' => 1))->find();
        $query = $context->tableQuery($table);
        $selected = $query->where('id', 1)->select();
        if (is_object($selected) && method_exists($selected, 'toArray')) $selected = $selected->toArray();
        foreach (array('query' => $rows[0]['content'], 'find' => $found['content'], 'select' => $selected[0]['content']) as $api => $value) {
            $this->assertSame('string', gettype($value), $api . ' must return bytes, not a stream');
            $this->assertSame($expected, $value);
            $this->assertSame(3, strlen($value));
            $this->assertSame('410042', bin2hex($value));
        }
        $statement = $context->rawPDO()->query($sql);
        $raw = $statement->fetch(\PDO::FETCH_ASSOC);
        $independent = $context->observe($sql);
        $this->assertSame(gettype($independent[0]['content']), gettype($raw['content']), 'Raw writer PDO must retain its own return form');
        $this->assertSame($expected, $this->bytes($raw['content']));
        $this->assertSame($expected, $this->bytes($independent[0]['content']));
        $statement->closeCursor();
        $this->log('blob_read', array('high_level_type' => gettype($rows[0]['content']), 'raw_type' => gettype($raw['content']), 'hex' => bin2hex($rows[0]['content'])));
    }
}
