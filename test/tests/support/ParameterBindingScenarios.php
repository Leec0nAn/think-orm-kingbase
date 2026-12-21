<?php
namespace KingbaseTestSuite\Support;

/** 多模式共用的绑定场景；实际框架接口由 selectBinding() 提供。 */
trait ParameterBindingScenarios
{
    final protected function assertBoundQueryFindsExpectedRow($condition, array $parameters)
    {
        $this->assertOnlyFirstRow($this->selectBinding($condition, $parameters));
    }

    /** 拒绝缺参前后都跑一次完整绑定，确保后续查询仍可用。 */
    final protected function assertMissingBindingKeepsQueryUsable(callable $assertRejected)
    {
        $condition = 'left_code = :left_code AND right_code = :right_code';
        $complete = array('left_code' => 17, 'right_code' => 29);
        $this->assertBoundQueryFindsExpectedRow($condition, $complete);
        $assertRejected($condition, array('left_code' => 17));
        $this->assertBoundQueryFindsExpectedRow($condition, $complete);
    }

    final protected function assertQuotedMarkersReturnedUnchanged($markers)
    {
        $rows = $this->selectBinding('left_code = :wanted AND right_code = 29', array('wanted' => 17),
            "'" . $markers . "' AS probe_text");
        $this->assertTrue(is_array($rows), '含标记样式文本的查询应返回结果集。');
        $this->assertCount(1, $rows);
        $this->assertSame($markers, reset($rows[0]), '引号中的普通文本必须原样返回。');
    }

    final protected function assertBoundArithmeticMatchesRows($condition, array $parameters, array $expected)
    {
        $rows = $this->selectBinding($condition, $parameters);
        $this->assertTrue(is_array($rows), '表达式绑定应返回结果集。');
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) reset($row);
        }
        sort($ids);
        $this->assertSame($expected, $ids, '算术表达式必须使用各自绑定的值。');
    }
}
