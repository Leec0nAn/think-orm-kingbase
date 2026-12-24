<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\thinkorm4\fixtures\ParameterBindingFixture;

/** 框架原有的参数绑定回归。使用原连接器 query() 的绑定数组，通过 PDO prepare 真实执行。 */
class ParameterBindingTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\Support\ParameterBindingScenarios;
    use ParameterBindingFixture;

    const MARKERS = '? :literal_marker $9';

    public function testNamedBindingUsesNameRatherThanOrder()
    {
        $this->assertBoundQueryFindsExpectedRow('left_code = :left_code AND right_code = :right_code',
            array('right_code' => 29, 'left_code' => 17));
    }

    public function testDistinctCaseParameterNames()
    {
        $this->assertBoundQueryFindsExpectedRow('left_code = :id AND right_code = :ID', array('id' => 17, 'ID' => 29));
    }

    public function testRejectMissingNamedBinding()
    {
        $this->assertMissingBindingKeepsQueryUsable(function ($condition, array $partial) {
            $error = $this->assertThrows(\think\db\exception\PDOException::class, function () use ($condition, $partial) {
                $this->selectBinding($condition, $partial);
            });
            $this->assertTrue((bool) preg_match('/(?:HY093|08P01|\bparameters?\b)/i', $error->getMessage()),
                '诊断应指向命名参数绑定。');
        });
    }

    public function testQuestionNamedAndDollarMarkersInString()
    {
        $this->assertQuotedMarkersReturnedUnchanged(self::MARKERS);
    }

    public function testMarkersInLineComment()
    {
        $this->assertCommentMarkersIgnored(' -- ' . self::MARKERS . "\n ");
    }

    public function testMarkersInBlockComment()
    {
        $this->assertCommentMarkersIgnored(' /* ' . self::MARKERS . ' */ ');
    }

    public function testBoundArithmeticExpression()
    {
        $this->assertBoundArithmeticMatchesRows('left_code + :increment = :target',
            array('increment' => 3, 'target' => 20), array(1, 2));
    }

    private function assertCommentMarkersIgnored($comment)
    {
        $this->assertOnlyFirstRow($this->queryWithComment($comment));
    }
}
