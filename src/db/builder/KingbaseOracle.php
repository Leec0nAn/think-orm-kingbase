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
 * KingbaseES Oracle 兼容模式 SQL 构造器。
 */
class KingbaseOracle extends Oracle
{
    use KingbaseBatchInsert;
    use KingbaseSqlTemplate;

    /**
     * 使用 VALUES 语法构造多行 INSERT。
     *
     * PDO_KDB 无法在父 Oracle Builder 的 UNION ALL SELECT 批量写法中稳定推断
     * BLOB 等目标列的占位符类型。以首行解析后的字段为准，后续行按字段名对齐。
     */
    public function insertAll(Query $query, array $dataSet): string
    {
        return $this->buildKingbaseBatchInsert($query, $dataSet, 'Oracle',
            fn (array $fields, array $rows, array $options) => $this->renderKingbaseBatch($query, $fields, $rows, $options));
    }
}
