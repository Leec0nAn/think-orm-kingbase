<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\SqlServer;
require_once dirname(dirname(__DIR__)) . '/support/thinkorm4/sqlserver/Models.php';

/** SQL Server 字段元数据；保留原生路线的约定，另核对金仓适配结果。 */
class SqlServerColumnMetadataAdapterTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    use \KingbaseTestSuite\Support\thinkorm4\fixtures\SqlServerCoreFixture;
    const TEST_MODE='sqlserver';

    /** 字段结构包含全部标准列。 */
    public function testGetFields()
    {
        $self=$this; $info=$this->fields($this->modeCall('get_fields',function() use($self) { return $self->context()->getFields($self->table); }));
        foreach(array('id','name','age','score','status','group_id','payload','created_at') as $name) {
            $this->assertTrue(isset($info[$name]));
            foreach(array('name','type','notnull','default','primary','autoinc') as $key) $this->assertTrue(array_key_exists($key,$info[$name]));
        }
    }

    /** 字段默认值及非空标记。 */
    public function testDefaultMetadata()
    {
        $self=$this; $t=$this->modeCreateTable('defaults',$this->modeQ('id').' INT PRIMARY KEY,'
            .$this->modeQ('age').' INT NOT NULL DEFAULT 0,'.$this->modeQ('payload').' NVARCHAR(100) NULL');
        $info=$this->fields($this->modeCall('default_fields',function() use($self,$t) { return $self->context()->getFields($t); }));
        $this->assertTrue(isset($info['age'])); $this->assertTrue($info['age']['default']!==null);
        $this->assertSame(null,$info['payload']['default']);
        if ('kingbase' === $this->backend()) {
            $this->assertSame(true, $info['age']['notnull']);
            $this->assertSame(false, $info['payload']['notnull']);
        }
    }

    /**
     * Issue #7：[测试方案评审] ThinkPHP测试方案v0.3_new 适配修改点覆盖盲点与断言口径确认
     * 验证模型识别真实主键，并通过非 id 主键查询正确的记录。
     */
    public function testPrimaryMetadata()
    {
        $self=$this; $info=$this->fields($this->modeCall('primary_fields',function() use($self) { return $self->context()->getFields($self->table); }));
        $this->assertTrue(isset($info['id'])); $this->assertSame(true,(bool)$info['id']['primary']);

        if ('kingbase' !== $this->backend()) {
            return;
        }

        $foreignKey = 'FOREIGN KEY (' . $this->modeQ('parent_id') . ') REFERENCES '
            . $this->qt($this->table) . ' (' . $this->modeQ('id') . ')';
        $composite = $this->modeCreateTable('composite_key', $this->modeQ('id') . ' INT NOT NULL, '
            . $this->modeQ('line_number') . ' INT NOT NULL, ' . $this->modeQ('code') . ' INT NOT NULL UNIQUE, '
            . $this->modeQ('parent_id') . ' INT NULL, ' . $foreignKey . ', PRIMARY KEY ('
            . $this->modeQ('id') . ', ' . $this->modeQ('line_number') . ')');
        $fields = $this->fields($this->modeCall('composite_primary_fields', function () use ($composite) {
            return $this->context()->getFields($composite);
        }));
        $this->assertSame(array('id' => true, 'line_number' => true, 'code' => false, 'parent_id' => false),
            array_column($fields, 'primary', 'name'));

        $noPrimary = $this->modeCreateTable('without_primary', '[id] INT NOT NULL UNIQUE, '
            . '[parent_id] INT NULL, [order_no] INT NOT NULL, [name] NVARCHAR(100) NOT NULL, ' . $foreignKey);
        $fields = $this->fields($this->modeCall('no_primary_fields', function () use ($noPrimary) {
            return $this->context()->getFields($noPrimary);
        }));
        $this->assertSame(
            array('id' => false, 'parent_id' => false, 'order_no' => false, 'name' => false),
            array_column($fields, 'primary', 'name')
        );

        $this->context()->execute('ALTER TABLE ' . $this->qt($noPrimary) . ' ADD PRIMARY KEY ([order_no])');
        $this->modeSeed($noPrimary, array(
            array('id' => 7, 'order_no' => 123, 'name' => 'target-order'),
            array('id' => 123, 'order_no' => 456, 'name' => 'other-order'),
        ));
        $model = $this->modeModel($noPrimary);
        $this->assertSame('order_no', $model->getPk());
        $row = $this->modeCall('model_find_by_detected_pk', function () use ($model) {
            return $model->find(123);
        });
        $this->assertTrue($row instanceof \think\Model, '按识别出的主键应找到模型记录');
        $this->assertSame(7, (int) $row->id);
        $this->assertSame('target-order', $row->name);
    }

    /** 金仓适配识别 Identity，原生 Sqlsrv 路线保留原标记。 */
    public function testIdentityMetadata()
    {
        $self=$this; $t=$this->identityTable();
        $info=$this->fields($this->modeCall('identity_fields',function() use($self,$t) { return $self->context()->getFields($t); }));
        $this->assertTrue(isset($info['id']));
        $this->assertSame('kingbase' === $this->backend(), $info['id']['autoinc']);
        if ('kingbase' === $this->backend()) {
            $this->assertSame('id', $this->context()->connection()->getTableInfo($t, 'autoinc'));
        }
    }
}
