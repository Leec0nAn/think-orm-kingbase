<?php
namespace KingbaseTestSuite\Support;

/** 每个原用例方法对应一个 PHPUnit TestCase，场景、断言和用例编号不变。 */
final class PhpUnitScenarioTest extends \PHPUnit\Framework\TestCase
{
    private $options;
    private $scenario;
    private $report;
    private $leanOracleQuery = false;

    public function __construct(array $options, array $report)
    {
        parent::__construct('testScenario', array(), $options['class'] . '::' . $options['method']);
        $this->options = $options;
        $this->report = $report;
    }

    public function scenarioReport()
    {
        return $this->report;
    }

    /** @before */
    protected function prepareScenario()
    {
        $this->report['phase'] = 'setUp';
        try {
            $this->report['driver_fingerprints'] = Bootstrap::driverGuard();
            Bootstrap::loadFramework($this->options['framework']);
            require_once $this->report['file'];
            $class = $this->options['class'];
            if (!class_exists($class, false) || !is_subclass_of($class, __NAMESPACE__ . '\\IntegrationTestCase')) {
                throw new \RuntimeException('不是本工程的数据库测试类');
            }
            $method = new \ReflectionMethod($class, $this->options['method']);
            if (!$method->isPublic() || $method->isStatic()
                || $method->getDeclaringClass()->getName() !== $class
                || $method->getNumberOfRequiredParameters() !== 0) {
                throw new \RuntimeException('用例清单必须指定测试类直接定义的公开测试方法');
            }
            $this->scenario = new $class($this->options['framework'], $this->options['mode'],
                $this->options['backend'], isset($this->options['keep-objects']));
            $this->leanOracleQuery = $this->isDeliveryOracleReadOnlyQuery($class);
            if (isset($this->options['acceptance-selection'])) {
                $this->scenario->setAcceptanceSelection($this->options['acceptance-selection']);
            }
            Bootstrap::log('TEST', $this->report);
            $this->fixtureHook('setUp');
            if (method_exists($this->scenario, 'modeSourceFacts')) {
                $this->report['source_facts'] = $this->scenario->modeSourceFacts(!$this->leanOracleQuery);
            }
        } catch (\Exception $error) {
            $this->stopScenario($error);
        } catch (\Throwable $error) {
            $this->stopScenario($error);
        }
    }

    public function testScenario()
    {
        $this->report['phase'] = 'test';
        try {
            $method = $this->options['method'];
            $this->scenario->$method();
            $this->scenario->verifyAcceptanceSelection();
            $this->report['assertions'] = $this->scenario->assertions();
            $this->report['limitations'] = $this->scenario->limitations();
            if (!$this->report['assertions'] && !$this->report['limitations']) {
                throw new \RuntimeException('测试方法执行完毕但未进行检查');
            }
        } catch (\Exception $error) {
            $this->stopScenario($error);
        } catch (\Throwable $error) {
            $this->stopScenario($error);
        }
        if ($this->report['limitations']) {
            $this->report['status'] = 'LIMITATION';
            $this->markTestIncomplete('命中已知限制；详细信息见 LIMITATION 记录');
        }
        $this->report['status'] = 'PASS';
    }

    /** @after */
    protected function finishScenario()
    {
        if (!$this->scenario) {
            return;
        }
        $statusBeforeCleanup = $this->report['status'];
        try {
            $this->recordFinalEvidence();
        } catch (\Exception $error) {
            $this->recordObserverError($error);
        } catch (\Throwable $error) {
            $this->recordObserverError($error);
        }
        try {
            $this->fixtureHook('tearDown');
        } catch (\Exception $error) {
            $this->recordTeardownError($error);
        } catch (\Throwable $error) {
            $this->recordTeardownError($error);
        }
        $this->report['assertions'] = $this->scenario->assertions();
        $this->report['limitations'] = $this->scenario->limitations();
        // 原断言仍由场景执行，计入 PHPUnit，避免无断言被误报为通过。
        $this->addToAssertionCount($this->report['assertions']);
        try {
            $errors = $this->scenario->cleanup();
            if ($errors) {
                $this->recordCleanupErrors($errors);
            }
        } catch (\Exception $error) {
            $this->recordCleanupErrors(array($error->getMessage()));
        } catch (\Throwable $error) {
            $this->recordCleanupErrors(array($error->getMessage()));
        }
        if ($this->report['status'] !== $statusBeforeCleanup) {
            $this->fail('用例收尾检查未通过：' . $this->report['status'] . '，详见结果记录');
        }
    }

    private function fixtureHook($name)
    {
        if (method_exists($this->scenario, $name)) {
            $hook = new \ReflectionMethod($this->scenario, $name);
            $hook->setAccessible(true);
            $hook->invoke($this->scenario);
        }
    }

    private function recordFinalEvidence()
    {
        if ((!$this->leanOracleQuery || $this->report['status'] !== 'PASS')
            && method_exists($this->scenario, 'modeFinalEvidence')) {
            try {
                $this->scenario->modeFinalEvidence();
            } catch (\Exception $error) {
                $this->recordObserverError($error);
            } catch (\Throwable $error) {
                $this->recordObserverError($error);
            }
        }
        if (method_exists($this->scenario, 'modeObservations')) {
            $this->report['observations_raw'] = $this->scenario->modeObservations();
        }
        if (method_exists($this->scenario, 'modeComparableObservations')) {
            $this->report['observations'] = $this->scenario->modeComparableObservations();
        }
        if ($this->report['status'] === 'PASS' && isset($this->report['observations'])) {
            foreach ($this->report['observations'] as $tag => $observation) {
                if (strpos($tag, 'error:') === 0 && isset($observation['category'])
                    && $observation['category'] === 'programming_error') {
                    $this->report['status'] = 'FAIL';
                    $this->report['error'] = array('class' => 'TestProgrammingError',
                        'message' => '测试吞掉了 PHP 编程错误，不能当作数据库异常通过：' . $tag);
                    break;
                }
            }
        }
    }

    private function isDeliveryOracleReadOnlyQuery($class)
    {
        $declaration = $class . '::READ_ONLY_QUERY_CASES';
        if (!isset($this->options['delivery']) || $this->options['framework'] !== 'thinkorm4'
            || $this->options['mode'] !== 'oracle' || $this->options['backend'] !== 'kingbase'
            || $this->report['code_variant'] !== 'adapted' || !defined($declaration)) {
            return false;
        }

        $cases = constant($declaration);
        // 整类只读用 true；读写混合类只声明需要精简的只读方法。
        return $cases === true || (is_array($cases) && in_array($this->options['method'], $cases, true));
    }

    private function recordObserverError($error)
    {
        $this->report['observer_error'] = $error->getMessage();
        $this->report['status'] = 'BLOCKED';
        $this->report['reason'] = '独立存值观察未完成，不能认定三组结果一致';
    }

    private function recordTeardownError($error)
    {
        $this->report['teardown_error'] = $this->errorDetails($error);
        $this->report['status'] = 'FAIL';
    }

    private function recordCleanupErrors(array $errors)
    {
        $this->report['cleanup_errors'] = $errors;
        $this->report['status'] = 'CLEANUP_FAILED';
    }

    private function errorDetails($error)
    {
        return array('class' => get_class($error), 'message' => $error->getMessage());
    }

    private function stopScenario($error)
    {
        if ($error instanceof NotApplicableException) {
            $this->report['status'] = 'NOT_APPLICABLE';
            $this->report['reason'] = $error->getMessage();
            $this->markTestSkipped(Bootstrap::sanitize($error->getMessage()));
        }
        if ($error instanceof EnvironmentException) {
            $this->report['status'] = 'BLOCKED';
            $this->report['reason'] = $error->getMessage();
        } else {
            $this->report['error'] = $this->errorDetails($error);
            if (preg_match('/SQLSTATE\[08[A-Z0-9]{3}\]|ORA-(01031|01950|01536|01653|01654)|could not create socket|Connection refused|could not find driver|Login timeout|ORA-125[0-9]+|ORA-12170/i', $error->getMessage())) {
                $this->report['status'] = 'BLOCKED';
                $this->report['reason'] = '数据库连接、权限或存储配额前置不足';
            } else {
                $this->report['status'] = 'FAIL';
            }
        }
        $this->fail(Bootstrap::sanitize($error->getMessage()));
    }
}
