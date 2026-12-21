<?php
namespace KingbaseTestSuite\Support\thinkorm4\fixtures;

/** 预处理参数场景共用的测试表和查询。 */
trait ParameterBindingFixture
{
    private $table;

    protected function setUp()
    {
        $context = $this->context();
        $this->table = $context->uniqueName('bind_tokens');
        $table = $context->quoteIdentifier($this->table);
        $pdo = $context->observerPDO();
        $pdo->exec('CREATE TABLE ' . $table . ' (probe_id INTEGER PRIMARY KEY, left_code INTEGER, right_code INTEGER)');
        $context->trackObject('TABLE', $this->table);
        foreach (array('(1, 17, 29)', '(2, 17, 85)', '(3, 80, 29)') as $values) {
            $pdo->exec('INSERT INTO ' . $table . ' (probe_id, left_code, right_code) VALUES ' . $values);
        }
    }

    protected function selectBinding($condition, array $parameters, $field = 'probe_id')
    {
        $context = $this->context();
        $bind = array();
        foreach ($parameters as $name => $value) {
            $bind[$name] = array($value, \PDO::PARAM_INT);
        }
        $sql = 'SELECT ' . $field . ' FROM ' . $context->quoteIdentifier($this->table) . ' WHERE ' . $condition;
        return $context->query($sql, $bind);
    }

    protected function queryWithComment($comment)
    {
        // 注释左右各用一个真实参数；两条干扰行能识别注释后条件被截断。
        return $this->selectBinding('left_code = :left_value' . $comment . 'AND right_code = :right_value',
            array('left_value' => 17, 'right_value' => 29));
    }

    protected function assertOnlyFirstRow($rows)
    {
        $this->assertTrue(is_array($rows), '预处理查询应返回结果集。');
        $this->assertCount(1, $rows);
        $this->assertSame(1, (int) reset($rows[0]), '两个真实参数必须选中同一条指定行。');
    }
}
