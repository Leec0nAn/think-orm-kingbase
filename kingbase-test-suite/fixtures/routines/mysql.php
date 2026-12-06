<?php
// Basic MySQL stored-object cases. No framework or driver compensation here.
// Compatible with PHP 5.6; each case owns only its uniquely named objects.
function routine_cases_mysql($backend, $prefix)
{
    if (!preg_match('/^RP[A-F0-9]{10}$/D', $prefix)) {
        throw new InvalidArgumentException('Unexpected routine fixture prefix');
    }
    $cases = array();
    $number = 0;
    $base = function ($id, $category, $description, $withTable) use ($prefix, &$number) {
        ++$number;
        $stem = $prefix . '_' . sprintf('%02d', $number);
        $case = array('id' => $id, 'category' => $category, 'description' => $description,
            'setup' => array(), 'steps' => array());
        if ($withTable) {
            $case['setup'][] = array('sql' => 'CREATE TABLE `' . $stem . '_T` (`id` INT PRIMARY KEY, `label` VARCHAR(100), `amount` DECIMAL(20,6), `note` VARCHAR(100))',
                'object' => array('kind' => 'TABLE', 'name' => $stem . '_T'));
            $case['verify_sql'] = 'SELECT `id`,`label`,`amount`,`note` FROM `' . $stem . '_T` ORDER BY `id`';
        }
        return array($case, $stem . '_T', $stem . '_P', $stem . '_F');
    };
    $procedure = function (&$case, $name, $parameters, $body) {
        $case['setup'][] = array('sql' => 'CREATE PROCEDURE `' . $name . '`(' . $parameters . ') BEGIN ' . $body . ' END',
            'object' => array('kind' => 'PROCEDURE', 'name' => $name));
    };
    $seed = function (&$case, $table) {
        $case['setup'][] = array('sql' => 'INSERT INTO `' . $table . '` (`id`,`label`,`amount`,`note`) VALUES (1,\'原值\',1.25,NULL),(2,\'保留\',2.50,\'unchanged\')');
    };
    $call = function ($name, $arguments, $api) {
        return array('api' => $api, 'sql' => 'CALL `' . $name . '`(' . $arguments . ')');
    };

    list($c, $t, $p) = $base('noargs', 'creation_call', '通过框架execute创建并调用无参数过程', true);
    $procedure($c, $p, '', 'INSERT INTO `' . $t . '` VALUES (1,\'无参数\',1.25,NULL);');
    $c['steps'][] = $call($p, '', 'execute');
    $c['expected_rows'] = array(array('1', '无参数', '1.250000', null));
    $cases[] = $c;

    list($c, $t, $p) = $base('insert', 'dml', '过程新增一条记录并由独立连接检查存值', true);
    $procedure($c, $p, 'IN p_id INT, IN p_label VARCHAR(100)', 'INSERT INTO `' . $t . '` VALUES (p_id,p_label,12.5,NULL);');
    $c['steps'][] = $call($p, "7,'张三'", 'execute');
    $c['expected_rows'] = array(array('7', '张三', '12.500000', null));
    $cases[] = $c;

    list($c, $t, $p) = $base('update', 'dml', '过程修改目标记录且不改变其他记录', true);
    $seed($c, $t);
    $procedure($c, $p, 'IN p_id INT, IN p_label VARCHAR(100)', 'UPDATE `' . $t . '` SET `label`=p_label WHERE `id`=p_id;');
    $c['steps'][] = $call($p, "1,'李四'", 'execute');
    $c['expected_rows'] = array(array('1', '李四', '1.250000', null), array('2', '保留', '2.500000', 'unchanged'));
    $cases[] = $c;

    list($c, $t, $p) = $base('delete', 'dml', '过程删除目标记录且保留其他记录', true);
    $seed($c, $t);
    $procedure($c, $p, 'IN p_id INT', 'DELETE FROM `' . $t . '` WHERE `id`=p_id;');
    $c['steps'][] = $call($p, '1', 'execute');
    $c['expected_rows'] = array(array('2', '保留', '2.500000', 'unchanged'));
    $cases[] = $c;

    foreach (array('one' => 'WHERE `id`=1', 'many' => '', 'empty' => 'WHERE `id`=99') as $which => $filter) {
        list($c, $t, $p) = $base('query-' . $which, 'query', '过程返回单个结果集：' . $which, true);
        $seed($c, $t);
        $procedure($c, $p, '', 'SELECT `id`,`label`,`amount`,`note` FROM `' . $t . '` ' . $filter . ' ORDER BY `id`;');
        $step = $call($p, '', 'query');
        $all = array(array('1', '原值', '1.250000', null), array('2', '保留', '2.500000', 'unchanged'));
        $step['expected_rows'] = $which === 'empty' ? array() : ($which === 'one' ? array($all[0]) : $all);
        $c['steps'][] = $step;
        $c['expected_rows'] = $all;
        $cases[] = $c;
    }

    $inputs = array(
        array('in-integer', 'IN p_value INT', 'p_value,\'整数\',NULL,NULL', '7', array('7', '整数', null, null)),
        array('in-string', 'IN p_value VARCHAR(100)', '1,p_value,NULL,NULL', "'张三 O''Brien'", array('1', "张三 O'Brien", null, null)),
        array('in-decimal', 'IN p_value DECIMAL(20,6)', '1,\'小数\',p_value,NULL', '12.345678', array('1', '小数', '12.345678', null)),
        array('in-null', 'IN p_value VARCHAR(100)', '1,\'空值\',NULL,p_value', 'NULL', array('1', '空值', null, null)),
        array('in-multiple', 'IN p_id INT, IN p_label VARCHAR(100), IN p_amount DECIMAL(20,6), IN p_note VARCHAR(100)',
            'p_id,p_label,p_amount,p_note', "7,'张三 O''Brien',12.345678,NULL", array('7', "张三 O'Brien", '12.345678', null))
    );
    foreach ($inputs as $input) {
        list($c, $t, $p) = $base($input[0], 'input', '核对过程实际接收的输入参数：' . $input[0], true);
        $procedure($c, $p, $input[1], 'INSERT INTO `' . $t . '` VALUES (' . $input[2] . ');');
        $c['steps'][] = $call($p, $input[3], 'execute');
        $c['expected_rows'] = array($input[4]);
        $cases[] = $c;
    }

    $outputs = array(
        array('out-integer', 'INT', '21', 'int', '21'),
        array('out-string', 'VARCHAR(100)', "'张三'", 'string', '张三'),
        array('out-null', 'VARCHAR(100)', 'NULL', 'string', null)
    );
    foreach ($outputs as $output) {
        list($c, $t, $p) = $base($output[0], 'output', 'OUT输出经同连接SQL变量读取，不冒充PHP变量回写', false);
        $c['transport'] = 'sql_variable';
        $procedure($c, $p, 'OUT p_value ' . $output[1], 'SET p_value=' . $output[2] . ';');
        $c['steps'][] = array('api' => 'execute', 'sql' => 'SET @routine_output=NULL');
        $c['steps'][] = $call($p, '@routine_output', 'execute');
        $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT @routine_output AS output_value', 'expected_rows' => array(array($output[4])));
        $cases[] = $c;
    }

    list($c, $t, $p) = $base('inout-integer', 'input_output', 'INOUT整数由5增加到7，经同连接SQL变量读取', false);
    $c['transport'] = 'sql_variable';
    $procedure($c, $p, 'INOUT p_value INT', 'SET p_value=p_value+2;');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'SET @routine_io=5');
    $c['steps'][] = $call($p, '@routine_io', 'execute');
    $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT @routine_io AS output_value', 'expected_rows' => array(array('7')));
    $cases[] = $c;

    list($c, $t, $p) = $base('inout-string', 'input_output', 'INOUT字符追加文本，经同连接SQL变量读取', false);
    $c['transport'] = 'sql_variable';
    $procedure($c, $p, 'INOUT p_value VARCHAR(100)', "SET p_value=CONCAT(p_value,'完成');");
    $c['steps'][] = array('api' => 'execute', 'sql' => "SET @routine_io='处理中'");
    $c['steps'][] = $call($p, '@routine_io', 'execute');
    $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT @routine_io AS output_value', 'expected_rows' => array(array('处理中完成')));
    $cases[] = $c;

    list($c, $t, $p) = $base('mixed-in-out', 'mixed_parameters', '同时传入IN、OUT和INOUT，核对参数没有串位', false);
    $c['transport'] = 'sql_variable';
    $procedure($c, $p, 'IN p_input INT, OUT p_output INT, INOUT p_text VARCHAR(100)', "SET p_output=p_input+2; SET p_text=CONCAT(p_text,'完成');");
    $c['steps'][] = array('api' => 'execute', 'sql' => 'SET @routine_input=5');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'SET @routine_output=NULL');
    $c['steps'][] = array('api' => 'execute', 'sql' => "SET @routine_text='处理中'");
    $c['steps'][] = $call($p, '@routine_input,@routine_output,@routine_text', 'execute');
    $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT @routine_output AS output_value,@routine_text AS text_value', 'expected_rows' => array(array('7', '处理中完成')));
    $cases[] = $c;

    foreach (array('out-bind-integer', 'inout-bind-integer') as $kind) {
        list($c, $t, $p) = $base($kind, 'parameter_binding', '单独探测框架公开语句接口的PHP变量回写能力；不能用SQL变量结果代替', false);
        $c['transport'] = 'php_variable';
        $isIo = $kind === 'inout-bind-integer';
        $procedure($c, $p, ($isIo ? 'INOUT' : 'OUT') . ' p_value INT', $isIo ? 'SET p_value=p_value+2;' : 'SET p_value=21;');
        $c['steps'][] = array('api' => 'out_bind', 'sql' => 'CALL `' . $p . '`(:output_value)',
            'bind' => array(),
            'out_spec' => array('output_value' => array('value' => $isIo ? 5 : null, 'type' => 'int', 'length' => 20)),
            'expected_out' => array('output_value' => $isIo ? '7' : '21'));
        $cases[] = $c;
    }

    list($c, $t, $p) = $base('missing-procedure', 'error', '调用不存在的唯一命名过程，应记录真实错误通道', false);
    $step = $call($p, '', 'execute');
    $step['expected_error'] = true;
    $c['steps'][] = $step;
    $cases[] = $c;

    list($c, $t, $p) = $base('missing-parameter', 'error', '调用时缺少必需输入参数，应记录真实错误通道', false);
    $procedure($c, $p, 'IN p_id INT', 'SET @routine_missing_parameter=p_id;');
    $step = $call($p, '', 'execute');
    $step['expected_error'] = true;
    $c['steps'][] = $step;
    $cases[] = $c;

    list($c, $t, $p) = $base('duplicate-key', 'error', '过程内部重复主键错误及实际存值分别核对', true);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` VALUES (1,\'原值\',1.25,NULL)');
    $procedure($c, $p, '', 'INSERT INTO `' . $t . '` VALUES (1,\'重复\',9.5,NULL);');
    $step = $call($p, '', 'execute');
    $step['expected_error'] = true;
    $c['steps'][] = $step;
    $c['expected_rows'] = array(array('1', '原值', '1.250000', null));
    $cases[] = $c;

    foreach (array('noargs', 'parameters', 'null') as $kind) {
        list($c, $t, $p, $f) = $base('function-' . $kind, 'scalar_function', '通过execute创建普通标量函数，再通过query读取返回值：' . $kind, false);
        if ($kind === 'noargs') {
            $arguments = '';
            $definition = '() RETURNS INT DETERMINISTIC RETURN 42';
            $expected = '42';
        } else {
            $arguments = $kind === 'null' ? 'NULL,2' : '5,2';
            $definition = '(p_a INT,p_b INT) RETURNS INT DETERMINISTIC RETURN p_a+p_b';
            $expected = $kind === 'null' ? null : '7';
        }
        $c['setup'][] = array('sql' => 'CREATE FUNCTION `' . $f . '`' . $definition,
            'object' => array('kind' => 'FUNCTION', 'name' => $f));
        $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT `' . $f . '`(' . $arguments . ') AS function_value', 'expected_rows' => array(array($expected)));
        $cases[] = $c;
    }

    list($c) = $base('anonymous-block-boundary', 'anonymous_block', '原生MySQL不提供Oracle式顶层匿名块接口，不强行新增该能力', false);
    $c['boundary'] = true;
    $c['reason'] = 'Original MySQL has no Oracle-style top-level BEGIN...END anonymous block; do not substitute a stored routine or multi-statement batch.';
    $cases[] = $c;

    list($c, $t, $p) = $base('select-then-insert', 'procedure_query_dml', '过程查出已有记录的文本并写入新记录', true);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` (`id`,`label`) VALUES (1,\'查询源\')');
    $procedure($c, $p, '', 'DECLARE v_label VARCHAR(100); SELECT `label` INTO v_label FROM `' . $t
        . '` WHERE `id`=1; INSERT INTO `' . $t . '` (`id`,`label`) VALUES (2,v_label);');
    $c['steps'][] = $call($p, '', 'execute');
    $c['expected_rows'] = array(array('1', '查询源', null, null), array('2', '查询源', null, null));
    $cases[] = $c;

    return $cases;
}
