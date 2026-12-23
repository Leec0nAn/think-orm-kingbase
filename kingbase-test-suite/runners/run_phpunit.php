<?php
/**
 * 正式用例入口：只筛选、逐方法启动 PHPUnit 子进程、汇总结果。
 * ThinkORM 4 用例使用当前仓库的源码和 PHP 8.0 运行时。
 */
require_once dirname(__DIR__) . '/tests/support/bootstrap.php';

use KingbaseTestSuite\Support\Bootstrap;
use KingbaseTestSuite\Support\KingbaseMysqlCoreSession;
use KingbaseTestSuite\Support\OfficialPhpunitOutcome;
use KingbaseTestSuite\Support\TestCatalog;
use KingbaseTestSuite\Support\TestLayout;

function suiteUsage()
{
    echo "用法：runners/php80 runners/run_phpunit.php --run\n";
    echo "  --framework thinkorm4 --mode mysql|oracle|sqlserver\n";
    echo "  [--group all|core|supplemental|adapter-points|framework-regression|stored-programs|non-requirement|core-modes-reference]\n";
    echo "  [--class 类名] [--method 方法名] [--case 用例编号]\n";
    echo "  --delivery：只执行金仓三种兼容模式的验收用例和子场景。\n";
    echo "  [--timeout 秒数] [--keep-objects]\n";
    echo "  --auto-isolated-database：按类运行交付用例时，为选中的 MySQL 原样用例新建隔离库。\n";
    echo "  ThinkORM MySQL 原样核心：--isolated-database ksuite_名称 --create-database\n";
    echo "  ThinkORM MySQL CacheTest：--offline（不访问数据库）\n";
}

function suiteOptions(array $arguments)
{
    $flags = array('run', 'help', 'create-database', 'offline', 'keep-objects', 'delivery',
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
        && (!isset($row['legacy_name']) || $options['class'] !== $row['legacy_name'])) {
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
    if (($scope['schema_version'] ?? null) !== 1 || !is_array($scope['official_core'] ?? null)) {
        throw new RuntimeException('交付范围清单格式不正确');
    }
    $excluded = array();
    foreach ($scope['official_core'] as $id => $methods) {
        if (!is_string($id) || $id === '' || !is_array($methods) || !$methods
            || array_values($methods) !== $methods) {
            throw new RuntimeException('交付排除项格式不正确：' . $id);
        }
        foreach ($methods as $method) {
            if (!is_string($method) || !preg_match('/^test[A-Za-z0-9_]+$/D', $method)) {
                throw new RuntimeException('交付排除方法名无效：' . $id);
            }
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
    if (($scope['schema_version'] ?? null) !== 1 || !is_array($scope['rules'] ?? null)) {
        throw new RuntimeException('验收范围清单格式不正确');
    }
    $rules = $scope['rules'];
    $byId = $targets = array();
    foreach ($rows as $row) {
        $byId[$row['id']] = $row;
    }
    foreach ($rules as $key => $entries) {
        if (!is_string($key) || !preg_match('~^thinkorm4/(mysql|oracle|sqlserver)$~D', $key) || !is_array($entries)) {
            throw new RuntimeException('验收范围分组无效：' . $key);
        }
        list($framework, $mode) = explode('/', $key, 2);
        foreach ($entries as $id => $rule) {
            if (!is_array($rule) || count($rule) !== 2) {
                throw new RuntimeException('验收范围规则格式不正确：' . $key . '/' . $id);
            }
            $actions = array_intersect_key($rule, array_flip(array('exclude', 'replace', 'fixtures', 'variant')));
            if (count($actions) !== 1 || !is_string($rule['reason'] ?? null) || trim($rule['reason']) === ''
                || !isset($modes[$mode], $byId[$id])
                || $byId[$id]['framework'] !== $framework
                || !in_array($modes[$mode], $byId[$id]['modes'], true)) {
                throw new RuntimeException('验收范围规则与用例清单不一致：' . $key . '/' . $id);
            }
            if (array_key_exists('replace', $rule)) {
                $target = $rule['replace'];
                if (!is_string($target) || $id === $target || isset($targets[$target]) || !isset($byId[$target])
                    || $byId[$target]['framework'] !== $framework
                    || $byId[$target]['modes'] !== array($modes[$mode])
                    || $byId[$target]['execution'] !== 'integration' || isset($entries[$target])) {
                    throw new RuntimeException('验收替代用例不匹配：' . $key . '/' . $id);
                }
                $targets[$target] = true;
            } elseif (array_key_exists('exclude', $rule) && $rule['exclude'] !== true) {
                throw new RuntimeException('验收排除值必须为 true：' . $id);
            } elseif (!isset($rule['exclude']) && $byId[$id]['execution'] !== 'integration') {
                throw new RuntimeException('只可收窄独立测试子场景：' . $id);
            } elseif (array_key_exists('variant', $rule)
                && (!is_string($rule['variant']) || !preg_match('/^[a-z0-9][a-z0-9-]*$/D', $rule['variant']))) {
                throw new RuntimeException('验收子场景名称无效：' . $id);
            } elseif (array_key_exists('fixtures', $rule)) {
                $fixtures = $rule['fixtures'];
                if (!is_array($fixtures) || count($fixtures) !== 2
                    || !in_array($fixtures['set'] ?? null, array('basics', 'review'), true)
                    || !is_array($fixtures['ids'] ?? null) || !$fixtures['ids']
                    || array_values($fixtures['ids']) !== $fixtures['ids']) {
                    throw new RuntimeException('验收数据场景配置无效：' . $id);
                }
                $set = $fixtures['set'];
                require_once $root . '/fixtures/' . ($set === 'basics' ? 'routines' : 'routine-review') . '/' . $mode . '.php';
                $factory = ($set === 'basics' ? 'routine_cases_' : 'review_cases_') . $mode;
                $available = array_column($factory('RP1234567890'), 'id');
                $seen = array();
                foreach ($fixtures['ids'] as $fixture) {
                    if (!is_string($fixture) || !in_array($fixture, $available, true) || isset($seen[$fixture])) {
                        throw new RuntimeException('验收数据场景不存在或重复：' . $id);
                    }
                    $seen[$fixture] = true;
                }
            }
        }
    }
    $accepted = array();
    foreach ($rows as $row) {
        if (isset($targets[$row['id']])) continue;
        $untouched = array();
        foreach ($row['modes'] as $display) {
            $mode = array_search($display, $modes, true);
            if ($mode === false) continue;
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

/** 单组、矩阵共享同一套选择和验收规则。 */
function suiteSelectedRows($root, array $options)
{
    $modes = array('mysql' => 'MySQL', 'oracle' => 'Oracle', 'sqlserver' => 'SQL Server');
    $rows = TestCatalog::rows();
    if (isset($options['delivery'])) {
        $rows = suiteAcceptanceRows($root, suiteDeliveryRows($root, $rows), $modes);
    }
    $rows = array_values(array_filter($rows, function ($row) use ($options, $modes) {
        return suiteMatches($row, $options, $modes);
    }));
    if (!$rows) throw new InvalidArgumentException('未找到匹配的用例');
    $seen = array();
    foreach ($rows as $row) {
        if (isset($seen[$row['id']])) throw new RuntimeException('筛选后的用例编号重复：' . $row['id']);
        $seen[$row['id']] = true;
    }
    return $rows;
}

function suiteProcess(array $args, $logPath, $root, $timeout)
{
    // 进程超时仍由当前测试环境的 GNU timeout 控制；每个方法拥有自己的 PHP 进程。
    $command = array_merge(array('/usr/bin/timeout', '--kill-after=5s', $timeout . 's'), $args);
    $command = implode(' ', array_map('escapeshellarg', $command));
    $descriptors = array(0 => array('file', '/dev/null', 'r'), 1 => array('file', $logPath, 'w'));
    // 命令参数独立转义，合并标准错误以记录子进程诊断。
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

function suiteIntegrationResult(array $item, array $result, $file, $mode, $backend, $code)
{
    $identity = array('file' => $file, 'class' => $item['klass'], 'method' => $item['method'],
        'framework' => $item['framework'], 'mode' => $mode, 'backend' => $backend);
    foreach ($identity as $key => $value) {
        if (($result[$key] ?? null) !== $value) {
            throw new RuntimeException('子进程报告与选中的用例不一致：' . $key);
        }
    }
    if (($result['acceptance_selection'] ?? null) !== ($item['acceptance_selection'] ?? null)) {
        throw new RuntimeException('子进程报告与指定的验收子场景不一致');
    }
    $statuses = array('PASS', 'FAIL', 'LIMITATION', 'BLOCKED', 'NOT_APPLICABLE', 'PROCESS_ERROR', 'CLEANUP_FAILED');
    $status = $result['status'] ?? null;
    $assertions = $result['assertions'] ?? null;
    if (($result['executor'] ?? null) !== 'PHPUnit' || !in_array($status, $statuses, true)
        || !is_int($assertions) || $assertions < 0 || ($status === 'PASS' && $assertions === 0)
        || $code !== (in_array($status, array('PASS', 'NOT_APPLICABLE'), true) ? 0 : 1)) {
        throw new RuntimeException('子进程报告的状态、断言、执行器或退出码无效');
    }
    if (in_array($status, array('PASS', 'NOT_APPLICABLE'), true)) {
        $counts = array('tests' => 1, 'failures' => 0, 'errors' => 0, 'skipped' => $status === 'PASS' ? 0 : 1,
            'incomplete' => 0, 'risky' => 0, 'warnings' => 0);
        if (($result['phpunit'] ?? null) !== $counts || !is_string($result['phpunit_version'] ?? null)
            || !preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/D', $result['phpunit_version'])) {
            throw new RuntimeException('子进程没有对应的 PHPUnit 单用例完成证据');
        }
    }
    // 诊断数据可补充结果，不得覆盖用例清单、退出码或日志位置。
    $fields = array_intersect_key($result, $item);
    unset($fields['file'], $fields['class'], $fields['method'], $fields['framework'], $fields['mode'],
        $fields['backend'], $fields['acceptance_selection'], $fields['assertions']);
    if ($fields) throw new RuntimeException('子进程报告包含不应改写的用例登记字段');
    return array_merge($item, $result);
}

function suiteRun($root, array $rows, array $options)
{
    // 离线缓存用例不读取数据库连接；其他用例在执行前读取已配置的目标。
    $config = isset($options['offline']) ? array() : Bootstrap::localConfig();
    if (!is_executable('/usr/bin/timeout')) throw new RuntimeException('系统缺少 GNU timeout');
    $directory = $root . '/results/phpunit-' . date('Ymd_His') . '.' . str_replace('.', '', uniqid('', true));
    if (!mkdir($directory, 0700, true)) throw new RuntimeException('无法创建测试结果目录');
    echo '[REPORT] ', $directory, PHP_EOL;
    $framework = $options['framework'];
    $mode = $options['mode'];
    $backend = $options['backend'];
    $runtime = $root . '/runners/php80';
    $policy = suiteJson($root . '/tests/support/thinkorm4/core/applicability.json');
    $tests = $counts = array();
    $isolation = array('database' => $options['isolated-database'] ?? null, 'created' => false, 'cleaned' => false);
    $isolationOwner = $directory . '/isolation.json';
    $isolationTarget = null;
    $createFailed = false;
    $passed = true;
    try {
        foreach ($rows as $i => $row) {
            $item = $row + array('assertions' => 0);
            $file = TestLayout::resolve($row['file']);
            $prefix = str_pad($i + 1, 3, '0', STR_PAD_LEFT) . '-' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $row['id']);
            $log = $directory . '/' . $prefix . '.log';
            $report = $directory . '/' . $prefix . '.json';
            $official = $row['execution'] === 'phpunit_source';
            $restriction = $official
                && isset($policy['kingbase_not_applicable'][basename($row['file'])])
                    ? $policy['kingbase_not_applicable'][basename($row['file'])] : null;
            $validFile = $file !== false && TestLayout::classFile($row['klass']) === $file
                && ($official ? TestLayout::isOfficialCoreFile($file) : TestLayout::isIntegrationFile($file));
            $restricted = $restriction && in_array($row['method'], $restriction['methods'], true);
            if ($validFile && !$restricted && $official && !isset($options['offline'])
                && isset($options['create-database']) && !$isolation['created'] && !$createFailed) {
                try {
                    Bootstrap::driverGuard();
                    $isolationTarget = $config['targets']['kingbase_mysql'] ?? null;
                    if (!is_array($isolationTarget)) throw new RuntimeException('缺少金仓 MySQL 测试库配置');
                    KingbaseMysqlCoreSession::createIsolationDatabase($isolationTarget, $isolation['database']);
                    $isolation['created'] = true;
                    KingbaseMysqlCoreSession::writeIsolationOwner($isolationTarget, $isolation['database'], $isolationOwner);
                    Bootstrap::log('CREATED_ISOLATION_DATABASE', array('name' => $isolation['database']));
                } catch (Throwable $error) {
                    $createFailed = true;
                    $isolation['reason'] = Bootstrap::sanitize($error->getMessage());
                }
            }
            if (!$validFile) {
                $item['status'] = 'PROCESS_ERROR';
                $item['reason'] = '用例文件缺失或不属于对应的测试白名单';
            } elseif ($restricted) {
                $item['status'] = 'NOT_APPLICABLE';
                $item['reason'] = $restriction['reason'];
            } elseif ($official && !isset($options['isolated-database']) && !isset($options['offline'])) {
                $item['status'] = 'BLOCKED';
                $item['reason'] = '原样核心使用固定表名，必须指定 ksuite_* 隔离库';
            } elseif ($official && $createFailed) {
                $item['status'] = 'BLOCKED';
                $item['reason'] = '本轮隔离库初始化失败：' . $isolation['reason'];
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
                if ($official) {
                    if (isset($options['offline'])) {
                        $command[] = '--offline';
                    } else {
                        $command[] = '--isolated-database=' . $options['isolated-database'];
                        $command[] = '--isolation-owner=' . $isolationOwner;
                    }
                } else {
                    $command[] = '--class=' . $row['klass'];
                    $command[] = '--framework=' . $framework;
                    $command[] = '--report=' . $report;
                    if (isset($row['acceptance_selection'])) {
                        $command[] = '--acceptance-selection=' . json_encode($row['acceptance_selection']);
                    }
                    if ($mode === 'oracle') {
                        if (isset($options['delivery'])) {
                            $command[] = '--delivery';
                        }
                        if ($row['group'] === 'core-modes-reference') {
                            // 大写业务用例要求 PDO 返回大写字段；其余用例按对象的实际列名返回。
                            $command[] = '--oracle-pdo-case=' . (isset($row['oracle_pdo_case']) ? $row['oracle_pdo_case'] : 'natural');
                        }
                    }
                    if (isset($options['keep-objects'])) $command[] = '--keep-objects';
                }
                echo '[RUN] ', $row['id'], ' ', basename($file), '::', $row['method'], PHP_EOL;
                list($code, $output) = suiteProcess($command, $log, $root, (int) $options['timeout']);
                $item['exit_code'] = $code;
                $item['log'] = $log;
                if ($code === null || $code === 124 || $code === 137) {
                    $item['status'] = 'PROCESS_ERROR';
                    $item['reason'] = $code === null ? '无法启动 PHP 子进程' : 'PHP 子进程超时或被中止';
                } elseif ($official) {
                    $item = array_merge($item, OfficialPhpunitOutcome::classify($code, $output, $file, $row['method']));
                    if (preg_match('/^\[PHPUNIT\] \{"version":"([0-9.]+)"\}/m', $output, $match)) {
                        $item['executor'] = 'PHPUnit';
                        $item['phpunit_version'] = $match[1];
                    }
                } elseif (is_file($report)) {
                    // 报告缺损只影响当前用例，后续用例仍要运行并汇总。
                    try {
                        $item = suiteIntegrationResult($item, suiteJson($report), $file, $mode, $backend, $code);
                    } catch (RuntimeException $e) {
                        $item['status'] = 'PROCESS_ERROR';
                        $item['reason'] = $e->getMessage();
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
    } finally {
        // 已有隔离库或创建失败的库不属于本轮，绝不清理。
        if ($isolation['created']) {
            try {
                KingbaseMysqlCoreSession::dropIsolationDatabase($isolationTarget, $isolation['database']);
                $isolation['cleaned'] = true;
                Bootstrap::log('CLEANED_ISOLATION_DATABASE', array('name' => $isolation['database']));
            } catch (Throwable $error) {
                $isolation['reason'] = Bootstrap::sanitize($error->getMessage());
                $passed = false;
            } finally {
                // 本轮结束后所有权标记不再有效，即使数据库清理失败也不允许后续复用。
                if (is_file($isolationOwner) && !unlink($isolationOwner)) {
                    $isolation['reason'] = '无法清除本轮隔离库所有权标记';
                    $isolation['cleaned'] = false;
                    $passed = false;
                }
            }
        }
    }
    ksort($counts);
    $summary = array('tests' => $tests, 'counts' => $counts, 'isolation' => $isolation);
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
    if (isset($isolation['reason'])) Bootstrap::log('ISOLATION_ERROR', $isolation);
    return $passed ? 0 : 1;
}

function suiteMain(array $argv)
{
    $options = suiteOptions($argv);
    if (isset($options['help'])) {
        suiteUsage();
        return 0;
    }
    if (!isset($options['run'])) {
        throw new InvalidArgumentException('请指定 --run 运行用例');
    }
    $modes = array('mysql' => 'MySQL', 'oracle' => 'Oracle', 'sqlserver' => 'SQL Server');
    $frameworks = array('thinkorm4' => 'ThinkORM 4');
    foreach (array('framework' => array_keys($frameworks), 'mode' => array_keys($modes),
        'group' => array('all', 'core', 'supplemental', 'adapter-points', 'framework-regression', 'stored-programs', 'non-requirement', 'core-modes-reference'),
        'backend' => array('kingbase')) as $key => $valid) {
        if (isset($options[$key]) && !in_array($options[$key], $valid, true)) {
            throw new InvalidArgumentException('无效参数值：--' . $key);
        }
    }
    if (isset($options['run']) && (!isset($options['framework']) || !isset($options['mode']))) {
        throw new InvalidArgumentException('运行用例必须指定 --framework 和 --mode');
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
    if (isset($options['isolated-database']) && !isset($options['create-database'])) {
        throw new InvalidArgumentException('隔离库必须由本轮创建，不允许使用已有数据库');
    }
    if (isset($options['offline']) && isset($options['isolated-database'])) {
        throw new InvalidArgumentException('--offline 不接受隔离数据库参数');
    }
    if (isset($options['auto-isolated-database']) && (!isset($options['run'], $options['delivery'], $options['class'])
        || isset($options['isolated-database']) || isset($options['create-database']) || isset($options['offline']))) {
        throw new InvalidArgumentException('--auto-isolated-database 仅用于按类运行交付用例，且不能与手工隔离库参数或 --offline 同用');
    }
    $root = Bootstrap::root();
    $rows = suiteSelectedRows($root, $options);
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

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    try {
        date_default_timezone_set('Asia/Shanghai');
        exit(suiteMain($argv));
    } catch (Throwable $e) {
        fwrite(STDERR, '[ERROR] ' . Bootstrap::sanitize($e->getMessage()) . PHP_EOL);
        exit(2);
    }
}
