<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\thinkorm4\fixtures\ConnectionModeFixtures;

/**
 * ThinkORM 4原框架功能回归：本类固定框架，模式与数据库目标由运行参数指定。
 */
class ConnectionLifecycleRegressionTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use ConnectionModeFixtures;
    use \KingbaseTestSuite\Support\ConnectionLifecycleScenarios;

    public function testReuseConnection()
    {
        $context = $this->context();
        $connector = $context->driver();
        // 检查连接器实际执行查询使用的 PDO，而不是 Context 缓存的引用。
        $this->verifyConnectionReuse($context, function () use ($connector) {
            return $connector->connect();
        }, function () use ($connector) {
            return $connector->getPdo();
        });
    }
}
