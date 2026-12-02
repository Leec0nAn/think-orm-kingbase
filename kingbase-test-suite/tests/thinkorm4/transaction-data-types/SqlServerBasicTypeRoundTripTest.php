<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;

/** 分别核对 SQL Server 二进制和字符字段的存值、定长填充及完整回读。 */
class SqlServerBasicTypeRoundTripTest extends ThinkORM4TestCase
{
    public function testBinaryRoundTrip()
    {
        $this->assertRoundTrip('binary6', 'BINARY(6)', '0x410042', "A\x00B\x00\x00\x00", true);
    }

    public function testVarbinaryRoundTrip()
    {
        $this->assertRoundTrip('varbinary6', 'VARBINARY(6)', '0x410042', "A\x00B", true);
    }

    public function testCharRoundTrip()
    {
        $this->assertRoundTrip('char6', 'CHAR(6)', "'AB'", 'AB    ', false);
    }

    public function testVarcharRoundTrip()
    {
        $this->assertRoundTrip('varchar12', 'VARCHAR(12)', "'A B  '", 'A B  ', false);
    }

    public function testDateTimeOffsetDeclarationPrecisions()
    {
        if ($this->mode() !== 'sqlserver' || $this->backend() !== 'kingbase') {
            $this->notApplicable('仅验证金仓 SQL Server 兼容模式的 DATETIMEOFFSET 声明');
        }

        $context = $this->context();
        $observations = array();
        foreach (array(null, 0, 1, 2, 3, 4, 5, 6, 7) as $precision) {
            $type = $precision === null ? 'DATETIMEOFFSET' : 'DATETIMEOFFSET(' . $precision . ')';
            $table = $context->uniqueName('dto_' . ($precision === null ? 'default' : $precision));
            $catalogSql = 'SELECT table_schema, table_name FROM information_schema.tables '
                . 'WHERE table_name = :fixture_name AND table_type = \'BASE TABLE\'';
            $catalogBind = array('fixture_name' => $table);
            $before = $context->observe($catalogSql, $catalogBind);
            $this->assertCount(0, $before, '唯一测试表名不能覆盖已有对象');

            $sql = 'CREATE TABLE ' . $context->quoteIdentifier($table)
                . ' ([id] INT NOT NULL PRIMARY KEY, [payload] ' . $type . ' NOT NULL)';
            $diagnostic = $this->executeDeclaration($context, $sql);
            $created = $context->observe($catalogSql, $catalogBind);
            // 即使调用报告异常，也先登记实际创建的对象，以免失败路径遗留测试表。
            foreach ($created as $row) {
                $row = array_change_key_case($row, CASE_LOWER);
                $context->trackObject('TABLE', $row['table_schema'] . '.' . $row['table_name']);
            }
            $evidence = array('declaration' => $type, 'table' => $table, 'sql' => $sql,
                'framework_execution' => $diagnostic, 'independent_created_objects' => $created);
            $this->log('DATETIMEOFFSET_DECLARATION', $evidence);
            $observations[] = $evidence;

            if (!$diagnostic['ok'] || $diagnostic['return'] === false) {
                $known = $diagnostic['sqlstate'] === '42704'
                    && stripos($diagnostic['message'], 'datetimeoffset') !== false
                    && preg_match('/type[\s\S]*does not exist|类型[\s\S]*不存在/i', $diagnostic['message']) === 1;
                $this->assertTrue($known, '出现未归类的建表错误，不能记作已知类型限制：' . $diagnostic['message']);
                $this->assertCount(0, $created, '报告类型不存在时不应实际创建目标表');
                $this->recordLimitation($type . ' 在当前实例中不存在', $evidence);
                continue;
            }

            $this->assertCount(1, $created, '框架未报告失败时，独立连接应确认目标表确已创建');
        }
        $this->assertCount(9, $observations, '无精度及 0～7 共九种声明应分别完成验证');
    }

    private function executeDeclaration($context, $sql)
    {
        $result = array('ok' => false, 'return' => null, 'sqlstate' => null,
            'message' => '', 'exception_class' => null, 'statement_error_info' => null,
            'pdo_error_info' => null);
        $this->log('FRAMEWORK_DDL', $sql);
        try {
            $connection = $context->connection();
            $context->rawPDO();
            // 直接调用公开接口，先记录语句诊断，再由测试辅助释放语句。
            $result['return'] = $connection->execute($sql, array());
            $result['ok'] = true;
        } catch (\Exception $error) {
            $result['exception_class'] = get_class($error);
            $result['message'] = $error->getMessage();
            if (preg_match('/SQLSTATE\[([A-Z0-9]{5})\]/i', $error->getMessage(), $match)) {
                $result['sqlstate'] = strtoupper($match[1]);
            } elseif (preg_match('/\A[A-Z0-9]{5}\z/', (string) $error->getCode())) {
                $result['sqlstate'] = (string) $error->getCode();
            }
        } catch (\Throwable $error) {
            $result['exception_class'] = get_class($error);
            $result['message'] = $error->getMessage();
        }

        $reflection = new \ReflectionObject($context->driver());
        while ($reflection) {
            if ($reflection->hasProperty('PDOStatement')) {
                $property = $reflection->getProperty('PDOStatement');
                $property->setAccessible(true);
                $statement = $property->getValue($context->driver());
                if ($statement instanceof \PDOStatement) $result['statement_error_info'] = $statement->errorInfo();
                break;
            }
            $reflection = $reflection->getParentClass();
        }
        $result['pdo_error_info'] = $context->rawPDO()->errorInfo();
        foreach (array($result['statement_error_info'], $result['pdo_error_info']) as $info) {
            if (!is_array($info) || !isset($info[0]) || $info[0] === '00000') continue;
            if ($result['sqlstate'] === null) $result['sqlstate'] = (string) $info[0];
            if (!empty($info[2])) $result['message'] .= ' ' . $info[2];
        }
        $context->releaseStatement();
        return $result;
    }

    private function assertRoundTrip($suffix, $columnType, $sqlValue, $expected, $binary)
    {
        if ($this->mode() !== 'sqlserver') {
            $this->notApplicable('仅验证 SQL Server 及金仓 SQL Server 兼容模式');
        }

        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $quoted = $context->quoteIdentifier($table);
        $ddl = 'CREATE TABLE ' . $quoted
            . ' ([id] INT NOT NULL PRIMARY KEY, [payload] ' . $columnType . ' NOT NULL)';
        $this->log('TYPE_INPUT', array(
            'column_type' => $columnType,
            'sql_literal' => $sqlValue,
            'expected_bytes' => strlen($expected),
            'expected_hex' => bin2hex($expected),
            'note' => '使用固定 SQL 字面量核对字段存取，不测试普通字符串绑定到二进制列的隐式转换',
        ));
        $this->log('FIXTURE_SQL', $ddl);
        $context->observerPDO()->exec($ddl);
        $context->trackObject('TABLE', $table);

        $insertSql = 'INSERT INTO ' . $quoted . ' ([id], [payload]) VALUES (1, ' . $sqlValue . ')';
        $insertResult = $context->execute($insertSql);
        $this->log('FRAMEWORK_INSERT', array('sql' => $context->getLastSql(), 'return' => $insertResult));
        $this->assertTrue($insertResult !== false, '框架 execute() 应完成写入，是否落库另由独立连接确认');

        $readSql = 'SELECT [id], [payload] FROM ' . $quoted . ' WHERE [id] = 1';
        $rows = $context->query($readSql);
        $this->assertTrue(is_array($rows), '框架 query() 应返回记录数组');
        $this->assertCount(1, $rows, '框架应恰好读取一条记录');
        $row = array_change_key_case($rows[0], CASE_LOWER);
        $this->assertTrue(isset($row['id']) && array_key_exists('payload', $row), '框架结果应包含目标字段');
        $this->assertSame(1, (int) $row['id']);
        $actual = $this->readBytes($row['payload'], $binary, 'FRAMEWORK_READBACK');

        // DATALENGTH 计入 CHAR/VARCHAR 尾随空格，不能用忽略尾随空格的 LEN 代替。
        $witnessSql = 'SELECT [id], [payload], DATALENGTH([payload]) AS [stored_bytes], '
            . 'CONVERT(VARCHAR(MAX), CAST([payload] AS VARBINARY(MAX)), 2) AS [stored_hex]'
            . ' FROM ' . $quoted . ' WHERE [id] = 1';
        $stored = $context->observe($witnessSql);
        $this->assertCount(1, $stored, '独立连接应确认恰好保存一条记录');
        $witness = array_change_key_case($stored[0], CASE_LOWER);
        $this->assertTrue(isset($witness['id'], $witness['stored_bytes'], $witness['stored_hex'])
            && array_key_exists('payload', $witness), '独立查询应返回存值及长度、十六进制见证');
        $independent = $this->readBytes($witness['payload'], $binary, 'INDEPENDENT_READBACK');
        $this->log('STORAGE_WITNESS', array(
            'sql' => $witnessSql,
            'byte_length' => (int) $witness['stored_bytes'],
            'hex' => strtolower((string) $witness['stored_hex']),
        ));

        $this->assertSame(1, (int) $witness['id']);
        $this->assertSame(strlen($expected), (int) $witness['stored_bytes'], '数据库字节长度应包含定长填充或输入尾随空格');
        $this->assertSame(bin2hex($expected), strtolower((string) $witness['stored_hex']), '数据库实际字节应与预期完全相同');
        $this->assertSame($expected, $independent, '独立连接应读回完整存值');
        $this->assertSame($expected, $actual, '框架应读回完整存值，不能截断零字节、填充或尾随空格');
    }

    private function readBytes($value, $binary, $stage)
    {
        $phpType = gettype($value);
        $representation = is_resource($value) ? '流资源' : '原始字符串';
        if (is_resource($value)) {
            $value = stream_get_contents($value);
        }
        $this->assertTrue(is_string($value), '字段回读值应为字符串或可读取的流资源');
        $raw = $value;
        if ($binary && preg_match('/\A0x(?:[0-9a-f]{2})*\z/i', $value) === 1) {
            $value = hex2bin(substr($value, 2));
            $representation = '0x 前缀十六进制文本';
        }
        $this->log($stage, array(
            'php_type' => $phpType,
            'raw_representation' => $representation,
            'raw_value' => $raw,
            'raw_length' => strlen($raw),
            'raw_hex' => bin2hex($raw),
            'content_length' => strlen($value),
            'content_hex' => bin2hex($value),
            'note' => '十六进制文本仅在测试中解码以核对内容；不表示生产代码已统一返回形式',
        ));
        return $value;
    }
}
