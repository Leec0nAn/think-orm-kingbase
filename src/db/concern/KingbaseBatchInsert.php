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

use think\db\BaseQuery as Query;
use think\db\exception\DbException;

/** 按首行的可写字段顺序对齐批量写入，避免后续行错列。 */
trait KingbaseBatchInsert
{
    private function buildKingbaseBatchInsert(Query $query, array $dataSet, string $mode, callable $render): string
    {
        // think-orm-kingbase Issue #6：[防御性增强] Oracle 模式下 insertAll() 用首行定列名却按各行键序拼接 VALUES，
        // 行间键序不同时会静默错列写入。
        // 修复：按首行可写字段顺序取值，字段集合不一致时拒绝写入，异常时恢复原绑定；三种模式共用。
        if (!$dataSet) {
            return '';
        }

        $options = $query->getOptions();
        $bind = $query->getFieldsBindType();
        $allowFields = empty($options['field']) || '*' == $options['field']
            ? array_keys($bind) : $options['field'];

        $rows = [];
        $firstRow = null;
        $rowNumber = 0;
        $originalBind = $query->getBind(false);

        try {
            foreach ($dataSet as $data) {
                ++$rowNumber;
                $data = $this->parseData($query, $data, $allowFields, $bind);

                if (null === $firstRow) {
                    if (!$data) {
                        throw new DbException('Kingbase ' . $mode . ' batch insert row 1 has no writable fields');
                    }
                    $firstRow = $data;
                }

                if (count($data) !== count($firstRow) || array_diff_key($firstRow, $data)) {
                    throw new DbException('Kingbase ' . $mode . ' batch insert row ' . $rowNumber
                        . ' must have the same writable fields as the first row');
                }

                $row = [];
                foreach ($firstRow as $field => $unused) {
                    $row[] = $data[$field];
                }
                $rows[] = $row;
            }

            $fields = [];
            foreach (array_keys($firstRow) as $field) {
                $fields[] = $this->parseKey($query, $field);
            }

            return $render($fields, $rows, $options);
        } catch (\Throwable $e) {
            $query->getBind();
            $query->bind($originalBind);

            throw $e;
        }
    }
}
