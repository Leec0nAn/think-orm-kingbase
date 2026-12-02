<?php
// 仅加载正式源码及其依赖；用例和运行配置全部留在独立测试工程。
require_once __DIR__ . '/bootstrap.php';
$regressionPaths = \KingbaseTestSuite\Support\Bootstrap::paths();
require_once $regressionPaths['thinkorm'] . '/vendor/autoload.php';
