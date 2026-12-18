<?php

declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\Context;
use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;
use think\db\Raw;

/**
 * Issue #7：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认
 * 验证同一连接跨表新增时，显式主键写入不复用前一张表的生成键。
 */
class GeneratedKeySessionTest extends ThinkORM4TestCase
{
    public function testExplicitKeyInsertDoesNotReuseGeneratedKey(): void
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证金仓连接中的跨表新增主键返回。');
        }

        $context = $this->context();
        $mode = $this->mode();
        $generatedKey = match ($mode) {
            'mysql' => 'INT AUTO_INCREMENT PRIMARY KEY',
            'oracle' => 'NUMBER(10) PRIMARY KEY',
            'sqlserver' => 'INT IDENTITY(1,1) PRIMARY KEY',
        };
        $manualKey = $mode === 'oracle' ? 'NUMBER(10) PRIMARY KEY' : 'INT PRIMARY KEY';
        $generatedTable = $this->createTable($context, 'generated_key', $generatedKey);
        $manualTable = $this->createTable($context, 'manual_key', $manualKey);
        $controlTable = $this->createTable($context, 'manual_control', $manualKey);
        $generatedData = ['label' => 'generated'];

        $sequence = null;
        if ($mode === 'oracle') {
            $sequenceName = $context->uniqueName('key_sequence');
            $sequence = $context->quoteIdentifier($sequenceName);
            $context->execute('CREATE SEQUENCE ' . $sequence . ' START WITH 100');
            $context->trackObject('SEQUENCE', $sequenceName);
            $generatedData['id'] = new Raw($sequence . '.NEXTVAL');
            $expectedGenerated = 100;
        } else {
            // 先占用编号 1，以区分后续生成键与框架可能返回的影响行数 1。
            $context->execute('INSERT INTO ' . $context->quoteIdentifier($generatedTable)
                . ' (' . $context->quoteIdentifier('label') . ") VALUES ('seed')");
            $expectedGenerated = 2;
        }

        $params = $context->config()['params'];
        $params[PDO::ATTR_PERSISTENT] = false;
        $options = ['deploy' => 0, 'params' => $params];
        $writer = $context->newContext($options);
        $control = $context->newContext($options);
        $manualData = ['id' => 123, 'label' => 'manual'];

        try {
            $pdo = $writer->connection()->connect();
            $this->assertTrue($pdo !== $control->connection()->connect());
            $controlResult = $control->tableQuery($controlTable)->insertGetId($manualData);

            $query = $writer->tableQuery($generatedTable);
            if ($sequence !== null) {
                $query->sequence($sequence);
            }
            $generated = $query->insertGetId($generatedData);
            $manual = $writer->tableQuery($manualTable)->insertGetId($manualData);

            $this->assertSame($pdo, $writer->connection()->connect(), '两次写入应使用同一个 PDO 连接。');
            $this->assertSame((string) $expectedGenerated, (string) $generated);
            $this->assertTrue((string) $manual !== (string) $generated, '普通主键新增不能返回前一张表的生成键。');
            // 按同模式无历史生成键时的实际返回比较，不将影响行数当作主键。
            $this->assertSame($controlResult, $manual, '先前的生成键不应改变普通主键新增的返回。');
            $this->assertSame($mode === 'oracle' ? [[100, 'generated']] : [[1, 'seed'], [2, 'generated']],
                $this->storedRows($context, $generatedTable));
            $this->assertSame([[123, 'manual']], $this->storedRows($context, $manualTable));
            $this->assertSame([[123, 'manual']], $this->storedRows($context, $controlTable));
        } finally {
            $writer->close();
            $control->close();
        }
    }

    private function createTable(Context $context, string $suffix, string $key): string
    {
        $table = $context->uniqueName($suffix);
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' ('
            . $context->quoteIdentifier('id') . ' ' . $key . ', '
            . $context->quoteIdentifier('label') . ' VARCHAR(40) NOT NULL)');
        $context->trackObject('TABLE', $table);
        return $table;
    }

    private function storedRows(Context $context, string $table): array
    {
        $id = $context->quoteIdentifier('id');
        $label = $context->quoteIdentifier('label');
        $rows = $context->observe('SELECT ' . $id . ', ' . $label . ' FROM '
            . $context->quoteIdentifier($table) . ' ORDER BY ' . $id);

        return array_map(static function (array $row): array {
            [$id, $label] = array_values($row);
            return [(int) $id, $label];
        }, $rows);
    }
}
