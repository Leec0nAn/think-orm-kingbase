<?php
declare(strict_types=1);

/**
 * ThinkORM upstream tests: reuse the repository's common test support.
 *
 * The suite runner must first load its selected ThinkORM implementation and set
 * the isolated database configuration. This bootstrap never loads the legacy
 * vendor tree and never connects to, creates, truncates or drops a database.
 */
if (PHP_VERSION_ID < 80000) {
    throw new RuntimeException('ThinkORM 4 core tests require PHP 8.0 or newer');
}

if (!class_exists(\think\facade\Db::class)) {
    throw new RuntimeException('Load the suite ThinkORM bootstrap before the upstream test support');
}

$upstreamTests = dirname(\KingbaseTestSuite\Support\Bootstrap::root()) . '/tests';
spl_autoload_register(static function (string $class) use ($upstreamTests): void {
    $prefix = 'tests\\stubs\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    // UserStatus is an unmodified upstream enum fixture. Its source test skips
    // enum assertions on PHP 8.0, so do not parse this PHP 8.1-only file eagerly.
    if ($class === 'tests\\stubs\\UserStatus' && PHP_VERSION_ID < 80100) {
        return;
    }

    $name = substr($class, strlen($prefix));
    if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $name) !== 1) {
        return;
    }
    $file = $upstreamTests . '/stubs/' . $name . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

require_once $upstreamTests . '/functions.php';
