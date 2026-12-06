<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;
use think\db\builder;
use think\db\connector;

class KingbaseEntrySelectionTest extends ThinkORM4TestCase
{
    public function testResolvesModeSpecificComponent(): void
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证 KingbaseES 连接器与构建器装载。');
        }

        $connectors = [
            'mysql' => connector\KingbaseMysql::class,
            'oracle' => connector\KingbaseOracle::class,
            'sqlserver' => connector\KingbaseSqlsrv::class,
        ];
        $builders = [
            'mysql' => builder\KingbaseMysql::class,
            'oracle' => builder\KingbaseOracle::class,
            'sqlserver' => builder\KingbaseSqlsrv::class,
        ];

        foreach (['auto', $this->mode()] as $configuredMode) {
            // 强制走 DbManager 的统一入口，不使用测试环境预选的模式连接器。
            $context = $this->context()->newContext(['type' => 'kingbase', 'kingbase_mode' => $configuredMode]);
            try {
                $entry = $context->connection();
                $this->assertSame(connector\Kingbase::class, get_class($entry));
                $this->assertSame($this->mode(), $entry->getKingbaseMode());
                $resolved = $entry->getResolvedConnector();
                $this->assertSame($connectors[$this->mode()], get_class($resolved));
                $this->assertSame($builders[$this->mode()], get_class($resolved->getBuilder()));
                $this->assertSame('kdb', $entry->connect()->getAttribute(PDO::ATTR_DRIVER_NAME));
                $rows = $context->query("SELECT current_setting('database_mode', true)");
                $this->assertCount(1, $rows);
                $serverMode = strtolower((string) reset($rows[0]));
                $this->assertSame($this->mode(), $serverMode, '统一入口选择的模式必须与数据库实际模式一致。');
                $this->log('ENTRY_MODE_SELECTION', ['configured' => $configuredMode, 'server' => $serverMode,
                    'connector' => get_class($resolved), 'builder' => get_class($resolved->getBuilder())]);
            } finally {
                $context->close();
            }
        }
    }
}
