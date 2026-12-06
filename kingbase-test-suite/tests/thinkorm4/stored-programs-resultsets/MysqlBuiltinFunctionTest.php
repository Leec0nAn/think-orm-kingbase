<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;

/** 分别核对 MySQL 内置函数的 SQL 字面量和文本参数绑定。 */
class MysqlBuiltinFunctionTest extends ThinkORM4TestCase
{
    private const FIND_IN_SET = "FIND_IN_SET({value}, 'red,blue')";
    private const JSON_SET = "JSON_SET(CAST('{\"value\":0}' AS JSON), '$.value', {value})";
    private const JSON_INSERT = "JSON_INSERT(CAST('{\"city\":\"beijing\"}' AS JSON), '$.value', {value})";
    private const JSON_REPLACE = "JSON_REPLACE(CAST('{\"value\":0}' AS JSON), '$.value', {value})";
    private const JSON_OBJECT = "JSON_OBJECT('value', {value})";
    private const JSON_ARRAY = 'JSON_ARRAY({value})';
    private const CONCAT = "CONCAT('prefix-', {value})";
    private const CONCAT_WS = "CONCAT_WS('|', 'prefix', {value})";

    public function testFindInSetLiteral(): void
    {
        $this->assertFunction(self::FIND_IN_SET, 2);
    }

    public function testFindInSetBound(): void
    {
        $this->assertFunction(self::FIND_IN_SET, 2, true);
    }

    public function testJsonSetLiteral(): void
    {
        $this->assertFunction(self::JSON_SET, ['value' => 'blue']);
    }

    public function testJsonSetBound(): void
    {
        $this->assertFunction(self::JSON_SET, ['value' => 'blue'], true);
    }

    public function testJsonInsertBound(): void
    {
        $this->assertFunction(self::JSON_INSERT, ['city' => 'beijing', 'value' => 'blue'], true);
    }

    public function testJsonReplaceLiteral(): void
    {
        $this->assertFunction(self::JSON_REPLACE, ['value' => 'blue']);
    }

    public function testJsonReplaceBound(): void
    {
        $this->assertFunction(self::JSON_REPLACE, ['value' => 'blue'], true);
    }

    public function testJsonObjectLiteral(): void
    {
        $this->assertFunction(self::JSON_OBJECT, ['value' => 'blue']);
    }

    public function testJsonObjectBound(): void
    {
        $this->assertFunction(self::JSON_OBJECT, ['value' => 'blue'], true);
    }

    public function testJsonArrayLiteral(): void
    {
        $this->assertFunction(self::JSON_ARRAY, ['blue']);
    }

    public function testJsonArrayBound(): void
    {
        $this->assertFunction(self::JSON_ARRAY, ['blue'], true);
    }

    public function testConcatLiteral(): void
    {
        $this->assertFunction(self::CONCAT, 'prefix-blue');
    }

    public function testConcatBound(): void
    {
        $this->assertFunction(self::CONCAT, 'prefix-blue', true);
    }

    public function testConcatWsLiteral(): void
    {
        $this->assertFunction(self::CONCAT_WS, 'prefix|blue');
    }

    public function testConcatWsBound(): void
    {
        $this->assertFunction(self::CONCAT_WS, 'prefix|blue', true);
    }

    private function assertFunction(string $expression, int|string|array $expected, bool $bound = false): void
    {
        if ($this->mode() !== 'mysql') {
            $this->notApplicable('此用例只适用 MySQL 模式。');
        }

        $sql = 'SELECT ' . str_replace('{value}', $bound ? ':value' : "'blue'", $expression) . ' AS result_value';
        $parameters = $bound ? ['value' => ['blue', PDO::PARAM_STR]] : [];
        $rows = $this->context()->query($sql, $parameters);
        $this->assertCount(1, $rows);
        $this->assertCount(1, $rows[0]);
        $actual = reset($rows[0]);

        if (is_array($expected)) {
            $this->assertTrue(is_string($actual), 'JSON 查询结果应为 JSON 文本。');
            // 直接保留数组与对象的 JSON 结构差异，忽略对象键的排列顺序。
            $actual = json_decode($actual, false, 512, JSON_THROW_ON_ERROR);
            $isList = array_keys($expected) === array_keys(array_values($expected));
            if (!$isList) {
                $this->assertTrue($actual instanceof \stdClass, 'JSON 查询应返回对象。');
                $actual = get_object_vars($actual);
                ksort($actual);
                ksort($expected);
            }
        }
        $this->assertSame($expected, $actual);
    }
}
