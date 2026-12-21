<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\ThinkORM4TestCase;

class SqlServerCursorResultTypeTest extends ThinkORM4TestCase
{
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
