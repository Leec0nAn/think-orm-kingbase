<?php
namespace KingbaseTestSuite\Support;

/**
 * 分类仅依据原样用例的 PHPUnit 流程和测试前置条件，不改业务断言。
 * 调度入口和子进程使用固定的 ThinkORM 测试运行时。
 */
final class OfficialPhpunitOutcome
{
    public static function classify($code, $output, $file, $method)
    {
        // 必须存在本次 PHPUnit 的启动标记和完整的最终统计；不能把中间日志当作通过结果。
        $started = preg_match_all('/^\[PHPUNIT\] \{"version":"[0-9.]+"\}\r?$/m', $output) === 1;
        $result = $started ? self::result($output) : null;
        $counts = array('assertions' => $result === null ? 0 : $result['assertions']);
        if ($code === 0 && strpos($output, '[PHPUNIT] ') === false
            && preg_match_all('/^\[NOT_APPLICABLE\] (\{[^\r\n]+\})\r?$/m', $output, $matches) === 1) {
            $restriction = json_decode($matches[1][0], true);
            if (is_array($restriction) && ($restriction['method'] ?? null) === $method
                && is_string($restriction['reason'] ?? null) && $restriction['reason'] !== '') {
                return $counts + array('status' => 'NOT_APPLICABLE', 'reason' => $restriction['reason']);
            }
        }
        if ($code === 0 && $result !== null) {
            if ($result['ok'] && $result['assertions'] > 0) {
                return $counts + array('status' => 'PASS');
            }
            // 数据提供器可能运行多组参数，只有全部跳过才属于不适用。
            if (!$result['ok'] && $result['details'] === array('Skipped' => $result['tests'])) {
                return $counts + array('status' => 'NOT_APPLICABLE');
            }
        }
        if ($code !== 0 && preg_match('/EnvironmentException|SQLSTATE\[(?:08[A-Z0-9]{3}|28000|3D000)\]'
            . '|SQLSTATE\[HY000\]\s*\[(?:1044|1045|1049|2002|2003)\]'
            . '|could not (?:create socket|find driver)|Connection refused|Login timeout/i', $output)) {
            return $counts + array('status' => 'BLOCKED', 'phase' => 'environment',
                'reason' => '运行环境、数据库连接或隔离库前置条件未满足');
        }
        if ($code === 0 || $result === null || $result['ok']) {
            return $counts + array('status' => 'PROCESS_ERROR', 'reason' => 'PHPUnit 未产生完整且与退出码一致的有效断言结果');
        }

        // 避免把数据提供器其他实例已执行的断言误判为准备阶段阻塞。
        if (preg_match('/^Tests: \d+, Assertions: 0, Errors: [1-9]\d*\b/m', $output)
            && preg_match('/^#\d+ .*::setUp(?:BeforeClass)?\(\).*$/m', $output)) {
            return $counts + array('status' => 'BLOCKED', 'phase' => 'fixture',
                'reason' => '用例准备失败，未执行业务断言；数据库错误以原始日志为准');
        }

        // 这些原样用例依赖辅助 SQL 获取连接 ID，为了比较重连前后或准备断线。
        // 不改写辅助 SQL；仅在确为这个依赖缺失时报告阻塞，不归为事务失败。
        if (basename($file) === 'DbTransactionTest.php'
            && in_array($method, array('testBreakReconnect', 'testTransactionSavepoint',
                'testTransactionSavepointBreakReconnect'), true)
            && preg_match('/^.*SQLSTATE\[42883\].*(?:undefined function|不存在).*\bCONNECTION_ID\s*\(/im', $output)) {
            return $counts + array('status' => 'BLOCKED', 'phase' => 'prerequisite',
                'reason' => '无法通过 CONNECTION_ID() 取得会话 ID，断线或保存点场景未完成');
        }

        return $counts + array('status' => 'FAIL', 'phase' => 'test');
    }

    private static function result($output)
    {
        // PHPUnit 9.6 的最终统计行，既校验计数也拒绝重复或缺失的统计。
        if (preg_match_all('/^(?:OK\s*\([0-9]+ tests?,[^\r\n]*\)|Tests: [0-9]+, Assertions: [^\r\n]+)\r?$/m',
            $output, $lines) !== 1) return null;
        $line = trim($lines[0][0]);
        if (!preg_match('/^' . preg_quote($line, '/') . '[\r\n \t]*\z/m', $output)) return null;
        if (preg_match('/^OK \(([1-9][0-9]*) tests?, ([0-9]+) assertions?\)$/D', $line, $matches)) {
            return array('ok' => true, 'tests' => (int) $matches[1], 'assertions' => (int) $matches[2], 'details' => array());
        }
        if (!preg_match('/^Tests: ([1-9][0-9]*), Assertions: ([0-9]+)((?:, (?:Errors|Failures|Warnings|Skipped|Incomplete|Risky): [1-9][0-9]*)+)\.$/D',
            $line, $matches)) return null;
        $tests = (int) $matches[1];
        preg_match_all('/, (Errors|Failures|Warnings|Skipped|Incomplete|Risky): ([1-9][0-9]*)/', $matches[3], $details, PREG_SET_ORDER);
        $counts = array();
        foreach ($details as $detail) {
            $count = (int) $detail[2];
            if (isset($counts[$detail[1]]) || $count > $tests) return null;
            $counts[$detail[1]] = $count;
        }
        return array('ok' => false, 'tests' => $tests, 'assertions' => (int) $matches[2], 'details' => $counts);
    }
}
