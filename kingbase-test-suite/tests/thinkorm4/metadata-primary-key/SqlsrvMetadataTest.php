<?php
namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

/**
 * ThinkORM 4独立适配点测试：本类固定框架，模式与数据库目标由运行参数指定。
 */
class SqlsrvMetadataTest extends \KingbaseTestSuite\Support\ThinkORM4TestCase
{
    public function testOriginalFieldStructure()
    {
        $context = $this->context();
        $table = $context->uniqueName('metadata');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' ([id] INT PRIMARY KEY, [name] VARCHAR(30) NULL, [score] INT DEFAULT 7)');
        $context->trackObject('TABLE', $table);
        $fields = $context->connection()->getFields($table);
        $this->log('field_metadata', $fields);
        $this->assertSame(array('id','name','score'), array_keys($fields));
        $rows = $context->observe("SELECT column_name, data_type, column_default, is_nullable FROM information_schema.columns WHERE table_name='" . $table . "'");
        $catalog = array();
        foreach ($rows as $row) {
            $row = array_change_key_case($row);
            $catalog[$row['column_name']] = $row;
        }
        $this->log('inherited_sqlserver_metadata', array('fields' => $fields, 'catalog' => $catalog));
        foreach ($fields as $name => $field) {
            $this->assertSame($name, $field['name']);
            $this->assertSame(strtolower((string) $catalog[$name]['data_type']), strtolower((string) $field['type']));
            $this->assertSame($catalog[$name]['column_default'], $field['default']);
            // 核对原框架公开标记规则，不额外创造Identity或非空识别能力。
            $this->assertSame('' === (string) $catalog[$name]['is_nullable'], $field['notnull']);
            $this->assertSame(false, $field['autoinc']);
        }
        $this->assertSame(true, $fields['id']['primary']);
        $this->assertSame(false, $fields['name']['primary']);
    }

    public function testQualifiedSchemaSameNameTables()
    {
        list(, $expected) = $this->createSameNameTables();
        $actual = array();
        foreach (array_keys($expected) as $qualified) {
            $actual[$qualified] = $this->readMetadataShape($qualified);
        }
        $this->assertSame($expected, $actual, 'Explicit Schema must scope both field metadata and key-column flags');
    }

    public function testQualifiedSchemaTableNameVariants(): void
    {
        list(, $expected) = $this->createSameNameTables();
        $context = $this->context();
        $connection = $context->connection();

        foreach ($expected as $qualified => $expectedPrimaryFlags) {
            $brackets = $context->quoteIdentifier($qualified);
            $doubleQuotes = implode('.', array_map(static function ($identifier) {
                return '"' . str_replace('"', '""', $identifier) . '"';
            }, explode('.', $qualified, 2)));
            $expectedPk = array_search(true, $expectedPrimaryFlags, true);

            try {
                // 先用普通限定名校验已知字段和主键，再逐一对照各写法返回的完整字段信息。
                $baseline = $connection->getFields($qualified);
                $primaryFlags = array_column($baseline, 'primary', 'name');
                ksort($primaryFlags);
                $this->assertSame($expectedPrimaryFlags, $primaryFlags);

                foreach (array($brackets, $doubleQuotes, $qualified . ' src_alias',
                    $qualified . ' AS src_alias', $brackets . ' AS [src_alias]') as $reference) {
                    $fields = $connection->getFields($reference);
                    $pk = $connection->getPk($reference);
                    $tableFields = $connection->getTableFields($reference);
                    $this->log('SQLSERVER_QUALIFIED_METADATA_VARIANT', array(
                        'reference' => $reference, 'fields' => $fields, 'primary_key' => $pk, 'field_names' => $tableFields,
                    ));
                    $this->assertSame($baseline, $fields, '字段信息必须与普通限定名一致：' . $reference);
                    $this->assertSame($expectedPk, $pk, '主键必须属于所指定的 Schema：' . $reference);
                    $this->assertSame(array_keys($baseline), $tableFields, '字段列表必须属于所指定的 Schema：' . $reference);
                }
            } finally {
                $context->releaseStatement();
            }
        }
    }

    public function testDefaultSchemaSameNameTable()
    {
        list($table, $expected) = $this->createSameNameTables();
        $this->assertUnqualifiedMetadataMatchesQuery($table, $expected);

        // 首个 Schema 里没有目标表；模拟连接在稍后的 Schema 中实际命中同名表。
        $context = $this->context();
        $emptySchema = $context->uniqueName('empty_schema');
        $this->createMetadataSchema($emptySchema);
        [$baseSchema] = explode('.', array_key_first($expected), 2);
        [$otherSchema] = explode('.', array_key_last($expected), 2);
        $pdo = $context->rawPDO();
        $query = $pdo->query("SELECT pg_catalog.current_setting('search_path')");
        try {
            $previousPath = $query->fetchColumn();
        } finally {
            $query->closeCursor();
        }
        $path = implode(', ', array_map(static function ($schema) {
            return '"' . str_replace('"', '""', $schema) . '"';
        }, [$emptySchema, $otherSchema, $baseSchema]));
        try {
            $this->setMetadataSearchPath($pdo, $path);
            $query = $pdo->query('SELECT current_schema()');
            try {
                $this->assertSame($emptySchema, $query->fetchColumn(), 'Fixture current_schema must not contain the table');
            } finally {
                $query->closeCursor();
            }
            $this->assertUnqualifiedMetadataMatchesQuery($table, $expected, $otherSchema . '.' . $table);
        } finally {
            $this->setMetadataSearchPath($pdo, $previousPath);
        }
    }

    public function testUnknownTableReturnsNoFields()
    {
        if ($this->mode() !== 'sqlserver' || $this->backend() !== 'kingbase') {
            $this->notApplicable('仅验证金仓 SQL Server 模式中未限定且不存在的表名');
        }
        $context = $this->context();
        $missing = $context->uniqueName('missing_fields');
        $existing = $context->uniqueName('known_fields');
        $ddl = 'CREATE TABLE ' . $context->quoteIdentifier($existing)
            . ' ([id] INT NOT NULL PRIMARY KEY, [existing_only] VARCHAR(20) NULL)';
        $context->execute($ddl);
        $context->trackObject('TABLE', $existing);
        try {
            $control = $context->connection()->getFields($existing);
            $this->log('KNOWN_TABLE_METADATA_CONTROL', array('table' => $existing, 'fields' => $control));
        } finally {
            $context->releaseStatement();
        }
        $this->assertSame(array('id', 'existing_only'), array_keys($control),
            '先确认同一连接可以读取实际存在的表结构');

        $catalog = $context->observe('SELECT table_schema, table_name FROM information_schema.tables '
            . 'WHERE table_name = :missing_table', array('missing_table' => $missing));
        $this->assertCount(0, $catalog, '未建表名在独立连接可见目录中应不存在');
        $resolved = $context->observe('SELECT pg_catalog.to_regclass(:missing_table) AS [resolved_table]',
            array('missing_table' => $missing));
        $this->assertCount(1, $resolved);
        $resolvedRow = array_change_key_case($resolved[0], CASE_LOWER);
        $this->assertTrue(array_key_exists('resolved_table', $resolvedRow));
        $this->assertSame(null, $resolvedRow['resolved_table'],
            '独立连接的可见搜索路径也不能解析出该未建表名');

        try {
            $fields = $context->connection()->getFields($missing);
            $this->log('UNKNOWN_TABLE_METADATA', array('requested_table' => $missing,
                'existing_control_table' => $existing, 'independent_catalog' => $catalog,
                'independent_resolution' => $resolved, 'returned_fields' => $fields));
        } finally {
            $context->releaseStatement();
        }
        $this->assertSame(array(), $fields, '不存在的未限定表名必须返回空字段列表，不能复用上一张表的字段');
    }

    private function assertUnqualifiedMetadataMatchesQuery($table, array $expected, $expectedTable = null)
    {
        $context = $this->context();
        // 用同一个框架 PDO 会话执行不限定查询；不把某个固定 Schema 当作解析结果。
        $sql = 'SELECT * FROM ' . $context->quoteIdentifier($table);
        $statement = $context->rawPDO()->query($sql);
        try {
            $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
        } finally {
            $statement->closeCursor();
        }
        $this->assertCount(1, $rows, 'The unqualified query must select one fixture row');
        $row = array_change_key_case($rows[0], CASE_LOWER);
        $fields = array_keys($row);
        sort($fields);
        $matches = array_filter($expected, function ($shape) use ($fields) {
            return array_keys($shape) === $fields;
        });
        $this->log('sqlserver_unqualified_resolution', array('sql' => $sql, 'rows' => $rows,
            'resolved_table' => key($matches)));
        $this->assertCount(1, $matches, 'The fixture-only fields must identify the actually selected table');
        if (null !== $expectedTable) {
            $this->assertSame($expectedTable, key($matches), 'Unqualified SELECT must resolve the table in the later search_path Schema');
        }
        $this->assertSame(current($matches), $this->readMetadataShape($table),
            'Unqualified metadata and key-column flags must belong to the table resolved by this session');
    }

    private function setMetadataSearchPath(\PDO $pdo, $path)
    {
        $statement = $pdo->prepare("SELECT pg_catalog.set_config('search_path', :path, false)");
        try {
            $statement->execute(array('path' => $path));
        } finally {
            $statement->closeCursor();
        }
    }

    private function createSameNameTables()
    {
        if ($this->mode() !== 'sqlserver' || $this->backend() !== 'kingbase') {
            $this->notApplicable('Schema isolation is checked on Kingbase SQL Server mode; the original Sqlsrv connector is not changed');
        }

        $context = $this->context();
        $table = $context->uniqueName('same_table');
        $otherSchema = $context->uniqueName('alt_schema');
        $quotedTable = $context->quoteIdentifier($table);
        $context->execute('CREATE TABLE ' . $quotedTable
            . ' ([id] INT NOT NULL PRIMARY KEY, [ref_id] INT NOT NULL, [local_only] VARCHAR(30) NULL)');
        $context->trackObject('TABLE', $table);
        // 确认不限定建表实际落在哪个 Schema，不假定 dbo、public 或登录名。
        $catalog = $context->observe(
            'SELECT TABLE_SCHEMA FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = :fixture_table',
            array('fixture_table' => $table)
        );
        $this->assertCount(1, $catalog, 'The unique base fixture must be visible in the catalog before the second table exists');
        $baseSchema = array_change_key_case($catalog[0], CASE_LOWER)['table_schema'];
        $this->assertNotEmpty($baseSchema);
        $this->assertFalse($baseSchema === $otherSchema);

        $this->createMetadataSchema($otherSchema);
        $otherTable = $otherSchema . '.' . $table;
        $quotedOtherTable = $context->quoteIdentifier($otherTable);
        $context->execute('CREATE TABLE ' . $quotedOtherTable
            . ' ([id] INT NOT NULL, [ref_id] INT NOT NULL PRIMARY KEY, [other_only] INT NULL)');
        $context->trackObject('TABLE', $otherTable);
        $context->execute('INSERT INTO ' . $quotedTable . ' ([id], [ref_id]) VALUES (11, 101)');
        $context->execute('INSERT INTO ' . $quotedOtherTable . ' ([id], [ref_id]) VALUES (22, 202)');
        $catalog = $context->observe(
            'SELECT TABLE_SCHEMA FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_NAME = :fixture_table',
            array('fixture_table' => $table)
        );
        $visibleSchemas = array_map(static function ($entry) {
            return array_change_key_case($entry, CASE_LOWER)['table_schema'];
        }, $catalog);
        $expectedSchemas = array($baseSchema, $otherSchema);
        sort($visibleSchemas);
        sort($expectedSchemas);
        $this->assertSame($expectedSchemas, $visibleSchemas, 'The same account must see both fixture tables');

        // 共享列交换主键角色；各自另有独有列，既能检测键列串表，又能辨认实际目标。
        return array($table, array(
            $baseSchema . '.' . $table => array('id' => true, 'local_only' => false, 'ref_id' => false),
            $otherTable => array('id' => false, 'other_only' => false, 'ref_id' => true),
        ));
    }

    private function createMetadataSchema($schema)
    {
        $context = $this->context();
        $sql = 'CREATE SCHEMA ' . $context->quoteIdentifier($schema);
        $this->log('FIXTURE_SQL', $sql);
        try {
            // SQL Server 要求 CREATE SCHEMA 独立批次；同一账号、同一会话执行。
            $context->rawPDO()->exec($sql);
        } catch (\PDOException $error) {
            if (($error->errorInfo[0] ?? '') === '42501' || (int) ($error->errorInfo[1] ?? 0) === 262) {
                throw new \KingbaseTestSuite\Support\EnvironmentException(
                    'SQL Server Schema isolation requires CREATE SCHEMA permission: ' . $error->getMessage());
            }
            throw $error;
        }
        $context->trackObject('SCHEMA', $schema);
    }

    private function readMetadataShape($table)
    {
        $context = $this->context();
        try {
            $fields = $context->connection()->getFields($table);
            $this->log('sqlserver_scoped_metadata', array('table' => $table, 'fields' => $fields));
        } finally {
            $context->releaseStatement();
        }
        $shape = array_map(function ($field) { return $field['primary']; }, $fields);
        ksort($shape);
        return $shape;
    }
}
