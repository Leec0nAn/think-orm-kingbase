<?php
namespace KingbaseTestSuite\Support;

/** 查询回归模板：用例指定过滤 API、顺序、窗口及原来的观察路径。 */
trait QueryScenarioTemplate
{
    protected function selectQueryRows($query, $order, callable $filter = null, callable $window = null)
    {
        if ($filter !== null) {
            $query = $filter($query);
        }
        if ($order !== null) {
            $query = $query->order($order);
        }
        if ($window !== null) {
            $query = $window($query);
        }
        return $query->select();
    }

    protected function assertQueryIds(callable $readRows, array $expected, callable $inspect = null, $field = 'id')
    {
        $rows = $readRows();
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row[$field];
        }
        // 按接口实际返回顺序核对；不排序，也不跳过重复记录。
        $this->assertSame($expected, $ids);
        if ($inspect !== null) {
            $inspect($rows);
        }
    }

    /** 集合条件：保留各模式的查询入口，只比较结果和 SQL 的筛选条件。 */
    protected function verifyInListQueries(callable $assertRows, string $tag, string $field, bool $negated): void
    {
        $key = '(?:["\[])?' . preg_quote($field, '/') . '(?:["\]])?';
        $operator = $negated ? 'NOT\s+IN' : 'IN';
        $assertRows($tag, [1, 3], $negated ? [2] : [1, 3]);
        $this->assertInListSql($key . '\s+' . $operator . "\s*\(\s*'?1'?\s*,\s*'?3'?\s*\)");

        if (!$negated) {
            $assertRows($tag . '_single', [1], [1]);
            $this->assertInListSql($key . "\s*=\s*(?:1|'1')(?=\s|\)|$)");
        }

        $assertRows($tag . '_empty', [], $negated ? [1, 2, 3] : []);
        $this->assertInListSql(($negated ? '1' : '0') . '\s*=\s*1\b');
    }

    private function assertInListSql(string $predicate): void
    {
        $sql = $this->context()->getLastSql();
        $this->assertSame(1, preg_match('/\bWHERE\s+\(*\s*' . $predicate . '/i', $sql), $sql);
    }

    protected function verifyPaginator(callable $sortedQuery, string $idColumn): void
    {
        $read = function (string $tag, int $page, bool $simple = false, bool $empty = false) use ($sortedQuery, $idColumn) {
            return $this->modeCall($tag, static function () use ($sortedQuery, $idColumn, $page, $simple, $empty) {
                $query = $sortedQuery();
                if ($empty) {
                    $query->where($idColumn, '<', 0);
                }
                return $query->paginate(['list_rows' => 2, 'page' => $page], $simple);
            });
        };

        $second = $read('paginate_two', 2);
        $this->assertSame([1], $this->ids($this->modeRows($second->items())));
        $this->assertSame(3, $second->total());
        $this->assertSame(2, $second->currentPage());
        $this->assertSame(2, $second->lastPage());

        $first = $read('paginate_zero', 0);
        $this->assertSame(1, $first->currentPage());
        $this->assertSame([3, 2], $this->ids($this->modeRows($first->items())));

        $beyondLast = $read('paginate_beyond_last', 100);
        $this->assertSame(2, $beyondLast->currentPage());
        $this->assertSame(2, $beyondLast->lastPage());

        $empty = $read('paginate_empty', 1, false, true);
        $this->assertSame([], $empty->items());
        $this->assertSame(0, $empty->total());
        $this->assertSame(0, $empty->lastPage());

        $simple = $read('paginate_simple', 1, true);
        $this->assertSame([3, 2], $this->ids($this->modeRows($simple->items())));
        $this->assertTrue($simple->hasMore());
    }

    protected function assertQueryAliases(callable $readRow, $idAlias, $id, $nameAlias, $name, array $unselected = array())
    {
        $row = $readRow();
        $this->assertSame($id, (int) $row[$idAlias]);
        $this->assertSame($name, $row[$nameAlias]);
        foreach ($unselected as $field) {
            $this->assertFalse(array_key_exists($field, $row));
        }
    }

    protected function assertQueryGroups(callable $readRows, array $expectedGroups)
    {
        $rows = $readRows();
        $this->assertCount(count($expectedGroups), $rows);
        foreach ($expectedGroups as $index => $expectedFields) {
            foreach ($expectedFields as $field => $expected) {
                $this->assertSame($expected, (int) $rows[$index][$field]);
            }
        }
    }
}
