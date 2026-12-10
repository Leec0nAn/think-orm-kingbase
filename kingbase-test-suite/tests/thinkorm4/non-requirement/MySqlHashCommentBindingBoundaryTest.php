<?php
namespace KingbaseTestSuite\ThinkORM4\NonRequirement;

use KingbaseTestSuite\Support\thinkorm4\fixtures\ParameterBindingFixture;

/** 验证 MySQL 模式下井号行注释对框架参数绑定的影响。 */
class MySqlHashCommentBindingBoundaryTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use ParameterBindingFixture;

    const MARKERS = '? :literal_marker $9';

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
}
