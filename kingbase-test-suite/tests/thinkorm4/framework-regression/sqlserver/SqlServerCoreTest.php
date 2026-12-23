<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\SqlServer;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/sqlserver/Models.php';

/** SQL Server语法的共有功能迁移。三条来源路线使用完全相同的输入和断言。 */
class SqlServerCoreTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\Support\thinkorm4\fixtures\SqlServerCoreFixture;
    use \KingbaseTestSuite\Support\QueryScenarioTemplate;
    use \KingbaseTestSuite\Support\WriteReadbackScenario;
    const TEST_MODE='sqlserver';

    /** 连接复用及连续读取。 */
    public function testConnectionReuse()
    {
        $self=$this; $before=$this->context()->rawPDO();
        $first=$this->rows('reuse_first',function() use($self) { return $self->modeTable($self->table)->where(array('id'=>1))->order('id ASC')->select(); });
        $second=$this->rows('reuse_second',function() use($self) { return $self->modeTable($self->table)->where(array('id'=>2))->order('id ASC')->select(); });
        $this->assertSame(array(1),$this->ids($first)); $this->assertSame(array(2),$this->ids($second));
        $this->assertTrue($before===$this->context()->rawPDO());
    }

    /** 关闭后重新查询。 */
    public function testCloseReconnect()
    {
        $self=$this; $this->modeCall('close',function() use($self) { return $self->context()->close(); });
        $rows=$this->rows('after_close_query',function() use($self) { return $self->modeTable($self->table)->order('id ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows));
    }

    /** 表名列表包含本轮唯一表。 */
    public function testGetTables()
    {
        $self=$this; $found=$this->modeCall('get_tables_contains_current',function() use($self) {
            $tables=$self->context()->getTables(); $self->log('TABLES_ORIGINAL',$tables);
            return in_array($self->table,$tables,true);
        });
        $this->assertTrue($found);
    }

    /** 不存在字段的查询须报告失败。 */
    public function testInvalidQuery()
    {
        $self=$this;
        $this->expectFailure('invalid_query',function() use($self) { return $self->context()->query('SELECT missing_column FROM '.$self->qt($self->table)); });
        $this->assertSame(array(1,2,3),$this->ids($this->modeStored($this->table)));
    }

    /** 按编号读取全部记录。 */
    public function testSelectAll()
    {
        $self=$this; $rows=$this->rows('select_all',function() use($self) { return $self->modeTable($self->table)->order('id ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows)); $this->assertSame('bob',$rows[1]['name']);
    }

    /** 按主键定位单条记录。 */
    public function testFindByPrimaryKey()
    {
        $self=$this; $rows=$this->rows('find_id',function() use($self) { return array($self->modeTable($self->table)->where(array('id'=>2))->order('id ASC')->find()); });
        $this->assertCount(1,$rows); $this->assertSame(2,(int)$rows[0]['id']); $this->assertSame('bob',$rows[0]['name']);
    }

    /** 等值条件筛选。 */
    public function testEqualCondition()
    {
        $this->assertSqlServerOrderedRows('where_equal', 'id ASC', array(1, 3), function ($query) {
            return $query->where(array('status'=>1));
        });
    }

    /** 数值比较条件。 */
    public function testGreaterCondition()
    {
        $this->assertSqlServerOrderedRows('where_greater', 'id ASC', array(2, 3), function ($query) {
            return $query->where('age','>',25);
        });
    }

    /** 多值、单值和空 IN 列表。 */
    public function testInCondition()
    {
        $this->assertSqlServerInListQueries('where_in', false);
    }

    /** 多值和空 NOT IN 列表。 */
    public function testNotInCondition()
    {
        $this->assertSqlServerInListQueries('where_not_in', true);
    }

    private function assertSqlServerInListQueries(string $tag, bool $negated): void
    {
        $method = $negated ? 'whereNotIn' : 'whereIn';
        $this->verifyInListQueries(function ($scenario, array $values, array $expected) use ($method) {
            $this->assertSqlServerOrderedRows($scenario, 'id ASC', $expected, static function ($query) use ($method, $values) {
                return $query->{$method}('id', $values);
            });
        }, $tag, 'id', $negated);
    }

    /** BETWEEN区间条件。 */
    public function testBetweenCondition()
    {
        $this->assertSqlServerOrderedRows('where_between', 'id ASC', array(2, 3), function ($query) {
            return $query->whereBetween('age',array(22,40));
        });
    }

    /** LIKE文本条件。 */
    public function testLikeCondition()
    {
        $this->assertSqlServerOrderedRows('where_like', 'id ASC', array(3), function ($query) {
            return $query->whereLike('name','%ar%');
        });
    }

    /** IS NULL条件。 */
    public function testNullCondition()
    {
        $this->assertSqlServerOrderedRows('where_null', 'id ASC', array(1, 3), function ($query) {
            return $query->whereNull('payload');
        });
    }

    /** IS NOT NULL条件。 */
    public function testNotNullCondition()
    {
        $this->assertSqlServerOrderedRows('where_not_null', 'id ASC', array(2), function ($query) {
            return $query->whereNotNull('payload');
        });
    }

    /** AND及OR条件组合。 */
    public function testOrCondition()
    {
        $this->assertSqlServerOrderedRows('where_or', 'id ASC', array(1, 3), function ($query) {
            return $query->where('id',1)->whereOr('age',40);
        });
        $this->assertSqlServerOrderedRows('where_grouped_and_or', 'id ASC', [1], static function ($query) {
            return $query->where('status', 1)->where(static function ($group) {
                $group->where('id', 1)->whereOr('id', 2);
            });
        });
    }

    /** 指定投影列不混入其他字段。 */
    public function testFieldProjection()
    {
        $this->assertSqlServerOrderedRows('field_projection', 'id ASC', array(1, 2, 3), function ($query) {
            return $query->field('id,name');
        }, null, function ($rows) {
            $this->assertSame(['alice', 'bob', 'carol'], array_column($rows, 'name'));
            foreach ($rows as $row) {
                $this->assertTrue(array_key_exists('id', $row));
                $this->assertTrue(array_key_exists('name', $row));
                foreach (array('age','score','status','group_id','payload','created_at') as $field) {
                    $this->assertFalse(array_key_exists($field, $row));
                }
            }
        });
        // 原Sqlsrv分页模板会公开ROW_NUMBER，原始结果仍完整记录；不将其当作未指定业务字段。
    }

    /** 字段别名返回。 */
    public function testFieldAlias()
    {
        $this->assertQueryAliases(function () {
            $rows = $this->rows('field_alias', function () {
                $query = $this->modeTable($this->table)->field('id AS number,name AS display_name')->where(array('id' => 2));
                return $this->selectQueryRows($query, 'number ASC');
            });
            return $rows[0];
        }, 'number', 2, 'display_name', 'bob', ['id', 'name']);
    }

    /** DISTINCT去重。 */
    public function testDistinctField()
    {
        $this->assertQueryIds(function () {
            return $this->rows('distinct', function () {
                $query = $this->modeTable($this->table)->distinct(true)->field('group_id');
                return $this->selectQueryRows($query, 'group_id ASC');
            });
        }, array(1, 2), null, 'group_id');
    }

    /** 使用绑定参数查询。 */
    public function testBoundCondition()
    {
        $self=$this; $rows=$this->rows('bound_query',function() use($self) { return $self->context()->query('SELECT [id],[name] FROM '.$self->qt($self->table).' WHERE [id]=:chosen ORDER BY [id]',array('chosen'=>2)); });
        $this->assertSame(array(2),$this->ids($rows));
    }

    /** 数值字段升序。 */
    public function testOrderAscending()
    {
        $this->assertSqlServerOrderedRows('order_asc', 'age ASC', array(1, 2, 3));
    }

    /** 数值字段降序。 */
    public function testOrderDescending()
    {
        $this->assertSqlServerOrderedRows('order_desc', 'age DESC', array(3, 2, 1));
    }

    /** 有排序的偏移限量读取。 */
    public function testLimitOffset()
    {
        $this->assertSqlServerOrderedRows('limit_first_two', 'age DESC', [3, 2], null, static function ($query) {
            return $query->limit(0, 2);
        });
        $this->assertSqlServerOrderedRows('limit_offset', 'id ASC', array(2), null, function ($query) {
            return $query->limit(1,1);
        });
    }

    /** 第二页读取及记录总数。 */
    public function testPage()
    {
        $this->assertSqlServerOrderedRows('page_two', 'age DESC', [1], null, function ($query) {
            return $query->page(2,2);
        });
        $this->verifyPaginator(fn () => $this->modeTable($this->table)->order('age DESC'), 'id');
    }

    private function assertSqlServerOrderedRows($tag, $order, array $expected, callable $filter = null, callable $window = null, callable $inspect = null)
    {
        $this->assertQueryIds(function () use ($tag, $order, $filter, $window) {
            return $this->rows($tag, function () use ($order, $filter, $window) {
                return $this->selectQueryRows($this->modeTable($this->table), $order, $filter, $window);
            });
        }, $expected, $inspect);
    }

    /** COUNT计数。 */
    public function testCount()
    {
        $self=$this; $value=$this->modeCall('aggregate_count',function() use($self) { return $self->modeTable($self->table)->count(); });
        $this->assertSame(3,(int)$value);
    }

    /** SUM求和。 */
    public function testSum()
    {
        $self=$this; $value=$this->modeCall('aggregate_sum',function() use($self) { return $self->modeTable($self->table)->sum('age'); });
        $this->assertSame(91,(int)$value);
    }

    /** AVG平均值。 */
    public function testAverage()
    {
        $self=$this; $value=$this->modeCall('aggregate_average',function() use($self) { return $self->modeTable($self->table)->avg('score'); });
        $this->assertTrue(abs((float)$value-61/3)<0.0001);
    }

    /** MIN最小值。 */
    public function testMinimum()
    {
        $self=$this; $value=$this->modeCall('aggregate_minimum',function() use($self) { return $self->modeTable($self->table)->min('age'); });
        $this->assertSame(21,(int)$value);
    }

    /** MAX最大值。 */
    public function testMaximum()
    {
        $self=$this; $value=$this->modeCall('aggregate_maximum',function() use($self) { return $self->modeTable($self->table)->max('age'); });
        $this->assertSame(40,(int)$value);
    }

    /** GROUP BY分组统计。 */
    public function testGroupCount()
    {
        $this->assertQueryGroups(function () {
            return $this->rows('group_count', function () {
                return $this->modeTable($this->table)->field('group_id,COUNT(*) AS total')
                    ->group('group_id')->order('group_id ASC')->select();
            });
        }, array(array('group_id' => 1, 'total' => 2), array('group_id' => 2, 'total' => 1)));
    }

    /** HAVING分组筛选。 */
    public function testHaving()
    {
        $this->assertQueryGroups(function () {
            return $this->rows('group_having', function () {
                return $this->modeTable($this->table)->field('group_id,COUNT(*) AS total')
                    ->group('group_id')->having('COUNT(*)>1')->order('group_id ASC')->select();
            });
        }, array(array('group_id' => 1, 'total' => 2)));
    }

    /** INNER JOIN关联读取。 */
    public function testInnerJoin()
    {
        $self=$this; $g=$this->groups();
        $rows=$this->rows('join_inner',function() use($self,$g) { return $self->modeTable($self->table)->alias('u')->join(array($g=>'g'),'u.group_id=g.id')->field('u.id,u.name,g.name AS group_name')->order('id ASC')->select(); });
        $this->assertSame(array(1,2,3),$this->ids($rows)); $this->assertSame('beta',$rows[2]['group_name']);
    }

    /** LEFT JOIN保留无关联行。 */
    public function testLeftJoin()
    {
        $self=$this; $g=$this->groups();
        $rows=$this->rows('join_left',function() use($self,$g) { return $self->modeTable($g)->alias('g')->leftJoin(array($self->table=>'u'),'g.id=u.group_id')->field('g.id AS group_key,u.id AS user_id,u.name')->order('group_key ASC,user_id ASC')->select(); });
        $this->assertCount(4,$rows); $this->assertSame(3,(int)$rows[3]['group_key']); $this->assertSame(null,$rows[3]['user_id']);
    }

    /** 派生表子查询。 */
    public function testSubQuery()
    {
        $self=$this;
        $sub=$this->modeCall('subquery_build',function() use($self) { return $self->modeTable($self->table)->field('id,name,age')->where('age','>',25)->buildSql(); });
        $rows=$this->rows('subquery_select',function() use($self,$sub) { return $self->modeTable($self->table)->table($sub.' sq')->field('id,name')->order('id ASC')->select(); });
        $this->assertSame(array(2,3),$this->ids($rows));
    }

    /** UNION ALL集合查询。 */
    public function testUnion()
    {
        $self=$this; $other='SELECT [id],[name] FROM '.$this->qt($this->table).' WHERE [id]=3';
        $rows=$this->rows('union_all',function() use($self,$other) { return $self->modeTable($self->table)->field('id,name')->where('id',1)->unionAll($other)->select(); });
        $ids=$this->ids($rows); sort($ids); $this->assertSame(array(1,3),$ids);
    }

    /** 两个关联表组合查询。 */
    public function testMultipleJoins()
    {
        $self=$this; $g=$this->groups();
        $p=$this->modeCreateTable('points',$this->modeQ('id').' INT PRIMARY KEY,'.$this->modeQ('group_id').' INT,'.$this->modeQ('score').' INT');
        $this->modeSeed($p,array(array('id'=>1,'group_id'=>1,'score'=>90),array('id'=>2,'group_id'=>3,'score'=>80)));
        $rows=$this->rows('multiple_joins',function() use($self,$g,$p) { return $self->modeTable($self->table)->alias('u')->join(array($g=>'g'),'u.group_id=g.id')->join(array($p=>'p'),'u.id=p.group_id')->field('u.id,g.name AS group_name,p.score AS points')->order('id ASC')->select(); });
        $this->assertSame(array(1,3),$this->ids($rows)); $this->assertSame(90,(int)$rows[0]['points']);
    }

    /** 执行单行INSERT及核验实际存值。 */
    public function testInsert()
    {
        $sql = 'INSERT INTO ' . $this->qt($this->table) . " ([id],[name],[age]) VALUES (4,N'dave',44)";
        $result = $this->verifyModeWrittenRows($this->table, function () use ($sql) {
            return $this->modeCall('insert_execute', function () use ($sql) {
                return $this->context()->execute($sql);
            });
        }, array(1, 2, 3, 4), array(4 => array('name' => 'dave', 'age' => '44')));
        $this->assertSame(1, $result);
    }

    /** 原框架批量新增两条普通主键记录。 */
    public function testBatchInsert()
    {
        $data = array(
            array('id' => 4, 'name' => 'batch-a', 'age' => 24),
            array('id' => 5, 'name' => 'batch-b', 'age' => 25),
        );
        $returned = $this->verifyModeWrittenRows($this->table, function () use ($data) {
            return $this->modeCall('batch_insert', function () use ($data) {
                return $this->modeTable($this->table)->insertAll($data);
            });
        }, array(1, 2, 3, 4, 5), array(4 => array('name' => 'batch-a'), 5 => array('name' => 'batch-b')));
        $this->assertSame(2, $returned,'两行落库和接口返回分别核验；不对NOCOUNT或批次计数作补偿。');
    }

    /** 按主键更新一条记录。 */
    public function testUpdate()
    {
        $self=$this; $result=$this->modeCall('update',function() use($self) { return $self->modeTable($self->table)->where('id',2)->update(array('name'=>'updated')); });
        $rows=$this->modeStored($this->table); $this->assertSame('updated',$rows[1]['name']); $this->assertSame('alice',$rows[0]['name']); $this->assertSame(1,$result);
    }

    /** 按主键删除一条记录。 */
    public function testDelete()
    {
        $self=$this; $result=$this->modeCall('delete',function() use($self) { return $self->modeTable($self->table)->where('id',2)->delete(); });
        $this->assertSame(array(1,3),$this->ids($this->modeStored($this->table))); $this->assertSame(1,$result);
    }

    /** 显式写入普通主键并记录新增接口返回。 */
    public function testExplicitPrimaryKey()
    {
        $result = $this->verifyModeWrittenRows($this->table, function () {
            return $this->modeCall('explicit_pk_insert_get_id', function () {
                return $this->modeTable($this->table)->insertGetId(array('id' => 123, 'name' => 'explicit-key'));
            });
        }, array(1, 2, 3, 123), array(123 => array('name' => 'explicit-key')));
        $this->assertSame(1, $result, '显式写入主键时应返回影响行数 1，而不是主键字符串。');
    }

    /** Identity首列自动编号及新增接口返回。 */
    public function testIdentityReturn()
    {
        $table = $this->identityTable();
        $result = $this->verifyModeWrittenRows($table, function () use ($table) {
            return $this->modeCall('identity_insert_get_id', function () use ($table) {
                return $this->modeTable($table)->insertGetId(array('name' => 'generated'));
            });
        }, array(1), array(1 => array('name' => 'generated')));
        $this->assertSame('1', $result, '沿原PDO_SQLSRV默认接口返回编号字符串；不在测试中查询替代编号。');
    }

    protected function verifyModeWrittenRows($table, callable $write, array $expectedIds,
        array $expectedColumnsById, array $integerColumns = array())
    {
        return $this->verifyWrittenRows($write, function () use ($table) {
            return $this->modeStored($table);
        }, $expectedIds, $expectedColumnsById, $integerColumns);
    }

    /** 整数列原子增加。 */
    public function testIncrement()
    {
        $self=$this; $result=$this->modeCall('increment',function() use($self) { return $self->modeTable($self->table)->where('id',1)->inc('age',3)->update(); });
        $rows=$this->modeStored($this->table); $this->assertSame('24',$rows[0]['age']); $this->assertSame(1,$result);
    }

    /** 整数列原子减少。 */
    public function testDecrement()
    {
        $self=$this; $result=$this->modeCall('decrement',function() use($self) { return $self->modeTable($self->table)->where('id',3)->dec('age',5)->update(); });
        $rows=$this->modeStored($this->table); $this->assertSame('35',$rows[2]['age']); $this->assertSame(1,$result);
    }

    /** 重复主键写入必须报告失败。 */
    public function testDuplicateFailure()
    {
        $self=$this;
        $this->expectFailure('duplicate_pk',function() use($self) { return $self->modeTable($self->table)->insert(array('id'=>1,'name'=>'duplicate')); });
        $rows=$this->modeStored($this->table); $this->assertSame(array(1,2,3),$this->ids($rows)); $this->assertSame('alice',$rows[0]['name']);
    }

    /** 事务提交后独立连接可见新增记录。 */
    public function testCommit()
    {
        $self=$this; $sql='INSERT INTO '.$this->qt($this->table)." ([id],[name]) VALUES (4,N'committed')";
        $this->modeCall('begin',function() use($self) { return $self->context()->begin(); });
        try {
            $this->modeCall('transaction_insert',function() use($self,$sql) { return $self->context()->execute($sql); });
            $this->modeCall('commit',function() use($self) { return $self->context()->commit(); });
        } catch(\Exception $error) { $this->context()->rollback(); throw $error; }
        $this->modeVerifyFinalRows($this->table, function ($rows) {
            $this->assertSame(array(1,2,3,4), $this->ids($rows));
            $this->assertSame('committed', $rows[3]['name']);
        });
    }

    /** 事务回滚撤销新增记录。 */
    public function testRollback()
    {
        $self=$this; $sql='INSERT INTO '.$this->qt($this->table)." ([id],[name]) VALUES (4,N'rolled-back')";
        $this->modeCall('begin',function() use($self) { return $self->context()->begin(); });
        try { $this->modeCall('transaction_insert',function() use($self,$sql) { return $self->context()->execute($sql); }); }
        finally { $this->modeCall('rollback',function() use($self) { return $self->context()->rollback(); }); }
        $this->modeVerifyFinalRows($this->table, function ($rows) {
            $this->assertSame(array(1,2,3), $this->ids($rows));
        });
    }

    /** 事务内写入失败后回滚全部未提交写入。 */
    public function testFailedWriteRollback()
    {
        $self=$this; $sql='INSERT INTO '.$this->qt($this->table)." ([id],[name]) VALUES (4,N'pending')";
        $bad='INSERT INTO '.$this->qt($this->table)." ([id],[name]) VALUES (1,N'duplicate')";
        $this->modeCall('begin',function() use($self) { return $self->context()->begin(); });
        try {
            $this->modeCall('transaction_insert',function() use($self,$sql) { return $self->context()->execute($sql); });
            $this->expectFailure('transaction_duplicate',function() use($self,$bad) { return $self->context()->execute($bad); });
        } finally { $this->modeCall('rollback',function() use($self) { return $self->context()->rollback(); }); }
        $this->assertSame(array(1,2,3),$this->ids($this->modeStored($this->table)));
    }

    /** 失败回滚后同一连接仍可正常写入。 */
    public function testRecoveryAfterRollback()
    {
        $self=$this; $pending='INSERT INTO '.$this->qt($this->table)." ([id],[name]) VALUES (4,N'pending')";
        $bad='INSERT INTO '.$this->qt($this->table)." ([id],[name]) VALUES (1,N'duplicate')";
        $good='INSERT INTO '.$this->qt($this->table)." ([id],[name]) VALUES (4,N'recovered')";
        $this->modeCall('begin',function() use($self) { return $self->context()->begin(); });
        try {
            $this->modeCall('pending_insert',function() use($self,$pending) { return $self->context()->execute($pending); });
            $this->expectFailure('transaction_duplicate',function() use($self,$bad) { return $self->context()->execute($bad); });
        } finally { $this->modeCall('rollback',function() use($self) { return $self->context()->rollback(); }); }
        // 先独立确认未提交的记录已撤销，再复用同一连接写入相同主键。
        $this->assertSame(array(1,2,3), $this->ids($this->modeStored($this->table)));
        $result=$this->modeCall('recovered_insert',function() use($self,$good) { return $self->context()->execute($good); });
        $this->modeVerifyFinalRows($this->table, function ($rows) use ($result) {
            $this->assertSame(array(1,2,3,4), $this->ids($rows));
            $this->assertSame('recovered', $rows[3]['name']);
            $this->assertSame(1, $result);
        });
    }

    /** 模型接收数组并新增记录。 */
    public function testModelCreate()
    {
        $self=$this; $model=$this->modeModel($this->table);
        $result=$this->modeCall('model_save_new',function() use($model) { return $model->save(array('id'=>4,'name'=>'model-new','age'=>25)); });
        $rows=$this->modeStored($this->table); $this->assertSame(array(1,2,3,4),$this->ids($rows)); $this->assertSame('model-new',$rows[3]['name']); $this->assertSame('25',$rows[3]['age']); $this->assertTrue($result!==false);
    }

    /** 模型按条件更新字段。 */
    public function testModelUpdate()
    {
        $self=$this; $prototype=$this->modeModel($this->table);
        $model=$this->modeCall('model_find',function() use($prototype) { return $prototype->where('id',2)->find(); });
        $result=$this->modeCall('model_save_update',function() use($model) { return $model->save(array('name'=>'model-updated')); });
        $rows=$this->modeStored($this->table); $this->assertSame('model-updated',$rows[1]['name']); $this->assertSame('alice',$rows[0]['name']); $this->assertTrue($result!==false);
    }

    /** 模型删除已读取记录。 */
    public function testModelDelete()
    {
        $prototype=$this->modeModel($this->table);
        $model=$this->modeCall('model_find',function() use($prototype) { return $prototype->where('id',2)->find(); });
        $result=$this->modeCall('model_delete',function() use($model) { return $model->delete(); });
        $this->assertSame(array(1,3),$this->ids($this->modeStored($this->table))); $this->assertTrue($result!==false);
    }

    /** 修改模型已加载数据后保存。 */
    public function testModelDataObject()
    {
        $prototype=$this->modeModel($this->table); $model=$this->modeCall('model_find',function() use($prototype) { return $prototype->where('id',1)->find(); });
        $this->assertSame('alice',$model->name); $model->name='data-object-updated';
        $result=$this->modeCall('model_data_save',function() use($model) { return $model->save(); });
        $rows=$this->modeStored($this->table); $this->assertSame('data-object-updated',$rows[0]['name']); $this->assertSame('bob',$rows[1]['name']); $this->assertTrue($result!==false);
    }

    /** 模型字段白名单排除输入中的age。 */
    public function testModelFieldAllowList()
    {
        $t=$this->modeCreateTable('allow_fields',$this->modeQ('id').' INT PRIMARY KEY,'.$this->modeQ('name').' NVARCHAR(100) NOT NULL,'.$this->modeQ('age').' INT DEFAULT 7');
        $model=$this->modeModel($t);
        $this->modeCall('model_allowed_save',function() use($model) { return $model->allowField(array('id','name'))->save(array('id'=>4,'name'=>'allowed','age'=>99)); });
        $rows=$this->modeStored($t); $this->assertCount(1,$rows); $this->assertSame('allowed',$rows[0]['name']); $this->assertSame('7',$rows[0]['age']);
    }

    /** 模型新增前后事件及事件内字段修改。 */
    public function testModelInsertEvents()
    {
        EventModel::$caseOptions=$this->modeModelOptions($this->table); EventModel::$events=array(); $model=new EventModel();
        $result=$this->modeCall('model_event_insert',function() use($model) { return $model->save(array('id'=>4,'name'=>'event-new')); });
        $this->modeRecord('events',EventModel::$events); $rows=$this->modeStored($this->table);
        $this->assertSame('before_event-new',$rows[3]['name']); $this->assertSame(array('before_insert','after_insert'),EventModel::$events); $this->assertTrue($result!==false);
    }

    /** 模型更新前后事件及事件内字段修改。 */
    public function testModelUpdateEvents()
    {
        EventModel::$caseOptions=$this->modeModelOptions($this->table); EventModel::$events=array(); $prototype=new EventModel();
        $model=$this->modeCall('model_event_find',function() use($prototype) { return $prototype->where('id',1)->find(); });
        $result=$this->modeCall('model_event_update',function() use($model) { return $model->save(array('name'=>'event-change')); });
        $this->modeRecord('events',EventModel::$events); $rows=$this->modeStored($this->table);
        $this->assertSame('before_event-change',$rows[0]['name']); $this->assertSame(array('before_update','after_update'),EventModel::$events); $this->assertTrue($result!==false);
    }

    /** 模型一对一关联读取。 */
    public function testModelRelation()
    {
        $child=$this->modeCreateTable('profile',$this->modeQ('id').' INT PRIMARY KEY,'.$this->modeQ('group_id').' INT,'.$this->modeQ('name').' NVARCHAR(100)');
        $this->modeSeed($child,array(array('id'=>10,'group_id'=>1,'name'=>'profile-a')));
        RelationModel::$caseOptions=$this->modeModelOptions($this->table); ProfileModel::$caseOptions=$this->modeModelOptions($child);
        $prototype=new RelationModel();
        $model=$this->modeCall('model_relation_find',function() use($prototype) { return $prototype->where('id',1)->find(); });
        $profile=$this->modeCall('model_relation_profile',function() use($model) { return $model->profile; });
        $this->assertSame('alice',$model->name); $this->assertSame(10,(int)$profile->id); $this->assertSame('profile-a',$profile->name);
    }
}

