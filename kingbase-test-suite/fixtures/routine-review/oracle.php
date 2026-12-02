<?php
// Review-focused Oracle cases. Definitions only: no SQL executes on include.
// Native Oracle and Kingbase Oracle receive the same SQL and inputs.
function review_oracle_base($prefix, $index, $id, $category, $description, $withTable)
{
    $stem = $prefix . '_O' . sprintf('%02d', $index);
    $case = array('id' => 'review-' . $id, 'category' => $category, 'description' => $description,
        'setup' => array(), 'steps' => array(),
        'names' => array('table' => $stem . '_T', 'source' => $stem . '_S', 'function' => $stem . '_F', 'procedure' => $stem . '_P'));
    if ($withTable) {
        $name = $case['names']['table'];
        $case['setup'][] = array('sql' => 'CREATE TABLE "' . $name . '" ("ID" NUMBER(10) PRIMARY KEY,"VAL" NUMBER(20,6),"LABEL" VARCHAR2(100))',
            'object' => array('kind' => 'TABLE', 'name' => $name));
    }
    return $case;
}

function review_oracle_seed(&$case, $id, $value, $label)
{
    $case['setup'][] = array('sql' => 'INSERT INTO "' . $case['names']['table'] . '" ("ID","VAL","LABEL") VALUES (' . $id . ',' . $value . ',\'' . str_replace("'", "''", $label) . '\')');
}

function review_oracle_lookup(&$case)
{
    $source = $case['names']['source'];
    $function = $case['names']['function'];
    $case['setup'][] = array('sql' => 'CREATE TABLE "' . $source . '" ("ID" NUMBER(10) PRIMARY KEY,"VAL" NUMBER(20,6))', 'object' => array('kind' => 'TABLE', 'name' => $source));
    $case['setup'][] = array('sql' => 'INSERT INTO "' . $source . '" ("ID","VAL") VALUES (1,7)');
    // A separate read-only source avoids Oracle mutating-table restrictions in DML callers.
    $case['setup'][] = array('sql' => 'CREATE FUNCTION "' . $function . '"(a IN NUMBER) RETURN NUMBER AS v NUMBER; BEGIN SELECT "VAL" INTO v FROM "' . $source . '" WHERE "ID"=a; RETURN v; END;',
        'object' => array('kind' => 'FUNCTION', 'name' => $function));
}

function review_cases_oracle($backend, $prefix)
{
    if (!preg_match('/^RP[A-F0-9]{10}$/D', $prefix)) throw new InvalidArgumentException('Unsafe Oracle review prefix');
    $cases = array();

    $c = review_oracle_base($prefix, 1, 'anonymous-insert', 'anonymous_block', '直接执行PL/SQL匿名块INSERT，独立连接核对中文与数值', true);
    $t = '"' . $c['names']['table'] . '"';
    $c['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN INSERT INTO ' . $t . ' VALUES (1,7,\'匿名新增\'); END;');
    $c['verify_sql'] = 'SELECT "ID",CASE WHEN "VAL"=7 THEN 1 ELSE 0 END,"LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $c['expected_rows'] = array(array(1, 1, '匿名新增')); $cases[] = $c;

    $c = review_oracle_base($prefix, 2, 'anonymous-update', 'anonymous_block', 'PL/SQL匿名块UPDATE只修改目标行', true);
    review_oracle_seed($c, 1, 5, '旧值'); review_oracle_seed($c, 2, 8, '保留');
    $t = '"' . $c['names']['table'] . '"';
    $c['steps'][] = array('api' => 'execute', 'sql' => 'BEGIN UPDATE ' . $t . ' SET "VAL"="VAL"+2,"LABEL"=\'已修改\' WHERE "ID"=1; END;');
    $c['verify_sql'] = 'SELECT "ID",CASE WHEN ("ID"=1 AND "VAL"=7) OR ("ID"=2 AND "VAL"=8) THEN 1 ELSE 0 END,"LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $c['expected_rows'] = array(array(1,1,'已修改'),array(2,1,'保留')); $cases[] = $c;

    $c = review_oracle_base($prefix, 3, 'anonymous-delete', 'anonymous_block', 'PL/SQL匿名块DELETE只删除指定行', true);
    review_oracle_seed($c,1,7,'删除'); review_oracle_seed($c,2,8,'保留');
    $t = '"' . $c['names']['table'] . '"';
    $c['steps'][] = array('api'=>'execute','sql'=>'BEGIN DELETE FROM ' . $t . ' WHERE "ID"=1; END;');
    $c['verify_sql']='SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $c['expected_rows']=array(array(2,'保留')); $cases[]=$c;

    $c=review_oracle_base($prefix,4,'anonymous-select-into','anonymous_block','匿名块SELECT INTO取得值，局部计算后写入见证行；不是客户端结果集返回',true);
    $c['transport']='server_witness'; review_oracle_seed($c,1,5,'查询源');
    $t='"'.$c['names']['table'].'"';
    $c['steps'][]=array('api'=>'execute','sql'=>'DECLARE v NUMBER; BEGIN SELECT "VAL" INTO v FROM '.$t.' WHERE "ID"=1; INSERT INTO '.$t.' VALUES (2,v+2,\'查询后计算\'); END;');
    $c['verify_sql']='SELECT "ID",CASE WHEN ("ID"=1 AND "VAL"=5) OR ("ID"=2 AND "VAL"=7) THEN 1 ELSE 0 END,"LABEL" FROM '.$t.' ORDER BY "ID"';
    $c['expected_rows']=array(array(1,1,'查询源'),array(2,1,'查询后计算')); $cases[]=$c;

    $c=review_oracle_base($prefix,5,'anonymous-bound-input','anonymous_block','匿名块通过绑定参数接收整数、中文和小数，再核对实际存值',true);
    $c['transport']='bound_input'; $t='"'.$c['names']['table'].'"';
    $c['steps'][]=array('api'=>'execute','sql'=>'BEGIN INSERT INTO '.$t.' ("ID","VAL","LABEL") VALUES (:id,:amount,:label); END;',
        'bind'=>array('id'=>array(7,PDO::PARAM_INT),'amount'=>array('12.345678',PDO::PARAM_STR),'label'=>array('张三 O\'Brien',PDO::PARAM_STR)));
    $c['verify_sql']='SELECT "ID",CASE WHEN "VAL"=12.345678 THEN 1 ELSE 0 END,"LABEL" FROM '.$t.' ORDER BY "ID"';
    $c['expected_rows']=array(array(7,1,"张三 O'Brien")); $cases[]=$c;

    $c=review_oracle_base($prefix,6,'anonymous-out-php','anonymous_block','匿名块计算并通过OUT绑定回写PHP字符串缓冲；不用查询结果代替输出',false);
    $c['frameworks']=array('orm'); $c['transport']='php_variable';
    $c['steps'][]=array('api'=>'out_bind','sql'=>'BEGIN :result := 5 + 2; END;',
        'out_spec'=>array('result'=>array('value'=>'','type'=>'string','length'=>100)), 'expected_out'=>array('result'=>7)); $cases[]=$c;

    $c=review_oracle_base($prefix,7,'anonymous-inout-php','anonymous_block','匿名块接收5并加2，核对同一PHP变量的INOUT回写',false);
    $c['frameworks']=array('orm'); $c['transport']='php_variable';
    $c['steps'][]=array('api'=>'out_bind','sql'=>'BEGIN :result := :result + 2; END;',
        'out_spec'=>array('result'=>array('value'=>'5','type'=>'string','length'=>100)), 'expected_out'=>array('result'=>7)); $cases[]=$c;

    $c=review_oracle_base($prefix,8,'anonymous-mixed-php','anonymous_block','匿名块同时绑定IN、OUT与INOUT，区分数字与字符输出',false);
    $c['frameworks']=array('orm'); $c['transport']='php_variable';
    $c['steps'][]=array('api'=>'out_bind','sql'=>"BEGIN :output_number := :input_number + 2; :io_text := :io_text || '_done'; END;", 'bind'=>array('input_number'=>5),
        'out_spec'=>array('output_number'=>array('value'=>'','type'=>'string','length'=>100),'io_text'=>array('value'=>'start','type'=>'string','length'=>100)),
        'expected_out'=>array('output_number'=>7,'io_text'=>'start_done')); $cases[]=$c;

    $c=review_oracle_base($prefix,9,'anonymous-call-function','anonymous_block','匿名块调用只读自定义函数，取得返回值后INSERT见证表',true);
    $c['transport']='server_witness'; review_oracle_lookup($c);
    $t='"'.$c['names']['table'].'"'; $f='"'.$c['names']['function'].'"';
    $c['steps'][]=array('api'=>'execute','sql'=>'DECLARE v NUMBER; BEGIN v := '.$f.'(1); INSERT INTO '.$t.' VALUES (1,v,\'函数返回\'); END;');
    $c['verify_sql']='SELECT "ID",CASE WHEN "VAL"=7 THEN 1 ELSE 0 END,"LABEL" FROM '.$t.' ORDER BY "ID"';
    $c['expected_rows']=array(array(1,1,'函数返回')); $cases[]=$c;

    $c=review_oracle_base($prefix,10,'procedure-select-update','stored_procedure','简单存储过程SELECT INTO查询后UPDATE，核对内部不同SQL执行',true);
    review_oracle_seed($c,1,5,'过程查询源');
    $t='"'.$c['names']['table'].'"'; $p='"'.$c['names']['procedure'].'"';
    $c['setup'][]=array('sql'=>'CREATE PROCEDURE '.$p.'(a IN NUMBER) AS v NUMBER; BEGIN SELECT "VAL" INTO v FROM '.$t.' WHERE "ID"=a; UPDATE '.$t.' SET "VAL"=v+2,"LABEL"=\'过程更新\' WHERE "ID"=a; END;', 'object'=>array('kind'=>'PROCEDURE','name'=>$c['names']['procedure']));
    $c['steps'][]=array('api'=>'execute','sql'=>'BEGIN '.$p.'(1); END;');
    $c['verify_sql']='SELECT "ID",CASE WHEN "VAL"=7 THEN 1 ELSE 0 END,"LABEL" FROM '.$t.' ORDER BY "ID"';
    $c['expected_rows']=array(array(1,1,'过程更新')); $cases[]=$c;

    $index=11;
    foreach (array('select','where','insert','update','delete') as $kind) {
        $c=review_oracle_base($prefix,$index++,'function-lookup-'.$kind,'user_function','只读查表函数用于'.strtoupper($kind).'语句；函数读取与DML目标表分离',true);
        review_oracle_lookup($c); $t='"'.$c['names']['table'].'"'; $f='"'.$c['names']['function'].'"';
        review_oracle_seed($c,1,7,'原行'); review_oracle_seed($c,2,8,'另一行');
        if ($kind==='select') $c['steps'][]=array('api'=>'query','sql'=>'SELECT '.$f.'(1) AS "RESULT" FROM DUAL','expected_decimal_scalar'=>'7');
        elseif ($kind==='where') $c['steps'][]=array('api'=>'query','sql'=>'SELECT "ID","LABEL" FROM '.$t.' WHERE "VAL"='.$f.'(1) ORDER BY "ID"','expected_rows'=>array(array(1,'原行')));
        elseif ($kind==='insert') $c['steps'][]=array('api'=>'execute','sql'=>'INSERT INTO '.$t.' VALUES (3,'.$f.'(1),\'函数新增\')');
        elseif ($kind==='update') $c['steps'][]=array('api'=>'execute','sql'=>'UPDATE '.$t.' SET "VAL"='.$f.'(1),"LABEL"=\'函数更新\' WHERE "ID"=2');
        else $c['steps'][]=array('api'=>'execute','sql'=>'DELETE FROM '.$t.' WHERE "ID"=2 AND "VAL"='.$f.'(1)+1');
        $c['verify_sql']='SELECT "ID",CASE WHEN ("ID"=1 AND "VAL"=7) OR ("ID"=2 AND "VAL"='.($kind==='update'?'7':'8').') OR ("ID"=3 AND "VAL"=7) THEN 1 ELSE 0 END,"LABEL" FROM '.$t.' ORDER BY "ID"';
        $rows=array(array(1,1,'原行'));
        if ($kind!=='delete') $rows[]=array(2,1,$kind==='update'?'函数更新':'另一行');
        if ($kind==='insert') $rows[]=array(3,1,'函数新增');
        $c['expected_rows']=$rows; $cases[]=$c;
    }

    foreach (array('bound-text','null') as $kind) {
        $c=review_oracle_base($prefix,$index++,'function-'.$kind,'user_function','自定义文本函数的'.($kind==='null'?'NULL输入与NULL返回':'绑定中文和单引号输入'),false);
        $f='"'.$c['names']['function'].'"';
        $c['setup'][]=array('sql'=>'CREATE FUNCTION '.$f."(a IN VARCHAR2) RETURN VARCHAR2 AS BEGIN IF a IS NULL THEN RETURN NULL; ELSE RETURN a || '_done'; END IF; END;",'object'=>array('kind'=>'FUNCTION','name'=>$c['names']['function']));
        if ($kind==='bound-text') {
            $c['transport']='bound_input';
            $c['steps'][]=array('api'=>'query','sql'=>'SELECT '.$f.'(:text_value) AS "RESULT" FROM DUAL','bind'=>array('text_value'=>array("张三 O'Brien",PDO::PARAM_STR)),'expected_rows'=>array(array("张三 O'Brien_done")));
        } else $c['steps'][]=array('api'=>'query','sql'=>'SELECT '.$f.'(NULL) AS "RESULT" FROM DUAL','expected_rows'=>array(array(null)));
        $cases[]=$c;
    }

    $c=review_oracle_base($prefix,18,'function-simple-noargs','user_function','框架创建并简单调用无参数数据库函数',false);
    $f='"'.$c['names']['function'].'"';
    $c['setup'][]=array('sql'=>'CREATE FUNCTION '.$f.' RETURN NUMBER AS BEGIN RETURN 7; END;','object'=>array('kind'=>'FUNCTION','name'=>$c['names']['function']));
    $c['steps'][]=array('api'=>'query','sql'=>'SELECT '.$f.'() AS "RESULT" FROM DUAL','expected_rows'=>array(array(7))); $cases[]=$c;

    $c=review_oracle_base($prefix,19,'anonymous-literal-input','anonymous_block','两框架共有路线：匿名块直接接收SQL中的整数、中文及小数输入',true);
    $t='"'.$c['names']['table'].'"';
    $c['steps'][]=array('api'=>'execute','sql'=>'DECLARE input_id NUMBER := 7; input_amount NUMBER := 12.345678; input_text VARCHAR2(100) := \'张三 O\'\'Brien\'; BEGIN INSERT INTO '.$t.' ("ID","VAL","LABEL") VALUES (input_id,input_amount,input_text); END;');
    $c['verify_sql']='SELECT "ID",CASE WHEN "VAL"=12.345678 THEN 1 ELSE 0 END,"LABEL" FROM '.$t.' ORDER BY "ID"';
    $c['expected_rows']=array(array(7,1,"张三 O'Brien")); $cases[]=$c;

    $c=review_oracle_base($prefix,20,'function-literal-text','user_function','两框架共有路线：在SQL中向自定义函数传入中文和单引号文本',false);
    $f='"'.$c['names']['function'].'"';
    $c['setup'][]=array('sql'=>'CREATE FUNCTION '.$f."(a IN VARCHAR2) RETURN VARCHAR2 AS BEGIN IF a IS NULL THEN RETURN NULL; ELSE RETURN a || '_done'; END IF; END;",'object'=>array('kind'=>'FUNCTION','name'=>$c['names']['function']));
    $c['steps'][]=array('api'=>'query','sql'=>'SELECT '.$f.'(\'张三 O\'\'Brien\') AS "RESULT" FROM DUAL','expected_rows'=>array(array("张三 O'Brien_done"))); $cases[]=$c;

    $c = review_oracle_base($prefix, 21, 'oracle-call-named-in', 'procedure_bound_input',
        '单条 Oracle CALL 绑定数值和文本 IN 参数，由独立连接核对持久化结果', true);
    $c['frameworks'] = array('orm');
    $t = '"' . $c['names']['table'] . '"'; $p = '"' . $c['names']['procedure'] . '"';
    $c['setup'][] = array('sql' => 'CREATE PROCEDURE ' . $p
        . '(p_id IN NUMBER,p_label IN VARCHAR2) AS BEGIN INSERT INTO ' . $t
        . ' ("ID","VAL","LABEL") VALUES (p_id,12,p_label); END;',
        'object' => array('kind' => 'PROCEDURE', 'name' => $c['names']['procedure']));
    $c['steps'][] = array('api' => 'execute', 'sql' => 'CALL ' . $p . '(:input_id, :input_label)',
        'bind' => array('input_id' => array(7, PDO::PARAM_INT), 'input_label' => array('绑定文本', PDO::PARAM_STR)));
    $c['verify_sql'] = 'SELECT "ID","LABEL" FROM ' . $t . ' ORDER BY "ID"';
    $c['expected_rows'] = array(array('7', '绑定文本')); $cases[] = $c;

    return $cases;
}
