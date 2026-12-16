<?php
namespace KingbaseTestSuite\Support;

/** 同名表场景共用独立目录核对与会话内不限定名查询；DDL/目录条件由各方言提供。 */
trait ScopedMetadataFixtures
{
    protected function installSameNameMetadataTables(array $tables, $seedAfterAllTables = false)
    {
        $context = $this->context();
        foreach ($tables as $name => $table) {
            $context->executeTrackedDdl('TABLE', $name, $table['ddl']);
            if (!$seedAfterAllTables) {
                $context->execute($table['seed']);
            }
        }
        if ($seedAfterAllTables) {
            foreach ($tables as $table) {
                $context->execute($table['seed']);
            }
        }
    }

    protected function verifySameNameCatalogVisibility(array $schemas, $sql, array $bindings, $message,
        $ignoreSchemaCase = false)
    {
        $rows = $this->context()->observe($sql, $bindings);
        $seen = array_map(static function ($row) {
            $row = array_change_key_case($row, CASE_LOWER);
            return $row['table_schema'];
        }, $rows);
        if ($ignoreSchemaCase) {
            $schemas = array_map('strtolower', $schemas);
            $seen = array_map('strtolower', $seen);
        }
        sort($schemas);
        sort($seen);
        $this->assertSame($schemas, $seen, $message);
    }

    protected function queryUnqualifiedMetadataFixture($sql)
    {
        $statement = $this->context()->rawPDO()->query($sql);
        try {
            return $statement->fetchAll(\PDO::FETCH_ASSOC);
        } finally {
            $statement->closeCursor();
        }
    }

    protected function readMetadataSearchPath(\PDO $pdo)
    {
        $statement = $pdo->query("SELECT pg_catalog.current_setting('search_path')");
        try {
            return $statement->fetchColumn();
        } finally {
            $statement->closeCursor();
        }
    }

    protected function setMetadataSearchPath(\PDO $pdo, $path)
    {
        if (is_array($path)) {
            $path = implode(', ', array_map(static function ($schema) {
                return '"' . str_replace('"', '""', $schema) . '"';
            }, $path));
        }
        $statement = $pdo->prepare("SELECT pg_catalog.set_config('search_path', :path, false)");
        try {
            $statement->execute(array('path' => $path));
        } finally {
            $statement->closeCursor();
        }
    }
}
