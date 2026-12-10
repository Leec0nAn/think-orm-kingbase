<?php
namespace KingbaseTestSuite\ThinkORM4\CoreModes\SqlServer;
require_once dirname(dirname(__DIR__)) . '/support/thinkorm4/sqlserver/Models.php';

/** SQL Server语法的共有功能迁移。三条来源路线使用完全相同的输入和断言。 */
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

    /** 默认值及可空字段元数据原始返回。 */
    public function testDefaultMetadata()
    {
        $self=$this; $t=$this->modeCreateTable('defaults',$this->modeQ('id').' INT PRIMARY KEY,'
            .$this->modeQ('age').' INT NOT NULL DEFAULT 0,'.$this->modeQ('payload').' NVARCHAR(100) NULL');
        $info=$this->fields($this->modeCall('default_fields',function() use($self,$t) { return $self->context()->getFields($t); }));
        $this->assertTrue(isset($info['age'])); $this->assertTrue($info['age']['default']!==null);
        $this->assertSame(null,$info['payload']['default']);
        // 不把原Sqlsrv的非空标记计算改写成MySQL元数据规则；原值由日志用于三路线对照。
    }

    /** 主键标记按各自原Sqlsrv接口返回。 */
    public function testPrimaryMetadata()
    {
        $self=$this; $info=$this->fields($this->modeCall('primary_fields',function() use($self) { return $self->context()->getFields($self->table); }));
        $this->assertTrue(isset($info['id'])); $this->assertSame(true,(bool)$info['id']['primary']);
    }

    /** Identity列元数据保持原连接器规则。 */
    public function testIdentityMetadata()
    {
        $self=$this; $t=$this->identityTable();
        $info=$this->fields($this->modeCall('identity_fields',function() use($self,$t) { return $self->context()->getFields($t); }));
        $this->assertTrue(isset($info['id'])); $this->assertSame(false,(bool)$info['id']['autoinc']);
        // 原Sqlsrv不公开识别Identity为autoinc，记录该原始约定，不增加补查或补偿。
    }
}
