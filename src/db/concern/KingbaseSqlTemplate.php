<?php

declare(strict_types=1);

namespace think\db\concern;

use think\db\BaseQuery as Query;
use think\db\builder\Mysql;
use think\db\builder\Oracle;
use think\db\Connection;
use think\db\exception\DbException;

/** 沿用原 Builder 的 SQL 模板，一次性替换标记，不再处理已经生成的 SQL 片段。 */
trait KingbaseSqlTemplate
{
    /** 单条查询保留调用方指定的起始位置，只将查询数量设为 1。 */
    private function kingbaseSelectLimit(string $limit, bool $one): string
    {
        if (!$one) {
            return $limit;
        }

        return str_contains($limit, ',') ? explode(',', $limit, 2)[0] . ',1' : '1';
    }

    /** 仅 SQL Server 对不能在 ROW_NUMBER 派生表外排序的简单投影启用直查。 */
    protected function useKingbaseDirectSelect(array $options, string $limit): bool
    {
        return false;
    }

    /** 将明确的分页位置和数量转换为 SQL Server 的 OFFSET/FETCH 子句。 */
    private function kingbaseDirectLimit(string $limit): string
    {
        if ('' === $limit) {
            return '';
        }

        $parts = explode(',', $limit, 2);
        $offset = count($parts) === 2 ? (int) $parts[0] : 0;
        $length = (int) end($parts);

        return ' OFFSET ' . $offset . ' ROWS FETCH NEXT ' . $length . ' ROWS ONLY';
    }

    public function select(Query $query, bool $one = false): string
    {
        $options = $query->getOptions();
        $limit = $this->kingbaseSelectLimit($options['limit'], $one);
        $direct = $this->useKingbaseDirectSelect($options, $limit);
        $template = $direct
            ? 'SELECT %FIELD% FROM %TABLE%%WHERE%%ORDER%%LIMIT%%COMMENT%'
            : $this->selectSql;

        $parts = ['%TABLE%' => $this->parseTable($query, $options['table'])];
        if ($this instanceof Mysql) {
            $parts['%PARTITION%'] = $this->parsePartition($query, $options['partition']);
        }
        $parts += [
            '%DISTINCT%' => $this->parseDistinct($query, $options['distinct']),
            '%EXTRA%' => $this->parseExtra($query, $options['extra']),
            '%FIELD%' => $this->parseField($query, $options['field'] ?? []),
            '%JOIN%' => $this->parseJoin($query, $options['join']),
            '%WHERE%' => $this->parseWhere($query, $options['where']),
            '%GROUP%' => $this->parseGroup($query, $options['group']),
            '%HAVING%' => $this->parseHaving($query, $options['having']),
            '%ORDER%' => $this->parseOrder($query, $options['order']),
            '%LIMIT%' => $direct ? $this->kingbaseDirectLimit($limit) : $this->parseLimit($query, $limit),
            '%UNION%' => $this->parseUnion($query, $options['union']),
            '%LOCK%' => $this->parseLock($query, $options['lock']),
            '%COMMENT%' => $this->parseComment($query, $options['comment']),
            '%FORCE%' => $this->parseForce($query, $options['force']),
        ];

        return strtr($template, $parts);
    }

    public function insert(Query $query): string
    {
        $options = $query->getOptions();
        $data = $this->parseData($query, $options['data']);
        if (empty($data)) {
            return '';
        }

        $insert = !empty($options['replace']) ? 'REPLACE' : 'INSERT';
        if ($this instanceof Mysql) {
            $set = [];
            foreach ($data as $key => $value) {
                $set[] = $key . ' = ' . $value;
            }

            return strtr($this->insertSql, [
                '%INSERT%' => $insert,
                '%EXTRA%' => $this->parseExtra($query, $options['extra']),
                '%TABLE%' => $this->parseTable($query, $options['table']),
                '%PARTITION%' => $this->parsePartition($query, $options['partition']),
                '%SET%' => implode(' , ', $set),
                '%DUPLICATE%' => $this->parseDuplicate($query, $options['duplicate']),
                '%COMMENT%' => $this->parseComment($query, $options['comment']),
            ]);
        }

        return strtr($this->insertSql, [
            '%INSERT%' => $insert,
            '%TABLE%' => $this->parseTable($query, $options['table']),
            '%EXTRA%' => $this->parseExtra($query, $options['extra']),
            '%FIELD%' => implode(' , ', array_keys($data)),
            '%DATA%' => implode(' , ', array_values($data)),
            '%COMMENT%' => $this->parseComment($query, $options['comment']),
        ]);
    }

    /** 为三模式已经对齐的批量数据保留各自现有的 VALUES / UNION ALL SELECT 语法。 */
    private function renderKingbaseBatch(Query $query, array $fields, array $rows, array $options): string
    {
        $insert = !empty($options['replace']) ? 'REPLACE' : 'INSERT';
        if ($this instanceof Mysql) {
            $values = array_map(static fn (array $row) => '( ' . implode(',', $row) . ' )', $rows);

            return strtr($this->insertAllSql, [
                '%INSERT%' => $insert,
                '%EXTRA%' => $this->parseExtra($query, $options['extra']),
                '%TABLE%' => $this->parseTable($query, $options['table']),
                '%PARTITION%' => $this->parsePartition($query, $options['partition']),
                '%FIELD%' => implode(' , ', $fields),
                '%DATA%' => implode(' , ', $values),
                '%DUPLICATE%' => $this->parseDuplicate($query, $options['duplicate']),
                '%COMMENT%' => $this->parseComment($query, $options['comment']),
            ]);
        }

        if ($this instanceof Oracle) {
            $values = array_map(static fn (array $row) => '( ' . implode(',', $row) . ' )', $rows);
            $data = 'VALUES ' . implode(' , ', $values);
        } else {
            $values = array_map(static fn (array $row) => 'SELECT ' . implode(',', $row), $rows);
            $data = implode(' UNION ALL ', $values);
        }

        return strtr($this->insertAllSql, [
            '%INSERT%' => $insert,
            '%TABLE%' => $this->parseTable($query, $options['table']),
            '%EXTRA%' => $this->parseExtra($query, $options['extra']),
            '%FIELD%' => implode(' , ', $fields),
            '%DATA%' => $data,
            '%COMMENT%' => $this->parseComment($query, $options['comment']),
        ]);
    }

    public function insertAllByKeys(Query $query, array $keys, array $datas): string
    {
        $options = $query->getOptions();
        $bind = $query->getFieldsBindType();
        $fields = [];
        $rows = [];
        foreach ($keys as $field) {
            $fields[] = $this->parseKey($query, $field);
        }
        foreach ($datas as $data) {
            foreach ($data as $key => &$value) {
                $field = $keys[$key];
                if (!$query->isAutoBind()) {
                    $value = Connection::PARAM_STR == $bind[$field] ? '\'' . $value . '\'' : $value;
                } else {
                    $value = $this->parseDataBind($query, $field, $value, $bind);
                }
            }
            unset($value);
            $rows[] = $data;
        }

        return $this->renderKingbaseBatch($query, $fields, $rows, $options);
    }

    /** 先检查业务条件，再按原 Builder 的顺序附加软删除条件；闭包只执行一次。 */
    private function kingbaseWriteWhere(Query $query, array $options, string $error): string
    {
        $softDelete = $query->getOption('soft_delete');
        $where = $this->buildWhere($query, $options['where']);
        if ('' === trim($where) && (!empty($options['where']) || !empty($options['scope']))) {
            throw new DbException($error);
        }

        if (!empty($softDelete)) {
            [$field, $condition] = $softDelete;
            $binds = $query->getFieldsBindType();
            $where = $where ? '( ' . $where . ' ) AND ' : '';
            $where .= $this->parseWhereItem($query, $field, $condition, $binds);
        }

        return empty($where) ? '' : ' WHERE ' . $where;
    }

    /** 拒绝解析为空的业务条件，保留原底层接口处理明确的无条件软删除更新。 */
    public function update(Query $query): string
    {
        $options = $query->getOptions();
        $originalBind = $query->getBind(false);
        try {
            $data = $this->parseData($query, $options['data']);
            if (empty($data)) {
                return '';
            }
            $set = [];
            foreach ($data as $key => $value) {
                if ($this instanceof Mysql && str_contains($key, '->')) {
                    $key = strstr($key, '->', true);
                }
                $set[] = $key . ' = ' . $value;
            }

            $parts = ['%TABLE%' => $this->parseTable($query, $options['table'])];
            if ($this instanceof Mysql) {
                $parts['%PARTITION%'] = $this->parsePartition($query, $options['partition']);
            }
            $parts += [
                '%EXTRA%' => $this->parseExtra($query, $options['extra']),
                '%SET%' => implode(' , ', $set),
                '%JOIN%' => $this->parseJoin($query, $options['join']),
                '%WHERE%' => $this->kingbaseWriteWhere($query, $options, 'miss update condition'),
            ];
            $parts += [
                '%ORDER%' => $this->parseOrder($query, $options['order']),
                '%LIMIT%' => $this->parseLimit($query, $options['limit']),
                '%LOCK%' => $this->parseLock($query, $options['lock']),
                '%COMMENT%' => $this->parseComment($query, $options['comment']),
            ];

            return strtr($this->updateSql, $parts);
        } catch (\Throwable $e) {
            $query->getBind();
            $query->bind($originalBind);
            throw $e;
        }
    }

    /** 只有明确的 delete(true) 才能执行无条件删除。 */
    public function delete(Query $query): string
    {
        $options = $query->getOptions();
        $originalBind = $query->getBind(false);
        try {
            $parts = ['%TABLE%' => $this->parseTable($query, $options['table'])];
            if ($this instanceof Mysql) {
                $parts['%PARTITION%'] = $this->parsePartition($query, $options['partition']);
            }
            $parts += [
                '%EXTRA%' => $this->parseExtra($query, $options['extra']),
                '%USING%' => !empty($options['using']) ? ' USING ' . $this->parseTable($query, $options['using']) . ' ' : '',
                '%JOIN%' => $this->parseJoin($query, $options['join']),
                '%WHERE%' => $this->kingbaseWriteWhere($query, $options, 'delete without condition'),
            ];
            // 原 Fetch::delete 不向 Builder 转交 true；保留无条件删除的纯 SQL 预览。
            $explicitDelete = true === ($options['data'] ?? null);
            $unconditionalPreview = !empty($options['fetch_sql']) && empty($options['where']) && empty($options['scope']);
            if ('' === trim($parts['%WHERE%']) && !$explicitDelete && !$unconditionalPreview) {
                throw new DbException('delete without condition');
            }
            $parts += [
                '%ORDER%' => $this->parseOrder($query, $options['order']),
                '%LIMIT%' => $this->parseLimit($query, $options['limit']),
                '%LOCK%' => $this->parseLock($query, $options['lock']),
                '%COMMENT%' => $this->parseComment($query, $options['comment']),
            ];

            return strtr($this->deleteSql, $parts);
        } catch (\Throwable $e) {
            $query->getBind();
            $query->bind($originalBind);
            throw $e;
        }
    }
}
