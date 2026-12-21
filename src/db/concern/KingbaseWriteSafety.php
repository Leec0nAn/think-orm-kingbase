<?php

// +----------------------------------------------------------------------
// | ThinkPHP [ WE CAN DO IT JUST THINK IT ]
// +----------------------------------------------------------------------
// | Copyright (c) 2006~2025 http://thinkphp.cn All rights reserved.
// +----------------------------------------------------------------------
// | Licensed ( http://www.apache.org/licenses/LICENSE-2.0 )
// +----------------------------------------------------------------------
declare(strict_types=1);

namespace think\db\concern;

use PDO;
use ReflectionMethod;
use think\db\BaseQuery;
use think\db\exception\DbException;
use think\Model;
use think\model\concern\OptimLock;

/** 三种兼容模式共用的参数与模型写入保护。 */
trait KingbaseWriteSafety
{
    /** 普通绑定中的 NULL 保持数据库空值，不按字段数字类型转换为 0。 */
    protected function bindValue(array $bind = []): void
    {
        $normalized = [];
        foreach ($bind as $key => $value) {
            $normalized[$key] = $this->isKingbaseNullBinding($value)
                ? [null, PDO::PARAM_NULL] : $value;
        }

        parent::bindValue($normalized);
    }

    /** 仅在 SQL 预览副本中使用 NULL 字面量，其余参数保持原渲染规则。 */
    public function getRealSql(string $sql, array $bind = []): string
    {
        $normalized = [];
        foreach ($bind as $key => $value) {
            $normalized[$key] = $this->isKingbaseNullBinding($value)
                ? ['NULL', PDO::PARAM_NULL] : $value;
        }

        return parent::getRealSql($sql, $normalized);
    }

    private function isKingbaseNullBinding($value): bool
    {
        return null === $value
            || (is_array($value) && array_key_exists(0, $value) && null === $value[0]);
    }

    /** 乐观锁版本更新未命中记录时，阻止模型将本次更新当作成功。 */
    public function update(BaseQuery $query): int
    {
        $optimistic = $this->isKingbaseOptimisticUpdate($query);
        $result = parent::update($query);
        if ($optimistic && 0 === $result) {
            throw new DbException('Optimistic lock conflict: record was modified or deleted');
        }

        return $result;
    }

    /** 仅识别原 OptimLock 模型按当前主键、旧版本更新并递增版本的操作。 */
    private function isKingbaseOptimisticUpdate(BaseQuery $query): bool
    {
        $model = $query->getModel();
        if (!$model instanceof Model || !$model->isExists() || !$this->usesKingbaseOptimLock($model)) {
            return false;
        }

        // 原 trait 的版本字段方法是 protected，也允许模型重写该方法。
        $method = new ReflectionMethod($model, 'getOptimLockField');
        $method->setAccessible(true);
        $field = $method->invoke($model);
        if (!is_string($field) || '' === $field) {
            return false;
        }

        $data = $query->getOption('data', []);
        $origin = $model->getOrigin($field);
        $version = $data[$field] ?? null;
        $fields = $query->getOption('field');
        if (!is_numeric($origin) || !is_numeric($version) || $version != $origin + 1
            || $model->getData($field) !== $version
            || (is_array($fields) && $fields && !in_array('*', $fields, true) && !in_array($field, $fields, true))) {
            return false;
        }

        $where = $query->getOption('where', []);
        // 主键和版本条件必须同时成立；普通批量更新不视为乐观锁写入。
        foreach ($where as $logic => $conditions) {
            if ('AND' !== $logic && !empty($conditions)) {
                return false;
            }
        }
        $and = $where['AND'] ?? [];
        if (!$this->hasKingbaseEquality($and, $field, $origin)) {
            return false;
        }

        $pk = $model->getPk();
        $key = $model->getKey();
        if (is_string($pk)) {
            return is_scalar($key) && $this->hasKingbaseEquality($and, $pk, $key);
        }
        if (!is_array($pk) || !$pk || !is_array($key)) {
            return false;
        }
        foreach ($pk as $name) {
            if (!isset($key[$name]) || !$this->hasKingbaseEquality($and, $name, $key[$name])) {
                return false;
            }
        }

        return true;
    }

    /** 支持父类及嵌套 trait 中声明的 OptimLock。 */
    private function usesKingbaseOptimLock(Model $model): bool
    {
        $classes = array_merge([get_class($model)], array_values(class_parents($model)));
        while ($classes) {
            foreach (class_uses(array_pop($classes)) as $trait) {
                if (OptimLock::class === $trait) {
                    return true;
                }
                $classes[] = $trait;
            }
        }

        return false;
    }

    /** 匹配原模型生成的等值条件，不猜测自定义 SQL 或嵌套表达式。 */
    private function hasKingbaseEquality(array $where, string $field, $value): bool
    {
        foreach ($where as $condition) {
            if (is_array($condition) && ($condition[0] ?? null) === $field
                && ($condition[1] ?? null) === '=' && ($condition[2] ?? null) === $value) {
                return true;
            }
        }

        return false;
    }
}
