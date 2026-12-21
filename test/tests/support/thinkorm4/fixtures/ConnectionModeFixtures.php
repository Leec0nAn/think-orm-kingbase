<?php
namespace KingbaseTestSuite\Support\thinkorm4\fixtures;

use think\db\connector;

/** 连接场景共用的检查；预期连接器不取自被测工厂。 */
trait ConnectionModeFixtures
{
    protected function expectedKingbaseConnector($mode)
    {
        $connectors = array(
            'mysql' => connector\KingbaseMysql::class,
            'oracle' => connector\KingbaseOracle::class,
            'sqlserver' => connector\KingbaseSqlsrv::class,
        );
        return $connectors[$mode];
    }

    protected function firstValue($rows)
    {
        $this->assertNotEmpty($rows, 'Connection query must return a row');
        $values = array_values($rows[0]);
        return $values[0];
    }

    protected function scalarSql($context)
    {
        return $context->mode() === 'oracle' ? 'SELECT 1 FROM dual' : 'SELECT 1';
    }

    protected function alternateConfiguredMode($mode)
    {
        return $mode === 'mysql' ? 'oracle' : 'mysql';
    }

    protected function readServerMode(\PDO $pdo)
    {
        $statement = $pdo->query("SELECT current_setting('database_mode', true)");
        try {
            return strtolower((string) $statement->fetchColumn());
        } finally {
            $statement->closeCursor();
        }
    }
}
