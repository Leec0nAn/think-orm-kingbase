<?php
namespace KingbaseTestSuite\Support;

/** PHPUnit 只从独立测试环境加载，不从被测框架加载代码。 */
final class PhpUnitRuntime
{
    public static function load($framework)
    {
        $legacy = $framework === 'thinkphp3.2.5';
        $expected = $legacy ? '5.7' : '9.6';
        $phar = getenv($legacy ? 'KS_PHPUNIT5_PHAR' : 'KS_PHPUNIT9_PHAR');
        if ($phar === false || $phar === '') {
            $phar = Bootstrap::root() . '/runtime/installed/phpunit/phpunit-'
                . ($legacy ? '5.7.27' : '9.6.34') . '.phar';
        }
        if (!is_file($phar) || !is_readable($phar)) {
            throw new EnvironmentException('未找到 PHPUnit ' . $expected . '：' . $phar);
        }
        if (!extension_loaded('phar') || !extension_loaded('dom') || !extension_loaded('xml')
            || !extension_loaded('xmlwriter') || !extension_loaded('mbstring')
            || !extension_loaded('tokenizer')) {
            throw new EnvironmentException('PHPUnit 所需扩展未加载：请通过测试工程的 PHP 运行时入口执行');
        }
        // PHPUnit 5 的 PHAR 也可作为库加载，但会输出入口的 shebang。
        ob_start();
        try {
            require_once $phar;
        } finally {
            ob_end_clean();
        }
        $version = $legacy ? \PHPUnit_Runner_Version::id() : \PHPUnit\Runner\Version::id();
        if (strpos($version, $expected . '.') !== 0) {
            throw new EnvironmentException('PHPUnit 版本不符：要求 ' . $expected . '，实际为 ' . $version);
        }
        return $version;
    }
}
