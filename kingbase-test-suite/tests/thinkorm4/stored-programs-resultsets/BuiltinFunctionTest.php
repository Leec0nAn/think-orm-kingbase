<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;

require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** 验证 Oracle、SQL Server 模式的常用内置函数调用。 */
class BuiltinFunctionTest extends ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;

    public function testConcatLiteral(): void
    {
        $this->assertConcat(false);
    }

    public function testConcatBound(): void
    {
        $this->assertConcat(true);
    }

    public function testJsonArrayLiteral(): void
    {
        $this->assertJsonArray(false);
    }

    public function testJsonArrayBound(): void
    {
        $this->assertJsonArray(true);
    }

    public function testConcatWsLiteral(): void
    {
        $this->programRequireMode(['oracle', 'sqlserver']);
        $this->assertSame('prefix|blue', $this->selectFunction("CONCAT_WS('|', 'prefix', {value})", false));
    }

    public function testConcatWsBound(): void
    {
        $this->programRequireMode('oracle');
        $this->assertSame('prefix|blue', $this->selectFunction("CONCAT_WS('|', 'prefix', {value})", true));
    }

    public function testOracleNvl(): void
    {
        $this->programRequireMode('oracle');
        $this->assertSame('fallback', $this->selectFunction("NVL(CAST(NULL AS VARCHAR2(16)), 'fallback')"));
    }

    public function testOracleDecode(): void
    {
        $this->programRequireMode('oracle');
        $this->assertSame('second', $this->selectFunction("DECODE(2, 1, 'first', 2, 'second', 'other')"));
    }

    public function testOracleToChar(): void
    {
        $this->programRequireMode('oracle');
        $this->assertSame('29/02/2024', $this->selectFunction("TO_CHAR(DATE '2024-02-29', 'DD/MM/YYYY')"));
    }

    public function testOracleAddMonths(): void
    {
        $this->programRequireMode('oracle');
        $this->assertDateValue('2024-02-29', $this->selectFunction("ADD_MONTHS(DATE '2024-01-31', 1)"));
    }

    public function testSqlServerIsNull(): void
    {
        $this->programRequireMode('sqlserver');
        $this->assertSame('fallback', $this->selectFunction("ISNULL(CAST(NULL AS NVARCHAR(16)), N'fallback')"));
    }

    public function testSqlServerLen(): void
    {
        $this->programRequireMode('sqlserver');
        $this->assertIntegerValue(8, $this->selectFunction("LEN(N'kingbase  ')"));
    }

    public function testSqlServerDateAdd(): void
    {
        $this->programRequireMode('sqlserver');
        $this->assertDateValue('2024-02-29', $this->selectFunction("DATEADD(day, 1, CAST('20240228' AS date))"));
    }

    public function testSqlServerDateDiff(): void
    {
        $this->programRequireMode('sqlserver');
        $this->assertIntegerValue(
            2,
            $this->selectFunction("DATEDIFF(day, CAST('20240228' AS date), CAST('20240301' AS date))")
        );
    }

    private function assertConcat(bool $bound): void
    {
        $this->programRequireMode(['oracle', 'sqlserver']);
        $this->assertSame('prefix-blue', $this->selectFunction("CONCAT('prefix-', {value})", $bound));
    }

    private function assertJsonArray(bool $bound): void
    {
        $this->programRequireMode('oracle');
        $actual = $this->selectFunction('JSON_ARRAY({value})', $bound);
        $this->assertTrue(is_string($actual), 'JSON_ARRAY 应返回 JSON 文本。');
        $this->assertSame(['blue'], json_decode($actual, false, 512, JSON_THROW_ON_ERROR));
    }

    private function assertIntegerValue(int $expected, mixed $actual): void
    {
        $this->assertSame((string) $expected, is_int($actual) ? (string) $actual : $actual);
    }

    private function assertDateValue(string $expected, mixed $actual): void
    {
        // 日期类型可能带午夜时间；仍严格检查日期和时间，不在 SQL 中用其他函数包装。
        $pattern = '/^' . preg_quote($expected, '/') . '(?:[ T]00:00:00(?:\.0+)?)?$/D';
        $this->assertTrue(
            is_string($actual) && preg_match($pattern, $actual) === 1,
            '预期日期为 ' . $expected . '，实际返回：' . var_export($actual, true)
        );
    }

    private function selectFunction(string $expression, bool $bound = false): mixed
    {
        $sql = 'SELECT ' . str_replace('{value}', $bound ? ':value' : "'blue'", $expression) . ' AS result_value';
        if ($this->mode() === 'oracle') {
            $sql .= ' FROM DUAL';
        }
        $parameters = $bound ? ['value' => ['blue', PDO::PARAM_STR]] : [];
        $rows = $this->context()->query($sql, $parameters);
        $this->assertCount(1, $rows);
        $this->assertCount(1, $rows[0]);

        return reset($rows[0]);
    }
}
