<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class MySqlBlobTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    protected function fixture($type = 'BLOB')
    {
        $context = $this->context();
        $table = $context->uniqueName($type === 'BLOB' ? 'binary' : strtolower($type));
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table)
            . ' (`id` INT PRIMARY KEY, `content` ' . $type . ' NULL)');
        $context->trackObject('TABLE', $table);
        return $table;
    }

    protected function bytes($value)
    {
        return is_resource($value) ? stream_get_contents($value) : $value;
    }

    public function testTinyBlobBoundRoundTrip()
    {
        $this->assertBlobBoundRoundTrip('TINYBLOB');
    }

    public function testMediumBlobBoundRoundTrip()
    {
        $this->assertBlobBoundRoundTrip('MEDIUMBLOB');
    }

    public function testLongBlobBoundRoundTrip()
    {
        $this->assertBlobBoundRoundTrip('LONGBLOB');
    }

    private function assertBlobBoundRoundTrip($type)
    {
        if ($this->backend() !== 'kingbase' || $this->mode() !== 'mysql') {
            $this->notApplicable('本用例只验证 KingbaseES MySQL 模式的 BLOB 类型。');
        }

        $context = $this->context();
        $table = $this->fixture($type);
        $name = $context->quoteIdentifier($table);
        $payload = "A\x00B\x00";
        $expected = array($payload, null, '');
        foreach ($expected as $index => $bytes) {
            $result = $context->tableQuery($table)->insert(array('id' => $index + 1, 'content' => $bytes));
            $this->assertTrue($result !== false, $type . ' 字段的绑定写入不应失败');
        }

        // 先以独立连接核对存值，避免把库中截断的数据误判成查询转换问题。
        $stored = $context->observe('SELECT `id`, OCTET_LENGTH(`content`) AS len, HEX(`content`) AS hexv'
            . ' FROM ' . $name . ' ORDER BY `id`');
        $actual = array();
        foreach ($stored as $row) {
            $actual[] = array((int) $row['id'], $row['len'] === null ? null : (int) $row['len'], $row['hexv']);
        }
        $this->assertSame(array(array(1, 4, '41004200'), array(2, null, null), array(3, 0, '')), $actual,
            $type . ' 应完整存放零字节，并区分 NULL 和空字节串');

        $queryRows = $context->query('SELECT `content` FROM ' . $name . ' ORDER BY `id`');
        $this->assertTrue(is_array($queryRows), $type . ' 的 query() 应取得结果集');
        $this->assertSame($expected, array_column($queryRows, 'content'), $type . ' 的 query() 应返回原字节字符串或 NULL');

        $found = $context->tableQuery($table)->where(array('id' => 1))->find();
        $this->assertTrue(is_array($found), $type . ' 的 find() 应找到目标行');
        $this->assertSame($payload, $found['content'], $type . ' 的 find() 应返回含零字节的完整字符串');

        $selected = $context->tableQuery($table)->order('id')->select();
        if (is_object($selected) && method_exists($selected, 'toArray')) {
            $selected = $selected->toArray();
        }
        $this->assertTrue(is_array($selected), $type . ' 的 select() 应取得结果集');
        $this->assertSame($expected, array_column($selected, 'content'), $type . ' 的 select() 应返回原字节字符串或 NULL');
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

    public function testBlobSqlPreviewPreservesBytes(): void
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('验证金仓 MySQL 模式的 BLOB SQL 预览。');
        }

        $context = $this->context();
        $table = $this->fixture();
        $quoted = $context->quoteIdentifier($table);
        $payload = "A'\\\x00\xff?";
        $changed = "\x00B\\'\x80";
        $samples = [123 => $payload, 124 => null, 125 => ''];
        $preview = [];
        foreach ($samples as $id => $value) {
            $preview[] = $context->tableQuery($table)->fetchSql(true)->insert(['id' => $id, 'content' => $value]);
        }
        $update = $context->tableQuery($table)->where('id', 123)->fetchSql(true)->update(['content' => $changed]);
        $this->assertSame([], $context->observe('SELECT `id` FROM ' . $quoted), '预览不应执行写入');
        foreach ($preview as $sql) {
            $this->assertSame(1, $context->execute($sql));
        }

        $sql = 'SELECT `id`, HEX(`content`) AS `hexv` FROM ' . $quoted . ' ORDER BY `id`';
        $this->assertSame([strtoupper(bin2hex($payload)), null, ''], array_column($context->observe($sql), 'hexv'));
        $this->assertSame(1, $context->execute($update));

        $this->assertSame(1, $context->tableQuery($table)->insert(['id' => 126, 'content' => $payload]));
        $display = $context->getLastSql();
        $this->assertTrue(str_contains(strtolower($display), bin2hex($payload)));
        $this->assertFalse(str_contains($display, "\x00"), '日志不应包含裸二进制字节');
        $this->assertSame([strtoupper(bin2hex($changed)), null, '', strtoupper(bin2hex($payload))],
            array_column($context->observe($sql), 'hexv'));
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
