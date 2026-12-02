<?php
namespace KingbaseTestSuite\Support;

/** ThinkPHP 3.2.5测试专用基类，不接受切换为ThinkORM执行。 */
abstract class ThinkPHP32TestCase extends IntegrationTestCase
{
    const FRAMEWORK = 'thinkphp3.2.5';

    public function __construct($framework, $mode, $backend, $keep = false)
    {
        if ($framework !== self::FRAMEWORK) {
            throw new \InvalidArgumentException('ThinkPHP 3.2.5测试类不能由其他框架运行');
        }
        parent::__construct(self::FRAMEWORK, $mode, $backend, $keep);
    }
}
