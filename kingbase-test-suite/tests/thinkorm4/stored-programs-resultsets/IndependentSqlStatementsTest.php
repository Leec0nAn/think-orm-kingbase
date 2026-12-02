<?php
namespace KingbaseTestSuite\ThinkORM4\StoredPrograms;

/** 默认会话中提交独立 SQL，分别验证查询结果完整性及实际写入。 */
class IndependentSqlStatementsTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    public function testReadTwoIndependentSelectStatements()
    {
        $context = $this->defaultContext();
        $first = $this->selectSql($context, 101, 'first');
        $second = $this->selectSql($context, 202, 'second');
        $expected = array(array('101', 'first'), array('202', 'second'));

        foreach (array($first, $second) as $index => $sql) {
            $control = $this->callSql($context, 'query', $sql);
            $this->log('SINGLE_SELECT_CONTROL', $control);
            $this->assertTrue($control['ok'], '单条 SELECT 对照应成功，不能用失败的前置条件证明批次限制');
            $this->assertSame(array($expected[$index]), $this->markerRows($control['value']), '单条 SELECT 对照内容应准确');
        }

        $sql = $first . '; ' . $second;
        $batch = $this->callSql($context, 'query', $sql);
        $this->log('INDEPENDENT_SELECT_BATCH', $batch);
        if (!$batch['ok'] || $batch['value'] === false) {
            $this->assertTrue($this->knownBatchError($batch, 'SELECT'), '双 SELECT 出现未归类异常，不能笼统记为已知多语句限制：' . $batch['error']);
            $this->recordLimitation('默认会话下不能完整读取一次提交的两条独立 SELECT', array(
                'positive_controls' => '两条 SELECT 单独执行均已通过',
                'batch' => $batch,
            ));
            return;
        }

        $actual = $this->markerRows($batch['value']);
        $this->log('SELECT_BATCH_CONTENT', array('expected' => $expected, 'actual' => $actual));
        if ($actual === $expected) {
            $this->assertSame($expected, $actual, '两条独立 SELECT 的不同标记均应读取');
            return;
        }
        // 只有对照成功且结果为空或确实只缺少组时，才能记录读取不完整的限制。
        $partial = $this->isExpectedSubset($actual, $expected);
        $this->assertTrue($partial, '批次返回了非预期内容或无法识别的结构，不按已知空结果限制处理');
        $this->recordLimitation('默认会话下双 SELECT 只返回部分结果或空结果', array(
            'positive_controls' => '两条 SELECT 单独执行均已通过',
            'expected' => $expected,
            'actual' => $actual,
            'batch' => $batch,
        ));
    }

    public function testExecuteTwoIndependentInsertStatements()
    {
        $context = $this->defaultContext();
        $batchTable = $this->createTable($context, 'ind_batch');
        $controlTable = $this->createTable($context, 'ind_control');
        $expected = array(array('101', 'first'), array('202', 'second'));
        foreach ($expected as $row) {
            $control = $this->callSql($context, 'execute', $this->insertSql($context, $controlTable, $row[0], $row[1]));
            $this->log('SINGLE_INSERT_CONTROL', $control);
            $this->assertTrue($control['ok'] && $control['value'] !== false, '单条 INSERT 对照应成功');
        }
        $controlRows = $this->independentRows($context, $controlTable);
        $this->assertSame($expected, $controlRows, '独立连接应确认两条单独 INSERT 对照均已写入');

        $sql = $this->insertSql($context, $batchTable, 101, 'first') . '; '
            . $this->insertSql($context, $batchTable, 202, 'second');
        $batch = $this->callSql($context, 'execute', $sql);
        // 即使接口报告失败，也必须核对实际存值，不能将读取失败等同于未执行。
        $stored = $this->independentRows($context, $batchTable);
        $evidence = array('positive_controls' => $controlRows, 'expected' => $expected,
            'independent_stored' => $stored, 'batch' => $batch,
            'interface_return_must_equal_two' => false,
            'readback_complete' => $stored === $expected);
        $this->log('INDEPENDENT_INSERT_BATCH', $evidence);

        if (!$batch['ok'] || $batch['value'] === false) {
            $this->assertTrue($this->knownBatchError($batch, 'INSERT'), '双 INSERT 出现未归类异常，不能笼统记为已知多语句限制：' . $batch['error']);
            $this->assertTrue($this->isExpectedSubset($stored, $expected) || $stored === $expected, '错误后的实际存值包含非预期数据');
            $this->recordLimitation('默认会话下双 INSERT 批次调用报告不支持或语法限制', $evidence);
            return;
        }
        if ($batch['value'] !== false && $stored === $expected) {
            $this->assertSame($expected, $stored, '独立连接应读到两条完整记录；不要求返回值等于影响行数之和');
            return;
        }
        $this->assertTrue($this->isExpectedSubset($stored, $expected) || $stored === $expected, '批次实际保存了非预期内容，不能当作仅缺少语句的限制');
        $this->recordLimitation('默认会话下双 INSERT 未完整执行或接口返回失败', $evidence);
    }

    private function defaultContext()
    {
        if ($this->backend() !== 'kingbase') $this->notApplicable('本类只验证金仓三个兼容模式的默认会话');
        $parent = $this->context();
        $config = $parent->config();
        // 显式无 options 的 DSN 也避免 Oracle 独立连接辅助自动加列名设置。
        $dsn = 'kdb:host=' . $config['hostname'] . ';port=' . $config['hostport'] . ';dbname=' . $config['database'];
        $context = $parent->newContext(array('dsn' => $dsn, 'timezone' => ''));
        $this->assertSame($dsn, $context->dsn(), '默认会话测试不接受额外专项环境变量附加 DSN 启动选项');
        $this->assertSame('kdb', $context->rawPDO()->getAttribute(\PDO::ATTR_DRIVER_NAME), '实际框架连接必须使用 PDO_KDB');
        $this->assertSame('kdb', $context->observerPDO()->getAttribute(\PDO::ATTR_DRIVER_NAME), '独立连接必须使用 PDO_KDB');
        $this->log('DEFAULT_BATCH_TARGET', array('framework' => $this->framework(), 'mode' => $this->mode(),
            'database' => $config['database'], 'dsn_options' => '未附加启动选项', 'session_changes' => '不设置会话参数'));
        return $context;
    }

    private function selectSql($context, $id, $label)
    {
        $sql = 'SELECT ' . (int) $id . ' AS ' . $context->quoteIdentifier('batch_marker')
            . ", '" . str_replace("'", "''", $label) . "' AS " . $context->quoteIdentifier('batch_label');
        return $this->mode() === 'oracle' ? $sql . ' FROM DUAL' : $sql;
    }

    private function createTable($context, $suffix)
    {
        $name = $context->uniqueName($suffix);
        $sql = 'CREATE TABLE ' . $context->quoteIdentifier($name) . ' ('
            . $context->quoteIdentifier('batch_marker') . ' INTEGER NOT NULL PRIMARY KEY, '
            . $context->quoteIdentifier('batch_label') . ' VARCHAR(30) NOT NULL)';
        $this->log('INDEPENDENT_TABLE_DDL', $sql);
        $context->observerPDO()->exec($sql);
        $context->trackObject('TABLE', $name);
        return $name;
    }

    private function insertSql($context, $table, $id, $label)
    {
        return 'INSERT INTO ' . $context->quoteIdentifier($table) . ' ('
            . $context->quoteIdentifier('batch_marker') . ', ' . $context->quoteIdentifier('batch_label')
            . ') VALUES (' . (int) $id . ", '" . str_replace("'", "''", $label) . "')";
    }

    private function independentRows($context, $table)
    {
        $sql = 'SELECT ' . $context->quoteIdentifier('batch_marker') . ', '
            . $context->quoteIdentifier('batch_label') . ' FROM ' . $context->quoteIdentifier($table)
            . ' ORDER BY ' . $context->quoteIdentifier('batch_marker');
        $rows = $context->observe($sql);
        $actual = $this->markerRows($rows);
        $this->assertTrue(is_array($actual), '独立查询必须返回可识别的标记字段');
        $this->log('INDEPENDENT_INSERT_WITNESS', array('sql' => $sql, 'rows' => $actual));
        return $actual;
    }

    private function markerRows($result)
    {
        if ($result === null || $result === false) return array();
        if (!is_array($result)) return null;
        if (!$result) return array();
        $row = array_change_key_case($result, CASE_LOWER);
        if (array_key_exists('batch_marker', $row) && array_key_exists('batch_label', $row)) {
            if ((!is_string($row['batch_marker']) && !is_int($row['batch_marker']))
                || !is_string($row['batch_label'])) return null;
            return array(array((string) $row['batch_marker'], $row['batch_label']));
        }
        $out = array();
        foreach ($result as $item) {
            $rows = $this->markerRows($item);
            if ($rows === null) return null;
            foreach ($rows as $value) $out[] = $value;
        }
        return $out;
    }

    private function isExpectedSubset($actual, array $expected)
    {
        if (!is_array($actual) || count($actual) >= count($expected)) return false;
        foreach ($actual as $row) if (!in_array($row, $expected, true)) return false;
        return count(array_unique(array_map('serialize', $actual))) === count($actual);
    }

    private function callSql($context, $api, $sql)
    {
        $diagnostic = array('api' => $api, 'sql' => $sql, 'ok' => false, 'value' => null,
            'sqlstate' => null, 'error' => null, 'pdo_error_info' => null, 'statement' => null);
        try {
            $connection = $context->connection();
            $context->rawPDO();
            // 与 Context 相同地调用公开接口，但暂缓释放语句，先取得真实的语句错误信息。
            if ($this->framework() === 'thinkphp3.2.5') {
                $connection = clone $connection;
                $diagnostic['value'] = $api === 'query' ? $connection->query($sql) : $connection->execute($sql);
            } else {
                $diagnostic['value'] = $api === 'query'
                    ? $connection->query($sql, array(), true) : $connection->execute($sql, array());
            }
            $diagnostic['ok'] = true;
        } catch (\Exception $error) {
            $diagnostic['error'] = get_class($error) . ': ' . $error->getMessage();
            $diagnostic['sqlstate'] = $this->exceptionState($error);
        } catch (\Throwable $error) {
            $diagnostic['error'] = get_class($error) . ': ' . $error->getMessage();
            $diagnostic['sqlstate'] = $this->exceptionState($error);
        }
        $diagnostic['statement'] = $this->statementDiagnostic($context);
        $diagnostic['pdo_error_info'] = $context->rawPDO()->errorInfo();
        if ($diagnostic['sqlstate'] === null) {
            $statementInfo = isset($diagnostic['statement']['error_info']) ? $diagnostic['statement']['error_info'] : array();
            if (isset($statementInfo[0]) && $statementInfo[0] !== '00000') {
                $diagnostic['sqlstate'] = (string) $statementInfo[0];
            } elseif (isset($diagnostic['pdo_error_info'][0])) {
                $diagnostic['sqlstate'] = (string) $diagnostic['pdo_error_info'][0];
            }
        }
        $diagnostic['last_sql'] = $context->getLastSql();
        $context->releaseStatement();
        return $diagnostic;
    }

    private function statementDiagnostic($context)
    {
        $reflection = new \ReflectionObject($context->driver());
        while ($reflection) {
            if ($reflection->hasProperty('PDOStatement')) {
                $property = $reflection->getProperty('PDOStatement');
                $property->setAccessible(true);
                $statement = $property->getValue($context->driver());
                if ($statement instanceof \PDOStatement) {
                    return array('sql' => $statement->queryString, 'error_info' => $statement->errorInfo());
                }
                break;
            }
            $reflection = $reflection->getParentClass();
        }
        return null;
    }

    private function exceptionState($error)
    {
        if (preg_match('/SQLSTATE\[([A-Z0-9]{5})\]/i', $error->getMessage(), $match)) return strtoupper($match[1]);
        $code = (string) $error->getCode();
        return preg_match('/\A[A-Z0-9]{5}\z/', $code) === 1 ? $code : null;
    }

    private function knownBatchError(array $diagnostic, $verb)
    {
        $message = (string) $diagnostic['error'];
        if (isset($diagnostic['statement']['error_info'][2])) {
            $message .= ' ' . $diagnostic['statement']['error_info'][2];
        }
        $state = $diagnostic['sqlstate'];
        $multipleCommands = preg_match('/multiple (?:commands|statements)|多个命令|多条命令|多条语句|无法插入多条命令到一个准备好的语句中|multi.statement/i', $message) === 1;
        if ($diagnostic['ok'] && $diagnostic['value'] === false) {
            // false 本身不是“不支持批次”的证据；必须有语句层的具体多命令诊断。
            return $state === '42601' && $multipleCommands;
        }
        if ($state === 'IM001' && preg_match('/multiple rowsets|nextRowset|多.*结果集/i', $message)) return true;
        if (in_array($state, array('42601', '0A000', 'HY000'), true)
            && $multipleCommands) return true;
        if ($state !== '42601') return false;
        // 两条单句已通过，只将明确定位第二句关键字或分号的语法错误归为批次限制。
        return preg_match('/(?:syntax error|语法错误)[\s\S]*(?:["\']' . $verb . '["\']|["\'];["\'])/i', $message) === 1;
    }
}

