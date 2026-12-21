<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\SqlServer;
require_once dirname(dirname(dirname(__DIR__))) . '/support/thinkorm4/sqlserver/Models.php';

/**
 * think-orm-kingbase Issue #1：SQL Server 模式下 getFields() 存在 notnull/autoinc 恒为 false、
 * 主键未过滤 PRIMARY KEY 且仅取首行。
 * 验证金仓列的非空约束、主键标记及 Identity 自增标记。
 */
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

    /** 主键标记按各自原Sqlsrv接口返回。 */
    public function testPrimaryMetadata()
    {
        $self=$this; $info=$this->fields($this->modeCall('primary_fields',function() use($self) { return $self->context()->getFields($self->table); }));
        $this->assertTrue(isset($info['id'])); $this->assertSame(true,(bool)$info['id']['primary']);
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
