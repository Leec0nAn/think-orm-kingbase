<?php
namespace KingbaseTestSuite\StoredPrograms;

/** Shared SQL fixtures. Including this file never connects to a database. */
trait ProgramFixtures
{
    protected function programRequireMode($modes)
    {
        if (!in_array($this->mode(), (array) $modes, true)) {
            $this->notApplicable('This test applies to ' . implode(', ', (array) $modes) . ' only.');
        }
    }

    protected function programRequireResultSets()
    {
        if ($this->framework() === 'thinkphp3.2.5' && $this->mode() !== 'mysql') {
            $this->notApplicable('ThinkPHP 3.2.5 Oracle and Sqlsrv drivers do not provide procedure() result collection.');
        }
    }

    protected function programCreateTable($suffix)
    {
        $ctx = $this->context();
        $name = $this->programQualifiedName($ctx->uniqueName($suffix));
        $text = $this->mode() === 'oracle' ? 'VARCHAR2(80)' : ($this->mode() === 'sqlserver' ? 'NVARCHAR(80)' : 'VARCHAR(80)');
        $sql = 'CREATE TABLE ' . $ctx->quoteIdentifier($name) . ' ('
            . $ctx->quoteIdentifier('id') . ' INT PRIMARY KEY,' . $ctx->quoteIdentifier('label') . ' ' . $text . ')';
        $ctx->executeTrackedDdl('TABLE', $name, $sql);
        return $name;
    }

    protected function programCreateProcedure($suffix, $body, $parameters, $declarations = '', $noCount = true)
    {
        $ctx = $this->context();
        $name = $this->programQualifiedName($ctx->uniqueName($suffix));
        $q = $ctx->quoteIdentifier($name);
        if ($this->mode() === 'mysql') {
            $sql = 'CREATE PROCEDURE ' . $q . '(' . $parameters . ') BEGIN ' . $body . ' END';
        } elseif ($this->mode() === 'oracle') {
            $sql = 'CREATE PROCEDURE ' . $q . ($parameters === '' ? '' : '(' . $parameters . ')')
                . ' AS ' . $declarations . ' BEGIN ' . $body . ' END;';
        } else {
            $sql = 'CREATE PROCEDURE ' . $q . ($parameters === '' ? '' : ' ' . $parameters)
                . ' AS BEGIN SET NOCOUNT ' . ($noCount ? 'ON' : 'OFF') . '; ' . $body . ' END;';
        }
        $ctx->executeTrackedDdl('PROCEDURE', $name, $sql);
        return $name;
    }

    protected function programQualifiedName($name)
    {
        // SQL Server scalar functions require a schema-qualified invocation.
        return $this->mode() === 'sqlserver' ? 'dbo.' . $name : $name;
    }

    protected function programCall($name, $arguments = '')
    {
        $name = $this->context()->quoteIdentifier($name);
        if ($this->mode() === 'mysql') return 'CALL ' . $name . '(' . $arguments . ')';
        if ($this->mode() === 'oracle') return 'BEGIN ' . $name . '(' . $arguments . '); END;';
        return 'EXEC ' . $name . ($arguments === '' ? '' : ' ' . $arguments);
    }

    protected function programSelect($value, $alias = 'id')
    {
        return 'SELECT ' . $value . ' AS ' . $this->context()->quoteIdentifier($alias)
            . ($this->mode() === 'oracle' ? ' FROM dual' : '');
    }

    protected function programRows($rows)
    {
        $out = array();
        foreach ((array) $rows as $row) {
            $values = array();
            foreach (array_values($row) as $value) {
                if ($value === null) $values[] = null;
                elseif (is_string($value) || is_numeric($value)) {
                    $text = (string) $value;
                    if (preg_match('/^[+-]?[0-9]+\.[0-9]+$/D', $text)) $text = rtrim(rtrim($text, '0'), '.');
                    $values[] = $text;
                } else $values[] = $value;
            }
            $out[] = $values;
        }
        return $out;
    }

    protected function programNonEmptySets($sets)
    {
        $this->assertTrue(is_array($sets), 'The result-set interface must return an array of result groups.');
        $out = array();
        foreach ($sets as $rows) {
            $this->assertTrue(is_array($rows), 'Each result group must contain an array of rows.');
            if (!empty($rows)) $out[] = $this->programRows($rows);
        }
        return $out;
    }

    protected function programKnownReadLimit($error)
    {
        $message = $error->getMessage();
        return preg_match('/IM001|HYC00|not\s+supported|not\s+implemented|no\s+fields|does\s+not\s+contain\s+fields|没有字段|不包含字段|不支持.*结果/i', $message) === 1;
    }

    /** A read limitation is recorded as LIMITATION by the runner, never PASS. */
    protected function programReadSets($sql, $after = null, $route = 'public')
    {
        try {
            $sets = $this->context()->readResultSets($sql, array(), $route);
        } catch (\Exception $error) {
            if (is_callable($after)) call_user_func($after);
            if (!$this->programKnownReadLimit($error)) throw $error;
            $this->recordLimitation('Result-set read or switch is not supported', array(
                'sql' => $sql, 'route' => $route, 'exception' => get_class($error),
                'code' => (string) $error->getCode(), 'message' => $error->getMessage()));
            return null;
        }
        if (is_callable($after)) call_user_func($after);
        if ($sets === null) {
            $this->recordLimitation('Public procedure interface returned null instead of result groups', array(
                'sql' => $sql, 'route' => $route, 'actual_return' => null,
                'exception_thrown' => false,
                'diagnostic' => 'See PROCEDURE_API_RETURN and STATEMENT_DIAGNOSTIC; no PDO exception is invented.'));
        }
        return $sets;
    }

    protected function programQueryBody($queries)
    {
        if ($this->mode() !== 'oracle') return array(implode('; ', $queries) . ';', '');
        $declarations = $body = '';
        foreach ($queries as $number => $query) {
            $cursor = 'c' . ($number + 1);
            $declarations .= $cursor . ' SYS_REFCURSOR; ';
            $body .= 'OPEN ' . $cursor . ' FOR ' . $query . '; DBMS_SQL.RETURN_RESULT(' . $cursor . '); ';
        }
        return array($body, $declarations);
    }

    protected function programMultiFixture($kind, $noCount = true)
    {
        $ctx = $this->context();
        $queries = array($this->programSelect('1'), $this->programSelect('2'));
        $expected = array(array(array('1')), array(array('2')));
        $table = null;
        if ($kind === 'columns') {
            $tail = $this->mode() === 'oracle' ? ' FROM dual' : '';
            $queries = array(
                'SELECT 1 AS ' . $ctx->quoteIdentifier('id') . ',\'alice\' AS ' . $ctx->quoteIdentifier('name') . $tail
                    . ' UNION ALL SELECT 2,\'bob\'' . $tail,
                'SELECT 10 AS ' . $ctx->quoteIdentifier('order_id') . ',99.50 AS ' . $ctx->quoteIdentifier('amount') . $tail);
            $expected = array(array(array('1','alice'),array('2','bob')),array(array('10','99.5')));
        } elseif ($kind === 'empty') {
            $queries[0] .= ' WHERE 1=0';
            $expected = array(array(array('2')));
        }
        list($body, $declarations) = $this->programQueryBody($queries);
        if ($kind === 'writes') {
            $table = $this->programCreateTable('mixed_t');
            $body = 'INSERT INTO ' . $ctx->quoteIdentifier($table) . ' (' . $ctx->quoteIdentifier('id') . ','
                . $ctx->quoteIdentifier('label') . ') VALUES (1,\'written\'); ' . $body;
        }
        if ($kind === 'nested') {
            list($innerBody,$innerDeclarations) = $this->programQueryBody(array($this->programSelect('2')));
            $inner = $this->programCreateProcedure('inner_rs', $innerBody, '', $innerDeclarations, $noCount);
            list($before,$beforeDeclarations) = $this->programQueryBody(array($this->programSelect('1')));
            list($last,$lastDeclarations) = $this->programQueryBody(array($this->programSelect('3')));
            if ($this->mode() === 'oracle') {
                $last = str_replace('c1', 'c2', $last);
                $lastDeclarations = str_replace('c1', 'c2', $lastDeclarations);
                $call = $ctx->quoteIdentifier($inner) . '();';
            } else $call = $this->programCall($inner) . ';';
            $body = $before . ' ' . $call . ' ' . $last;
            $declarations = $beforeDeclarations . $lastDeclarations;
            $expected = array(array(array('1')),array(array('2')),array(array('3')));
        }
        $procedure = $this->programCreateProcedure('multi_' . $kind, $body, '', $declarations, $noCount);
        return array($procedure,$expected,$table);
    }

    /** 读回结果组；读取失败时仍由 programReadSets 核对后续操作和限制。 */
    protected function programCheckMultiFixture($kind, callable $after = null)
    {
        list($procedure, $expected, $table) = $this->programMultiFixture($kind);
        $verifyAfter = $after === null ? null : function () use ($after, $table) {
            $after($table);
        };
        $sets = $this->programReadSets($this->programCall($procedure), $verifyAfter);
        if ($sets !== null) $this->assertSame($expected, $this->programNonEmptySets($sets));
        return $sets;
    }

    /** 仅列各模式的服务端输出见证；PHP 变量回写由框架用例单独选择。 */
    protected function programOutputFixtureIds($direction)
    {
        $ids = array(
            'out' => array(
                'mysql' => array('out-integer', 'out-string', 'out-null'),
                'oracle' => array('out-int-witness', 'out-string-witness', 'out-null-witness'),
                'sqlserver' => array('out-int-sql', 'out-string-sql', 'out-null-sql'),
            ),
            'inout' => array(
                'mysql' => array('inout-integer', 'inout-string'),
                'oracle' => array('inout-int-witness', 'inout-string-witness'),
                'sqlserver' => array('inout-int-sql', 'inout-string-sql'),
            ),
        );
        return $ids[$direction][$this->mode()];
    }

    protected function programAssertWritten($table)
    {
        $ctx = $this->context();
        $rows = $ctx->observe('SELECT ' . $ctx->quoteIdentifier('id') . ',' . $ctx->quoteIdentifier('label')
            . ' FROM ' . $ctx->quoteIdentifier($table) . ' ORDER BY ' . $ctx->quoteIdentifier('id'));
        $this->assertSame(array(array('1','written')), $this->programRows($rows), 'The process write must be verified separately from result-set reads.');
    }
}
