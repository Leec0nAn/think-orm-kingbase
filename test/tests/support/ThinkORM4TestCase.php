<?php
namespace KingbaseTestSuite\Support;

/** ThinkORM 4 测试专用基类。 */
abstract class ThinkORM4TestCase extends IntegrationTestCase
{
    const FRAMEWORK = 'thinkorm4';

    public function __construct($framework, $mode, $backend, $keep = false)
    {
        if ($framework !== self::FRAMEWORK) {
            throw new \InvalidArgumentException('ThinkORM 4测试类不能由其他框架运行');
        }
        parent::__construct(self::FRAMEWORK, $mode, $backend, $keep);
    }
}
