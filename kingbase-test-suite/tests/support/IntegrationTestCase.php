<?php
namespace KingbaseTestSuite\Support;

class AssertionException extends \RuntimeException {}
class NotApplicableException extends \RuntimeException {}
class EnvironmentException extends \RuntimeException {}

abstract class IntegrationTestCase
{
    private $frameworkName;
    private $modeName;
    private $backendName;
    private $keep;
    private $testContext;
    private $assertionCount = 0;
    private $limitations = array();
    private $acceptanceSelection = array();
    private $acceptanceVariantUsed = false;
    private $acceptanceFixturesRun = array();

    public function __construct($framework,$mode,$backend,$keep=false)
    {
        $this->frameworkName=$framework; $this->modeName=$mode; $this->backendName=$backend; $this->keep=$keep;
    }
    public function framework() { return $this->frameworkName; }
    public function mode() { return $this->modeName; }
    public function backend() { return $this->backendName; }
    public function setAcceptanceSelection(array $selection)
    {
        if (!$selection || array_diff(array_keys($selection), array('variant','fixtures'))) {
            throw new \InvalidArgumentException('Invalid acceptance selection');
        }
        if (array_key_exists('variant',$selection) && !$this->validAcceptanceName($selection['variant'])) {
            throw new \InvalidArgumentException('Invalid acceptance variant');
        }
        if (array_key_exists('fixtures',$selection)) {
            $fixtures=$selection['fixtures'];
            if (!is_array($fixtures) || count($fixtures)!==2 || !isset($fixtures['set'],$fixtures['ids'])
                || !in_array($fixtures['set'],array('basics','review'),true) || !is_array($fixtures['ids'])
                || !$fixtures['ids'] || $fixtures['ids']!==array_values($fixtures['ids'])) {
                throw new \InvalidArgumentException('Invalid routine fixture selection');
            }
            $seen=array();
            foreach ($fixtures['ids'] as $id) {
                if (!$this->validAcceptanceName($id) || isset($seen[$id])) {
                    throw new \InvalidArgumentException('Invalid or duplicate routine fixture selection');
                }
                $seen[$id]=true;
            }
        }
        $this->acceptanceSelection=$selection;
        $this->acceptanceVariantUsed=false;
        $this->acceptanceFixturesRun=array();
    }
    private function validAcceptanceName($name)
    {
        return is_string($name) && preg_match('/\A[a-z0-9][a-z0-9-]*\z/', $name)===1;
    }
    protected function acceptsVariant($name)
    {
        if (!isset($this->acceptanceSelection['variant']) || $this->acceptanceSelection['variant']!==$name) return false;
        $this->acceptanceVariantUsed=true;
        return true;
    }
    private function acceptsRoutineFixture($set,$id)
    {
        if (!isset($this->acceptanceSelection['fixtures'])) return true;
        $fixtures=$this->acceptanceSelection['fixtures'];
        return $fixtures['set']===$set && in_array($id,$fixtures['ids'],true);
    }
    public function verifyAcceptanceSelection()
    {
        if (isset($this->acceptanceSelection['variant']) && !$this->acceptanceVariantUsed) {
            throw new AssertionException('Requested acceptance variant was not exercised');
        }
        if (isset($this->acceptanceSelection['fixtures'])) {
            $missing=array_diff($this->acceptanceSelection['fixtures']['ids'],array_keys($this->acceptanceFixturesRun));
            if ($missing) throw new AssertionException('Requested routine fixtures did not complete: '.implode(', ',$missing));
        }
    }
    public function context()
    {
        if (!$this->testContext) $this->testContext=$this->newFixtureContext();
        return $this->testContext;
    }
    private function newFixtureContext()
    {
        return new Context($this->frameworkName, $this->modeName, $this->backendName, array(), $this->keep);
    }
    public function log($tag,$value) { Bootstrap::log($tag,$value); }
    public function notApplicable($reason) { throw new NotApplicableException($reason); }
    public function recordLimitation($name,$details=array())
    {
        $item=array('name'=>$name,'details'=>Bootstrap::sanitize($details));
        $this->limitations[]=$item; $this->log('LIMITATION',$item);
    }
    public function assertions() { return $this->assertionCount; }
    public function limitations() { return $this->limitations; }
    public function cleanup() { return $this->testContext ? $this->testContext->cleanup() : array(); }
    public function assertTrue($condition,$message='')
    {
        ++$this->assertionCount;
        if ($condition!==true) throw new AssertionException($message ?: 'Expected true');
    }
    public function assertFalse($condition,$message='') { $this->assertSame(false,$condition,$message); }
    public function assertSame($expected,$actual,$message='')
    {
        ++$this->assertionCount;
        if ($expected!==$actual) throw new AssertionException(($message ? $message.'; ' : '').'expected='.var_export($expected,true).'; actual='.var_export($actual,true));
    }
    public function assertEquals($expected,$actual,$message='')
    {
        ++$this->assertionCount;
        if ($expected!=$actual) throw new AssertionException(($message ? $message.'; ' : '').'expected='.var_export($expected,true).'; actual='.var_export($actual,true));
    }
    public function assertCount($expected,$items,$message='') { $this->assertSame($expected,count($items),$message); }
    public function assertNotEmpty($value,$message='') { $this->assertTrue(!empty($value),$message ?: 'Expected non-empty value'); }
    public function assertThrows($class,$operation,$message='')
    {
        try { call_user_func($operation); }
        catch (\Exception $e) { $this->assertTrue($e instanceof $class,$message ?: 'Unexpected exception '.get_class($e)); return $e; }
        catch (\Throwable $e) { $this->assertTrue($e instanceof $class,$message ?: 'Unexpected exception '.get_class($e)); return $e; }
        $this->assertTrue(false,$message ?: 'Expected exception '.$class);
    }
    private function comparable($value)
    {
        if (is_array($value)) { $out=array(); foreach ($value as $k=>$v) $out[$k]=$this->comparable($v); return $out; }
        if ($value===null) return null;
        return (string)$value;
    }
    private function numericRows($rows)
    {
        $out=array(); foreach ($rows as $row) $out[]=array_values($row); return $out;
    }
    private function exactDecimal($value)
    {
        $this->assertTrue((is_int($value) || is_string($value))
            && preg_match('/\A([+-]?)([0-9]+)(?:\.([0-9]+))?\z/',(string)$value,$parts)===1,
            'Expected an exact decimal value from the query');
        // 只消除不改变数值的零，不经浮点转换，也不允许舍入。
        $whole=ltrim($parts[2],'0');
        $fraction=isset($parts[3]) ? rtrim($parts[3],'0') : '';
        $negative=$parts[1]==='-' && ($whole!=='' || $fraction!=='');
        return ($negative ? '-' : '').($whole==='' ? '0' : $whole).($fraction==='' ? '' : '.'.$fraction);
    }
    private function assertExactDecimalScalar($expected,$rows)
    {
        $values=$this->numericRows($rows);
        $this->assertTrue(count($values)===1 && count($values[0])===1,'Decimal query must return one row and one column');
        $this->assertSame($this->exactDecimal($expected),$this->exactDecimal($values[0][0]),'Decimal query value');
    }
    private function jsonShape($value)
    {
        if (is_object($value)) { $out=get_object_vars($value); ksort($out); foreach ($out as $k=>$v) $out[$k]=$this->jsonShape($v); return array('object',$out); }
        if (is_array($value)) { foreach ($value as $k=>$v) $value[$k]=$this->jsonShape($v); return array('array',$value); }
        return array(gettype($value),$value);
    }
    private function assertJsonValue($raw,$expected,$message)
    {
        $decoded=is_string($raw) ? json_decode($raw) : null;
        $this->assertTrue(is_string($raw) && json_last_error()===JSON_ERROR_NONE,$message.' valid JSON');
        $this->assertSame($this->jsonShape(json_decode(json_encode($expected))),$this->jsonShape($decoded),$message);
    }
    public function runRoutineCases($set,$ids)
    {
        $original=$this->testContext; $failures=array();
        foreach ($ids as $id) {
            if (!$this->acceptsRoutineFixture($set,$id)) continue;
            // Provider rows are isolated even when an earlier row fails.
            $this->testContext=$this->newFixtureContext();
            $environment=null;
            try { $this->runRoutineCase($set,$id); }
            catch (NotApplicableException $e) { $this->log('SUBCASE_NOT_APPLICABLE',array('id'=>$id,'reason'=>$e->getMessage())); }
            catch (EnvironmentException $e) { $environment=$e; $this->log('SUBCASE_BLOCKED',array('id'=>$id,'reason'=>$e->getMessage())); }
            catch (\Exception $e) { $failures[]=array('id'=>$id,'class'=>get_class($e),'message'=>$e->getMessage()); $this->log('SUBCASE_FAIL',end($failures)); }
            catch (\Throwable $e) { $failures[]=array('id'=>$id,'class'=>get_class($e),'message'=>$e->getMessage()); $this->log('SUBCASE_FAIL',end($failures)); }
            try {
                $errors=$this->testContext->cleanup();
                if ($errors) $failures[]=array('id'=>$id,'cleanup_errors'=>$errors);
                $this->testContext->close();
            } catch (\Exception $e) { $failures[]=array('id'=>$id,'cleanup_error'=>$e->getMessage()); }
            $this->testContext=$original;
            // A missing runtime/target is not an assertion failure. Preserve any
            // earlier real failure, otherwise let run_case.php report BLOCKED.
            if ($environment) {
                if (!$failures) throw $environment;
                $failures[]=array('id'=>$id,'blocked'=>$environment->getMessage());
                break;
            }
        }
        if ($failures) throw new AssertionException('Fixture failures: '.json_encode(Bootstrap::sanitize($failures),JSON_UNESCAPED_UNICODE|JSON_PARTIAL_OUTPUT_ON_ERROR));
    }
    public function runRoutineCase($set,$id)
    {
        if (!in_array($set,array('basics','review'),true)) throw new \InvalidArgumentException('Unknown routine fixture set');
        if (!$this->acceptsRoutineFixture($set,$id)) return;
        $root=Bootstrap::root(); $mode=$this->modeName;
        $file=$root.'/fixtures/'.($set==='basics' ? 'routines' : 'routine-review').'/'.$mode.'.php';
        require_once $file;
        $factory=($set==='basics' ? 'routine_cases_' : 'review_cases_').$mode;
        $prefix='RP'.strtoupper(substr(md5(uniqid('',true)),0,10));
        $selected=null;
        foreach (call_user_func($factory,$this->backendName,$prefix) as $candidate) if ($candidate['id']===$id) $selected=$candidate;
        if (!$selected) throw new \InvalidArgumentException('Unknown fixture '.$mode.'/'.$set.'/'.$id);
        $this->log('ROUTINE_CASE',array('set'=>$set,'id'=>$id,'description'=>$selected['description']));
        if (!empty($selected['boundary'])) {
            $this->recordLimitation('Database syntax boundary',array('fixture'=>$id,'reason'=>isset($selected['reason']) ? $selected['reason'] : 'Unsupported original form'));
            $this->assertTrue(true,'Boundary fixture explicitly declared'); return;
        }
        $short=$this->frameworkName==='thinkorm4' ? 'orm' : 'tp32';
        if (isset($selected['frameworks']) && !in_array($short,$selected['frameworks'],true)) $this->notApplicable('Original framework does not expose this fixture interface');
        if ($short==='tp32') foreach ($selected['steps'] as $step) {
            if ($step['api']==='out_bind' || (in_array($step['api'],array('execute','query'),true) && !empty($step['bind']))) {
                $this->notApplicable('ThinkPHP 3.2.5 raw interfaces do not expose binding arrays or PHP OUT write-back');
            }
        }
        $c=$this->context();
        if ($mode==='mysql') {
            $c->setSession('sql_mode','STRICT_ALL_TABLES');
            $c->observerPDO()->exec("SET sql_mode='STRICT_ALL_TABLES'");
        }
        if ($mode==='sqlserver') $c->setSession('NOCOUNT','ON');
        foreach ($selected['setup'] as $setup) {
            if (isset($setup['object'])) {
                $object=$setup['object'];
                $name=isset($object['schema']) ? $object['schema'].'.'.$object['name'] : $object['name'];
                // Factory-generated names are unique; never replace an existing object.
                $exists=$this->fixtureObjectExists($c,$object);
                $this->assertFalse($exists,'Unique routine fixture collides with existing object');
                $c->executeTrackedDdl($object['kind'], $name, $setup['sql']);
                $this->assertTrue($this->fixtureObjectExists($c,$object),'DDL must create the requested object');
            } else {
                $this->log('FIXTURE_SEED_SQL',$setup['sql']);
                $c->observerPDO()->exec($setup['sql']);
            }
        }
        $delayedFailures=array(); $channelChecks=array();
        foreach ($selected['steps'] as $step) {
            $expectedError=!empty($step['expected_error']); $caught=false; $statement=null;
            try {
                if ($step['api']==='out_bind') {
                    $vars=isset($step['bind']) ? $step['bind'] : array(); $outputs=array(); $bind=array();
                    foreach ($vars as $name=>&$value) $bind[$name]=array(&$value,is_int($value)?\PDO::PARAM_INT:($value===null?\PDO::PARAM_NULL:\PDO::PARAM_STR));
                    unset($value);
                    foreach ($step['out_spec'] as $name=>$spec) {
                        $outputs[$name]=$spec['value'];
                        $bind[$name]=array(&$outputs[$name],($spec['type']==='int'?\PDO::PARAM_INT:\PDO::PARAM_STR)|\PDO::PARAM_INPUT_OUTPUT,$spec['length']);
                    }
                    $statement=$c->connection()->getPDOStatement($step['sql'],$bind,true,true);
                    if ($mode==='sqlserver') $statement->closeCursor();
                    $this->log('PHP_OUTPUTS',$outputs);
                    $this->assertSame($this->comparable($step['expected_out']),$this->comparable($outputs),'PHP output variable values');
                } elseif ($step['api']==='query') {
                    $rows=$c->query($step['sql'],isset($step['bind'])?$step['bind']:array());
                    if (isset($step['expected_rows'])) $this->assertSame($this->comparable($step['expected_rows']),$this->comparable($this->numericRows($rows)),'Query values');
                    if (array_key_exists('expected_decimal_scalar',$step)) $this->assertExactDecimalScalar($step['expected_decimal_scalar'],$rows);
                    if (array_key_exists('expected_json_value',$step)) {
                        $values=$this->numericRows($rows);
                        $this->assertJsonValue(isset($values[0][0])?$values[0][0]:null,$step['expected_json_value'],'JSON function query content');
                    }
                } else {
                    $result=$c->execute($step['sql'],isset($step['bind'])?$step['bind']:array());
                    if ($result===false) $caught=true;
                }
            } catch (AssertionException $e) { $delayedFailures[]=$e; }
            catch (\Exception $e) {
                $caught=true; $this->log('CALL_EXCEPTION',array('class'=>get_class($e),'message'=>$e->getMessage()));
                if (!$expectedError) $delayedFailures[]=$e;
            }
            $this->log('PDO_DIAGNOSTIC',$c->rawPDO()->errorInfo());
            $channelChecks[]=array($expectedError,$caught,$expectedError?'Required execution error was reported':'Call must not report an execution error');
            if ($statement instanceof \PDOStatement) $statement->closeCursor();
            $c->releaseStatement();
        }
        foreach (array('verify_sql','observe_sql') as $key) if (isset($selected[$key])) {
            $rows=$c->observe($selected[$key]); $values=$this->numericRows($rows);
            if ($key==='verify_sql' && isset($selected['expected_rows'])) $this->assertSame($this->comparable($selected['expected_rows']),$this->comparable($values),'Independent actual stored values');
            if ($key==='verify_sql' && array_key_exists('expected_json_stored_value',$selected)) $this->assertJsonValue(isset($values[0][0])?$values[0][0]:null,$selected['expected_json_stored_value'],'Independent stored JSON');
        }
        // Observe actual database state before failing a swallowed-error assertion.
        foreach ($channelChecks as $check) $this->assertSame($check[0],$check[1],$check[2]);
        if ($delayedFailures) throw $delayedFailures[0];
        if (isset($this->acceptanceSelection['fixtures'])) $this->acceptanceFixturesRun[$id]=true;
    }
    private function fixtureObjectExists($c,$object)
    {
        $name=$c->observerPDO()->quote($object['name']); $kind=$object['kind'];
        if ($this->backendName==='native' && $this->modeName==='oracle') $sql='SELECT COUNT(*) FROM user_objects WHERE object_name='.$name.' AND object_type='.$c->observerPDO()->quote($kind);
        elseif ($kind==='TABLE') $sql='SELECT COUNT(*) FROM information_schema.tables WHERE lower(table_name)=lower('.$name.')';
        elseif ($this->backendName==='native' && $this->modeName==='sqlserver') $sql="SELECT COUNT(*) FROM sys.objects WHERE name=".$name." AND type IN ('P','FN','IF','TF')";
        else $sql='SELECT COUNT(*) FROM information_schema.routines WHERE lower(routine_name)=lower('.$name.')';
        return (int)$c->observerPDO()->query($sql)->fetchColumn()>0;
    }
}
