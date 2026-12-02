<?php
// Oracle-native syntax shared by native Oracle and Kingbase Oracle mode.
// The definitions are test data only; including this file executes no SQL.
// PHP 5.6 compatible. All object names are generated from a validated run prefix.

function routine_oracle_table_case($prefix, $suffix, $id, $category, $description)
{
    $table = $prefix . '_' . $suffix . '_T';
    $procedure = $prefix . '_' . $suffix . '_P';
    return array(
        'id' => $id,
        'category' => $category,
        'description' => $description,
        'names' => array('table' => $table, 'procedure' => $procedure),
        'setup' => array(array(
            'sql' => 'CREATE TABLE "' . $table . '" ("ID" NUMBER(10) PRIMARY KEY, "LABEL" VARCHAR2(100), "AMOUNT" NUMBER(20,6), "NOTE" VARCHAR2(100))',
            'object' => array('kind' => 'TABLE', 'name' => $table),
        )),
        'steps' => array(),
    );
}

function routine_oracle_add_procedure(&$case, $parameters, $body)
{
    $name = $case['names']['procedure'];
    $case['setup'][] = array(
        'sql' => 'CREATE PROCEDURE "' . $name . '"' . $parameters . ' AS ' . $body,
        'object' => array('kind' => 'PROCEDURE', 'name' => $name),
    );
}

function routine_cases_oracle($backend, $prefix)
{
    if (!preg_match('/^[A-Z][A-Z0-9_]{5,17}$/D', $prefix)) {
        throw new InvalidArgumentException('Unsafe Oracle fixture prefix');
    }
    $cases = array();

    $case = routine_oracle_table_case($prefix, '01', 'noargs', 'call', '通过框架创建并调用无参数过程，独立连接确认写入');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'noargs\'); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(1, 'noargs'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '02', 'insert', 'dml', '过程新增一条包含中文的记录');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'张三\'); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(1, '张三'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '03', 'update', 'dml', '过程更新目标记录，不改其他记录');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'张三\')');
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (2,\'保留\')');
    routine_oracle_add_procedure($case, '', 'BEGIN UPDATE ' . $t . ' SET "LABEL"=\'李四\' WHERE "ID"=1; END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(1, '李四'), array(2, '保留'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '04', 'delete', 'dml', '过程删除目标记录，保留其他记录');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'删除\')');
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (2,\'保留\')');
    routine_oracle_add_procedure($case, '', 'BEGIN DELETE FROM ' . $t . ' WHERE "ID"=1; END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(2, '保留'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '05', 'select-into', 'query', '过程内SELECT INTO取得一条记录，并写见证行核对；不是客户端结果集读取');
    $case['transport'] = 'server_witness';
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'查询源\')');
    routine_oracle_add_procedure($case, '', 'v VARCHAR2(100); BEGIN SELECT "LABEL" INTO v FROM ' . $t . ' WHERE "ID"=1; INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (2,v); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(1, '查询源'), array(2, '查询源'));
    $cases[] = $case;

    $cases[] = array(
        'id' => 'ordinary-result-set', 'category' => 'query',
        'description' => 'Oracle过程不能用MySQL式裸SELECT直接交付普通结果集',
        'boundary' => true,
        'reason' => 'Oracle的过程查询数据需要OUT游标或隐式结果等返回方式；本轮标量参数基础用例不将这些不同机制伪装为普通SELECT过程。',
        'setup' => array(), 'steps' => array(),
    );

    $case = routine_oracle_table_case($prefix, '06', 'in-integer', 'in', '传入一个整数IN参数，核对数据库接收到的值');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '(a IN NUMBER)', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (a,\'integer\'); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(7); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(7, 'integer'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '07', 'in-multiple-types', 'in', '多个IN参数：整数、中文及单引号文本、精确小数、NULL');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '(a IN NUMBER,b IN VARCHAR2,c IN NUMBER,d IN VARCHAR2)', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL","AMOUNT","NOTE") VALUES (a,b,c,d); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(7,\'张三 O\'\'Brien\',12.50,NULL); END;');
    // Numeric equality avoids confusing equivalent decimal display scales with wrong stored values.
    $case['verify_sql'] = 'SELECT "ID","LABEL",CASE WHEN "AMOUNT"=12.50 THEN 1 ELSE 0 END,"NOTE" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(7, "张三 O'Brien", 1, null));
    $cases[] = $case;

    $outputs = array(
        'int' => array('sqltype' => 'NUMBER', 'assign' => '7', 'expected' => 7, 'type' => 'int'),
        'string' => array('sqltype' => 'VARCHAR2', 'assign' => "'输出文本'", 'expected' => '输出文本', 'type' => 'string'),
        'null' => array('sqltype' => 'VARCHAR2', 'assign' => 'NULL', 'expected' => null, 'type' => 'string'),
    );
    $index = 8;
    foreach ($outputs as $name => $output) {
        $case = routine_oracle_table_case($prefix, sprintf('%02d', $index++), 'out-' . $name . '-witness', 'out', 'OUT ' . $name . '输出由匿名块局部变量接收并写见证表；不是PHP变量回写');
        $case['transport'] = 'server_witness';
        $t = '"' . $case['names']['table'] . '"';
        $p = '"' . $case['names']['procedure'] . '"';
        routine_oracle_add_procedure($case, '(a OUT ' . $output['sqltype'] . ')', 'BEGIN a := ' . $output['assign'] . '; END;');
        $column = $name === 'int' ? '"AMOUNT"' : '"LABEL"';
        $variableType = $name === 'int' ? 'NUMBER' : 'VARCHAR2(100)';
        $case['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE v ' . $variableType . '; BEGIN ' . $p . '(v); INSERT INTO ' . $t . ' ("ID",' . $column . ') VALUES (1,v); END;');
        $case['verify_sql'] = 'SELECT "ID",' . ($name === 'int' ? 'CASE WHEN "AMOUNT"=7 THEN 1 ELSE 0 END' : '"LABEL"') . ' FROM ' . $t . ' ORDER BY "ID"';
        $case['expected_rows'] = array(array(1, $name === 'int' ? 1 : $output['expected']));
        $cases[] = $case;

        $case = routine_oracle_table_case($prefix, sprintf('%02d', $index++), 'out-' . $name . '-php', 'out', '通过框架公开statement入口验证OUT ' . $name . '真实回写；SQL NUMBER也使用PHP字符串输出缓冲及显式长度');
        $case['transport'] = 'php_variable';
        $case['frameworks'] = array('orm');
        $p = '"' . $case['names']['procedure'] . '"';
        routine_oracle_add_procedure($case, '(a OUT ' . $output['sqltype'] . ')', 'BEGIN a := ' . $output['assign'] . '; END;');
        $case['steps'][] = array(
            'api' => 'out_bind', 'sql' => 'BEGIN ' . $p . '(:a); END;',
            // PDO_OCI output buffers are initialized strings, including SQL NUMBER outputs.
            'out_spec' => array('a' => array('value' => $name === 'null' ? 'sentinel' : '', 'type' => 'string', 'length' => 100)),
            'expected_out' => array('a' => $output['expected']),
        );
        $cases[] = $case;
    }

    foreach (array('int', 'string') as $type) {
        $isInt = $type === 'int';
        $sqlType = $isInt ? 'NUMBER' : 'VARCHAR2';
        $assign = $isInt ? 'a + 2' : "a || '_done'";
        $initial = $isInt ? '5' : "'start'";
        $expected = $isInt ? 7 : 'start_done';
        $case = routine_oracle_table_case($prefix, sprintf('%02d', $index++), 'inout-' . $type . '-witness', 'inout', 'INOUT ' . $type . '在数据库局部变量中修改后写见证表');
        $case['transport'] = 'server_witness';
        $t = '"' . $case['names']['table'] . '"';
        $p = '"' . $case['names']['procedure'] . '"';
        routine_oracle_add_procedure($case, '(a IN OUT ' . $sqlType . ')', 'BEGIN a := ' . $assign . '; END;');
        $column = $isInt ? '"AMOUNT"' : '"LABEL"';
        $case['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE v ' . ($isInt ? 'NUMBER' : 'VARCHAR2(100)') . ' := ' . $initial . '; BEGIN ' . $p . '(v); INSERT INTO ' . $t . ' ("ID",' . $column . ') VALUES (1,v); END;');
        $case['verify_sql'] = 'SELECT "ID",' . ($isInt ? 'CASE WHEN "AMOUNT"=7 THEN 1 ELSE 0 END' : '"LABEL"') . ' FROM ' . $t . ' ORDER BY "ID"';
        $case['expected_rows'] = array(array(1, $isInt ? 1 : $expected));
        $cases[] = $case;

        $case = routine_oracle_table_case($prefix, sprintf('%02d', $index++), 'inout-' . $type . '-php', 'inout', '通过框架公开statement入口核对INOUT ' . $type . '回写；SQL NUMBER也使用PHP字符串输出缓冲及显式长度');
        $case['transport'] = 'php_variable';
        $case['frameworks'] = array('orm');
        $p = '"' . $case['names']['procedure'] . '"';
        routine_oracle_add_procedure($case, '(a IN OUT ' . $sqlType . ')', 'BEGIN a := ' . $assign . '; END;');
        $case['steps'][] = array('api' => 'out_bind', 'sql' => 'BEGIN ' . $p . '(:a); END;', 'out_spec' => array('a' => array('value' => $isInt ? '5' : 'start', 'type' => 'string', 'length' => 100)), 'expected_out' => array('a' => $expected));
        $cases[] = $case;
    }

    $case = routine_oracle_table_case($prefix, '20', 'mixed-in-out-witness', 'mixed', '同一过程包含IN、OUT、INOUT，分别核对参数位置与输出值');
    $case['transport'] = 'server_witness';
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '(a IN NUMBER,b OUT NUMBER,c IN OUT VARCHAR2)', "BEGIN b := a + 2; c := c || '_done'; END;");
    $case['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE v NUMBER; s VARCHAR2(100) := \'start\'; BEGIN ' . $p . '(5,v,s); INSERT INTO ' . $t . ' ("ID","LABEL","AMOUNT") VALUES (1,s,v); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL",CASE WHEN "AMOUNT"=7 THEN 1 ELSE 0 END FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(1, 'start_done', 1));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '21', 'mixed-in-out-php', 'mixed', '使用框架公开statement入口检查IN、OUT、INOUT参数不串位；SQL NUMBER输出使用PHP字符串缓冲');
    $case['transport'] = 'php_variable';
    $case['frameworks'] = array('orm');
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '(a IN NUMBER,b OUT NUMBER,c IN OUT VARCHAR2)', "BEGIN b := a + 2; c := c || '_done'; END;");
    $case['steps'][] = array('api' => 'out_bind', 'sql' => 'BEGIN ' . $p . '(:a,:b,:c); END;', 'bind' => array('a' => 5), 'out_spec' => array('b' => array('value' => '', 'type' => 'string', 'length' => 100), 'c' => array('value' => 'start', 'type' => 'string', 'length' => 100)), 'expected_out' => array('b' => 7, 'c' => 'start_done'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '22', 'missing-procedure', 'error', '调用不存在的过程，应实际报告错误');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN "' . $prefix . '_MISSING_P"(); END;', 'expected_error' => true);
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '23', 'missing-parameter', 'error', '缺少必需IN参数，应实际报告错误');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '(a IN NUMBER)', 'BEGIN INSERT INTO ' . $t . ' ("ID") VALUES (a); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;', 'expected_error' => true);
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '24', 'duplicate-key-error', 'error', '过程内部发生重复主键错误，调用端应收到真实错误');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    $case['setup'][] = array('sql' => 'INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'existing\')');
    routine_oracle_add_procedure($case, '', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'duplicate\'); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(); END;', 'expected_error' => true);
    $cases[] = $case;

    $functions = array(
        array('suffix' => '25', 'id' => 'function-noargs', 'parameters' => '', 'expression' => '7', 'call' => '()', 'expected' => 7),
        array('suffix' => '26', 'id' => 'function-input', 'parameters' => '(a IN NUMBER,b IN NUMBER)', 'expression' => 'a + b', 'call' => '(5,2)', 'expected' => 7),
        array('suffix' => '27', 'id' => 'function-null', 'parameters' => '(a IN NUMBER)', 'expression' => 'a + 2', 'call' => '(NULL)', 'expected' => null),
    );
    foreach ($functions as $function) {
        $name = $prefix . '_' . $function['suffix'] . '_F';
        $cases[] = array(
            'id' => $function['id'], 'category' => 'function', 'description' => '通过通用执行接口创建标量函数，再通过query读取其返回值',
            'setup' => array(array('sql' => 'CREATE FUNCTION "' . $name . '"' . $function['parameters'] . ' RETURN NUMBER AS BEGIN RETURN ' . $function['expression'] . '; END;', 'object' => array('kind' => 'FUNCTION', 'name' => $name))),
            'steps' => array(array('api' => 'query', 'sql' => 'SELECT "' . $name . '"' . $function['call'] . ' AS "RESULT" FROM DUAL', 'expected_rows' => array(array($function['expected'])))),
        );
    }

    $case = routine_oracle_table_case($prefix, '28', 'anonymous-dml', 'anonymous', '通过execute提交匿名块，直接执行一条INSERT');
    $t = '"' . $case['names']['table'] . '"';
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (1,\'anonymous\'); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(1, 'anonymous'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '29', 'anonymous-local-variable', 'anonymous', '匿名块声明局部变量、计算并将值写入见证表');
    $t = '"' . $case['names']['table'] . '"';
    $case['steps'][] = array('api' => 'execute', 'sql' => 'DECLARE v NUMBER := 5; BEGIN v := v + 2; INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (v,\'local-variable\'); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(7, 'local-variable'));
    $cases[] = $case;

    $case = routine_oracle_table_case($prefix, '30', 'anonymous-call-procedure', 'anonymous', '匿名块调用已创建的带IN参数过程');
    $t = '"' . $case['names']['table'] . '"';
    $p = '"' . $case['names']['procedure'] . '"';
    routine_oracle_add_procedure($case, '(a IN NUMBER)', 'BEGIN INSERT INTO ' . $t . ' ("ID","LABEL") VALUES (a,\'anonymous-call\'); END;');
    $case['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN ' . $p . '(7); END;');
    $case['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $case['expected_rows'] = array(array(7, 'anonymous-call'));
    $cases[] = $case;

    return $cases;
}
