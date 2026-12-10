<?php
/**
 * 正式用例入口：只筛选、逐方法启动 PHPUnit 子进程、汇总结果。
 * 命令本身兼容 PHP 5.6；实际用例始终使用所选框架的 PHP 运行时。
 */
require_once dirname(__DIR__) . '/tests/support/bootstrap.php';

use KingbaseTestSuite\Support\Bootstrap;
use KingbaseTestSuite\Support\OfficialPhpunitOutcome;
use KingbaseTestSuite\Support\TestLayout;

function suiteUsage()
{
    echo "用法：php runners/run_phpunit.php (--list|--run)\n";
    echo "  --framework thinkphp3.2.5|thinkorm4 --mode mysql|oracle|sqlserver\n";
    echo "  [--group all|core|supplemental|adapter-points|framework-regression|stored-programs|non-requirement|core-modes-reference]\n";
    echo "  [--class 类名] [--method 方法名] [--case 用例编号] [--backend kingbase|native]\n";
    echo "  --delivery：只执行金仓三种兼容模式的验收用例和子场景。\n";
    echo "  [--timeout 秒数] [--keep-objects]\n";
    echo "  --auto-isolated-database：按类运行交付用例时，为选中的 MySQL 原样用例新建隔离库。\n";
    echo "  ThinkORM MySQL 原样核心：--isolated-database ksuite_名称 [--create-database]\n";
    echo "  ThinkORM MySQL CacheTest：--offline（不访问数据库）\n";
}

function suiteOptions(array $arguments)
{
    $flags = array('list', 'run', 'help', 'create-database', 'offline', 'keep-objects', 'delivery',
        'auto-isolated-database');
    $values = array('framework', 'mode', 'group', 'class', 'method', 'case', 'backend',
        'isolated-database', 'timeout');
    $options = array();
    for ($i = 1, $n = count($arguments); $i < $n; ++$i) {
        $argument = $arguments[$i];
        if (strncmp($argument, '--', 2) !== 0) {
            throw new InvalidArgumentException('无法识别参数：' . $argument);
        }
        $parts = explode('=', substr($argument, 2), 2);
        $name = $parts[0];
        if (isset($options[$name])) {
            throw new InvalidArgumentException('重复参数：--' . $name);
        }
        if (in_array($name, $flags, true) && count($parts) === 1) {
            $options[$name] = true;
        } elseif (in_array($name, $values, true)) {
            if (isset($parts[1])) {
                $value = $parts[1];
            } elseif (isset($arguments[$i + 1]) && strncmp($arguments[$i + 1], '--', 2) !== 0) {
                $value = $arguments[++$i];
            } else {
                $value = '';
            }
            if ($value === '') throw new InvalidArgumentException('缺少参数值：--' . $name);
            $options[$name] = $value;
        } else {
            throw new InvalidArgumentException('无法识别参数：--' . $name);
        }
    }
    return $options + array('group' => 'all', 'backend' => 'kingbase', 'timeout' => '120');
}

function suiteJson($path)
{
    $bytes = is_file($path) ? file_get_contents($path) : false;
    $result = $bytes === false ? null : json_decode($bytes, true);
    if (!is_array($result)) throw new RuntimeException('无法读取有效的 JSON：' . $path);
    return $result;
}

function suiteRows($root, array $modes, array $frameworks)
{
    $registry = suiteJson($root . '/tests/cases.json');
    $reference = suiteJson($root . '/tests/manifests/core-modes.json');
    if ($registry['schema_version'] !== 2 || $reference['schema_version'] !== 1) {
        throw new RuntimeException('用例清单版本不匹配');
    }
    $rows = $registry['tests'];
    foreach ($reference['rows'] as $row) {
        $row['frameworks'] = array($frameworks[$row['framework']]);
        $row['modes'] = array($modes[$row['mode']]);
        $row['klass'] = $row['class'];
        unset($row['class']);
        $row['group'] = 'core-modes-reference';
        $row['kind'] = 'core';
        $row['execution'] = 'integration';
        $rows[] = $row;
    }
    return $rows;
}

function suiteMatches(array $row, array $options, array $modes)
{
    if (isset($options['framework']) && $options['framework'] !== $row['framework']) return false;
    if (isset($options['mode']) && !in_array($modes[$options['mode']], $row['modes'], true)) return false;
    if (isset($options['case']) && $options['case'] !== $row['id']
        && (!isset($row['logical_id']) || $options['case'] !== $row['logical_id'])
        && (!isset($row['replaces_official']) || ($options['case'] !== $row['replaces_official']
            && $options['case'] . '@' . $row['framework'] !== $row['replaces_official']))) return false;
    if (isset($options['class']) && $options['class'] !== pathinfo($row['file'], PATHINFO_FILENAME)
        && ltrim($options['class'], '\\') !== $row['klass']
        && (!isset($row['legacy_class']) || ltrim($options['class'], '\\') !== $row['legacy_class'])
        && (!isset($row['legacy_file']) || $options['class'] !== pathinfo($row['legacy_file'], PATHINFO_FILENAME))) {
        $previousClass = isset($row['previous_class']) ? $row['previous_class'] : '';
        $previousName = substr(strrchr('\\' . $previousClass, '\\'), 1);
        if (ltrim($options['class'], '\\') !== $previousClass && $options['class'] !== $previousName) return false;
    }
    if (isset($options['method']) && $options['method'] !== $row['method']
        && (!isset($row['previous_method']) || $options['method'] !== $row['previous_method'])) return false;
    if (isset($options['offline']) && ($row['execution'] !== 'phpunit_source'
        || basename($row['file']) !== 'CacheTest.php')) return false;
    switch ($options['group']) {
        case 'all': return true;
        case 'core': return $row['kind'] === 'core';
        case 'supplemental': return $row['kind'] !== 'core';
        case 'adapter-points':
        case 'framework-regression':
        case 'non-requirement':
            return $options['group'] === (isset($row['package_group']) ? $row['package_group'] : $row['group']);
        default: return $options['group'] === $row['group'];
    }
}

function suiteDeliveryRows($root, array $rows)
{
    $scope = suiteJson($root . '/tests/manifests/delivery-scope.json');
    if ($scope['schema_version'] !== 1 || !is_array($scope['official_core'])) {
        throw new RuntimeException('交付范围清单格式不正确');
    }
    $excluded = array();
    foreach ($scope['official_core'] as $id => $methods) {
        foreach ($methods as $method) {
            $key = $id . '::' . $method . '@thinkorm4';
            if (isset($excluded[$key])) throw new RuntimeException('交付排除项重复：' . $key);
            $excluded[$key] = true;
        }
    }
    $replacements = isset($scope['official_core_replacements']) ? $scope['official_core_replacements'] : array();
    if (!is_array($replacements)) throw new RuntimeException('交付替代用例清单格式不正确');
    $byId = array();
    foreach ($rows as $row) {
        $byId[$row['id']] = $row;
    }
    $used = array();
    foreach ($replacements as $officialId => $deliveryId) {
        if (!is_string($deliveryId) || !isset($byId[$officialId], $byId[$deliveryId])
            || isset($excluded[$officialId]) || isset($excluded[$deliveryId]) || isset($used[$deliveryId])) {
            throw new RuntimeException('交付替代用例配置无效：' . $officialId);
        }
        $official = $byId[$officialId];
        $replacement = $byId[$deliveryId];
        if ($official['framework'] !== 'thinkorm4' || $official['execution'] !== 'phpunit_source'
            || $replacement['group'] !== 'framework-regression' || $replacement['execution'] !== 'integration'
            || $replacement['framework'] !== $official['framework'] || $replacement['modes'] !== $official['modes']) {
            throw new RuntimeException('交付替代用例的框架、模式或类别不匹配：' . $officialId);
        }
        $used[$deliveryId] = true;
    }
    $delivery = array();
    foreach ($rows as $row) {
        if (isset($excluded[$row['id']])) {
            if ($row['execution'] !== 'phpunit_source' || $row['framework'] !== 'thinkorm4') {
                throw new RuntimeException('交付排除项不是指定的官方原样用例：' . $row['id']);
            }
            unset($excluded[$row['id']]);
        } elseif (isset($replacements[$row['id']])) {
            $replacement = $byId[$replacements[$row['id']]];
            $replacement['replaces_official'] = $row['id'];
            $replacement['group'] = $row['group'];
            $replacement['kind'] = $row['kind'];
            $delivery[] = $replacement;
        } elseif (isset($used[$row['id']])) {
            continue;
        } elseif (array_intersect($row['modes'], array('MySQL', 'Oracle', 'SQL Server'))) {
            $delivery[] = $row;
        }
    }
    if ($excluded) throw new RuntimeException('交付排除项与运行清单不一致：' . implode(', ', array_keys($excluded)));
    return $delivery;
}

function suiteAcceptanceRows($root, array $rows, array $modes)
{
    $scope = suiteJson($root . '/tests/manifests/acceptance-scope.json');
    if ($scope['schema_version'] !== 1 || !is_array($scope['rules'])) {
        throw new RuntimeException('验收范围清单格式不正确');
    }
    $rules = $scope['rules'];
    $byId = $targets = array();
    foreach ($rows as $row) {
        $byId[$row['id']] = $row;
    }
    foreach ($rules as $key => $entries) {
        list($framework, $mode) = explode('/', $key, 2);
        foreach ($entries as $id => $rule) {
            $actions = array_intersect_key($rule, array_flip(array('exclude', 'replace', 'fixtures', 'variant')));
            if (count($actions) !== 1 || empty($rule['reason']) || !isset($modes[$mode], $byId[$id])
                || $byId[$id]['framework'] !== $framework
                || !in_array($modes[$mode], $byId[$id]['modes'], true)) {
                throw new RuntimeException('验收范围规则与用例清单不一致：' . $key . '/' . $id);
            }
            if (isset($rule['replace'])) {
                $target = $rule['replace'];
                if ($id === $target || isset($targets[$target]) || !isset($byId[$target])
                    || $byId[$target]['framework'] !== $framework
                    || $byId[$target]['modes'] !== array($modes[$mode])
                    || $byId[$target]['execution'] !== 'integration' || isset($entries[$target])) {
                    throw new RuntimeException('验收替代用例不匹配：' . $key . '/' . $id);
                }
                $targets[$target] = true;
            } elseif (isset($rule['exclude']) && $rule['exclude'] !== true) {
                throw new RuntimeException('验收排除值必须为 true：' . $id);
            } elseif (!isset($rule['exclude']) && $byId[$id]['execution'] !== 'integration') {
                throw new RuntimeException('只可收窄独立测试子场景：' . $id);
            }
        }
    }
    $accepted = array();
    foreach ($rows as $row) {
        if (isset($targets[$row['id']])) continue;
        $untouched = array();
        foreach ($row['modes'] as $display) {
            $mode = array_search($display, $modes, true);
            if ($mode === false || $mode === 'pg') continue;
            $key = $row['framework'] . '/' . $mode;
            if (!isset($rules[$key][$row['id']])) {
                $untouched[] = $display;
                continue;
            }
            $rule = $rules[$key][$row['id']];
            if (isset($rule['exclude'])) continue;
            $selected = $row;
            if (isset($rule['replace'])) {
                $selected = $byId[$rule['replace']];
                $selected['group'] = $row['group'];
                $selected['kind'] = $row['kind'];
                $selected['replaces_official'] = $row['id'];
            } else {
                $selected['acceptance_selection'] = array_diff_key($rule, array('reason' => true));
            }
            $selected['modes'] = array($display);
            $accepted[] = $selected;
        }
        if ($untouched) {
            $row['modes'] = $untouched;
            $accepted[] = $row;
        }
    }
    return $accepted;
}

function suiteProcess(array $args, $logPath, $root, $timeout)
{
    // 进程超时仍由当前测试环境的 GNU timeout 控制；每个方法拥有自己的 PHP 进程。
    $command = array_merge(array('/usr/bin/timeout', '--kill-after=5s', $timeout . 's'), $args);
    $command = implode(' ', array_map('escapeshellarg', $command));
    $descriptors = array(0 => array('file', '/dev/null', 'r'), 1 => array('file', $logPath, 'w'));
    // PHP 5.6 不支持 proc_open 的 redirect 描述符；shell 后缀为固定文本。
    $process = proc_open('exec ' . $command . ' 2>&1', $descriptors, $pipes, $root);
    if (!is_resource($process)) return array(null, '');
    $code = proc_close($process);
    $output = file_get_contents($logPath);
    if (is_string($output)) {
        $safe = Bootstrap::sanitize($output);
        if ($safe !== $output) file_put_contents($logPath, $safe);
    }
    return array($code, $output === false ? '' : $output);
}

function suiteRun($root, array $rows, array $options)
{
    Bootstrap::localConfig(); // 配置缺失时，在启动任何数据库用例之前停止。
    if (!is_executable('/usr/bin/timeout')) throw new RuntimeException('系统缺少 GNU timeout');
    $directory = $root . '/results/phpunit-' . date('Ymd_His') . '.' . str_replace('.', '', uniqid('', true));
    if (!mkdir($directory, 0700, true)) throw new RuntimeException('无法创建测试结果目录');
    echo '[REPORT] ', $directory, PHP_EOL;
    $framework = $options['framework'];
    $mode = $options['mode'];
    $backend = $options['backend'];
    $runtime = $root . '/runners/' . ($framework === 'thinkphp3.2.5' ? 'php56' : 'php80');
    $policy = $framework === 'thinkorm4'
        ? suiteJson($root . '/tests/support/thinkorm4/core/applicability.json') : array();
    $tests = $counts = array();
    $created = false;
    $createFailed = false;
    $passed = true;
    foreach ($rows as $i => $row) {
        $item = $row;
        $file = realpath(TestLayout::resolve($row['file']));
        $prefix = str_pad($i + 1, 3, '0', STR_PAD_LEFT) . '-' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $row['id']);
        $log = $directory . '/' . $prefix . '.log';
        $report = $directory . '/' . $prefix . '.json';
        $official = $row['execution'] === 'phpunit_source';
        $restriction = $official && $backend === 'kingbase'
            && isset($policy['kingbase_not_applicable'][basename($row['file'])])
                ? $policy['kingbase_not_applicable'][basename($row['file'])] : null;
        if ($file === false || strpos($file, $root . '/tests/' . $framework . '/') !== 0) {
            $item['status'] = 'PROCESS_ERROR';
            $item['reason'] = '用例文件缺失或位于框架用例目录之外';
        } elseif ($restriction && in_array($row['method'], $restriction['methods'], true)) {
            $item['status'] = 'NOT_APPLICABLE';
            $item['reason'] = $restriction['reason'];
        } elseif ($official && !isset($options['isolated-database']) && !isset($options['offline'])) {
            $item['status'] = 'BLOCKED';
            $item['reason'] = '原样核心使用固定表名，必须指定 ksuite_* 隔离库';
        } elseif ($official && $createFailed) {
            $item['status'] = 'BLOCKED';
            $item['reason'] = '隔离库未确认由本轮创建，停止原样核心用例';
        } else {
            $command = array('/bin/bash', $runtime);
            if ($official) {
                // 引导异常也要进日志并区分环境阻塞；异常栈不含参数，日志另做脱敏。
                $command = array_merge($command, array('-d', 'log_errors=1', '-d', 'error_log=/dev/stderr',
                    '-d', 'zend.exception_ignore_args=1'));
            }
            $command = array_merge($command, array($root . '/tests/support/'
                . ($official ? 'run_core.php' : 'run_case.php'), '--file=' . $file,
                '--method=' . $row['method'], '--mode=' . $mode, '--backend=' . $backend));
            $createNow = false;
            if ($official) {
                if (isset($options['offline'])) {
                    $command[] = '--offline';
                } else {
                    $command[] = '--isolated-database=' . $options['isolated-database'];
                    $createNow = isset($options['create-database']) && !$created;
                    if ($createNow) $command[] = '--create-database';
                }
            } else {
                $command[] = '--class=' . $row['klass'];
                $command[] = '--framework=' . $framework;
                $command[] = '--report=' . $report;
                if (isset($row['acceptance_selection'])) {
                    $command[] = '--acceptance-selection=' . json_encode($row['acceptance_selection']);
                }
                if ($framework === 'thinkorm4' && $mode === 'oracle' && $backend === 'kingbase'
                    && $row['group'] === 'core-modes-reference') {
                    // 大写业务用例要求 PDO 返回大写字段；其余用例按对象的实际列名返回。
                    $command[] = '--oracle-pdo-case=' . (isset($row['oracle_pdo_case']) ? $row['oracle_pdo_case'] : 'natural');
                }
                if (isset($options['keep-objects'])) $command[] = '--keep-objects';
            }
            echo '[RUN] ', $row['id'], ' ', basename($file), '::', $row['method'], PHP_EOL;
            list($code, $output) = suiteProcess($command, $log, $root, (int) $options['timeout']);
            $item['exit_code'] = $code;
            $item['log'] = $log;
            if ($createNow) {
                $created = strpos($output, '[CREATED_ISOLATION_DATABASE] ') !== false;
                $createFailed = !$created;
            }
            if ($code === null || $code === 124 || $code === 137) {
                $item['status'] = 'PROCESS_ERROR';
                $item['reason'] = $code === null ? '无法启动 PHP 子进程' : 'PHP 子进程超时或被中止';
            } elseif ($createFailed && $createNow) {
                $item['status'] = 'BLOCKED';
                $item['reason'] = '未能创建隔离库；不会回退使用已有库';
            } elseif ($official) {
                $item = array_merge($item, OfficialPhpunitOutcome::classify($code, $output, $file, $row['method']));
                if (preg_match('/^\[PHPUNIT\] \{"version":"([0-9.]+)"\}/m', $output, $match)) {
                    $item['executor'] = 'PHPUnit';
                    $item['phpunit_version'] = $match[1];
                }
            } elseif (is_file($report)) {
                // 报告缺损只影响当前用例，后续用例仍要运行并汇总。
                try {
                    $result = suiteJson($report);
                } catch (RuntimeException $e) {
                    $result = array();
                }
                $statuses = array('PASS', 'FAIL', 'LIMITATION', 'BLOCKED', 'NOT_APPLICABLE', 'PROCESS_ERROR', 'CLEANUP_FAILED');
                if (!isset($result['status'], $result['executor']) || $result['executor'] !== 'PHPUnit'
                    || !in_array($result['status'], $statuses, true)
                    || in_array($result['status'], array('PASS', 'NOT_APPLICABLE'), true) !== ($code === 0)) {
                    $item['reported_status'] = isset($result['status']) ? $result['status'] : null;
                    $item['status'] = 'PROCESS_ERROR';
                    $item['reason'] = '子进程报告缺少 PHPUnit 执行信息，或状态与退出码不一致';
                } else {
                    $item = array_merge($item, $result);
                }
                $item['report'] = $report;
            } else {
                $item['status'] = 'PROCESS_ERROR';
                $item['reason'] = '子进程未产生用例结果';
            }
        }
        $status = $item['status'];
        $counts[$status] = isset($counts[$status]) ? $counts[$status] + 1 : 1;
        if ($status !== 'PASS' && $status !== 'NOT_APPLICABLE') $passed = false;
        $tests[] = $item;
        echo '[STATUS] ', $row['id'], ' ', $status, PHP_EOL;
    }
    ksort($counts);
    $summary = array('tests' => $tests, 'counts' => $counts);
    if (isset($options['delivery'])) {
        $summary['scope'] = 'kingbase-delivery';
        $summary['framework'] = $framework;
        $summary['mode'] = $mode;
    }
    $json = json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR);
    if (file_put_contents($directory . '/summary.json', $json . PHP_EOL) === false) {
        throw new RuntimeException('无法写入测试结果汇总');
    }
    echo '[SUMMARY] ', json_encode($counts), PHP_EOL, '[REPORT] ', $directory, PHP_EOL;
    return $passed ? 0 : 1;
}

function suiteMain(array $argv)
{
    $options = suiteOptions($argv);
    if (isset($options['help'])) {
        suiteUsage();
        return 0;
    }
    if (isset($options['list']) === isset($options['run'])) {
        throw new InvalidArgumentException('请明确指定 --list 或 --run，二选一');
    }
    $modes = array('mysql' => 'MySQL', 'oracle' => 'Oracle', 'sqlserver' => 'SQL Server', 'pg' => 'PostgreSQL');
    $frameworks = array('thinkphp3.2.5' => 'ThinkPHP 3.2.5', 'thinkorm4' => 'ThinkORM 4');
    foreach (array('framework' => array_keys($frameworks), 'mode' => array_keys($modes),
        'group' => array('all', 'core', 'supplemental', 'adapter-points', 'framework-regression', 'stored-programs', 'non-requirement', 'core-modes-reference'),
        'backend' => array('kingbase', 'native')) as $key => $valid) {
        if (isset($options[$key]) && !in_array($options[$key], $valid, true)) {
            throw new InvalidArgumentException('无效参数值：--' . $key);
        }
    }
    if (isset($options['framework']) && $options['framework'] !== 'thinkorm4') {
        throw new InvalidArgumentException('本测试分支只包含 ThinkORM 4 用例');
    }
    if (isset($options['run']) && (!isset($options['framework']) || !isset($options['mode']))) {
        throw new InvalidArgumentException('运行用例必须指定 --framework 和 --mode');
    }
    if (isset($options['mode']) && $options['mode'] === 'pg' && $options['backend'] !== 'kingbase') {
        throw new InvalidArgumentException('PG 拒绝用例的目标只能是金仓');
    }
    if (isset($options['delivery']) && ($options['backend'] !== 'kingbase'
        || (isset($options['mode']) && $options['mode'] === 'pg'))) {
        throw new InvalidArgumentException('--delivery 只接受金仓 MySQL、Oracle、SQL Server');
    }
    if (!preg_match('/^[1-9][0-9]{0,5}$/D', $options['timeout'])) {
        throw new InvalidArgumentException('--timeout 必须是正整数（秒）');
    }
    if (isset($options['isolated-database'])
        && !preg_match('/^ksuite_[A-Za-z0-9_]{1,48}$/D', $options['isolated-database'])) {
        throw new InvalidArgumentException('隔离库名称必须使用 ksuite_ 前缀及字母、数字或下划线');
    }
    if (isset($options['create-database']) && (!isset($options['isolated-database']) || !isset($options['run']))) {
        throw new InvalidArgumentException('--create-database 仅能与 --run、--isolated-database 同时使用');
    }
    if (isset($options['offline']) && isset($options['isolated-database'])) {
        throw new InvalidArgumentException('--offline 不接受隔离数据库参数');
    }
    if (isset($options['auto-isolated-database']) && (!isset($options['run'], $options['delivery'], $options['class'])
        || isset($options['isolated-database']) || isset($options['create-database']) || isset($options['offline']))) {
        throw new InvalidArgumentException('--auto-isolated-database 仅用于按类运行交付用例，且不能与手工隔离库参数或 --offline 同用');
    }
    $root = Bootstrap::root();
    $rows = suiteRows($root, $modes, $frameworks);
    if (isset($options['delivery'])) {
        $rows = suiteAcceptanceRows($root, suiteDeliveryRows($root, $rows), $modes);
    }
    $rows = array_values(array_filter($rows, function ($row) use ($options, $modes) {
        return suiteMatches($row, $options, $modes);
    }));
    if (!$rows) throw new InvalidArgumentException('未找到匹配的用例');
    if (isset($options['list'])) {
        foreach ($rows as $row) {
            echo $row['id'], "\t", basename($row['file']), '::', $row['method'], "\t",
                implode(' / ', $row['frameworks']), "\t", implode(', ', $row['modes']), PHP_EOL;
        }
        echo '用例方法数：', count($rows), '（仅列清单，未访问数据库）', PHP_EOL;
        return 0;
    }
    if (isset($options['auto-isolated-database']) || isset($options['create-database'])) {
        $official = array_filter($rows, function ($row) { return $row['execution'] === 'phpunit_source'; });
        if (isset($options['auto-isolated-database']) && $options['mode'] === 'mysql' && $official) {
            $tag = date('Ymd_His') . '_' . substr(hash('sha256', uniqid((string) getmypid(), true)), 0, 12);
            $options['isolated-database'] = 'ksuite_class_' . $tag;
            $options['create-database'] = true;
        } elseif (isset($options['create-database']) && !$official) {
            throw new InvalidArgumentException('当前筛选不包含需要隔离库的原样核心用例');
        }
    }
    return suiteRun($root, $rows, $options);
}

try {
    date_default_timezone_set('Asia/Shanghai');
    exit(suiteMain($argv));
} catch (Exception $e) {
    fwrite(STDERR, '[ERROR] ' . $e->getMessage() . PHP_EOL);
    exit(2);
}
