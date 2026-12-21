<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class ResultTypeCompatibilityTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\Support\ResultTypeScenarios;

    public function testMySqlScalarReturnTypes()
    {
        $rows = $this->queryResultFixture('scalar',
            '`id` INT PRIMARY KEY,`iv` INT,`fv` FLOAT,`dv` DOUBLE,`bv` BOOLEAN,`decv` DECIMAL(12,3),`textv` VARCHAR(30),`nullv` INT NULL',
            " (`id`,`iv`,`fv`,`dv`,`bv`,`decv`,`textv`,`nullv`) VALUES (1,42,1.25,1.25,true,12.500,'00123',NULL)",
            '`iv`,`fv`,`dv`,`bv`,`decv`,`textv`,`nullv`', ' WHERE `id`=1');
        $row = $this->singleResultRow($rows);
        // 按当前框架的原生数据库返回约定固定PHP类型。
        $expected = array('iv' => 42, 'fv' => 1.25, 'dv' => 1.25, 'bv' => 1);
        foreach ($expected as $field => $value) $this->assertSame($value, $row[$field], $field . ' must match the native framework PHP type and value');
        $this->assertSame('12.500', $row['decv']);
        $this->assertSame('00123', $row['textv']);
        $this->assertSame(null, $row['nullv']);
        $this->log('mysql_scalar_return_types', array('row' => $row, 'types' => array_map('gettype', $row)));
    }

    protected function checkOracleResultValues()
    {
        $rows = $this->queryResultFixture('oracle_types',
            '"id" NUMBER(10) PRIMARY KEY,"intv" NUMBER(10),"textv" VARCHAR2(30),"clobv" CLOB,"nullv" NUMBER(10)',
            ' ("id","intv","textv","clobv","nullv") VALUES (1,42,\'00123\',\'hello\',NULL)',
            '"intv" AS "intv","textv" AS "textv","clobv" AS "clobv","nullv" AS "nullv"');
        $row = $this->singleResultRow($rows);
        $types = array_map('gettype', $row);
        $this->assertSame('42', (string) $row['intv']);
        $this->assertSame('00123', $row['textv']);
        $this->assertSame(null, $row['nullv']);
        $clob = is_resource($row['clobv']) ? stream_get_contents($row['clobv']) : $row['clobv'];
        $this->assertSame('hello', $clob);
        return array('types' => $types, 'clob_content' => $clob);
    }

    protected function sqlserverFixture()
    {
        list($table) = $this->seedResultFixture('integer_types',
            '[id] INT PRIMARY KEY,[smallv] SMALLINT,[intv] INT,[bigv] BIGINT',
            ' ([id],[smallv],[intv],[bigv]) VALUES (1,-7,42,244791959321042944)');
        return $table;
    }

    public function testSqlServerDefaultIntegerReturn()
    {
        $context = $this->context();
        $table = $this->sqlserverFixture();
        $rows = $context->query('SELECT [smallv],[intv],[bigv] FROM ' . $context->quoteIdentifier($table));
        $row = $this->singleResultRow($rows);
        $expected = array('smallv' => '-7', 'intv' => '42', 'bigv' => '244791959321042944');
        foreach ($expected as $field => $value) $this->assertSame($value, $row[$field], 'Default integer results must preserve native string types');
        $this->log('sqlserver_default_integer_types', array('values' => $row, 'types' => array_map('gettype', $row)));
    }

    public function testSqlServerScalarReturnTypes()
    {
        $rows = $this->queryResultFixture('scalar_types',
            '[intv] INT NOT NULL,[textv] NVARCHAR(30) NOT NULL,[nullv] NVARCHAR(30) NULL',
            " ([intv],[textv],[nullv]) VALUES (42,N'00123',NULL)", '[intv],[textv],[nullv]');
        $this->assertSame(array(
            array('intv' => '42', 'textv' => '00123', 'nullv' => null),
        ), $rows);
    }

    public function testSqlServerExplicitNumericFetch()
    {
        $context = $this->context();
        if (!defined('PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE')) {
            $this->notApplicable('The installed PHP runtime does not expose PDO_SQLSRV numeric-fetch configuration');
            return;
        }
        $table = $this->sqlserverFixture();
        $config = $context->config();
        $params = isset($config['params']) ? $config['params'] : array();
        $params[constant('PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE')] = true;
        $params[\PDO::ATTR_STRINGIFY_FETCHES] = false;
        $probe = $context->newContext(array('params' => $params));
        $rows = $probe->query('SELECT [intv] FROM ' . $probe->quoteIdentifier($table) . ' WHERE [id]=1');
        $row = $this->singleResultRow($rows);
        $this->assertSame(42, $row['intv'], 'Explicit numeric-fetch configuration must not be overwritten by default string conversion');
        $this->log('sqlserver_explicit_numeric_fetch', array('value' => $row['intv'], 'type' => gettype($row['intv'])));
        $probe->close();
    }
}
