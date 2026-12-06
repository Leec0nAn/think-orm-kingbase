<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

/** 框架原有的参数绑定回归。使用原连接器 query() 的绑定数组，通过 PDO prepare 真实执行。 */
class ParameterBindingBoundaryTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    const MARKERS = '? :literal_marker $9';

    private $table;

    public function testNamedBindingUsesNameRatherThanOrder()
    {
        $rows = $this->selectBinding('left_code = :left_code AND right_code = :right_code',
            array('right_code' => 29, 'left_code' => 17));
        $this->assertOnlyFirstRow($rows);
    }

    public function testDistinctCaseParameterNames()
    {
        $rows = $this->selectBinding('left_code = :id AND right_code = :ID', array('id' => 17, 'ID' => 29));
        $this->assertOnlyFirstRow($rows);
    }

    public function testRejectMissingNamedBinding()
    {
        $condition = 'left_code = :left_code AND right_code = :right_code';
        $complete = array('left_code' => 17, 'right_code' => 29);
        $this->assertOnlyFirstRow($this->selectBinding($condition, $complete));

        $error = $this->assertThrows(\think\db\exception\PDOException::class, function () use ($condition) {
            $this->selectBinding($condition, array('left_code' => 17));
        });
        $this->assertTrue((bool) preg_match('/(?:HY093|08P01|\bparameter\b)/i', $error->getMessage()),
            '诊断应指向命名参数绑定。');
        $this->assertOnlyFirstRow($this->selectBinding($condition, $complete));
    }

    public function testQuestionNamedAndDollarMarkersInString()
    {
        $rows = $this->selectBinding('left_code = :wanted AND right_code = 29', array('wanted' => 17),
            "'" . self::MARKERS . "' AS probe_text");
        $this->assertTrue(is_array($rows), '含标记样式文本的查询应返回结果集。');
        $this->assertCount(1, $rows);
        $this->assertSame(self::MARKERS, reset($rows[0]), '引号中的普通文本必须原样返回。');
    }

    public function testMarkersInLineComment()
    {
        $this->assertCommentMarkersIgnored(' -- ' . self::MARKERS . "\n ");
    }

    public function testMarkersInBlockComment()
    {
        $this->assertCommentMarkersIgnored(' /* ' . self::MARKERS . ' */ ');
    }

    public function testMarkersInMySqlHashComment()
    {
        if ($this->mode() !== 'mysql') {
            $this->notApplicable('井号行注释只在 MySQL 模式验证。');
            return;
        }
        $this->assertOnlyFirstRow($this->selectBinding('left_code = :left_value AND right_code = :right_value',
            array('left_value' => 17, 'right_value' => 29)));
        try {
            $rows = $this->queryWithComment(' # ' . self::MARKERS . "\n ");
        } catch (\Exception $error) {
            if ((!($error instanceof \PDOException) && !($error instanceof \think\db\exception\PDOException)) ||
                strpos($error->getMessage(), 'SQLSTATE[HY093]') === false ||
                strpos($error->getMessage(), 'mixed named and positional parameters') === false) {
                throw $error;
            }
            // 保留已测原生 MySQL 也报出的限制；不能把拒绝计为执行通过。
            $this->recordLimitation('PDO 拒绝带占位符样式文本的 MySQL 井号注释', array('diagnostic' => $error->getMessage()));
            return;
        }
        $this->assertOnlyFirstRow($rows);
    }

    public function testBoundArithmeticExpression()
    {
        $rows = $this->selectBinding('left_code + :increment = :target', array('increment' => 3, 'target' => 20));
        $this->assertTrue(is_array($rows), '表达式绑定应返回结果集。');
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) reset($row);
        }
        sort($ids);
        $this->assertSame(array(1, 2), $ids, '算术表达式必须使用各自绑定的值。');
    }

    private function assertCommentMarkersIgnored($comment)
    {
        $this->assertOnlyFirstRow($this->queryWithComment($comment));
    }

    private function queryWithComment($comment)
    {
        // 注释左右各用一个真实参数；两条干扰行能识别注释后条件被截断。
        return $this->selectBinding('left_code = :left_value' . $comment . 'AND right_code = :right_value',
            array('left_value' => 17, 'right_value' => 29));
    }

    private function assertOnlyFirstRow($rows)
    {
        $this->assertTrue(is_array($rows), '预处理查询应返回结果集。');
        $this->assertCount(1, $rows);
        $this->assertSame(1, (int) reset($rows[0]), '两个真实参数必须选中同一条指定行。');
    }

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

    private function selectBinding($condition, array $parameters, $field = 'probe_id')
    {
        $context = $this->context();
        $bind = array();
        foreach ($parameters as $name => $value) {
            $bind[$name] = array($value, \PDO::PARAM_INT);
        }
        $sql = 'SELECT ' . $field . ' FROM ' . $context->quoteIdentifier($this->table) . ' WHERE ' . $condition;
        return $context->query($sql, $bind);
    }
}
