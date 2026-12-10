<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4非需求兼容边界测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class OracleClobReturnTypeBoundaryTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    protected function createTable($suffix, $columns)
    {
        $context = $this->context();
        $table = $context->uniqueName($suffix);
        $context->executeTrackedDdl('TABLE', $table, 'CREATE TABLE ' . $context->quoteIdentifier($table) . ' (' . $columns . ')');
        return $table;
    }

    protected function checkOracleResultValues()
    {
        $context = $this->context();
        $table = $this->createTable('oracle_types', '"id" NUMBER(10) PRIMARY KEY,"intv" NUMBER(10),"textv" VARCHAR2(30),"clobv" CLOB,"nullv" NUMBER(10)');
        $context->execute('INSERT INTO ' . $context->quoteIdentifier($table) . ' ("id","intv","textv","clobv","nullv") VALUES (1,42,\'00123\',\'hello\',NULL)');
        $rows = $context->query('SELECT "intv" AS "intv","textv" AS "textv","clobv" AS "clobv","nullv" AS "nullv" FROM ' . $context->quoteIdentifier($table));
        $this->assertCount(1, $rows);
        $row = $rows[0];
        $types = array_map('gettype', $row);
        $this->assertSame('42', (string) $row['intv']);
        $this->assertSame('00123', $row['textv']);
        $this->assertSame(null, $row['nullv']);
        $clob = is_resource($row['clobv']) ? stream_get_contents($row['clobv']) : $row['clobv'];
        $this->assertSame('hello', $clob);
        return array('types' => $types, 'clob_content' => $clob);
    }

    public function testOracleOriginalReturnTypes()
    {
        $result = $this->checkOracleResultValues();
        if ($this->backend() === 'kingbase' && $result['types']['clobv'] !== 'resource') {
            $this->recordLimitation('Oracle CLOB currently returns a string whereas the native PDO_OCI baseline returns a stream; ordinary Oracle results are not forced to streams');
        }
        $this->log('oracle_original_return_types', $result);
    }

    protected function sqlserverFixture()
    {
        $table = $this->createTable('integer_types', '[id] INT PRIMARY KEY,[smallv] SMALLINT,[intv] INT,[bigv] BIGINT');
        $this->context()->execute('INSERT INTO ' . $this->context()->quoteIdentifier($table) . ' ([id],[smallv],[intv],[bigv]) VALUES (1,-7,42,244791959321042944)');
        return $table;
    }
}
