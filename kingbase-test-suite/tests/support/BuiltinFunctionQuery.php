<?php
declare(strict_types=1);

namespace KingbaseTestSuite\Support;

use PDO;

/** 统一执行内置函数查询；各用例独立校验返回值。 */
trait BuiltinFunctionQuery
{
    protected function selectFunction(string $expression, bool $bound = false): mixed
    {
        $sql = 'SELECT ' . str_replace('{value}', $bound ? ':value' : "'blue'", $expression) . ' AS result_value';
        if ($this->mode() === 'oracle') {
            $sql .= ' FROM DUAL';
        }
        $parameters = $bound ? ['value' => ['blue', PDO::PARAM_STR]] : [];
        $rows = $this->context()->query($sql, $parameters);
        $this->assertCount(1, $rows);
        $this->assertCount(1, $rows[0]);

        return reset($rows[0]);
    }
}
