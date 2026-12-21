<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\thinkorm4\fixtures\ConnectionModeFixtures;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class ModeDetectionTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use ConnectionModeFixtures;

    protected function requireKingbase()
    {
        if ($this->context()->backend() !== 'kingbase') {
            $this->notApplicable('Kingbase compatibility-mode validation has no native database equivalent');
            return false;
        }
        return true;
    }

    protected function overrides($mode)
    {
        return array('type' => 'kingbase', 'kingbase_mode' => $mode);
    }

    protected function assertMode($context)
    {
        $this->assertSame('kdb', $context->rawPDO()->getAttribute(\PDO::ATTR_DRIVER_NAME));
        $rows = $context->query("SELECT current_setting('database_mode', true)");
        $this->assertCount(1, $rows);
        $values = array_values($rows[0]);
        $this->assertSame($this->context()->mode(), strtolower((string) $values[0]));
        $driver = $context->driver();
        if (method_exists($driver, 'getKingbaseMode')) {
            $this->assertSame($this->context()->mode(), $driver->getKingbaseMode());
        }
        $this->log('selected_mode', array('mode' => $values[0], 'driver' => get_class($driver)));
    }

    public function testDetectModeAutomatically()
    {
        if (!$this->requireKingbase()) return;
        $probe = $this->context()->newContext($this->overrides('auto'));
        $this->assertMode($probe);
        $probe->close();
    }

    public function testAcceptMatchingMode()
    {
        if (!$this->requireKingbase()) return;
        $probe = $this->context()->newContext($this->overrides($this->context()->mode()));
        $this->assertMode($probe);
        $probe->close();
    }

    public function testRejectInvalidMode()
    {
        if (!$this->requireKingbase()) return;
        $context = $this->context();
        $overrides = $this->overrides('not_a_supported_database_mode');
        $this->assertThrows('InvalidArgumentException', function () use ($context, $overrides) {
            $probe = $context->newContext($overrides);
            $probe->rawPDO();
        }, 'Invalid mode must be rejected before business SQL');
    }

    public function testRejectMismatchedMode()
    {
        if (!$this->requireKingbase()) return;
        $context = $this->context();
        $wrong = $this->alternateConfiguredMode($context->mode());
        $overrides = $this->overrides($wrong);
        $this->assertThrows('UnexpectedValueException', function () use ($context, $overrides) {
            $probe = $context->newContext($overrides);
            $probe->rawPDO();
        }, 'Configured mode must match the actual target database');
    }
}
