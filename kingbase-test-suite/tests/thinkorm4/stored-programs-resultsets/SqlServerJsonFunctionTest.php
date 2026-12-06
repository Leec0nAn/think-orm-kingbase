<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;

use PDO;

require_once dirname(dirname(__DIR__)) . '/support/ProgramFixtures.php';

/** ThinkORM 4的独立测试类；仅复用SQL准备辅助，不继承共享测试方法。 */
class SqlServerJsonFunctionTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\StoredPrograms\ProgramFixtures;
    public function testSqlServerJsonFunctions()
    {
        $this->programRequireMode('sqlserver');
        $this->runRoutineCases('review',array('review-json-modify-query','review-json-modify-literal-update'));
        $this->runRoutineCase('review','review-json-modify-bound-update');
    }

    public function testJsonModifyLiteral(): void
    {
        $this->programRequireMode('sqlserver');
        $rows = $this->context()->query(
            "SELECT JSON_MODIFY(N'{\"city\":\"beijing\",\"keep\":9}','$.city',N'shanghai') AS [replaced], "
            . "JSON_MODIFY(N'{\"keep\":9}','$.count',2) AS [inserted]"
        );
        $this->assertCount(1, $rows);
        [$replaced, $inserted] = array_values($rows[0]);
        $this->assertJsonObject(['city' => 'shanghai', 'keep' => 9], $replaced);
        $this->assertJsonObject(['count' => 2, 'keep' => 9], $inserted);
    }

    public function testJsonModifyLiteralUpdate(): void
    {
        $this->verifyJsonModifyUpdate(false);
    }

    public function testJsonModifyBoundUpdate(): void
    {
        $this->verifyJsonModifyUpdate(true);
    }

    public function testJsonValueLiteral(): void
    {
        $this->programRequireMode('sqlserver');
        $rows = $this->context()->query(
            "SELECT JSON_VALUE(N'{\"city\":\"beijing\",\"count\":2}','$.city') AS [city], "
            . "JSON_VALUE(N'{\"city\":\"beijing\",\"count\":2}','$.count') AS [count_value], "
            . "JSON_VALUE(N'{\"city\":\"beijing\",\"count\":2}','$.missing') AS [missing_value]"
        );
        $this->assertCount(1, $rows);
        $this->assertSame(['beijing', '2', null], array_values($rows[0]));
    }

    public function testJsonValueColumn(): void
    {
        $this->programRequireMode('sqlserver');
        $table = $this->jsonTable();
        $rows = $this->context()->query(
            "SELECT JSON_VALUE([payload],'$.city') AS [city], JSON_VALUE([payload],'$.missing') AS [missing_value] "
            . 'FROM ' . $table . ' ORDER BY [id]'
        );
        $this->assertSame([['beijing', null], ['suzhou', null]], array_map('array_values', $rows));
    }

    public function testIsJsonValid(): void
    {
        $this->programRequireMode('sqlserver');
        $rows = $this->context()->query("SELECT ISJSON(N'{\"city\":\"beijing\"}') AS [object_value], ISJSON(N'[1,2]') AS [array_value]");
        $this->assertCount(1, $rows);
        $this->assertSame(['1', '1'], array_map('strval', array_values($rows[0])));
    }

    public function testIsJsonInvalid(): void
    {
        $this->programRequireMode('sqlserver');
        $rows = $this->context()->query("SELECT ISJSON(N'{\"city\":}') AS [invalid_object], ISJSON(N'not json') AS [plain_text]");
        $this->assertCount(1, $rows);
        $this->assertSame(['0', '0'], array_map('strval', array_values($rows[0])));
    }

    private function verifyJsonModifyUpdate(bool $bound): void
    {
        $this->programRequireMode('sqlserver');
        $context = $this->context();
        $table = $this->jsonTable();
        $value = $bound ? ':city' : "N'shanghai'";
        $bind = $bound ? ['city' => ['shanghai', PDO::PARAM_STR]] : [];
        $affected = $context->execute('UPDATE ' . $table . " SET [payload]=JSON_MODIFY([payload],'$.city'," . $value . ') WHERE [id]=1', $bind);
        $this->assertSame(1, $affected);

        // 直接读取原始列，用 PHP 检查 JSON 内容，不让 JSON_VALUE 或 ISJSON 的行为影响本用例。
        $rows = $context->observe('SELECT [id],[payload] FROM ' . $table . ' ORDER BY [id]');
        $this->assertCount(2, $rows);
        $first = array_values($rows[0]);
        $second = array_values($rows[1]);
        $this->assertSame([1, 2], [(int) $first[0], (int) $second[0]]);
        $this->assertJsonObject(['city' => 'shanghai', 'keep' => 9], $first[1]);
        $this->assertJsonObject(['city' => 'suzhou', 'keep' => 7], $second[1]);
    }

    private function jsonTable(): string
    {
        $context = $this->context();
        $table = $context->uniqueName('json_function');
        $name = $context->quoteIdentifier($table);
        $context->execute('CREATE TABLE ' . $name . ' ([id] INT PRIMARY KEY,[payload] NVARCHAR(MAX) NOT NULL)');
        $context->trackObject('TABLE', $table);
        $context->execute('INSERT INTO ' . $name . ' ([id],[payload]) VALUES '
            . "(1,N'{\"city\":\"beijing\",\"keep\":9}'),(2,N'{\"city\":\"suzhou\",\"keep\":7}')");
        return $name;
    }

    private function assertJsonObject(array $expected, $text): void
    {
        $this->assertTrue(is_string($text), 'JSON_MODIFY 应返回 JSON 文本。');
        $object = json_decode($text, false, 512, JSON_THROW_ON_ERROR);
        $this->assertTrue($object instanceof \stdClass, 'JSON_MODIFY 应保留对象结构。');
        $actual = get_object_vars($object);
        ksort($actual);
        ksort($expected);
        $this->assertSame($expected, $actual);
    }
}
