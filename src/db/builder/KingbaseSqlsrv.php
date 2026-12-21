<?php

// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2025 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace think\db\builder;

use think\db\BaseQuery as Query;
use think\db\concern\KingbaseBatchInsert;
use think\db\concern\KingbaseSqlTemplate;

/**
 * KingbaseES SQL Server 兼容模式 SQL 构造器。
 */
class KingbaseSqlsrv extends Sqlsrv
{
    use KingbaseBatchInsert;
    use KingbaseSqlTemplate;

    /** 批量写入按字段名对齐，保留原 SQL Server UNION ALL SELECT 语法。 */
    public function insertAll(Query $query, array $dataSet): string
    {
        return $this->buildKingbaseBatchInsert($query, $dataSet, 'SQL Server',
            fn (array $fields, array $rows, array $options) => $this->renderKingbaseBatch($query, $fields, $rows, $options));
    }

    /** 简单单表查询按源字段排序，避免排序字段不在 ROW_NUMBER 派生表的投影内。 */
    protected function useKingbaseDirectSelect(array $options, string $limit): bool
    {
        if ($this->selectSql === $this->selectInsertSql
            || !is_array($options['field'] ?? null) || !$options['field']
            || !is_array($options['order'] ?? null) || !$options['order']
            || !empty($options['distinct']) || !empty($options['group']) || !empty($options['having'])
            || !empty($options['union']) || !empty($options['join']) || !empty($options['lock'])
            || ('' !== $limit && !preg_match('/\A(?:[0-9]+,)?[1-9][0-9]*\z/', $limit))) {
            return false;
        }

        // 仅识别普通物理表（可带 Schema 和单一别名），不处理子查询或 Raw 表达式。
        $identifier = '[A-Za-z_][A-Za-z0-9_]*';
        $tableName = $identifier . '(?:\.' . $identifier . ')?';
        $table = $options['table'];
        if (is_array($table) && count($table) === 1) {
            $key = key($table);
            $value = current($table);
            if (!is_int($key) && (!is_string($value) || !preg_match('/\A' . $identifier . '\z/', $value))) {
                return false;
            }
            $table = is_int($key) ? $value : $key;
        }
        if (!is_string($table) || !preg_match('/\A' . $tableName . '\z/', $table)) {
            return false;
        }

        $visible = [];
        foreach ($options['field'] as $key => $field) {
            if (!is_string($field)) {
                return false;
            }
            if (is_int($key)) {
                if (!preg_match('/\A(?:' . $identifier . '\.)?(' . $identifier . ')(?:\s+(?:AS\s+)?(' . $identifier . '))?\z/i', trim($field), $parts)) {
                    return false;
                }
                $name = $parts[2] ?? $parts[1];
            } else {
                if (!preg_match('/\A' . $tableName . '\z/', $key) || !preg_match('/\A' . $identifier . '\z/', $field)) {
                    return false;
                }
                $name = $field;
            }
            $name = strtolower($name);
            if (isset($visible[$name])) {
                return false;
            }
            $visible[$name] = true;
        }

        $requiresSourceOrder = false;
        foreach ($options['order'] as $key => $value) {
            if (!is_string($value)) {
                return false;
            }
            if (is_int($key)) {
                if (!preg_match('/\A(' . $tableName . ')(?:\s+(?:ASC|DESC))?\z/i', trim($value), $parts)) {
                    return false;
                }
                $name = $parts[1];
            } else {
                if (!preg_match('/\A' . $tableName . '\z/', $key) || !preg_match('/\A(?:ASC|DESC)?\z/i', $value)) {
                    return false;
                }
                $name = $key;
            }
            if (str_contains($name, '.') || !isset($visible[strtolower($name)])) {
                $requiresSourceOrder = true;
            }
        }

        return $requiresSourceOrder;
    }

    /** 选择写入采用原 Sqlsrv 模板，操作结束后恢复普通 SELECT 模板。 */
    public function selectInsert(Query $query, array $fields, string $table): string
    {
        $selectSql = $this->selectSql;

        try {
            return parent::selectInsert($query, $fields, $table);
        } finally {
            $this->selectSql = $selectSql;
        }
    }
}
