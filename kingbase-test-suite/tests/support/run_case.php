<?php
// 独立进程入口：由 PHPUnit 调用一个既有场景并保留原来逐用例的 JSON 结果。
require __DIR__ . '/bootstrap.php';

use KingbaseTestSuite\Support\Bootstrap;
use KingbaseTestSuite\Support\EnvironmentException;
use KingbaseTestSuite\Support\PhpUnitRuntime;
use KingbaseTestSuite\Support\PhpUnitScenarioTest;
use KingbaseTestSuite\Support\RunnerOptions;
use KingbaseTestSuite\Support\TestCatalog;
use KingbaseTestSuite\Support\TestLayout;

ini_set('display_errors', '0');
ini_set('zend.exception_ignore_args', '1');
try {
    $options = RunnerOptions::parse($argv, array('file', 'class', 'method', 'framework', 'mode', 'backend', 'report',
        'oracle-pdo-case', 'acceptance-selection'), array('keep-objects', 'delivery'));
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(2);
}
foreach (array('file', 'class', 'method', 'framework', 'mode', 'backend', 'report') as $key) {
    if (!isset($options[$key]) || !is_string($options[$key]) || $options[$key] === '') {
        fwrite(STDERR, 'Missing --' . $key . PHP_EOL);
        exit(2);
    }
}
$file = realpath($options['file']);
if (!$file || !TestLayout::isIntegrationFile($file) || TestLayout::classFile($options['class']) !== $file
    || !preg_match('/^test[A-Za-z0-9_]+$/D', $options['method'])
    || $options['framework'] !== 'thinkorm4'
    || (!in_array($options['mode'], array('mysql', 'oracle', 'sqlserver'), true)
        && !($options['mode'] === 'pg' && $options['backend'] === 'kingbase'
             && $options['class'] === 'KingbaseTestSuite\\ThinkORM4\\AdapterPoints\\ModeConfigurationPriorityTest'
             && $options['method'] === 'testRejectPostgresqlModeEndpoint'))
    || $options['backend'] !== 'kingbase') {
    fwrite(STDERR, "Invalid test source, framework, mode or backend.\n");
    exit(2);
}
try {
    if ($options['mode'] === 'pg') {
        TestCatalog::assertPostgresqlRejection($file, $options['class'], $options['method']);
        if (isset($options['acceptance-selection']) || isset($options['oracle-pdo-case'])) {
            throw new InvalidArgumentException('模式拒绝测试不接受验收子场景或 Oracle 大小写选项');
        }
    } else {
        $row = TestCatalog::assertRegistered($options['framework'], $options['mode'], $file,
            $options['class'], $options['method'], 'integration');
        if (isset($options['acceptance-selection'])) {
            $scope = json_decode(file_get_contents(Bootstrap::root() . '/tests/manifests/acceptance-scope.json'), true);
            $rule = $scope['rules'][$options['framework'] . '/' . $options['mode']][$row['id']] ?? null;
            $selection = is_string($options['acceptance-selection']) ? json_decode($options['acceptance-selection'], true) : null;
            if (($scope['schema_version'] ?? null) !== 1 || !is_array($rule)
                || (!isset($rule['fixtures']) && !isset($rule['variant']))
                || $selection !== array_diff_key($rule, array('reason' => true))) {
                throw new InvalidArgumentException('未登记的验收子场景');
            }
        }
        if (isset($options['oracle-pdo-case']) && ($options['mode'] !== 'oracle'
            || $row['group'] !== 'core-modes-reference'
            || $options['oracle-pdo-case'] !== ($row['oracle_pdo_case'] ?? 'natural'))) {
            throw new InvalidArgumentException('未登记的 Oracle 大小写选项');
        }
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(2);
}

$report = array('file' => $file, 'class' => $options['class'], 'method' => $options['method'],
    'framework' => $options['framework'], 'mode' => $options['mode'], 'backend' => $options['backend'],
    'code_variant' => Bootstrap::sourceVariant(), 'status' => 'STARTED', 'assertions' => 0,
    'limitations' => array(), 'executor' => 'PHPUnit');
Bootstrap::logTo(STDOUT);
$complete = false;
$write = function () use (&$report, $options) {
    $safe = Bootstrap::sanitize($report);
    $encoded = json_encode($safe, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
    return file_put_contents($options['report'], $encoded . PHP_EOL, LOCK_EX) !== false;
};
register_shutdown_function(function () use (&$complete, &$report, $write) {
    if (!$complete) {
        $report['status'] = 'PROCESS_ERROR';
        $report['fatal'] = error_get_last();
        $write();
    }
});
try {
    if (isset($options['acceptance-selection'])) {
        $selection = $options['acceptance-selection'];
        $selection = is_string($selection) ? json_decode($selection, true) : null;
        if (!is_array($selection) || $options['backend'] !== 'kingbase') {
            throw new \InvalidArgumentException('验收筛选仅适用于金仓用例，且应使用 JSON 对象');
        }
        $options['acceptance-selection'] = $selection;
        $report['acceptance_selection'] = $selection;
    }
    if (isset($options['oracle-pdo-case'])) {
        if ($options['framework'] !== 'thinkorm4' || $options['mode'] !== 'oracle'
            || $options['backend'] !== 'kingbase'
            || !in_array($options['oracle-pdo-case'], array('natural', 'upper'), true)) {
            throw new \InvalidArgumentException('Oracle 大小写选项只适用于 ThinkORM 4 金仓 Oracle 用例');
        }
        // 仅影响当前 PHPUnit 子进程。业务连接和独立观察连接沿用测试 Context 的配置。
        if (!putenv('KS_TEST_ORACLE_PDO_CASE=' . $options['oracle-pdo-case'])
            || !putenv('KS_TEST_ORACLE_UPPER_COLNAME=off')) {
            throw new EnvironmentException('无法应用 Oracle 测试连接的大小写要求');
        }
    }
    $report['phpunit_version'] = PhpUnitRuntime::load($options['framework']);
    $test = new PhpUnitScenarioTest($options, $report);
    // 每个方法已在独立 PHP 进程，保留报告回调和本场景产生的诊断信息。
    $test->setBackupGlobals(false);
    $test->setBackupStaticAttributes(false);
    $suite = new \PHPUnit\Framework\TestSuite();
    $suite->setName('KingbaseES framework compatibility');
    $suite->addTest($test);
    $result = new \PHPUnit\Framework\TestResult();
    // 自编用例原本使用 PHP 自身的诊断规则；不改变告警、断言和异常的边界。
    foreach (array('Errors', 'Notices', 'Warnings', 'Deprecations') as $kind) {
        $option = 'convert' . $kind . 'ToExceptions';
        if (method_exists($result, $option)) {
            $result->$option(false);
        }
    }
    $suite->run($result);
    $report = $test->scenarioReport();
    $counts = array('tests' => $result->count(), 'failures' => $result->failureCount(),
        'errors' => $result->errorCount(), 'skipped' => $result->skippedCount(),
        'incomplete' => $result->notImplementedCount(), 'risky' => $result->riskyCount(),
        'warnings' => $result->warningCount());
    $report['phpunit'] = $counts;
    // PHPUnit 的输出也脱敏；不打印可能携带参数或凭据的异常调用栈。
    echo Bootstrap::sanitize($test->getActualOutput());
    Bootstrap::log('PHPUNIT', array('version' => $report['phpunit_version'], 'result' => $counts));
    if ($report['status'] === 'STARTED' || ($report['status'] === 'PASS'
        && ($counts['tests'] !== 1 || array_sum($counts) !== 1))) {
        $report['status'] = 'FAIL';
        $issues = array_merge($result->errors(), $result->failures(), $result->risky(), $result->warnings());
        $report['error'] = array('class' => 'PHPUnitExecutionError', 'message' => $issues
            ? reset($issues)->thrownException()->getMessage() : 'PHPUnit 未成功执行本用例一次');
    }
} catch (EnvironmentException $error) {
    $report['status'] = 'BLOCKED';
    $report['reason'] = $error->getMessage();
} catch (\Exception $error) {
    $report['status'] = 'PROCESS_ERROR';
    $report['error'] = array('class' => get_class($error), 'message' => $error->getMessage());
} catch (\Throwable $error) {
    $report['status'] = 'PROCESS_ERROR';
    $report['error'] = array('class' => get_class($error), 'message' => $error->getMessage());
}
$complete = true;
if (!$write()) {
    fwrite(STDERR, "Cannot write case report.\n");
    exit(2);
}
Bootstrap::log('RESULT', $report);
exit(in_array($report['status'], array('PASS', 'NOT_APPLICABLE'), true) ? 0 : 1);
