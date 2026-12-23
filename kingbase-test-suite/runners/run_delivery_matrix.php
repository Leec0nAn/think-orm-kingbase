<?php
/** 并行启动本框架三组 PHPUnit 交付执行；不改变各组用例、断言或退出码。 */
require_once __DIR__ . '/run_phpunit.php';

use KingbaseTestSuite\Support\TestLayout;

function matrixLine($tag, $payload)
{
    fwrite(STDOUT, '[' . $tag . '] ' . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL);
    fflush(STDOUT);
}

function matrixProgress(array &$job)
{
    if (!is_resource($job['reader'])) return false;
    // 文件在子进程运行时继续增长；重新定位以清除上次读取的 EOF 状态。
    fseek($job['reader'], ftell($job['reader']));
    $new = stream_get_contents($job['reader']);
    if (!is_string($new) || $new === '') return false;
    $lines = explode("\n", $job['partial'] . $new);
    $job['partial'] = array_pop($lines);
    $changed = false;
    foreach ($lines as $line) {
        if (strncmp($line, '[STATUS] ', 9) === 0) {
            ++$job['reported'];
            $changed = true;
        }
    }
    return $changed;
}

function matrixGroupResult($results, array $job, $exit, array $statuses)
{
    $result = array('group' => $job['group'], 'log' => $job['log'], 'exit_code' => $exit);
    if ($job['launch_error'] !== null) throw new RuntimeException($job['launch_error']);
    if ($exit !== 0 && $exit !== 1) throw new RuntimeException('执行入口未完成（配置、清单或进程错误，见分组日志）');
    $output = file_get_contents($job['log']);
    if (!is_string($output)) throw new RuntimeException('无法读取分组日志');
    preg_match_all('/^\[REPORT\] ([^\r\n]+)\r?$/m', $output, $reports);
    if (count($reports[1]) !== 2 || $reports[1][0] !== $reports[1][1]) {
        throw new RuntimeException('缺少完整的 PHPUnit 结果目录');
    }
    $report = realpath($reports[1][0] . '/summary.json');
    if (!$report || dirname(dirname($report)) !== $results || !is_file($report)
        || $report !== $reports[1][0] . '/summary.json' || strpos(basename(dirname($report)), 'phpunit-') !== 0) {
        throw new RuntimeException('缺少可用的 PHPUnit summary.json');
    }
    $summary = json_decode(file_get_contents($report), true);
    if (!is_array($summary) || !isset($summary['scope'], $summary['framework'], $summary['mode'], $summary['tests'], $summary['counts'])
        || $summary['scope'] !== 'kingbase-delivery' || $summary['framework'] !== $job['framework']
        || $summary['mode'] !== $job['mode'] || !is_array($summary['tests']) || !$summary['tests'] || !is_array($summary['counts'])) {
        throw new RuntimeException('PHPUnit 汇总缺失或不属于该交付分组');
    }
    // 重新使用同一验收清单，防止缺少、重复或替换用例的报告仍显示全部通过。
    if (count($summary['tests']) !== count($job['rows'])) {
        throw new RuntimeException('PHPUnit 汇总用例数量与交付范围不一致');
    }
    preg_match_all('/^\[STATUS\] ([^\r\n]+)\r?$/m', $output, $reported);
    $counts = $expectedStatus = array();
    $assertions = 0;
    foreach ($job['rows'] as $index => $row) {
        $test = $summary['tests'][$index] ?? null;
        if (!is_array($test)) throw new RuntimeException('缺少交付用例结果：' . $row['id']);
        foreach (array('id', 'klass', 'method', 'execution', 'framework', 'modes', 'acceptance_selection', 'replaces_official') as $key) {
            if (($test[$key] ?? null) !== ($row[$key] ?? null)) {
                throw new RuntimeException('PHPUnit 用例与交付清单不一致：' . $row['id'] . ' (' . $key . ')');
            }
        }
        $file = TestLayout::resolve($row['file']);
        if ($file === false || !in_array($test['file'] ?? null, array($row['file'], $file), true)) {
            throw new RuntimeException('PHPUnit 用例文件与交付清单不一致：' . $row['id']);
        }
        if (!isset($test['status'], $test['assertions']) || !in_array($test['status'], $statuses, true)
            || !is_int($test['assertions']) || $test['assertions'] < 0) {
            throw new RuntimeException('PHPUnit 用例状态或断言数不合法：' . $row['id']);
        }
        if ($test['status'] === 'PASS' && ($test['assertions'] === 0
            || ($test['executor'] ?? null) !== 'PHPUnit' || ($test['exit_code'] ?? null) !== 0)) {
            throw new RuntimeException('通过的用例缺少有效 PHPUnit 断言：' . $row['id']);
        }
        $status = $test['status'];
        $expectedStatus[] = $row['id'] . ' ' . $status;
        $assertions += $test['assertions'];
        $counts[$status] = isset($counts[$status]) ? $counts[$status] + 1 : 1;
    }
    if ($reported[1] !== $expectedStatus) {
        throw new RuntimeException('分组日志与 PHPUnit 汇总的用例结果不一致');
    }
    if (isset($job['isolated_database'])) {
        $isolation = $summary['isolation'] ?? null;
        if (!is_array($isolation) || ($isolation['database'] ?? null) !== $job['isolated_database']
            || ($isolation['created'] ?? false) !== true || ($isolation['cleaned'] ?? false) !== true) {
            throw new RuntimeException('本轮 MySQL 隔离库未确认创建并清理，见分组日志');
        }
        $result['isolation'] = $isolation;
    }
    $declared = $summary['counts'];
    ksort($counts);
    ksort($declared);
    if ($declared !== $counts || $exit !== (array_diff(array_keys($counts), array('PASS', 'NOT_APPLICABLE')) ? 1 : 0)) {
        throw new RuntimeException('退出码、用例结果与 PHPUnit 计数不一致');
    }
    return $result + array('status' => 'COMPLETE', 'counts' => $counts, 'assertions' => $assertions, 'summary' => $report);
}

function matrixRun()
{
    date_default_timezone_set('Asia/Shanghai');
    $root = dirname(__DIR__);
    $results = $root . '/results';
    if (!is_dir($results) && !mkdir($results, 0700, true) && !is_dir($results)) {
        throw new RuntimeException('无法创建结果根目录');
    }
    $results = realpath($results);
    $tag = date('Ymd_His') . '_' . substr(hash('sha256', uniqid((string) getmypid(), true)), 0, 12);
    $directory = $results . '/delivery-matrix.' . $tag;
    if (!mkdir($directory, 0700)) throw new RuntimeException('无法创建本次交付结果目录');
    matrixLine('MATRIX_START', array('groups' => 3, 'evidence' => $directory));

    $statuses = array('PASS', 'FAIL', 'LIMITATION', 'BLOCKED', 'NOT_APPLICABLE', 'PROCESS_ERROR', 'CLEANUP_FAILED');
    $jobs = array();
    $framework = 'thinkorm4';
    $selected = array();
    foreach (array('mysql', 'oracle', 'sqlserver') as $mode) {
        $selected[$mode] = suiteSelectedRows($root, suiteOptions(array('run_phpunit.php', '--run', '--delivery',
            '--framework', $framework, '--mode', $mode)));
    }
    foreach ($selected as $mode => $rows) {
        $group = $framework . '-' . $mode;
        $log = $directory . '/' . $group . '.log';
        $args = array($root . '/runners/php80', $root . '/runners/run_phpunit.php', '--run', '--delivery',
            '--framework', $framework, '--mode', $mode);
        $job = array('group' => $group, 'framework' => $framework, 'mode' => $mode, 'log' => $log,
            'exit_file' => $directory . '/' . $group . '.exit', 'partial' => '', 'reported' => 0,
            'result' => null, 'launch_error' => null, 'rows' => $rows);
        if ($mode === 'mysql') {
            $job['isolated_database'] = 'ksuite_delivery_' . $tag;
            $args = array_merge($args, array('--isolated-database', $job['isolated_database'], '--create-database'));
        }

        // 与单组入口相同，逐个引用固定参数；重定向使用常量，不拼接外部输入。
        $command = 'exec ' . implode(' ', array_map('escapeshellarg', $args)) . ' 2>&1';
        $job['process'] = proc_open($command, array(0 => array('file', '/dev/null', 'r'),
            1 => array('file', $log, 'w')), $pipes, $root);
        $job['reader'] = is_file($log) ? fopen($log, 'r') : false;
        if (!is_resource($job['process'])) {
            $job['launch_error'] = '无法启动该组 PHP 进程';
            if (!is_file($log)) file_put_contents($log, '[ERROR] ' . $job['launch_error'] . PHP_EOL);
        }
        $jobs[$group] = $job;
        $start = array('group' => $group, 'status' => $job['launch_error'] === null ? 'RUNNING' : 'START_ERROR');
        if (isset($job['isolated_database'])) $start['isolated_database'] = $job['isolated_database'];
        matrixLine('MATRIX_GROUP', $start);
    }

    $pending = count($jobs);
    $lastUpdate = 0;
    while ($pending > 0) {
        $changed = false;
        foreach ($jobs as &$job) {
            if ($job['result'] !== null) continue;
            if (matrixProgress($job)) $changed = true;
            $exit = 2;
            if (is_resource($job['process'])) {
                $state = proc_get_status($job['process']);
                if ($state['running']) continue;
                $closed = proc_close($job['process']);
                // 某些 PHP 版本 proc_get_status() 已取走退出码，此时 proc_close() 返回 -1。
                $exit = $state['exitcode'] >= 0 ? $state['exitcode'] : $closed;
                if ($exit < 0 && $state['signaled']) $exit = 128 + $state['termsig'];
                matrixProgress($job);
            }
            if (is_resource($job['reader'])) fclose($job['reader']);
            try {
                if (file_put_contents($job['exit_file'], $exit . PHP_EOL, LOCK_EX) === false) {
                    throw new RuntimeException('无法保存分组退出码');
                }
                $job['result'] = matrixGroupResult($results, $job, $exit, $statuses);
            } catch (Exception $e) {
                $job['result'] = array('group' => $job['group'], 'status' => 'RUNNER_ERROR', 'exit_code' => $exit,
                    'reason' => $e->getMessage(), 'log' => $job['log']);
            }
            --$pending;
            $changed = true;
        }
        unset($job);
        if ($changed && ($lastUpdate === 0 || microtime(true) - $lastUpdate >= 8 || $pending === 0)) {
            $progress = array();
            foreach ($jobs as $group => $job) $progress[$group] = $job['reported'];
            matrixLine('MATRIX_PROGRESS', array('finished_groups' => count($jobs) - $pending, 'reported_cases' => $progress));
            $lastUpdate = microtime(true);
        }
        if ($pending > 0) usleep(200000);
    }

    $totals = array_fill_keys($statuses, 0);
    $errors = 0;
    $assertions = 0;
    $nonzero = false;
    foreach ($jobs as $job) {
        $result = $job['result'];
        matrixLine('MATRIX_RESULT', $result);
        if ($result['status'] === 'RUNNER_ERROR') {
            ++$errors;
            continue;
        }
        if ($result['exit_code'] !== 0) $nonzero = true;
        foreach ($result['counts'] as $status => $count) $totals[$status] += $count;
        $assertions += $result['assertions'];
    }
    $executed = $totals['PASS'] + $totals['FAIL'] + $totals['LIMITATION'] + $totals['CLEANUP_FAILED'];
    $total = array_sum($totals);
    $applicable = $total - $totals['NOT_APPLICABLE'];
    matrixLine('MATRIX_SUMMARY', array('groups' => count($jobs), 'completed_groups' => count($jobs) - $errors,
        'runner_error_groups' => $errors, 'total' => $total, 'executed' => $executed, 'applicable' => $applicable,
        'execution_rate' => $errors === 0 && $applicable > 0 ? round(100 * $executed / $applicable, 2) : null,
        'pass_rate' => $errors === 0 && $executed > 0 ? round(100 * $totals['PASS'] / $executed, 2) : null,
        'counts' => $totals, 'assertions' => $assertions, 'evidence' => $directory));
    return $errors ? 2 : ($nonzero ? 1 : 0);
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') !== __FILE__) return;
if ($argv === array($argv[0], '--help')) {
    echo "用法：runners/php80 runners/run_delivery_matrix.php\n";
    echo "并行运行 ThinkORM 4 三种金仓兼容模式的交付用例；MySQL 自动创建并清理本次隔离库。\n";
    echo "退出码：0=分组全部完成且无失败，1=已完成分组中有未通过用例，2=至少一个分组未能完成。\n";
    exit(0);
}
if (count($argv) !== 1) {
    fwrite(STDERR, "不接受筛选参数；单组请使用 runners/run_phpunit.php。\n");
    exit(2);
}
try {
    exit(matrixRun());
} catch (Exception $e) {
    fwrite(STDERR, '[MATRIX_ERROR] ' . $e->getMessage() . PHP_EOL);
    exit(2);
}
