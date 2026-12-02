<?php

// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2025 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace think\db\connector;

use PDO;
use think\db\concern\KingbaseConnection;

/**
 * KingbaseES SQL Server 兼容模式数据库连接器。
 * 表名列表及事务控制继承原 Sqlsrv/PDOConnection。
 */
class KingbaseSqlsrv extends Sqlsrv
{
    use KingbaseConnection;

    /**
     * 读取目标 Schema 内的字段，目录筛选值始终通过 PDO 参数传递。
     * 未指定 Schema 时使用实际查询会话解析表名，不假定表位于搜索路径的第一个 Schema。
     * 公开字段格式、非空及首个键列标记仍遵循原 Sqlsrv 连接器。
     */
    public function getFields(string $tableName): array
    {
        $target = $this->resolveMetadataTable($tableName);
        if (null === $target) {
            return [];
        }

        [$schema, $table] = $target;
        $bind = ['schema_name' => [$schema, PDO::PARAM_STR], 'table_name' => [$table, PDO::PARAM_STR]];
        $sql = <<<'SQL'
SELECT c.column_name, c.data_type, c.column_default, c.is_nullable
FROM information_schema.tables AS t
JOIN information_schema.columns AS c
  ON t.table_catalog = c.table_catalog
 AND t.table_schema = c.table_schema
 AND t.table_name = c.table_name
WHERE t.table_schema = :schema_name AND t.table_name = :table_name
ORDER BY c.ordinal_position
SQL;
        $statement = $this->getPDOStatement($sql, $bind);
        try {
            $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        } finally {
            $statement->closeCursor();
        }

        $info = [];
        foreach ($rows as $row) {
            $row = array_change_key_case($row);
            $field = $row['column_name'];
            $info[$field] = [
                'name' => $field,
                'type' => $row['data_type'],
                'notnull' => '' === $row['is_nullable'],
                'default' => $row['column_default'],
                'primary' => false,
                'autoinc' => false,
            ];
        }
        if (!$info) {
            return [];
        }

        $statement = $this->getPDOStatement(
            'SELECT column_name FROM information_schema.key_column_usage '
            . 'WHERE table_schema = :schema_name AND table_name = :table_name',
            $bind
        );
        try {
            $column = $statement->fetchColumn();
        } finally {
            $statement->closeCursor();
        }
        if (false !== $column && isset($info[$column])) {
            $info[$column]['primary'] = true;
        }

        return $this->fieldCase($info);
    }

    /**
     * 提取限定名并去掉别名；方括号、双引号包围的名称保留原大小写。
     * @return array{string,string}|null 实际 Schema 和表名；不存在时返回 null
     */
    private function resolveMetadataTable(string $tableName): ?array
    {
        $name = '\[(?:[^\]]|\]\])+\]|"(?:[^"]|"")+"|[\pL_#][\pL\pN_@$#]*';
        if (1 !== preg_match('~\A\s*(' . $name . ')(?:\s*\.\s*(' . $name . '))?(?:\s+(?!\.)\S.*)?\s*\z~us', $tableName, $parts)) {
            return null;
        }
        if (!empty($parts[2])) {
            return [$this->metadataIdentifier($parts[1]), $this->metadataIdentifier($parts[2])];
        }

        $token = $parts[1];
        $relation = $this->metadataIdentifier($token);
        if ('[' === $token[0] || '"' === $token[0]) {
            // regclass 使用标准的双引号标识符语法；转换后的名称仍然只是绑定值。
            $relation = '"' . str_replace('"', '""', $relation) . '"';
        }
        $statement = $this->getPDOStatement(
            'SELECT n.nspname, c.relname FROM pg_catalog.pg_class AS c '
            . 'JOIN pg_catalog.pg_namespace AS n ON n.oid = c.relnamespace '
            . 'WHERE c.oid = pg_catalog.to_regclass(:relation)',
            ['relation' => [$relation, PDO::PARAM_STR]]
        );
        try {
            $resolved = $statement->fetch(PDO::FETCH_NUM);
        } finally {
            $statement->closeCursor();
        }

        return false === $resolved ? null : $resolved;
    }

    private function metadataIdentifier(string $name): string
    {
        return match ($name[0]) {
            '[' => str_replace(']]', ']', substr($name, 1, -1)),
            '"' => str_replace('""', '"', substr($name, 1, -1)),
            default => strtolower($name),
        };
    }

    /**
     * 返回本连接器要求的 KingbaseES 兼容模式。
     *
     * @return string 固定返回 sqlserver
     */
    protected function getExpectedKingbaseMode(): string
    {
        return 'sqlserver';
    }
}
