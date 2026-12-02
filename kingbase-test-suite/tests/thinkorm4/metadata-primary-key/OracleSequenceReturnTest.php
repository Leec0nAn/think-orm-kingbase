<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class OracleSequenceReturnTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    public function testSequenceInsertIdIsString()
    {
        $context = $this->context();
        $sequence = $context->uniqueName('sequence');
        $table = $context->uniqueName('sequence_row');
        try {
            $context->execute('CREATE SEQUENCE ' . $context->quoteIdentifier($sequence) . ' START WITH 100 INCREMENT BY 1');
        } catch (\Exception $error) {
            if ($context->backend() === 'native' && strpos($error->getMessage(), 'ORA-01031') !== false) {
                throw new \KingbaseTestSuite\Support\EnvironmentException('The native Oracle test account lacks CREATE SEQUENCE; original error: ' . $error->getMessage());
            }
            throw $error;
        }
        $context->trackObject('SEQUENCE', $sequence);
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' ("id" NUMBER(10) PRIMARY KEY, "label" VARCHAR2(40))');
        $context->trackObject('TABLE', $table);
        $query = $context->tableQuery($table)->sequence($context->quoteIdentifier($sequence));
        $id = $query->insertGetId(array('id' => new \think\db\Raw($context->quoteIdentifier($sequence) . '.NEXTVAL'), 'label' => 'sequence'));
        $this->assertSame('100', $id, 'Oracle sequence insertGetId must return a string');
        $rows = $context->observe('SELECT "id","label" FROM ' . $context->quoteIdentifier($table));
        $this->assertCount(1, $rows);
        $this->assertSame('100', (string) $rows[0]['id']);
        $this->assertSame('sequence', $rows[0]['label']);
        $this->log('sequence_insert_return', array('returned' => $id, 'php_type' => gettype($id), 'sql' => $context->getLastSql(), 'stored' => $rows));
        if ($context->backend() === 'kingbase') $this->checkEmptySequenceReturnGuards();
    }

    protected function checkEmptySequenceReturnGuards()
    {
        // 单独验证实际适配方法的返回边界，不伪造数据库自然返回NULL的场景。
        foreach (array(array(100, '100'), array(0, '0'), array(false, false), array(null, null)) as $sample) {
            $reflection = new \ReflectionClass('think\\db\\connector\\KingbaseOracle');
            $connector = $reflection->newInstanceWithoutConstructor();
            $pdo = new OracleSequenceGuardPdo($sample[0]);
            $property = new \ReflectionProperty($connector, 'linkID');
            $property->setAccessible(true);
            $property->setValue($connector, $pdo);
            $queryReflection = new \ReflectionClass('think\\db\\Query');
            $query = $queryReflection->newInstanceWithoutConstructor();
            $actual = $connector->getLastInsID($query, 'guard_sequence');
            $this->assertSame($sample[1], $actual);
            $this->assertSame(1, count($pdo->queries));
            $this->assertTrue(stripos($pdo->queries[0], 'guard_sequence.currval') !== false);
            $this->log('offline_sequence_return_guard', array('pdo_value' => $sample[0], 'adapter_return' => $actual, 'database_executed' => false));
        }
    }
}

class OracleSequenceGuardPdo extends \PDO
{
    public $value;
    public $queries = array();
    public function __construct($value) { $this->value = $value; }
    #[\ReturnTypeWillChange]
    public function query($query, $fetchMode = null, ...$args)
    {
        $this->queries[] = $query;
        return new OracleSequenceGuardStatement($this->value);
    }
}

class OracleSequenceGuardStatement extends \PDOStatement
{
    private $value;
    public function __construct($value) { $this->value = $value; }
    #[\ReturnTypeWillChange]
    public function fetchColumn($column = 0) { return $this->value; }
}
