<?php
namespace KingbaseTestSuite\Support;

/** 数据类型测试的公共步骤；读写路径、字段类型和预期值由各模式指定。 */
abstract class TypeRoundTripTestCase extends ThinkORM4TestCase
{
    final protected function createTypeRoundTripTable($prefix, $columns)
    {
        $context = $this->context();
        $table = $context->uniqueName($prefix);
        $quoted = $context->quoteIdentifier($table);
        $ddl = 'CREATE TABLE ' . $quoted . ' (' . $columns . ')';
        $this->log('FIXTURE_SQL', $ddl);
        $context->execTrackedDdlOnObserver('TABLE', $table, $ddl);
        return array($table, $quoted);
    }

    /** $readBack 依次返回框架回读和独立连接存值；保留原始字符及类型。 */
    final protected function assertCharRoundTrip($input, $expected, callable $readBack, $frameworkMessage, $storageMessage)
    {
        list($frameworkValue, $storedValue) = $readBack($input);
        $this->assertSame($expected, $storedValue, $storageMessage);
        $this->assertSame($expected, $frameworkValue, $frameworkMessage);
    }
}
