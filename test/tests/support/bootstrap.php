<?php
// ThinkORM 4 测试引导，测试类由目录清单定位。
require_once __DIR__ . '/TestLayout.php';
spl_autoload_register(function ($class) {
    $mapped = \KingbaseTestSuite\Support\TestLayout::classFile($class);
    if (null !== $mapped) {
        require_once $mapped;
        return;
    }
    $prefix = 'KingbaseTestSuite\\';
    if (strpos($class, $prefix) !== 0) return;
    $relative = substr($class, strlen($prefix));
    $parts = explode('\\', $relative);
    $folders = array('Support' => 'support');
    if (!isset($folders[$parts[0]])) return;
    $parts[0] = $folders[$parts[0]];
    $file = dirname(__DIR__) . '/' . implode('/', $parts) . '.php';
    if (is_file($file)) require_once $file;
}, true, true);
require_once __DIR__ . '/SuiteBootstrap.php';
require_once __DIR__ . '/IntegrationTestCase.php';
