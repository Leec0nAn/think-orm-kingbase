<?php

declare(strict_types=1);

namespace think\db\concern;

use Closure;
use think\db\BaseQuery;
use think\db\exception\DbEventException;

/** 自动查询缓存按绑定参数和返回形式区分，保留原主键缓存及失效规则。 */
trait KingbaseQueryCache
{
    protected function getCacheKey(BaseQuery $query, string $method = ''): string
    {
        // 写入侧使用原键清理缓存；单条主键查询仍共用原主键键值。
        if ('' === $method || (in_array($method, ['select', 'find'], true) && $this->usesKingbasePrimaryKeyCache($query))) {
            return parent::getCacheKey($query);
        }

        return md5(serialize([$method, $query->getQueryGuid()]));
    }

    /** 只让不带其他查询条件的完整主键记录共用原主键缓存。 */
    private function usesKingbasePrimaryKeyCache(BaseQuery $query): bool
    {
        $key = $query->getOption('key');
        if (empty($key) || !is_scalar($key) || $query->getBind(false)) {
            return false;
        }

        $where = $query->getOption('where');
        if (!is_array($where) || array_keys($where) !== ['AND'] || !is_array($where['AND']) || count($where['AND']) !== 1) {
            return false;
        }
        $condition = reset($where['AND']);
        if (!is_array($condition) || ($condition[0] ?? null) !== $query->getPk()
            || ($condition[1] ?? null) !== '=' || ($condition[2] ?? null) !== $key) {
            return false;
        }

        $field = $query->getOption('field');
        if (!empty($field) && '*' !== $field && ['*'] !== $field) {
            return false;
        }
        foreach (['join', 'union', 'group', 'having', 'limit', 'page', 'distinct', 'partition',
            'lock', 'procedure', 'view', 'alias', 'extra', 'master', 'order', 'sort', 'soft_delete', 'scope'] as $option) {
            if (!empty($query->getOption($option))) {
                return false;
            }
        }

        return true;
    }

    /** 非标准主键自动缓存不能共用原键，也无法由原主键更新可靠清理；直接查询。 */
    private function shouldCacheKingbaseQuery(BaseQuery $query, array $cache, string $method): bool
    {
        if (true !== ($cache[0] ?? null) || null === $query->getOption('key')) {
            return true;
        }
        return in_array($method, ['select', 'find'], true) && $this->usesKingbasePrimaryKeyCache($query);
    }

    /** 保留原查询执行流程，计算自动缓存键后再取出并清空手动绑定参数。 */
    protected function pdoQuery(BaseQuery $query, $sql, ?bool $master = null, string $method = 'select'): array
    {
        $query->parseOptions();

        try {
            if ($query->getOption('cache') && $this->shouldCacheKingbaseQuery($query, $query->getOption('cache'), $method)) {
                $cacheItem = $this->parseCache($query, $query->getOption('cache'), $method);
            }
        } finally {
            // 即使缓存键计算失败或命中缓存，也不遗留本次查询绑定。
            $bind = $query->getBind();
        }

        if (isset($cacheItem) && !$query->getOption('force_cache')) {
            $key = $cacheItem->getKey();
            if ($this->cache->has($key)) {
                $data = $this->cache->get($key);
                if (null !== $data && is_array($data)) {
                    return $data;
                }
            }
        }

        if ($sql instanceof Closure) {
            $sql = $sql($query);
            $bind = array_merge($bind, $query->getBind());
        }

        if (!isset($master)) {
            $master = (bool) $query->getOption('master');
        }

        $procedure = $query->getOption('procedure') || in_array(strtolower(substr(trim($sql), 0, 4)), ['call', 'exec']);
        $this->getPDOStatement($sql, $bind, $master, $procedure);

        $resultSet = $this->getResult($procedure);
        $requireCache = $query->getOption('cache_always') || !empty($resultSet);
        if (isset($cacheItem) && $requireCache) {
            $cacheItem->set($resultSet);
            $this->cacheData($cacheItem);
        }

        return $resultSet;
    }

    /** 单行查询与多行查询生成不同 SQL，自动缓存不得混用。 */
    public function find(BaseQuery $query): array
    {
        try {
            $this->db->trigger('before_find', $query);
        } catch (DbEventException $e) {
            return [];
        }

        $resultSet = $this->pdoQuery($query, function ($query) {
            return $this->builder->select($query, true);
        }, null, 'find');

        return $resultSet[0] ?? [];
    }
}
