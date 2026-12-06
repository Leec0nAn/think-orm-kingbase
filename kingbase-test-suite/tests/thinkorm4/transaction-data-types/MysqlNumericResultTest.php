<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;
use think\db\exception\PDOException;

class MysqlNumericResultTest extends ThinkORM4TestCase
{
    public function testBitAndUnsignedQueryResultTypes(): void
    {
        $context = $this->context();
        $table = $context->uniqueName('numeric_result');
        $name = $context->quoteIdentifier($table);
        $context->execute('CREATE TABLE ' . $name
            . ' (`id` INT PRIMARY KEY, `bit_value` BIT(8), `unsigned_value` BIGINT UNSIGNED)');
        $context->trackObject('TABLE', $table);

        // 写入使用 SQL 位字面量，仅读取测试针对 BIT 返回值，不依赖整数参数写入 BIT。
        $context->execute('INSERT INTO ' . $name . " VALUES (1, B'10101010', "
            . PHP_INT_MAX . "), (2, B'00000000', 18446744073709551615)");
        $rows = $context->query('SELECT `bit_value`, `unsigned_value` FROM ' . $name . ' ORDER BY `id`');

        $this->assertSame([
            ['bit_value' => 170, 'unsigned_value' => PHP_INT_MAX],
            ['bit_value' => 0, 'unsigned_value' => '18446744073709551615'],
        ], $rows);
    }

    public function testBitBoundWriteRoundTrip(): void
    {
        if ($this->backend() !== 'kingbase' || $this->mode() !== 'mysql') {
            $this->notApplicable('本用例验证 KingbaseES MySQL 模式的多位 BIT 参数写入。');
        }

        $context = $this->context();
        $table = $context->uniqueName('bit_binding');
        $name = $context->quoteIdentifier($table);
        $context->execute('CREATE TABLE ' . $name . ' (`id` INT PRIMARY KEY, `bit_value` BIT(8) NOT NULL)');
        $context->trackObject('TABLE', $table);
        $binding = $context->tableQuery($table)->getFieldBindType('bit_value');
        $this->assertSame(PDO::PARAM_STR, $binding, 'BIT(8) 应自动选择文本参数绑定');

        // 只给 insert() 传 PHP 字符串，不使用位字面量、手工指定参数类型或转换 SQL。
        $values = ['00000101', '10100100', '00000000'];
        $failures = [];
        foreach ($values as $index => $bits) {
            $id = $index + 1;
            try {
                $this->assertSame(1, $context->tableQuery($table)->insert(['id' => $id, 'bit_value' => $bits]));
            } catch (PDOException $failure) {
                // 保留每个输入的失败证据，最后仍以异常报告用例失败。
                $failures[$id] = $failure;
                $this->log('BIT_BOUND_WRITE_ERROR', ['id' => $id, 'input' => $bits, 'binding_type' => $binding,
                    'sql' => $context->getLastSql(), 'error' => $failure->getMessage()]);
            } finally {
                $context->releaseStatement();
            }
        }

        // 仅在独立连接的读回语句中显示位文本，核对每一位（包含前导 0）。
        $stored = $context->observe('SELECT `id`, CAST(`bit_value` AS TEXT) AS stored_bits FROM ' . $name . ' ORDER BY `id`');
        if ($failures) {
            $storedIds = array_map('intval', array_column($stored, 'id'));
            $this->assertSame([], array_intersect(array_keys($failures), $storedIds), '失败的写入不应留下记录');
            throw reset($failures);
        }
        $this->assertSame($values, array_column($stored, 'stored_bits'), '入库位串须与框架绑定的所有 8 位一致');

        $rows = $context->tableQuery($table)->field('bit_value')->order('id')->select();
        if (is_object($rows) && method_exists($rows, 'toArray')) {
            $rows = $rows->toArray();
        }
        $this->assertSame([5, 164, 0], array_column($rows, 'bit_value'), '框架读回对应的 PHP 整数');
    }

    public function testSinglePrecisionColumnRounding(): void
    {
        $context = $this->context();
        $table = $context->uniqueName('float_result');
        $name = $context->quoteIdentifier($table);
        $context->execute('CREATE TABLE ' . $name
            . ' (`ordinary` FLOAT, `fixed_scale` FLOAT(10,7), `double_value` DOUBLE)');
        $context->trackObject('TABLE', $table);
        $context->execute('INSERT INTO ' . $name . ' VALUES (1.2345678, 1.2345678, 1.2345678)');

        $rows = $context->query('SELECT `ordinary`, `fixed_scale`, `double_value` FROM ' . $name);
        $this->assertSame([
            ['ordinary' => 1.23457, 'fixed_scale' => 1.2345678, 'double_value' => 1.2345678],
        ], $rows);
    }
}
