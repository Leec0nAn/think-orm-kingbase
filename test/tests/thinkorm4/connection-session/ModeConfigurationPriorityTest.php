<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\PostgresqlModeTarget;
use KingbaseTestSuite\Support\thinkorm4\fixtures\ConnectionModeFixtures;
use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;
use think\DbManager;

/** 通过 ThinkORM 数据库管理器验证金仓统一连接器的模式配置优先级。 */
final class ModeConfigurationPriorityTest extends ThinkORM4TestCase
{
    use ConnectionModeFixtures;

    public function testCanonicalModeOverridesAlias()
    {
        $this->requireKingbase();
        $other = $this->differentMode();
        $this->assertConnectedMode(array('kingbase_mode' => $this->mode(), 'kdb_mode' => $other, 'mode' => $other));
    }

    public function testAliasOverridesGenericMode()
    {
        $this->requireKingbase();
        $this->assertConnectedMode(array('kingbase_mode' => '', 'kdb_mode' => $this->mode(), 'mode' => $this->differentMode()));
    }

    public function testGenericModeAppliesWhenHigherModesAreBlank()
    {
        $this->requireKingbase();
        $other = $this->differentMode();
        $probe = $this->context()->newContext(array('type' => 'kingbase',
            'kingbase_mode' => '  ', 'kdb_mode' => '', 'mode' => $other));
        try {
            // 期待不匹配，而非成功，避免把“忽略 mode”误判成正确回退。
            $error = $this->assertThrows('UnexpectedValueException', function () use ($probe) {
                $probe->rawPDO();
            });
            $this->assertSame('KES compatibility mode mismatch: configured ' . $other
                . ', server ' . $this->mode(), $error->getMessage());
        } finally {
            $probe->close();
        }
    }

    public function testAutoOverridesLowerExplicitMode()
    {
        $this->requireKingbase();
        $other = $this->differentMode();
        $this->assertConnectedMode(array('kingbase_mode' => 'auto', 'kdb_mode' => $other, 'mode' => $other));
    }

    public function testRejectPostgresqlModeEndpoint()
    {
        $this->requireKingbase();
        $target = PostgresqlModeTarget::verifiedConfig();
        $target['kingbase_mode'] = 'auto';
        $manager = new DbManager();
        $manager->setConfig(array('default' => 'pg_mode_probe', 'connections' => array('pg_mode_probe' => $target)));
        $error = $this->assertThrows('UnexpectedValueException', function () use ($manager) {
            $manager->connect('pg_mode_probe')->connect();
        });
        $this->assertSame('Unsupported or empty KES database_mode returned by server', $error->getMessage());
    }

    private function assertConnectedMode(array $options)
    {
        $probe = $this->context()->newContext(array('type' => 'kingbase') + $options);
        try {
            $pdo = $probe->rawPDO();
            $entry = $probe->connection();
            $this->assertSame('kdb', $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));
            $this->assertSame($this->mode(), $entry->getKingbaseMode());
            $observed = strtolower((string) $pdo->query("SELECT current_setting('database_mode', true)")->fetchColumn());
            $this->assertSame($this->mode(), $observed);
            $this->log('MODE_PRIORITY', array('selected' => $entry->getKingbaseMode(), 'server' => $observed));
        } finally {
            $probe->close();
        }
    }

    private function differentMode()
    {
        return $this->alternateConfiguredMode($this->mode());
    }

    private function requireKingbase()
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('兼容模式配置优先级是金仓入口的行为，原生库不适用');
        }
    }
}
