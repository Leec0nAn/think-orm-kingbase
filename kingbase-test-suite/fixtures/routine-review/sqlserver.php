<?php
// SQL Server review matrix: original SQL on native and Kingbase, PHP 5.6 compatible.
// BEGIN/END below is a T-SQL batch, not an Oracle PL/SQL anonymous block.
// JSON_MODIFY/JSON_VALUE are SQL Server functions; JSON_INSERT is not substituted.
// https://learn.microsoft.com/en-us/sql/t-sql/functions/json-modify-transact-sql
function review_cases_sqlserver($backend, $prefix)
{
    if (!preg_match('/^RP[A-F0-9]{10}$/D', $prefix)) throw new InvalidArgumentException('Unsafe review prefix');
    $cases = array();
    $q = function ($name) { return '[dbo].[' . $name . ']'; };
    $obj = function ($kind, $name, $sql) { return array('sql' => $sql, 'object' => array('kind' => $kind, 'name' => $name, 'schema' => 'dbo')); };
    $table = function ($name) use ($obj, $q) {
        return $obj('TABLE', $name, 'CREATE TABLE ' . $q($name) . ' ([id] INT PRIMARY KEY,[label] NVARCHAR(100),[amount] DECIMAL(20,6),[payload] NVARCHAR(MAX))');
    };
    $proc = function ($name, $params, $body) use ($obj, $q) {
        return $obj('PROCEDURE', $name, 'CREATE PROCEDURE ' . $q($name) . ($params === '' ? '' : ' ' . $params) . ' AS BEGIN SET NOCOUNT ON; ' . $body . ' END;');
    };
    $new = function ($index, $id, $category, $description) use ($prefix) {
        $stem = $prefix . 'R' . sprintf('%02d', $index);
        return array(array('id' => 'review-' . $id, 'category' => $category, 'description' => $description, 'setup' => array(), 'steps' => array()), $stem . 'T', $stem . 'P', $stem . 'F', $stem . 'W');
    };
    $seed = function ($name) use ($q) { return array('sql' => 'INSERT INTO ' . $q($name) . " ([id],[label],[amount]) VALUES (1,N'张三',7),(2,N'李四',3)"); };
    $verify = function (&$c, $t, $expected) use ($q) { $c['verify_sql'] = 'SELECT [id],[label],CAST([amount] AS INT) FROM ' . $q($t) . ' ORDER BY [id]'; $c['expected_rows'] = $expected; };

    list($c, $t) = $new(1, 'batch-insert', 'anonymous_batch_dml', 'T-SQL局部变量语句块新增记录，独立连接验证');
    $c['setup'][] = $table($t);
    $c['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE @id INT; BEGIN SET @id=7; INSERT INTO ' . $q($t) . " ([id],[label],[amount]) VALUES (@id,N'新增',12); END;");
    $verify($c, $t, array(array('7', '新增', '12'))); $cases[] = $c;

    list($c, $t) = $new(2, 'batch-update', 'anonymous_batch_dml', 'T-SQL语句块只更新目标记录');
    $c['setup'] = array($table($t), $seed($t));
    $c['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE @id INT; BEGIN SET @id=1; UPDATE ' . $q($t) . " SET [label]=N'更新',[amount]=[amount]+2 WHERE [id]=@id; END;");
    $verify($c, $t, array(array('1', '更新', '9'), array('2', '李四', '3'))); $cases[] = $c;

    list($c, $t) = $new(3, 'batch-delete', 'anonymous_batch_dml', 'T-SQL语句块只删除目标记录');
    $c['setup'] = array($table($t), $seed($t));
    $c['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE @id INT; BEGIN SET @id=1; DELETE FROM ' . $q($t) . ' WHERE [id]=@id; END;');
    $verify($c, $t, array(array('2', '李四', '3'))); $cases[] = $c;

    list($c) = $new(4, 'batch-query-variable', 'anonymous_batch_query', 'T-SQL语句块计算局部变量并通过单个SELECT返回');
    $c['steps'][] = array('api' => 'query', 'sql' => 'DECLARE @value INT; BEGIN SET @value=5+2; SELECT @value AS [result]; END;', 'expected_rows' => array(array('7')));
    $cases[] = $c;

    list($c, $t) = $new(5, 'batch-bound-in', 'anonymous_batch_input', '绑定整数与中文字符串进入T-SQL语句块，不在SQL中替换字面量');
    $c['setup'][] = $table($t);
    $c['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE @id INT; BEGIN SET @id=:input_id; INSERT INTO ' . $q($t) . ' ([id],[label],[amount]) VALUES (@id,:input_label,12); END;', 'bind' => array('input_id' => array(7, PDO::PARAM_INT), 'input_label' => array('绑定中文', PDO::PARAM_STR)));
    $verify($c, $t, array(array('7', '绑定中文', '12'))); $cases[] = $c;

    list($c, $t) = $new(6, 'batch-inout-witness', 'anonymous_batch_variable', '语句块局部变量由5增加到7后写见证表，不称PHP输出回写');
    $c['transport'] = 'server_witness'; $c['setup'][] = $table($t);
    $c['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE @value INT; BEGIN SET @value=5; SET @value=@value+2; INSERT INTO ' . $q($t) . " ([id],[label],[amount]) VALUES (1,N'局部计算',@value); END;");
    $verify($c, $t, array(array('1', '局部计算', '7'))); $cases[] = $c;

    list($c, $t, $p) = $new(7, 'procedure-select-then-insert', 'procedure_query_dml', '过程SELECT计算原有记录总额，然后INSERT计算结果');
    $c['setup'] = array($table($t), $seed($t), $proc($p, '', 'DECLARE @total INT; SELECT @total=SUM([amount]) FROM ' . $q($t) . '; INSERT INTO ' . $q($t) . " ([id],[label],[amount]) VALUES (3,N'查询结果',@total);"));
    $c['steps'][] = array('api' => 'execute', 'sql' => 'EXEC ' . $q($p));
    $verify($c, $t, array(array('1', '张三', '7'), array('2', '李四', '3'), array('3', '查询结果', '10'))); $cases[] = $c;

    list($c, $t, $p) = $new(8, 'procedure-inout-dml-witness', 'procedure_parameters_dml', '过程IN与OUTPUT结合DML，SQL局部变量接收返回值并持久验证');
    $c['transport'] = 'server_witness';
    $c['setup'] = array($table($t), $proc($p, '@step INT,@total INT OUTPUT', 'SET @total=@total+@step; INSERT INTO ' . $q($t) . " ([id],[label],[amount]) VALUES (@total,N'过程写入',@total);"));
    $c['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE @total INT; BEGIN SET @total=10; EXEC ' . $q($p) . ' @step=5,@total=@total OUTPUT; INSERT INTO ' . $q($t) . " ([id],[label],[amount]) VALUES (99,N'输出见证',@total); END;");
    $verify($c, $t, array(array('15', '过程写入', '15'), array('99', '输出见证', '15'))); $cases[] = $c;

    list($c, $t, $p) = $new(9, 'procedure-inout-dml-php', 'procedure_parameters_dml', '同类IN/OUTPUT过程同时验证实际DML与PHP变量直接回写');
    $c['transport'] = 'php_variable'; $c['frameworks'] = array('orm');
    $c['setup'] = array($table($t), $proc($p, '@step INT,@total INT OUTPUT', 'SET @total=@total+@step; INSERT INTO ' . $q($t) . " ([id],[label],[amount]) VALUES (@total,N'过程写入',@total);"));
    $c['steps'][] = array('api' => 'out_bind', 'sql' => '{CALL ' . $q($p) . '(?,?)}', 'bind' => array(0 => 5), 'out_spec' => array(1 => array('value' => 10, 'type' => 'int', 'length' => 100)), 'expected_out' => array(1 => '15'));
    $verify($c, $t, array(array('15', '过程写入', '15'))); $cases[] = $c;

    // A scalar UDF reads its own fixture table; writes remain in caller SQL.
    $lookupSetup = function ($t, $f) use ($table, $seed, $obj, $q) {
        return array($table($t), $seed($t), $obj('FUNCTION', $f, 'CREATE FUNCTION ' . $q($f) . '(@id INT) RETURNS INT AS BEGIN DECLARE @value INT; SELECT @value=CAST([amount] AS INT) FROM ' . $q($t) . ' WHERE [id]=@id; RETURN @value; END;'));
    };
    list($c, $t, $p, $f) = $new(10, 'function-lookup-select', 'scalar_function_query', '调用查表自定义函数，并验证NULL输入及不存在的记录');
    $c['setup'] = $lookupSetup($t, $f);
    $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT ' . $q($f) . '(1) AS [existing],' . $q($f) . '(NULL) AS [null_input],' . $q($f) . '(99) AS [missing]', 'expected_rows' => array(array('7', null, null)));
    $cases[] = $c;

    list($c, $t, $p, $f) = $new(11, 'function-text-input', 'scalar_function_input', '自定义函数接收中文字符串和NULL，返回文本');
    $c['setup'][] = $obj('FUNCTION', $f, 'CREATE FUNCTION ' . $q($f) . "(@value NVARCHAR(100)) RETURNS NVARCHAR(100) AS BEGIN RETURN @value+N'-完成'; END;");
    $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT ' . $q($f) . '(N\'张三\') AS [text_value],' . $q($f) . '(NULL) AS [null_value]', 'expected_rows' => array(array('张三-完成', null)));
    $cases[] = $c;

    foreach (array('insert' => 12, 'update' => 13, 'delete' => 14, 'where' => 15) as $action => $index) {
        list($c, $t, $p, $f, $w) = $new($index, 'function-in-' . $action, 'scalar_function_' . ($action === 'where' ? 'query' : 'dml'), '在' . strtoupper($action) . ' SQL中调用只读查表自定义函数');
        $c['setup'] = $lookupSetup($t, $f);
        if ($action === 'where') {
            $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT [id],[label] FROM ' . $q($t) . ' WHERE CAST([amount] AS INT)=' . $q($f) . '(1) ORDER BY [id]', 'expected_rows' => array(array('1', '张三')));
        } else {
            $c['setup'][] = $table($w);
            if ($action === 'insert') {
                $sql = 'INSERT INTO ' . $q($w) . ' ([id],[label],[amount]) VALUES (' . $q($f) . "(1),N'函数新增'," . $q($f) . '(1))';
                $expected = array(array('7', '函数新增', '7'));
            } elseif ($action === 'update') {
                $c['setup'][] = array('sql' => 'INSERT INTO ' . $q($w) . " ([id],[label],[amount]) VALUES (2,N'函数修改',3)");
                $sql = 'UPDATE ' . $q($w) . ' SET [amount]=' . $q($f) . '(1) WHERE [id]=2';
                $expected = array(array('2', '函数修改', '7'));
            } else {
                $c['setup'][] = array('sql' => 'INSERT INTO ' . $q($w) . " ([id],[label],[amount]) VALUES (7,N'删除',7),(2,N'保留',3)");
                $sql = 'DELETE FROM ' . $q($w) . ' WHERE [id]=' . $q($f) . '(1)';
                $expected = array(array('2', '保留', '3'));
            }
            $c['steps'][] = array('api' => 'execute', 'sql' => $sql);
            $verify($c, $w, $expected);
        }
        $cases[] = $c;
    }

    list($c) = $new(16, 'json-modify-query', 'builtin_function_json', 'SQL Server JSON_MODIFY简单调用：修改已有属性和插入新属性，非JSON_INSERT等价替换');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT JSON_VALUE(JSON_MODIFY(N'{\"city\":\"beijing\"}','$.city',N'shanghai'),'$.city') AS [city],JSON_VALUE(JSON_MODIFY(N'{}','$.count',2),'$.count') AS [count_value]", 'expected_rows' => array(array('shanghai', '2')));
    $cases[] = $c;

    list($c, $t) = $new(17, 'json-modify-bound-update', 'builtin_function_json_dml', '绑定字符串更新JSON文本，再由独立查询验证提取值');
    $c['setup'] = array($table($t), array('sql' => 'INSERT INTO ' . $q($t) . " ([id],[payload]) VALUES (1,N'{\"city\":\"beijing\"}')"));
    $c['steps'][] = array('api' => 'execute', 'sql' => 'UPDATE ' . $q($t) . " SET [payload]=JSON_MODIFY([payload],'$.city',:city) WHERE [id]=1", 'bind' => array('city' => array('shanghai', PDO::PARAM_STR)));
    $c['verify_sql'] = 'SELECT JSON_VALUE([payload],\'$.city\') AS [city],ISJSON([payload]) AS [is_json] FROM ' . $q($t) . ' WHERE [id]=1';
    $c['expected_rows'] = array(array('shanghai', '1')); $cases[] = $c;

    list($c, $t) = $new(18, 'json-modify-literal-update', 'builtin_function_json_dml', '两框架共有的JSON_MODIFY字面值更新，不依赖raw接口绑定数组');
    $c['setup'] = array($table($t), array('sql' => 'INSERT INTO ' . $q($t) . " ([id],[payload]) VALUES (1,N'{\"city\":\"beijing\"}')"));
    $c['steps'][] = array('api' => 'execute', 'sql' => 'UPDATE ' . $q($t) . " SET [payload]=JSON_MODIFY([payload],'$.city',N'shanghai') WHERE [id]=1");
    $c['verify_sql'] = 'SELECT JSON_VALUE([payload],\'$.city\') AS [city],ISJSON([payload]) AS [is_json] FROM ' . $q($t) . ' WHERE [id]=1';
    $c['expected_rows'] = array(array('shanghai', '1')); $cases[] = $c;

    list($c, $t, $p) = $new(19, 'sqlserver-exec-named-in', 'procedure_bound_input',
        '单条 SQL Server EXEC 绑定整数和文本 IN 参数，由独立连接核对存值');
    $c['frameworks'] = array('orm');
    $c['setup'] = array($table($t), $proc($p, '@id INT,@label NVARCHAR(100)',
        'INSERT INTO ' . $q($t) . ' ([id],[label],[amount]) VALUES (@id,@label,12);'));
    $c['steps'][] = array('api' => 'execute', 'sql' => 'EXEC ' . $q($p) . ' :input_id, :input_label',
        'bind' => array('input_id' => array(7, PDO::PARAM_INT), 'input_label' => array('绑定文本', PDO::PARAM_STR)));
    $verify($c, $t, array(array('7', '绑定文本', '12'))); $cases[] = $c;

    return $cases;
}
