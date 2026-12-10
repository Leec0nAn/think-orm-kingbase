<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\thinkorm4\fixtures\OraclePreparedBatchFixture;
use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;
use think\db\Raw;

/** 验证 Oracle 多行 VALUES 中的 BLOB 参数和实际落库字节。 */
class OracleBlobBatchWriteTest extends ThinkORM4TestCase
{
    use OraclePreparedBatchFixture;

    public function testInsertAllBindsBlobBytes(): void
    {
        $this->verifyBatch(false);
    }

    public function testInsertAllByKeysBindsBlobBytes(): void
    {
        $this->verifyBatch(true);
    }

    private function verifyBatch(bool $fixedFields): void
    {
        if ($this->mode() !== 'oracle' || $this->backend() !== 'kingbase') {
            $this->notApplicable('此用例验证 KingbaseES Oracle 兼容模式下的批量 BLOB 绑定。');
        }

        $context = $this->context();
        $table = $context->uniqueName('blob_batch');
        $name = $context->quoteIdentifier($table);
        $context->executeTrackedDdl('TABLE', $table, 'CREATE TABLE ' . $name . ' ("id" NUMBER(10) PRIMARY KEY, "payload" BLOB NOT NULL)');
        $samples = [1 => "A\x00B", 2 => "\x00CD\x00"];
        $rows = [];
        foreach ($samples as $id => $bytes) {
            // Oracle 不自动切换 LOB 绑定；经 Raw 传入占位符，由 Query 执行显式 LOB 绑定。
            $payload = new Raw(':blob_bytes', ['blob_bytes' => [$bytes, PDO::PARAM_LOB]]);
            $rows[] = ['id' => $id, 'payload' => $payload];
        }

        $query = $context->tableQuery($table);
        $affected = $fixedFields
            ? $query->insertAllByKeys(['id', 'payload'], array_map('array_values', $rows))
            : $query->insertAll($rows);
        $this->assertSame(2, $affected);
        $this->assertPreparedBatch($samples);

        // 独立连接在库内计算两个字段，区分原始字节和驱动返回的展示格式。
        $stored = $context->observe('SELECT "id" AS "id", octet_length("payload") AS "bytes",'
            . ' encode("payload", \'hex\') AS "hex" FROM ' . $name . ' ORDER BY "id"');
        $actual = [];
        foreach ($stored as $record) {
            $actual[(int) $record['id']] = [(int) $record['bytes'], $record['hex']];
        }
        $this->assertSame([1 => [3, '410042'], 2 => [4, '00434400']], $actual);
    }

    private function assertPreparedBatch(array $samples): void
    {
        [$sql, $bindings] = $this->readPreparedBatch();
        $this->log('ORACLE_BLOB_BATCH_SQL', $sql);
        $keys = $this->assertTwoRowValuesBindings($sql, $bindings);
        $this->assertSame(PDO::PARAM_LOB, $bindings[$keys[1]][1]);
        $this->assertSame(PDO::PARAM_LOB, $bindings[$keys[3]][1]);
        $this->log('ORACLE_BLOB_BATCH_BINDINGS', [
            ['id' => $bindings[$keys[0]][0], 'hex' => bin2hex($bindings[$keys[1]][0]), 'type' => $bindings[$keys[1]][1]],
            ['id' => $bindings[$keys[2]][0], 'hex' => bin2hex($bindings[$keys[3]][0]), 'type' => $bindings[$keys[3]][1]],
        ]);
        $this->assertSame([1, $samples[1], 2, $samples[2]], array_map(
            static fn (string $key) => $bindings[$key][0], $keys));
    }
}
