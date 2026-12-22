<?php
namespace KingbaseTestSuite\Support;

/** PHPUnit 只从独立测试环境加载，不从被测框架加载代码。 */
final class PhpUnitRuntime
{
    public static function load($framework)
    {
        if ($framework !== 'thinkorm4') throw new \InvalidArgumentException('Unknown framework: ' . $framework);
        $expected = '9.6.34';
        $phar = Bootstrap::root() . '/runtime/installed/phpunit/phpunit-' . $expected . '.phar';
        if (!is_file($phar) || !is_readable($phar)) {
            throw new EnvironmentException('未找到 PHPUnit ' . $expected . '：' . $phar);
        }
        if (!extension_loaded('phar') || !extension_loaded('dom') || !extension_loaded('xml')
            || !extension_loaded('xmlwriter') || !extension_loaded('mbstring')
            || !extension_loaded('tokenizer')) {
            throw new EnvironmentException('PHPUnit 所需扩展未加载：请通过测试工程的 PHP 运行时入口执行');
        }
        ob_start();
        try {
            require_once $phar;
        } finally {
            ob_end_clean();
        }
        $version = \PHPUnit\Runner\Version::id();
        if ($version !== $expected) {
            throw new EnvironmentException('PHPUnit 版本不符：要求 ' . $expected . '，实际为 ' . $version);
        }
        return $version;
    }
}
