<?php
namespace KingbaseTestSuite\Support;

/** MySQL / Oracle：限定名和会话搜索路径下的同名表字段及主键合同。 */
trait PrimaryKeySchemaContract
{
    abstract protected function readDeliverySchemaFields($table);

    protected function verifyQualifiedPrimaryKeySchema()
    {
        list(, $expected) = $this->preparePrimaryKeySchemaFixture();
        foreach ($expected as $qualified => $shape) {
            $this->assertSame($shape, $this->readPrimaryMetadataShape($qualified),
                '限定 Schema 时只读取目标表的字段和主键');
        }
    }

    protected function verifyDefaultPrimaryKeySchema()
    {
        list($table, $expected) = $this->preparePrimaryKeySchemaFixture();
        [$baseTable, $otherTable] = array_keys($expected);
        [$baseSchema] = explode('.', $baseTable, 2);
        [$otherSchema] = explode('.', $otherTable, 2);

        $this->assertUnqualifiedPrimaryKeyMetadata($table, $expected[$baseTable], 11);

        $context = $this->context();
        $emptySchema = strtolower($context->uniqueName('empty_schema'));
        $this->createPrimaryKeyMetadataSchema($emptySchema);
        $pdo = $context->rawPDO();
        $previousPath = $this->readMetadataSearchPath($pdo);
        try {
            $this->setMetadataSearchPath($pdo, array($emptySchema, $otherSchema, $baseSchema));
            $this->assertSame(strtolower($emptySchema), strtolower($this->readCurrentMetadataSchema()));
            $this->assertUnqualifiedPrimaryKeyMetadata($table, $expected[$otherTable], 12);
        } finally {
            $this->setMetadataSearchPath($pdo, $previousPath);
        }
    }

    private function assertUnqualifiedPrimaryKeyMetadata($table, array $shape, $expectedId)
    {
        $context = $this->context();
        $rows = $this->queryUnqualifiedMetadataFixture('SELECT * FROM ' . $context->quoteIdentifier($table));
        $this->assertCount(1, $rows);
        $row = array_change_key_case($rows[0], CASE_LOWER);
        $this->assertSame($expectedId, (int) $row['id'], '查询应命中搜索路径上的首张可见同名表');
        $names = array_keys($row);
        sort($names);
        $this->assertSame(array_keys($shape), $names);
        $this->assertSame($shape, $this->readPrimaryMetadataShape($table),
            '不限定表名时，字段和主键应属于实际查询的同一张表');
        $this->verifyResolvedMetadataCache($table, $shape);
    }

    private function preparePrimaryKeySchemaFixture()
    {
        if ($this->backend() !== 'kingbase' || !in_array($this->mode(), array('mysql', 'oracle'), true)) {
            $this->notApplicable('只验证 KingbaseES MySQL 和 Oracle 模式的元数据隔离');
        }

        $context = $this->context();
        $base = $this->readCurrentMetadataSchema();
        $this->assertTrue(is_string($base) && $base !== '', '测试连接必须能确定当前 Schema');
        $other = strtolower($context->uniqueName('alt_schema'));
        $table = $context->uniqueName('same_table');
        $this->assertTrue(strtolower($base) !== strtolower($other));
        $this->createPrimaryKeyMetadataSchema($other);

        // 交换两列的主键职责，并各设一个专属字段，避免只凭表名判断隔离。
        $currentTable = $base . '.' . $table;
        $otherTable = $other . '.' . $table;
        $fixtures = array(
            $currentTable => ' (id INTEGER PRIMARY KEY, ref_id INTEGER NOT NULL, local_only INTEGER)',
            $otherTable => ' (id INTEGER NOT NULL, ref_id INTEGER PRIMARY KEY, other_only INTEGER)',
        );
        $tables = array();
        $id = 11;
        foreach ($fixtures as $qualified => $columns) {
            $quoted = $context->quoteIdentifier($qualified);
            $tables[$qualified] = array(
                'ddl' => 'CREATE TABLE ' . $quoted . $columns,
                'seed' => 'INSERT INTO ' . $quoted . ' (id,ref_id) VALUES (' . $id . ',101)',
            );
            ++$id;
        }
        $this->installSameNameMetadataTables($tables);

        $this->verifySameNameCatalogVisibility(
            array($base, $other),
            'SELECT table_schema FROM information_schema.tables WHERE lower(table_name) = lower(:requested_table)',
            array('requested_table' => $table),
            '独立连接应能同时看到两张同名测试表',
            true
        );

        return array($table, $this->sameNameTablePrimaryFlags($currentTable, $otherTable));
    }

    private function createPrimaryKeyMetadataSchema($schema)
    {
        $context = $this->context();
        try {
            $context->executeTrackedDdl('SCHEMA', $schema, 'CREATE SCHEMA ' . $context->quoteIdentifier($schema));
        } catch (\PDOException $exception) {
            $state = isset($exception->errorInfo[0]) ? $exception->errorInfo[0] : $exception->getCode();
            if ($state === '42501') {
                throw new EnvironmentException('同名表用例需要 CREATE SCHEMA 权限', 0, $exception);
            }
            throw $exception;
        }
    }

    private function readPrimaryMetadataShape($table)
    {
        $context = $this->context();
        try {
            $fields = $this->readDeliverySchemaFields($table);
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
