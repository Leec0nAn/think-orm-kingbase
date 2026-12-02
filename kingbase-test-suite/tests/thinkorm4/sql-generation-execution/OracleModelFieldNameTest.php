<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class OracleModelFieldNameTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    protected function fixture()
    {
        $context = $this->context();
        $table = $context->uniqueName('model_names');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' ("id" INTEGER PRIMARY KEY, "name" VARCHAR2(40))');
        $context->trackObject('TABLE', $table);
        $context->tableQuery($table)->insert(array('id' => 1, 'name' => 'before'));
        return $table;
    }

    protected function updateAndVerify($context, $table, $value)
    {
        $model = $context->makeModel($table, array('pk' => 'id', 'autoWriteTimestamp' => false));
        $found = $model->where('id', 1)->find();
        $this->assertTrue(is_object($found), 'Expected an actual framework Model');
        $data = $found->getData();
        $this->assertTrue(array_key_exists('id', $data));
        $this->assertTrue(array_key_exists('name', $data));
        $this->assertEquals(1, $data['id']);
        $findSql = $context->getLastSql();
        $this->assertSame(true, $found->save(array('name' => $value)));
        $saveSql = $context->getLastSql();
        $this->assertTrue((bool) preg_match('/^\s*UPDATE\b/i', $saveSql), 'Model save must update, not insert');
        $rows = $context->observe('SELECT "id","name" FROM ' . $context->quoteIdentifier($table));
        $this->assertCount(1, $rows);
        $this->assertEquals(1, $rows[0]['id']);
        $this->assertSame($value, $rows[0]['name']);
        $this->log('model_key_update', array('keys' => array_keys($data), 'find_sql' => $findSql, 'save_sql' => $saveSql, 'stored' => $rows));
        return $findSql;
    }

    protected function offDsn($config)
    {
        $dsn = isset($config['dsn']) ? $config['dsn'] : '';
        if ($dsn === '') {
            $dsn = 'kdb:host=' . $config['hostname'] . ';port=' . $config['hostport'] . ';dbname=' . $config['database'];
        }
        if (preg_match('/;options=([\'"])(.*?)\1(?=;|$)/', $dsn)) {
            return preg_replace_callback('/;options=([\'"])(.*?)\1(?=;|$)/', function ($match) {
                return ';options=' . $match[1] . $match[2] . ' -c enable_upper_colname=off' . $match[1];
            }, $dsn);
        }
        if (strpos($dsn, ';options=') !== false) {
            return preg_replace('/;options=([^;]*)/', ';options=$1 -c enable_upper_colname=off', $dsn);
        }
        return $dsn . ";options='-c enable_upper_colname=off'";
    }

    public function testModelUpdateWithDsnUpperNamesOff()
    {
        $context = $this->context();
        if ($context->backend() !== 'kingbase') {
            $this->notApplicable('The enable_upper_colname startup option belongs to Kingbase');
            return;
        }
        $table = $this->fixture();
        $config = $context->config();
        $params = isset($config['params']) ? $config['params'] : array();
        $params[\PDO::ATTR_CASE] = \PDO::CASE_NATURAL;
        $probe = $context->newContext(array('dsn' => $this->offDsn($config), 'params' => $params));
        $setting = $probe->query("SELECT current_setting('enable_upper_colname', true)");
        $values = array_values($setting[0]);
        $this->assertSame('off', $values[0]);
        $this->assertSame(\PDO::CASE_NATURAL, $probe->rawPDO()->getAttribute(\PDO::ATTR_CASE));
        $builder = $probe->driver()->getBuilder();
        $this->assertSame('think\\db\\builder\\KingbaseOracle', get_class($builder));
        $actual = new \ReflectionMethod($builder, 'parseField');
        $original = new \ReflectionMethod('think\\db\\builder\\Oracle', 'parseField');
        $this->assertSame($original->getDeclaringClass()->getName(), $actual->getDeclaringClass()->getName(),
            '正式KingbaseOracle构造器应继承原框架字段投影，不绕过正式构造器。');
        $sql = $this->updateAndVerify($probe, $table, 'first_update');
        $this->assertFalse((bool) preg_match('/\bAS\s+"(?:id|name)"/i', $sql), '字段投影不应自动追加同名别名。');
        $probe->close();
        $setting = $probe->query("SELECT current_setting('enable_upper_colname', true)");
        $values = array_values($setting[0]);
        $this->assertSame('off', $values[0]);
        $this->updateAndVerify($probe, $table, 'after_reconnect');
        $probe->close();
    }
}
