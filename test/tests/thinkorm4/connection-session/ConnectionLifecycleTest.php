<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\thinkorm4\fixtures\ConnectionModeFixtures;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class ConnectionLifecycleTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use ConnectionModeFixtures;
    use \KingbaseTestSuite\Support\ConnectionLifecycleScenarios;

    public function testConnectDatabase()
    {
        $this->verifyPhysicalDatabaseConnection(function ($context) {
            $this->assertSame($this->expectedKingbaseConnector($context->mode()), get_class($context->connection()),
                '直接配置模式连接器时，应加载相应的 Kingbase 连接器类。');
        });
    }

    public function testReconnectAfterClose()
    {
        $this->verifyReopenAfterClose();
    }

    public function testReconnectRejectsMismatchedServerMode()
    {
        $this->verifyReconnectRejectsDifferentMode(function ($connection) {
            return $connection->getKingbaseMode();
        }, '同一连接器在关闭后建立新连接时必须再次校验兼容模式');
    }
}
