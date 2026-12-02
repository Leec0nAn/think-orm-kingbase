<?php
// Basic SQL Server procedure/function fixtures; compatible with PHP 5.6.
// The same SQL and values are used for native SQL Server and Kingbase SQL Server mode.
function routine_cases_sqlserver($backend, $prefix)
{
    if (!preg_match('/^RP[A-F0-9]{10}$/D', $prefix)) {
        throw new InvalidArgumentException('Expected a unique RP + ten hexadecimal fixture prefix');
    }
    $cases = array();
    $q = function ($name) { return '[dbo].[' . $name . ']'; };
    $object = function ($kind, $name, $sql) {
        return array('sql' => $sql, 'object' => array('kind' => $kind, 'name' => $name, 'schema' => 'dbo'));
    };
    $table = function ($name) use ($object, $q) {
        return $object('TABLE', $name, 'CREATE TABLE ' . $q($name) . ' ([id] INT PRIMARY KEY, [label] NVARCHAR(100), [amount] DECIMAL(20,2), [note] NVARCHAR(100))');
    };
    $proc = function ($name, $parameters, $body) use ($object, $q) {
        return $object('PROCEDURE', $name, 'CREATE PROCEDURE ' . $q($name) . ($parameters === '' ? '' : ' ' . $parameters) . ' AS BEGIN SET NOCOUNT ON; ' . $body . ' END;');
    };
    $base = function ($id, $category, $description, $setup, $steps) {
        return array('id' => $id, 'category' => $category, 'description' => $description, 'setup' => $setup, 'steps' => $steps);
    };

    // Creation is deliberately submitted through the framework execute() API.
    $t = $prefix . 'S01T'; $p = $prefix . 'S01P';
    $c = $base('noargs', 'creation_call', 'Create and call a no-argument procedure', array($table($t), $proc($p, '', "INSERT INTO " . $q($t) . " ([id],[label]) VALUES (1,N'无参数');")), array(array('api' => 'execute', 'sql' => 'EXEC ' . $q($p))));
    $c['verify_sql'] = 'SELECT [id],[label] FROM ' . $q($t) . ' ORDER BY [id]';
    $c['expected_rows'] = array(array('1', '无参数')); $cases[] = $c;

    $t = $prefix . 'S02T'; $p = $prefix . 'S02P';
    $c = $base('insert', 'dml', 'Insert a record from a procedure', array($table($t), $proc($p, '', "INSERT INTO " . $q($t) . " ([id],[label]) VALUES (1,N'张三');")), array(array('api' => 'execute', 'sql' => 'EXEC ' . $q($p))));
    $c['verify_sql'] = 'SELECT [id],[label] FROM ' . $q($t) . ' ORDER BY [id]';
    $c['expected_rows'] = array(array('1', '张三')); $cases[] = $c;

    $t = $prefix . 'S03T'; $p = $prefix . 'S03P';
    $c = $base('update', 'dml', 'Update only the target record', array($table($t), array('sql' => "INSERT INTO " . $q($t) . " ([id],[label]) VALUES (1,N'张三'),(2,N'保留')"), $proc($p, '', "UPDATE " . $q($t) . " SET [label]=N'李四' WHERE [id]=1;")), array(array('api' => 'execute', 'sql' => 'EXEC ' . $q($p))));
    $c['verify_sql'] = 'SELECT [id],[label] FROM ' . $q($t) . ' ORDER BY [id]';
    $c['expected_rows'] = array(array('1', '李四'), array('2', '保留')); $cases[] = $c;

    $t = $prefix . 'S04T'; $p = $prefix . 'S04P';
    $c = $base('delete', 'dml', 'Delete only the target record', array($table($t), array('sql' => "INSERT INTO " . $q($t) . " ([id],[label]) VALUES (1,N'删除'),(2,N'保留')"), $proc($p, '', 'DELETE FROM ' . $q($t) . ' WHERE [id]=1;')), array(array('api' => 'execute', 'sql' => 'EXEC ' . $q($p))));
    $c['verify_sql'] = 'SELECT [id],[label] FROM ' . $q($t) . ' ORDER BY [id]';
    $c['expected_rows'] = array(array('2', '保留')); $cases[] = $c;

    foreach (array('one' => 1, 'many' => 2, 'empty' => 0) as $shape => $count) {
        $suffix = $shape === 'one' ? 'S05' : ($shape === 'many' ? 'S06' : 'S07');
        $t = $prefix . $suffix . 'T'; $p = $prefix . $suffix . 'P';
        $where = $count === 0 ? ' WHERE [id] < 0' : ($count === 1 ? ' WHERE [id]=1' : '');
        $expected = $count === 0 ? array() : ($count === 1 ? array(array('1', '张三')) : array(array('1', '张三'), array('2', '李四')));
        $cases[] = $base('select-' . $shape, 'query', 'Read one ordinary result set: ' . $shape, array($table($t), array('sql' => "INSERT INTO " . $q($t) . " ([id],[label]) VALUES (1,N'张三'),(2,N'李四')"), $proc($p, '', 'SELECT [id],[label] FROM ' . $q($t) . $where . ' ORDER BY [id];')), array(array('api' => 'query', 'sql' => 'EXEC ' . $q($p), 'expected_rows' => $expected)));
    }

    $t = $prefix . 'S08T'; $p = $prefix . 'S08P';
    $c = $base('in-multiple', 'input', 'Integer, Unicode text, exact decimal and NULL input parameters', array($table($t), $proc($p, '@id INT,@label NVARCHAR(100),@amount DECIMAL(20,2),@note NVARCHAR(100)', 'INSERT INTO ' . $q($t) . ' ([id],[label],[amount],[note]) VALUES (@id,@label,@amount,@note);')), array(array('api' => 'execute', 'sql' => "EXEC " . $q($p) . " 7,N'张三 O''Brien',12.50,NULL")));
    $c['verify_sql'] = 'SELECT [id],[label],[amount],[note] FROM ' . $q($t) . ' ORDER BY [id]';
    $c['expected_rows'] = array(array('7', "张三 O'Brien", '12.50', null)); $cases[] = $c;

    $sqlOutputCases = array(
        array('id' => 'out-int-sql', 'suffix' => 'S09', 'declaration' => 'INT', 'body' => 'SET @value=7;', 'initial' => 'NULL', 'expected' => '7'),
        array('id' => 'out-string-sql', 'suffix' => 'S10', 'declaration' => 'NVARCHAR(100)', 'body' => "SET @value=N'输出中文';", 'initial' => 'NULL', 'expected' => '输出中文'),
        array('id' => 'out-null-sql', 'suffix' => 'S11', 'declaration' => 'NVARCHAR(100)', 'body' => 'SET @value=NULL;', 'initial' => "N'initial'", 'expected' => null),
        array('id' => 'inout-int-sql', 'suffix' => 'S12', 'declaration' => 'INT', 'body' => 'SET @value=@value+2;', 'initial' => '5', 'expected' => '7'),
        array('id' => 'inout-string-sql', 'suffix' => 'S13', 'declaration' => 'NVARCHAR(100)', 'body' => "SET @value=@value+N'-完成';", 'initial' => "N'张三'", 'expected' => '张三-完成')
    );
    foreach ($sqlOutputCases as $spec) {
        $p = $prefix . $spec['suffix'] . 'P';
        $sql = 'SET NOCOUNT ON; DECLARE @result ' . $spec['declaration'] . '; SET @result=' . $spec['initial'] . '; EXEC ' . $q($p) . ' @value=@result OUTPUT; SELECT @result AS [result];';
        $c = $base($spec['id'], strpos($spec['id'], 'inout-') === 0 ? 'input_output' : 'output', 'SQL variable output; not PHP variable write-back', array($proc($p, '@value ' . $spec['declaration'] . ' OUTPUT', $spec['body'])), array(array('api' => 'query', 'sql' => $sql, 'expected_rows' => array(array($spec['expected'])))));
        $c['transport'] = 'sql_variable'; $cases[] = $c;
    }

    $p = $prefix . 'S14P';
    $c = $base('mixed-in-out-sql', 'mixed_parameters', 'Mix IN and two OUTPUT parameters using SQL variables', array($proc($p, '@input INT,@output INT OUTPUT,@inout INT OUTPUT', 'SET @output=@input*2; SET @inout=@inout+@input;')), array(array('api' => 'query', 'sql' => 'SET NOCOUNT ON; DECLARE @out INT; DECLARE @io INT; SET @io=10; EXEC ' . $q($p) . ' @input=5,@output=@out OUTPUT,@inout=@io OUTPUT; SELECT @out AS [out_value],@io AS [inout_value];', 'expected_rows' => array(array('10', '15')))));
    $c['transport'] = 'sql_variable'; $cases[] = $c;

    $directOutputCases = array(
        array('id' => 'out-int-php', 'suffix' => 'S15', 'declaration' => 'INT', 'body' => 'SET @value=7;', 'initial' => 0, 'type' => 'int', 'expected' => '7'),
        array('id' => 'out-string-php', 'suffix' => 'S16', 'declaration' => 'NVARCHAR(100)', 'body' => "SET @value=N'输出中文';", 'initial' => '', 'type' => 'string', 'expected' => '输出中文'),
        array('id' => 'out-null-php', 'suffix' => 'S17', 'declaration' => 'NVARCHAR(100)', 'body' => 'SET @value=NULL;', 'initial' => 'initial', 'type' => 'string', 'expected' => null),
        array('id' => 'inout-int-php', 'suffix' => 'S18', 'declaration' => 'INT', 'body' => 'SET @value=@value+2;', 'initial' => 5, 'type' => 'int', 'expected' => '7'),
        array('id' => 'inout-string-php', 'suffix' => 'S19', 'declaration' => 'NVARCHAR(100)', 'body' => "SET @value=@value+N'-完成';", 'initial' => '张三', 'type' => 'string', 'expected' => '张三-完成')
    );
    // Use canonical positional procedure calls for directional PDO parameters.
    // The parameter direction is supplied by bindParam(), not an OUTPUT keyword
    // beside a rewritten named SQL marker. SQL-variable EXEC cases above remain separate.
    // https://learn.microsoft.com/en-us/sql/connect/php/using-directional-parameters
    // https://learn.microsoft.com/en-us/sql/connect/php/pdostatement-bindparam
    foreach ($directOutputCases as $spec) {
        $p = $prefix . $spec['suffix'] . 'P';
        $c = $base($spec['id'], strpos($spec['id'], 'inout-') === 0 ? 'input_output' : 'output', 'PHP variable write-back via the original framework binding path', array($proc($p, '@value ' . $spec['declaration'] . ' OUTPUT', $spec['body'])), array(array('api' => 'out_bind', 'sql' => '{CALL ' . $q($p) . '(?)}', 'out_spec' => array(0 => array('value' => $spec['initial'], 'type' => $spec['type'], 'length' => 100)), 'expected_out' => array(0 => $spec['expected']))));
        $c['transport'] = 'php_variable'; $cases[] = $c;
    }

    $p = $prefix . 'S20P';
    $c = $base('mixed-in-out-php', 'mixed_parameters', 'IN plus OUT and INOUT parameters returned to PHP variables', array($proc($p, '@input INT,@output INT OUTPUT,@inout INT OUTPUT', 'SET @output=@input*2; SET @inout=@inout+@input;')), array(array('api' => 'out_bind', 'sql' => '{CALL ' . $q($p) . '(?,?,?)}', 'bind' => array(0 => 5), 'out_spec' => array(1 => array('value' => 0, 'type' => 'int', 'length' => 100), 2 => array('value' => 10, 'type' => 'int', 'length' => 100)), 'expected_out' => array(1 => '10', 2 => '15'))));
    $c['transport'] = 'php_variable'; $cases[] = $c;

    $cases[] = $base('missing-procedure', 'error', 'Calling a procedure that does not exist must report an error', array(), array(array('api' => 'execute', 'sql' => 'EXEC ' . $q($prefix . 'S21P'), 'expected_error' => true)));
    $p = $prefix . 'S22P';
    $cases[] = $base('missing-parameter', 'error', 'A required IN parameter is omitted', array($proc($p, '@required INT', 'DECLARE @copy INT; SET @copy=@required;')), array(array('api' => 'execute', 'sql' => 'EXEC ' . $q($p), 'expected_error' => true)));
    $t = $prefix . 'S23T'; $p = $prefix . 'S23P';
    $c = $base('duplicate-error', 'error', 'A duplicate primary key inside a procedure must reach the caller', array($table($t), $proc($p, '', "INSERT INTO " . $q($t) . " ([id],[label]) VALUES (1,N'first'); INSERT INTO " . $q($t) . " ([id],[label]) VALUES (1,N'duplicate');")), array(array('api' => 'execute', 'sql' => 'EXEC ' . $q($p), 'expected_error' => true)));
    // An independent read records partial writes; it is not a claim that every DB rolls the batch back.
    $c['observe_sql'] = 'SELECT [id],[label] FROM ' . $q($t) . ' ORDER BY [id]'; $cases[] = $c;

    $f = $prefix . 'S24F';
    $cases[] = $base('function-noargs', 'scalar_function', 'Create and query a no-argument scalar database function', array($object('FUNCTION', $f, 'CREATE FUNCTION ' . $q($f) . '() RETURNS INT AS BEGIN RETURN 7; END;')), array(array('api' => 'query', 'sql' => 'SELECT ' . $q($f) . '() AS [result]', 'expected_rows' => array(array('7')))));
    $f = $prefix . 'S25F';
    $cases[] = $base('function-input', 'scalar_function', 'Query a scalar function with two IN arguments', array($object('FUNCTION', $f, 'CREATE FUNCTION ' . $q($f) . '(@a INT,@b INT) RETURNS INT AS BEGIN RETURN @a+@b; END;')), array(array('api' => 'query', 'sql' => 'SELECT ' . $q($f) . '(5,2) AS [result]', 'expected_rows' => array(array('7')))));
    $f = $prefix . 'S26F';
    $cases[] = $base('function-null', 'scalar_function', 'Query a scalar function with NULL input and NULL return', array($object('FUNCTION', $f, 'CREATE FUNCTION ' . $q($f) . '(@value INT) RETURNS INT AS BEGIN RETURN @value+1; END;')), array(array('api' => 'query', 'sql' => 'SELECT ' . $q($f) . '(NULL) AS [result]', 'expected_rows' => array(array(null)))));

    $t = $prefix . 'S27T';
    $c = $base('anonymous-block-dml', 'anonymous_batch', 'Execute a SQL Server BEGIN/END batch with a local variable and DML', array($table($t)), array(array('api' => 'execute', 'sql' => 'DECLARE @value INT; BEGIN SET @value=5+2; INSERT INTO ' . $q($t) . " ([id],[label]) VALUES (@value,N'局部变量'); END;")));
    $c['verify_sql'] = 'SELECT [id],[label] FROM ' . $q($t) . ' ORDER BY [id]';
    $c['expected_rows'] = array(array('7', '局部变量')); $cases[] = $c;
    $t = $prefix . 'S28T'; $p = $prefix . 'S28P';
    $c = $base('anonymous-block-call', 'anonymous_batch', 'Call an existing procedure inside a SQL Server BEGIN/END batch', array($table($t), $proc($p, '@value INT', 'INSERT INTO ' . $q($t) . " ([id],[label]) VALUES (@value,N'块中调用');")), array(array('api' => 'execute', 'sql' => 'DECLARE @value INT; BEGIN SET @value=7; EXEC ' . $q($p) . ' @value; END;')));
    $c['verify_sql'] = 'SELECT [id],[label] FROM ' . $q($t) . ' ORDER BY [id]';
    $c['expected_rows'] = array(array('7', '块中调用')); $cases[] = $c;

    // Separate server-side assignment from client result-set delivery. These cases
    // receive OUTPUT values in T-SQL variables and persist them to unique witness
    // tables. They prove neither query() result delivery nor PHP variable write-back.
    $witnessIndex = 29;
    foreach ($sqlOutputCases as $spec) {
        $suffix = 'S' . $witnessIndex++;
        $t = $prefix . $suffix . 'T'; $p = $prefix . $suffix . 'P';
        $numeric = $spec['declaration'] === 'INT';
        $column = $numeric ? '[amount]' : '[label]';
        $sql = 'SET NOCOUNT ON; DECLARE @result ' . $spec['declaration'] . '; SET @result=' . $spec['initial'] . '; EXEC ' . $q($p) . ' @value=@result OUTPUT; INSERT INTO ' . $q($t) . ' ([id],' . $column . ') VALUES (1,@result);';
        $c = $base(str_replace('-sql', '-witness', $spec['id']), strpos($spec['id'], 'inout-') === 0 ? 'input_output' : 'output', 'Server-side OUTPUT assignment persisted to an independent-read witness table; not query delivery or PHP write-back', array($table($t), $proc($p, '@value ' . $spec['declaration'] . ' OUTPUT', $spec['body'])), array(array('api' => 'execute', 'sql' => $sql)));
        $c['transport'] = 'server_witness';
        $c['verify_sql'] = 'SELECT [id],' . ($numeric ? 'CAST([amount] AS INT)' : '[label]') . ' FROM ' . $q($t) . ' ORDER BY [id]';
        $c['expected_rows'] = array(array('1', $spec['expected']));
        $cases[] = $c;
    }
    $t = $prefix . 'S34T'; $p = $prefix . 'S34P';
    $c = $base('mixed-in-out-witness', 'mixed_parameters', 'Persist both OUT and INOUT values to distinguish server assignment from client result reading', array($table($t), $proc($p, '@input INT,@output INT OUTPUT,@inout INT OUTPUT', 'SET @output=@input*2; SET @inout=@inout+@input;')), array(array('api' => 'execute', 'sql' => 'SET NOCOUNT ON; DECLARE @out INT; DECLARE @io INT; SET @io=10; EXEC ' . $q($p) . ' @input=5,@output=@out OUTPUT,@inout=@io OUTPUT; INSERT INTO ' . $q($t) . ' ([id],[amount]) VALUES (@io,@out);')));
    $c['transport'] = 'server_witness';
    $c['verify_sql'] = 'SELECT [id],CAST([amount] AS INT) FROM ' . $q($t) . ' ORDER BY [id]';
    $c['expected_rows'] = array(array('15', '10'));
    $cases[] = $c;

    return $cases;
}
