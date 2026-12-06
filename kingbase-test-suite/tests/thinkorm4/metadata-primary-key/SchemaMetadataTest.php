<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\EnvironmentException;

/** 验证 MySQL 和 Oracle 模式的字段及主键元数据按目标 Schema 隔离。 */
class SchemaMetadataTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    public function testQualifiedSchemaSameNameTables()
    {
        list(, $expected) = $this->createSameNameTables();
        foreach ($expected as $qualified => $shape) {
            $this->assertSame($shape, $this->metadataShape($qualified),
                '限定 Schema 时只读取目标表的字段和主键');
        }
    }

    public function testDefaultSchemaSameNameTable()
    {
        list($table, $expected) = $this->createSameNameTables();
        $context = $this->context();
        $statement = $context->rawPDO()->query('SELECT * FROM ' . $context->quoteIdentifier($table));
        try {
            $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        } finally {
            $statement->closeCursor();
        }
        $this->assertCount(1, $rows);
        $row = array_change_key_case($rows[0], CASE_LOWER);
        $this->assertSame(11, (int) $row['id'], '不限定表名的查询应命中当前 Schema 的记录');
        $names = array_keys($row);
        sort($names);
        $shape = reset($expected);
        $this->assertSame(array_keys($shape), $names);
        $this->assertSame($shape, $this->metadataShape($table),
            '不限定表名时，字段和主键应属于实际查询的同一张表');
    }

    private function createSameNameTables()
    {
        if ($this->backend() !== 'kingbase' || !in_array($this->mode(), array('mysql', 'oracle'), true)) {
            $this->notApplicable('只验证 KingbaseES MySQL 和 Oracle 模式的元数据隔离');
        }

        $context = $this->context();
        $statement = $context->rawPDO()->query('SELECT current_schema()');
        try {
            $base = $statement->fetchColumn();
        } finally {
            $statement->closeCursor();
        }
        $this->assertTrue(is_string($base) && $base !== '', '测试连接必须能确定当前 Schema');
        $other = $context->uniqueName('alt_schema');
        $table = $context->uniqueName('same_table');
        $this->assertTrue(strtolower($base) !== strtolower($other));
        try {
            $context->execute('CREATE SCHEMA ' . $context->quoteIdentifier($other));
        } catch (\PDOException $exception) {
            if (($exception->errorInfo[0] ?? $exception->getCode()) === '42501') {
                throw new EnvironmentException('同名表用例需要 CREATE SCHEMA 权限', 0, $exception);
            }
            throw $exception;
        }
        $context->trackObject('SCHEMA', $other);

        $currentTable = $base . '.' . $table;
        $otherTable = $other . '.' . $table;
        $fixtures = array(
            $currentTable => ' (id INTEGER PRIMARY KEY, ref_id INTEGER NOT NULL, local_only INTEGER)',
            $otherTable => ' (id INTEGER NOT NULL, ref_id INTEGER PRIMARY KEY, other_only INTEGER)',
        );
        $id = 11;
        foreach ($fixtures as $qualified => $columns) {
            $quoted = $context->quoteIdentifier($qualified);
            $context->execute('CREATE TABLE ' . $quoted . $columns);
            $context->trackObject('TABLE', $qualified);
            $context->execute('INSERT INTO ' . $quoted . ' (id,ref_id) VALUES (' . $id . ',101)');
            ++$id;
        }

        $rows = $context->observe(
            'SELECT table_schema FROM information_schema.tables WHERE lower(table_name) = lower(:requested_table)',
            array('requested_table' => $table)
        );
        $visible = array_map(static function ($row) {
            $row = array_change_key_case($row, CASE_LOWER);
            return strtolower($row['table_schema']);
        }, $rows);
        sort($visible);
        $required = array(strtolower($base), strtolower($other));
        sort($required);
        $this->assertSame($required, $visible, '独立连接应能同时看到两张同名测试表');

        return array($table, array(
            $currentTable => array('id' => true, 'local_only' => false, 'ref_id' => false),
            $otherTable => array('id' => false, 'other_only' => false, 'ref_id' => true),
        ));
    }

    private function metadataShape($table)
    {
        $context = $this->context();
        try {
            $fields = $context->connection()->getFields($table);
        } finally {
            $context->releaseStatement();
        }
        $this->assertTrue(is_array($fields));
        $shape = array();
        foreach ($fields as $name => $info) {
            $this->assertTrue(is_array($info) && array_key_exists('primary', $info));
            $shape[strtolower($name)] = $info['primary'];
        }
        ksort($shape);
        $this->log('schema_metadata', array('table' => $table, 'primary_by_field' => $shape));
        return $shape;
    }
}
