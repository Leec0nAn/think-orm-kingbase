<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;

/** 通过 ThinkORM Query 验证金仓 Oracle 的定长字符和时间类型。 */
class OracleBasicTypeRoundTripTest extends ThinkORM4TestCase
{
    public function testCharRoundTrip(): void
    {
        $input = 'Ab';
        [$found, $stored] = $this->roundTrip('CHAR(8)', [$input]);
        $expected = str_pad($input, 8, ' ');
        $this->assertSame($expected, $stored[0]['payload'], 'CHAR 存值应保留字母及定长空格填充');
        $this->assertSame($expected, $found[0]['payload'], 'Query 应读回 CHAR(8) 的完整文本');
    }

    public function testTimestampRoundTrip(): void
    {
        $input = '2024-02-29 12:34:56.123456';
        [$found, $stored] = $this->roundTrip('TIMESTAMP(6)', [$input], 'YYYY-MM-DD HH24:MI:SS.FF6');
        $this->assertSame($input, $stored[0]['normalized'], '数据库读回应保留秒及六位小数秒');
        $this->assertSame($input, $found[0]['payload'], 'Query 应读回精确的日期、时间及小数秒');
    }

    public function testTimestampWithTimeZoneRoundTrip(): void
    {
        // 同一个 UTC 时刻使用不同偏移，避免测试数据刚好落在数据库默认时区。
        $samples = ['2024-02-29 12:34:56.123456 +05:30', '2024-02-29 03:04:56.123456 -04:00'];
        [$found, $stored] = $this->roundTrip('TIMESTAMP(6) WITH TIME ZONE', $samples, 'YYYY-MM-DD HH24:MI:SS.FF6 TZH:TZM');
        $this->checkOffsets($samples, $found, $stored);
    }

    private function roundTrip(string $columnType, array $samples, ?string $format = null): array
    {
        if ($this->mode() !== 'oracle' || $this->backend() !== 'kingbase') {
            $this->notApplicable('仅验证金仓 Oracle 兼容模式');
        }
        $context = $this->context();
        $table = $context->uniqueName('ora_value');
        $quoted = $context->quoteIdentifier($table);
        $ddl = 'CREATE TABLE ' . $quoted . ' ("id" NUMBER(10) PRIMARY KEY, "payload" ' . $columnType . ' NOT NULL)';
        $this->log('FIXTURE_SQL', $ddl);
        $context->observerPDO()->exec($ddl);
        $context->trackObject('TABLE', $table);

        foreach ($samples as $i => $value) {
            $data = ['id' => $i + 1, 'payload' => $value];
            $this->log('QUERY_INSERT_INPUT', $data);
            $result = null;
            try {
                $result = $context->tableQuery($table)->insert($data);
            } finally {
                $this->log('QUERY_INSERT', ['sql' => $context->getLastSql(), 'returned' => $result]);
                $context->releaseStatement();
            }
            $this->assertSame(1, $result, 'Query::insert() 应写入一条记录');
        }

        $columns = '"id", "payload"';
        if ($format !== null) $columns .= ', TO_CHAR("payload", \'' . $format . '\') AS "normalized"';
        $stored = $context->observe('SELECT ' . $columns . ' FROM ' . $quoted . ' ORDER BY "id"');
        $this->assertCount(count($samples), $stored, '独立连接应读到全部写入记录');

        $found = [];
        foreach ($samples as $i => $value) {
            $id = $i + 1;
            $row = null;
            try {
                $row = $context->tableQuery($table)->where('id', $id)->find();
            } finally {
                $this->log('QUERY_FIND', ['id' => $id, 'sql' => $context->getLastSql(), 'row' => $row]);
                $context->releaseStatement();
            }
            $this->assertTrue(is_array($row), 'Query::find() 未返回目标记录');
            $found[$i] = array_change_key_case($row, CASE_LOWER);
            $stored[$i] = array_change_key_case($stored[$i], CASE_LOWER);
            $this->assertTrue(isset($found[$i]['id'], $found[$i]['payload'], $stored[$i]['id'], $stored[$i]['payload']));
            $this->assertSame($id, (int) $found[$i]['id']);
            $this->assertSame($id, (int) $stored[$i]['id']);
            if ($format !== null) $this->assertTrue(isset($stored[$i]['normalized']), '独立 SQL 必须返回规范化文本');
        }
        return [$found, $stored];
    }

    private function checkOffsets(array $samples, array $found, array $stored): void
    {
        $observations = [];
        $changed = false;
        foreach ($samples as $i => $value) {
            $expected = $this->parseOffsetValue($value, '输入');
            $direct = $this->parseOffsetValue($found[$i]['payload'], 'Query 结果');
            $independent = $this->parseOffsetValue($stored[$i]['normalized'], '独立 SQL 结果');
            $this->assertSame($expected['utc'], $direct['utc'], 'Query 结果 UTC 时刻或小数秒改变');
            $this->assertSame($expected['utc'], $independent['utc'], '独立 SQL 读回的 UTC 时刻或小数秒改变');
            $sameOffset = $expected['offset'] === $direct['offset'] && $expected['offset'] === $independent['offset'];
            $changed = $changed || !$sameOffset;
            $observations[] = ['input' => $expected, 'query' => $direct, 'independent' => $independent,
                'original_offset_returned' => $sameOffset];
        }
        $this->log('ORACLE_TIMESTAMP_ZONE_OBSERVATIONS', $observations);
        if ($changed) $this->recordLimitation('UTC 时刻及微秒完整，但读取未返回全部原始时区偏移', $observations);
    }

    private function parseOffsetValue($value, string $origin): array
    {
        $this->assertTrue(is_string($value) && preg_match(
            '/\A(\d{4}-\d{2}-\d{2})[ T](\d{2}:\d{2}:\d{2}\.\d{6})\s*(Z|[+-]\d{2}(?::?\d{2})?)\z/',
            $value, $parts) === 1, $origin . '应包含可解析的时刻、六位小数秒和偏移');
        $zone = $parts[3] === 'Z' ? '+00:00' : str_replace(':', '', $parts[3]);
        if (strlen($zone) === 3) $zone .= '00';
        if (strlen($zone) === 5) $zone = substr($zone, 0, 3) . ':' . substr($zone, 3);
        $time = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s.uP', $parts[1] . ' ' . $parts[2] . $zone);
        $this->assertTrue($time instanceof \DateTimeImmutable, $origin . '的时区格式无效');
        return ['raw' => $value, 'utc' => $time->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s.u'),
            'offset' => $time->format('P')];
    }
}
