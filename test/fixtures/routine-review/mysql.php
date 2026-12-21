<?php
// Review additions: submit unchanged native MySQL SQL, never rewrite a function parameter.
// JSON_INSERT expectations follow the MySQL 8.0 JSON modification reference:
// https://dev.mysql.com/doc/refman/8.0/en/json-modification-functions.html
// Existing paths stay unchanged; numeric 2 and text '2' are different JSON values.
function review_cases_mysql($backend, $prefix)
{
    if (!preg_match('/^RP[A-F0-9]{10}$/D', $prefix)) throw new InvalidArgumentException('Unexpected review fixture prefix');
    $cases = array();
    $number = 0;
    $base = function ($id, $category, $description) use ($prefix, &$number) {
        ++$number;
        return array(array('id' => 'review-' . $id, 'category' => $category,
            'description' => $description, 'setup' => array(), 'steps' => array()),
            $prefix . 'M' . sprintf('%02d', $number));
    };
    $object = function ($kind, $name, $sql) { return array('sql' => $sql, 'object' => array('kind' => $kind, 'name' => $name)); };
    $plainTable = function ($name) use ($object) {
        return $object('TABLE', $name, 'CREATE TABLE `' . $name . '` (`id` INT PRIMARY KEY,`label` VARCHAR(100))');
    };
    $jsonTable = function ($name) use ($object) {
        return $object('TABLE', $name, 'CREATE TABLE `' . $name . '` (`id` INT PRIMARY KEY,`profile` JSON)');
    };
    $function = function ($name, $definition) use ($object) {
        return $object('FUNCTION', $name, 'CREATE FUNCTION `' . $name . '`' . $definition);
    };

    list($c, $s) = $base('json-insert-literal', 'builtin_function', 'JSON_INSERT直接SQL调用：已有路径不覆盖，新路径分别插入数字2和文本2');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT JSON_INSERT('{\"old\":1}','$.old',9,'$.n',2,'$.t','2') AS raw_document", 'expected_json_value' => array('old' => 1, 'n' => 2, 't' => '2'));
    $cases[] = $c;

    list($c, $s) = $base('json-insert-extract-chain', 'builtin_function_chain', '单独核对JSON_INSERT后接JSON_EXTRACT及JSON_UNQUOTE的取值链，不当作JSON_INSERT存储断言');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT JSON_UNQUOTE(JSON_EXTRACT(doc,'$.old')) AS old_value,JSON_UNQUOTE(JSON_EXTRACT(doc,'$.n')) AS n_value,JSON_TYPE(JSON_EXTRACT(doc,'$.n')) AS n_type,JSON_UNQUOTE(JSON_EXTRACT(doc,'$.t')) AS t_value,JSON_TYPE(JSON_EXTRACT(doc,'$.t')) AS t_type FROM (SELECT JSON_INSERT('{\"old\":1}','$.old',9,'$.n',2,'$.t','2') AS doc) AS j", 'expected_rows' => array(array('1', '2', 'INTEGER', '2', 'STRING')));
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT JSON_INSERT('{\"old\":1}','$.old',9,'$.n',2,'$.t','2') AS raw_document");
    $cases[] = $c;

    list($c, $s) = $base('json-insert-named', 'builtin_function_binding', 'JSON_INSERT命名占位符文本参数；不加CAST或更改SQL');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT JSON_INSERT('{}','$.city',:city) AS raw_document", 'bind' => array('city' => array('上海', PDO::PARAM_STR)), 'expected_json_value' => array('city' => '上海'));
    $cases[] = $c;

    list($c, $s) = $base('json-insert-positional-int', 'builtin_function_binding', 'JSON_INSERT问号占位符整数参数，检查结果仍是JSON数字');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT JSON_INSERT('{}','$.n',?) AS raw_document", 'bind' => array(array(2, PDO::PARAM_INT)), 'expected_json_value' => array('n' => 2));
    $cases[] = $c;

    list($c, $s) = $base('json-insert-update-literal', 'builtin_function_dml', 'UPDATE中调用JSON_INSERT，独立核对已有属性、新属性及数字/文本类型');
    $t = $s . 'T';
    $c['setup'][] = $jsonTable($t);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` VALUES (1,\'{"city":"beijing"}\')');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'UPDATE `' . $t . '` SET `profile`=JSON_INSERT(`profile`,\'$.city\',\'shanghai\',\'$.n\',2,\'$.t\',\'2\') WHERE `id`=1');
    $c['verify_sql'] = 'SELECT `profile` FROM `' . $t . '` WHERE `id`=1';
    $c['expected_json_stored_value'] = array('city' => 'beijing', 'n' => 2, 't' => '2');
    $c['observe_sql'] = 'SELECT JSON_UNQUOTE(JSON_EXTRACT(`profile`,\'$.city\')),JSON_UNQUOTE(JSON_EXTRACT(`profile`,\'$.n\')),JSON_TYPE(JSON_EXTRACT(`profile`,\'$.n\')),JSON_UNQUOTE(JSON_EXTRACT(`profile`,\'$.t\')),JSON_TYPE(JSON_EXTRACT(`profile`,\'$.t\')) FROM `' . $t . '` WHERE `id`=1';
    $cases[] = $c;

    list($c, $s) = $base('json-insert-update-bound', 'builtin_function_binding', 'UPDATE调用JSON_INSERT并绑定文本值，由独立连接读取实际存值');
    $t = $s . 'T';
    $c['setup'][] = $jsonTable($t);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` VALUES (1,\'{}\')');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'UPDATE `' . $t . '` SET `profile`=JSON_INSERT(`profile`,\'$.city\',:city) WHERE `id`=1', 'bind' => array('city' => array('上海', PDO::PARAM_STR)));
    $c['verify_sql'] = 'SELECT `profile` FROM `' . $t . '` WHERE `id`=1';
    $c['expected_json_stored_value'] = array('city' => '上海');
    $cases[] = $c;

    list($c, $s) = $base('json-extract-literal-control', 'builtin_function_control', '控制组：JSON_EXTRACT直接读取完整字面JSON的已有字段，不经过JSON_INSERT');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT JSON_UNQUOTE(JSON_EXTRACT('{\"old\":1,\"city\":\"beijing\"}','$.old')) AS old_value,JSON_UNQUOTE(JSON_EXTRACT('{\"old\":1,\"city\":\"beijing\"}','$.city')) AS city_value", 'expected_rows' => array(array('1', 'beijing')));
    $cases[] = $c;

    list($c, $s) = $base('json-extract-column-control', 'builtin_function_control', '控制组：只预置完整JSON列，再读取已有字段；原JSON存值与函数提取结果分开核对');
    $t = $s . 'T';
    $c['setup'][] = $jsonTable($t);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` VALUES (1,\'{"old":1,"city":"beijing"}\')');
    $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT JSON_UNQUOTE(JSON_EXTRACT(`profile`,\'$.old\')) AS old_value,JSON_UNQUOTE(JSON_EXTRACT(`profile`,\'$.city\')) AS city_value FROM `' . $t . '` WHERE `id`=1', 'expected_rows' => array(array('1', 'beijing')));
    $c['verify_sql'] = 'SELECT `profile` FROM `' . $t . '` WHERE `id`=1';
    $c['expected_json_stored_value'] = array('old' => 1, 'city' => 'beijing');
    $cases[] = $c;

    list($c, $s) = $base('json-insert-null-document', 'builtin_function', 'JSON_INSERT的JSON文档输入为SQL NULL，结果应为SQL NULL');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT JSON_INSERT(NULL,'$.n',2) AS document_value", 'expected_rows' => array(array(null)));
    $cases[] = $c;

    list($c, $s) = $base('json-array-extract', 'builtin_function', 'JSON_ARRAY及JSON_EXTRACT简单嵌套调用，区分数字、字符串和JSON null');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT JSON_TYPE(JSON_EXTRACT(doc,'$[0]')) AS `first_type`,JSON_UNQUOTE(JSON_EXTRACT(doc,'$[0]')) AS `first_value`,JSON_TYPE(JSON_EXTRACT(doc,'$[1]')) AS `second_type`,JSON_UNQUOTE(JSON_EXTRACT(doc,'$[1]')) AS `second_value`,JSON_TYPE(JSON_EXTRACT(doc,'$[2]')) AS `third_type` FROM (SELECT JSON_ARRAY(1,'2',NULL) AS doc) AS j", 'expected_rows' => array(array('INTEGER', '1', 'STRING', '2', 'NULL')));
    $cases[] = $c;

    list($c, $s) = $base('find-in-set-bound', 'builtin_function_binding', 'FIND_IN_SET文本输入绑定，不加类型转换；检查blue在列表第二项');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT FIND_IN_SET(:tag,'red,blue') AS list_position", 'bind' => array('tag' => array('blue', PDO::PARAM_STR)), 'expected_rows' => array(array('2')));
    $cases[] = $c;

    list($c, $s) = $base('concat-literal', 'builtin_function', '内置字符函数CONCAT直接调用，包含中文和SQL NULL输入');
    $c['steps'][] = array('api' => 'query', 'sql' => "SELECT CONCAT('张三','-done') AS text_value,CONCAT('x',NULL) AS null_value", 'expected_rows' => array(array('张三-done', null)));
    $cases[] = $c;

    list($c, $s) = $base('custom-query-table', 'custom_function_query', '自己编写的函数使用SELECT INTO读取表，普通query取得函数结果及NULL返回');
    $t = $s . 'T'; $f = $s . 'F';
    $c['setup'][] = $plainTable($t);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` VALUES (1,\'张三\')');
    $c['setup'][] = $function($f, '(p_id INT) RETURNS VARCHAR(100) DETERMINISTIC READS SQL DATA BEGIN DECLARE v VARCHAR(100); IF p_id IS NULL THEN RETURN NULL; END IF; SELECT `label` INTO v FROM `' . $t . '` WHERE `id`=p_id; RETURN v; END');
    $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT `' . $f . '`(1) AS text_value,`' . $f . '`(NULL) AS null_value', 'expected_rows' => array(array('张三', null)));
    $c['expected_rows'] = array(array('1', '张三'));
    $c['verify_sql'] = 'SELECT `id`,`label` FROM `' . $t . '` ORDER BY `id`';
    $cases[] = $c;

    list($c, $s) = $base('custom-text-input', 'custom_function_binding', '自定义函数接收绑定的中文文本，调用返回值不与存储过程OUT参数混淆');
    $f = $s . 'F';
    $c['setup'][] = $function($f, '(p_text VARCHAR(100)) RETURNS VARCHAR(100) DETERMINISTIC RETURN CONCAT(p_text,\'-done\')');
    $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT `' . $f . '`(:input_text) AS text_value,`' . $f . '`(NULL) AS null_value', 'bind' => array('input_text' => array('张三', PDO::PARAM_STR)), 'expected_rows' => array(array('张三-done', null)));
    $cases[] = $c;

    list($c, $s) = $base('custom-insert', 'custom_function_dml', 'INSERT语句调用自定义数值函数，函数本身不修改数据表');
    $t = $s . 'T'; $f = $s . 'F';
    $c['setup'][] = $plainTable($t);
    $c['setup'][] = $function($f, '(p_a INT,p_b INT) RETURNS INT DETERMINISTIC RETURN p_a+p_b');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'INSERT INTO `' . $t . '` VALUES (`' . $f . '`(5,2),\'由函数计算编号\')');
    $c['verify_sql'] = 'SELECT `id`,`label` FROM `' . $t . '` ORDER BY `id`';
    $c['expected_rows'] = array(array('7', '由函数计算编号'));
    $cases[] = $c;

    list($c, $s) = $base('custom-update', 'custom_function_dml', 'UPDATE语句调用自定义文本函数，仅修改目标记录');
    $t = $s . 'T'; $f = $s . 'F';
    $c['setup'][] = $plainTable($t);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` VALUES (1,\'李四\'),(2,\'保留\')');
    $c['setup'][] = $function($f, '(p_text VARCHAR(100)) RETURNS VARCHAR(100) DETERMINISTIC RETURN CONCAT(p_text,\'-done\')');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'UPDATE `' . $t . '` SET `label`=`' . $f . '`(`label`) WHERE `id`=1');
    $c['verify_sql'] = 'SELECT `id`,`label` FROM `' . $t . '` ORDER BY `id`';
    $c['expected_rows'] = array(array('1', '李四-done'), array('2', '保留'));
    $cases[] = $c;

    list($c, $s) = $base('custom-delete', 'custom_function_dml', 'DELETE条件调用自定义数值函数，仅删除函数定位的记录');
    $t = $s . 'T'; $f = $s . 'F';
    $c['setup'][] = $plainTable($t);
    $c['setup'][] = array('sql' => 'INSERT INTO `' . $t . '` VALUES (7,\'删除\'),(8,\'保留\')');
    $c['setup'][] = $function($f, '(p_id INT) RETURNS INT DETERMINISTIC RETURN p_id+2');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'DELETE FROM `' . $t . '` WHERE `id`=`' . $f . '`(5)');
    $c['verify_sql'] = 'SELECT `id`,`label` FROM `' . $t . '` ORDER BY `id`';
    $c['expected_rows'] = array(array('8', '保留'));
    $cases[] = $c;

    list($c, $s) = $base('procedure-custom-in-out', 'procedure_function_parameters', '存储过程调用自定义函数并执行DML，同时核对IN及SQL变量OUT');
    $t = $s . 'T'; $f = $s . 'F'; $p = $s . 'P';
    $c['transport'] = 'sql_variable';
    $c['setup'][] = $plainTable($t);
    $c['setup'][] = $function($f, '(p_text VARCHAR(100)) RETURNS VARCHAR(100) DETERMINISTIC RETURN CONCAT(\'P:\',p_text)');
    $c['setup'][] = $object('PROCEDURE', $p, 'CREATE PROCEDURE `' . $p . '`(IN p_id INT,IN p_label VARCHAR(100),OUT p_next INT) BEGIN INSERT INTO `' . $t . '` VALUES (p_id,`' . $f . '`(p_label)); SET p_next=p_id+1; END');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'SET @review_next=NULL');
    $c['steps'][] = array('api' => 'execute', 'sql' => 'CALL `' . $p . '`(7,\'张三\',@review_next)');
    $c['steps'][] = array('api' => 'query', 'sql' => 'SELECT @review_next AS next_id', 'expected_rows' => array(array('8')));
    $c['verify_sql'] = 'SELECT `id`,`label` FROM `' . $t . '` ORDER BY `id`';
    $c['expected_rows'] = array(array('7', 'P:张三'));
    $cases[] = $c;

    list($c, $s) = $base('procedure-json-insert-query', 'procedure_builtin_query', '存储过程内部SELECT调用JSON_INSERT，框架query读取单个结果集');
    $p = $s . 'P';
    $c['setup'][] = $object('PROCEDURE', $p, 'CREATE PROCEDURE `' . $p . '`() BEGIN SELECT JSON_UNQUOTE(JSON_EXTRACT(JSON_INSERT(\'{}\',\'$.city\',\'上海\'),\'$.city\')) AS city; END');
    $c['steps'][] = array('api' => 'query', 'sql' => 'CALL `' . $p . '`()', 'expected_rows' => array(array('上海')));
    $cases[] = $c;

    list($c, $s) = $base('anonymous-block-boundary', 'anonymous_block', 'MySQL没有Oracle式顶层PL/SQL匿名块，不用存储过程体冒充');
    $c['boundary'] = true;
    $c['reason'] = 'Native MySQL does not provide Oracle-style top-level PL/SQL anonymous blocks; routine BEGIN...END is a procedure body, not a standalone anonymous-block API.';
    $cases[] = $c;

    foreach (array(
        'mysql-call-named-in' => '单条 CALL 使用两个命名 IN 参数写入',
        'mysql-call-positional-in' => '单条 CALL 使用两个问号 IN 参数写入',
        'mysql-call-hash-comment' => '单条 CALL 尾部的井号注释不是参数来源',
    ) as $id => $description) {
        list($c, $s) = $base($id, 'procedure_bound_input', $description);
        $t = $s . 'T'; $p = $s . 'P';
        $c['frameworks'] = array('orm');
        $c['setup'] = array($plainTable($t), $object('PROCEDURE', $p,
            'CREATE PROCEDURE `' . $p . '`(IN p_id INT,IN p_label VARCHAR(100)) BEGIN INSERT INTO `'
            . $t . '` (`id`,`label`) VALUES (p_id,p_label); END'));
        $named = $id === 'mysql-call-named-in';
        $sql = 'CALL `' . $p . '`(' . ($named ? ':input_id, :input_label' : '?, ?') . ')';
        if ($id === 'mysql-call-hash-comment') $sql .= ' # 返回写入 $9' . "\n";
        $idValue = array(7, PDO::PARAM_INT);
        $labelValue = array('绑定文本', PDO::PARAM_STR);
        $c['steps'][] = array('api' => 'execute', 'sql' => $sql, 'bind' => $named
            ? array('input_id' => $idValue, 'input_label' => $labelValue)
            : array($idValue, $labelValue));
        $c['verify_sql'] = 'SELECT `id`,`label` FROM `' . $t . '` ORDER BY `id`';
        $c['expected_rows'] = array(array('7', '绑定文本'));
        $cases[] = $c;
    }

    return $cases;
}
