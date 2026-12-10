<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\ThinkORM4TestCase;

class CursorResultTypeTest extends ThinkORM4TestCase
{
    public function testMySqlCursorPreservesBinaryAndFloatTypes(): void
    {
        $context = $this->context();
        $table = $context->uniqueName('cursor_types');
        $quoted = $context->quoteIdentifier($table);
        $context->execute('CREATE TABLE ' . $quoted
            . ' (`id` INT PRIMARY KEY, `score` FLOAT, `ratio` DOUBLE, `payload` BLOB NULL)');
        $context->trackObject('TABLE', $table);

        $context->tableQuery($table)->insert(['id' => 1, 'score' => 1.25, 'ratio' => 2.5, 'payload' => "A\x00B"]);
        $context->tableQuery($table)->insert(['id' => 2, 'score' => -2.5, 'ratio' => 0.5, 'payload' => null]);
        $stored = $context->observe('SELECT HEX(`payload`) AS `hex_value` FROM ' . $quoted . ' ORDER BY `id`');
        $this->assertSame(['410042', null], array_column($stored, 'hex_value'), '先核对数据库实际存储的字节。');

        $rows = [];
        foreach ($context->tableQuery($table)->order('id', 'asc')->cursor(true) as $row) {
            $rows[] = [$row['score'], $row['ratio'], $row['payload']];
        }
        $this->assertSame([[1.25, 2.5, "A\x00B"], [-2.5, 0.5, null]], $rows,
            '游标直接返回 PHP 浮点数和完整的 BLOB 字节，NULL 保持为空。');
    }

    public function testSqlServerCursorReturnsIntegerStrings(): void
    {
        $context = $this->context();
        $table = $context->uniqueName('cursor_types');
        $quoted = $context->quoteIdentifier($table);
        $context->execute('CREATE TABLE ' . $quoted
            . ' ([id] INT PRIMARY KEY, [small_value] SMALLINT, [int_value] INT, [large_value] BIGINT)');
        $context->trackObject('TABLE', $table);
        $context->execute('INSERT INTO ' . $quoted . ' VALUES (1,-7,42,244791959321042944),(2,0,-42,-244791959321042945)');

        $rows = [];
        foreach ($context->tableQuery($table)->order('id', 'asc')->cursor() as $row) {
            $row = array_change_key_case($row);
            // 不对值做强制转换，校验游标实际返回的 PHP 类型及大整数精度。
            $rows[] = [$row['small_value'], $row['int_value'], $row['large_value']];
        }
        $this->assertSame([['-7', '42', '244791959321042944'], ['0', '-42', '-244791959321042945']], $rows);
    }
}
