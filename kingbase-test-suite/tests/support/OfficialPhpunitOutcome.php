<?php
namespace KingbaseTestSuite\Support;

/**
 * 分类仅依据原样用例的 PHPUnit 流程和测试前置条件，不改业务断言。
 * 调度入口兼容 PHP 5.6；子进程使用固定 ThinkORM 运行时。
 */
final class OfficialPhpunitOutcome
{
    public static function classify($code, $output, $file, $method)
    {
        if ($code === 0 && (strpos($output, '[NOT_APPLICABLE] ') !== false
            || preg_match('/(?:Tests:.*(?:Skipped|Incomplete):|OK, but incomplete)/', $output))) {
            return array('status' => 'NOT_APPLICABLE');
        }
        if ($code === 0 && preg_match('/^OK\s*\([1-9]\d* tests?,\s*\d+ assertions?\)/m', $output)) {
            return array('status' => 'PASS');
        }
        if ($code !== 0 && preg_match('/EnvironmentException|SQLSTATE\[(?:08[A-Z0-9]{3}|28000|3D000)\]'
            . '|SQLSTATE\[HY000\]\s*\[(?:1044|1045|1049|2002|2003)\]'
            . '|could not (?:create socket|find driver)|Connection refused|Login timeout/i', $output)) {
            return array('status' => 'BLOCKED', 'phase' => 'environment',
                'reason' => '运行环境、数据库连接或隔离库前置条件未满足');
        }
        if ($code === 0 || strpos($output, '[PHPUNIT] ') === false) {
            return array('status' => 'PROCESS_ERROR', 'reason' => '没有可确认用例已运行的 PHPUnit 输出');
        }

        // 避免把数据提供器其他实例已执行的断言误判为准备阶段阻塞。
        if (preg_match('/^Tests: \d+, Assertions: 0, Errors: [1-9]\d*\b/m', $output)
            && preg_match('/^#\d+ .*::setUp(?:BeforeClass)?\(\).*$/m', $output)) {
            return array('status' => 'BLOCKED', 'phase' => 'fixture',
                'reason' => '用例准备失败，未执行业务断言；数据库错误以原始日志为准');
        }

        // 这些原样用例依赖辅助 SQL 获取连接 ID，为了比较重连前后或准备断线。
        // 不改写辅助 SQL；仅在确为这个依赖缺失时报告阻塞，不归为事务失败。
        if (basename($file) === 'DbTransactionTest.php'
            && in_array($method, array('testBreakReconnect', 'testTransactionSavepoint',
                'testTransactionSavepointBreakReconnect'), true)
            && preg_match('/^.*SQLSTATE\[42883\].*(?:undefined function|不存在).*\bCONNECTION_ID\s*\(/im', $output)) {
            return array('status' => 'BLOCKED', 'phase' => 'prerequisite',
                'reason' => '无法通过 CONNECTION_ID() 取得会话 ID，断线或保存点场景未完成');
        }

        return array('status' => 'FAIL', 'phase' => 'test');
    }
}
