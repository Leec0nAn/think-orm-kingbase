# ThinkORM 4 金仓测试用例索引

先按[测试工程说明](README.md)配置环境。按用例编号、模式或测试类定位用例，表中的文件路径相对于 `test/`。

## 用例分类

- 适配专项：五大功能模块中针对金仓适配点的验证。
- 原框架功能回归：直接复用仓库上游 MySQL 原样用例 `../tests/orm/`；其他金仓模式回归位于 `framework-regression/`。
- 非需求验证：`non-requirement/`，验证存储程序、结果集和兼容边界。

在 `sql-generation-execution/`、`metadata-primary-key/` 和本地原框架回归包中，单模式用例文件放在对应的 `mysql/`、`oracle/` 或 `sqlserver/` 目录，覆盖多个模式的文件放在 `shared/`。每条用例的适用范围见表中的「模式」。

## 运行范围

默认交付用例以[验收清单](tests/manifests/acceptance-scope.json)为准。运行指定用例时，使用测试工程说明中的命令，并替换模式和用例编号；运行清单外的单项验证时，省略 `--delivery`。

## 框架接入

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `framework-access/` | [KingbaseEntryOperationsTest.php](tests/thinkorm4/framework-access/KingbaseEntryOperationsTest.php) | `testCrudThroughUnifiedEntry()` | mysql、oracle、sqlserver | `adapter.entry.crud@thinkorm4` | 验收 |
| `framework-access/` | [KingbaseEntryOperationsTest.php](tests/thinkorm4/framework-access/KingbaseEntryOperationsTest.php) | `testValueOptionThroughUnifiedEntry()` | mysql、oracle、sqlserver | `adapter.entry.value-option@thinkorm4` | 验收（参数转发，不连接数据库） |
| `framework-access/` | [KingbaseEntrySelectionTest.php](tests/thinkorm4/framework-access/KingbaseEntrySelectionTest.php) | `testResolvesModeSpecificComponent()` | mysql、oracle、sqlserver | `adapter.entry.component-selection@thinkorm4` | 验收 |
| `framework-access/` | [KingbaseEntryOperationsTest.php](tests/thinkorm4/framework-access/KingbaseEntryOperationsTest.php) | `testTransactionAndReconnectThroughUnifiedEntry()` | mysql、oracle、sqlserver | `adapter.entry.transaction-reconnect@thinkorm4` | 验收 |
| `framework-access/` | [KingbaseEntryOperationsTest.php](tests/thinkorm4/framework-access/KingbaseEntryOperationsTest.php) | `testGeneratedIdThroughUnifiedEntry()` | mysql、oracle、sqlserver | `adapter.entry.generated-id@thinkorm4` | 验收 |

## 连接与会话

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testConnectDatabase()` | mysql、oracle、sqlserver | `2.2.1@thinkorm4` | 验收 |
| `connection-session/` | [DistributedModeValidationTest.php](tests/thinkorm4/connection-session/DistributedModeValidationTest.php) | `testEachRoutedEndpointValidatesServerMode()` | mysql、oracle、sqlserver | `adapter.connection.distributed-mode-validation@thinkorm4` | 验收 |
| `connection-session/` | [KingbaseDsnGenerationTest.php](tests/thinkorm4/connection-session/KingbaseDsnGenerationTest.php) | `testActualKdbDsnGeneration()` | mysql、oracle、sqlserver | `adapter.connection.dsn@thinkorm4` | 验收 |
| `connection-session/` | [KingbaseConnectionFailureTest.php](tests/thinkorm4/connection-session/KingbaseConnectionFailureTest.php) | `testConnectorReportsUnreachableEndpoint()` | mysql | `adapter.connection.unreachable@thinkorm4` | 验收 |
| `connection-session/` | [KingbaseConnectionFailureTest.php](tests/thinkorm4/connection-session/KingbaseConnectionFailureTest.php) | `testProbeReportsUnreachableEndpoint()` | mysql | `adapter.connection.probe-unreachable@thinkorm4` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testReconnectAfterClose()` | mysql、oracle、sqlserver | `2.2.3@thinkorm4` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkorm4/connection-session/ModeDetectionTest.php) | `testRejectInvalidMode()` | mysql | `2.2.6@thinkorm4` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkorm4/connection-session/ModeDetectionTest.php) | `testRejectMismatchedMode()` | mysql、oracle、sqlserver | `2.2.7@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testCanonicalModeOverridesAlias()` | mysql、oracle、sqlserver | `edge.mode.canonical@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testAliasOverridesGenericMode()` | mysql、oracle、sqlserver | `edge.mode.alias@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testGenericModeAppliesWhenHigherModesAreBlank()` | mysql、oracle、sqlserver | `edge.mode.fallback@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testAutoOverridesLowerExplicitMode()` | mysql、oracle、sqlserver | `edge.mode.auto@thinkorm4` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testReconnectRejectsMismatchedServerMode()` | mysql、oracle、sqlserver | `adapter.connection.reconnect-mode-mismatch@thinkorm4` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testInitializationFollowsPdoLifetime()` | mysql、oracle、sqlserver | `adapter.connection.initialization-lifetime@thinkorm4` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testSilentSessionQueryFailureAllowsRetry()` | mysql、oracle、sqlserver | `adapter.connection.silent-session-query-failure@thinkorm4` | 验收 |

## SQL生成与执行

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `sql-generation-execution/shared/` | [BusinessSafetyTest.php](tests/thinkorm4/sql-generation-execution/shared/BusinessSafetyTest.php) | `testEmptyWriteConditionsAreRejected()` | mysql、oracle、sqlserver | `adapter.sql.empty-write-conditions@thinkorm4` | 验收 |
| `sql-generation-execution/shared/` | [BusinessSafetyTest.php](tests/thinkorm4/sql-generation-execution/shared/BusinessSafetyTest.php) | `testNullBindingsPreserveSqlNull()` | mysql、oracle、sqlserver | `adapter.sql.null-bindings@thinkorm4` | 验收 |
| `sql-generation-execution/shared/` | [BusinessSafetyTest.php](tests/thinkorm4/sql-generation-execution/shared/BusinessSafetyTest.php) | `testSqlTemplateTokensRemainLiteral()` | mysql、oracle、sqlserver | `adapter.sql.template-literals@thinkorm4` | 验收 |
| `sql-generation-execution/shared/` | [BusinessSafetyTest.php](tests/thinkorm4/sql-generation-execution/shared/BusinessSafetyTest.php) | `testSingleRowReadsPreserveOffset()` | mysql、oracle、sqlserver | `adapter.sql.single-row-offset@thinkorm4` | 验收 |
| `sql-generation-execution/shared/` | [BusinessSafetyTest.php](tests/thinkorm4/sql-generation-execution/shared/BusinessSafetyTest.php) | `testQueryCacheSeparatesBindingsAndResultShapes()` | mysql、oracle、sqlserver | `adapter.sql.cache-bind-result-shape@thinkorm4` | 验收 |
| `sql-generation-execution/shared/` | [BusinessSafetyTest.php](tests/thinkorm4/sql-generation-execution/shared/BusinessSafetyTest.php) | `testOptimisticLockRejectsStaleUpdates()` | mysql、oracle、sqlserver | `adapter.sql.optimistic-lock-conflict@thinkorm4` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerProjectionOrderTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerProjectionOrderTest.php) | `testOrderByUnselectedField()` | sqlserver | `adapter.sql.projection-order@thinkorm4` | 验收 |
| `sql-generation-execution/oracle/` | [OracleBlobBatchWriteTest.php](tests/thinkorm4/sql-generation-execution/oracle/OracleBlobBatchWriteTest.php) | `testInsertAllBindsBlobBytes()` | oracle | `adapter.oracle.batch-insert-blob@thinkorm4` | 验收 |
| `sql-generation-execution/oracle/` | [OracleBlobBatchWriteTest.php](tests/thinkorm4/sql-generation-execution/oracle/OracleBlobBatchWriteTest.php) | `testInsertAllByKeysBindsBlobBytes()` | oracle | `adapter.oracle.batch-insert-by-keys-blob@thinkorm4` | 验收 |
| `sql-generation-execution/oracle/` | [OracleBatchInsertColumnOrderTest.php](tests/thinkorm4/sql-generation-execution/oracle/OracleBatchInsertColumnOrderTest.php) | `testAlignsRowFieldsAndPreservesNull()` | oracle | `adapter.oracle.batch-field-order@thinkorm4` | 验收 |
| `sql-generation-execution/oracle/` | [OracleBatchInsertColumnOrderTest.php](tests/thinkorm4/sql-generation-execution/oracle/OracleBatchInsertColumnOrderTest.php) | `testRejectsMissingOrExtraKnownFieldsBeforeWriting()` | oracle | `adapter.oracle.batch-mismatched-columns@thinkorm4` | 验收 |
| `sql-generation-execution/mysql/` | [MySqlCursorResultTypeTest.php](tests/thinkorm4/sql-generation-execution/mysql/MySqlCursorResultTypeTest.php) | `testMySqlCursorPreservesBinaryAndFloatTypes()` | mysql | `adapter.result.mysql.cursor-types@thinkorm4` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCursorResultTypeTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCursorResultTypeTest.php) | `testSqlServerCursorReturnsIntegerStrings()` | sqlserver | `adapter.result.sqlserver.cursor-types@thinkorm4` | 验收 |
| `sql-generation-execution/mysql/` | [MySqlPolymorphicAssociationTest.php](tests/thinkorm4/sql-generation-execution/mysql/MySqlPolymorphicAssociationTest.php) | `testMorphTypeLiteral()` | mysql | `2.3.1@thinkorm4` | 验收 |
| `sql-generation-execution/oracle/` | [OracleBatchInsertAdapterTest.php](tests/thinkorm4/sql-generation-execution/oracle/OracleBatchInsertAdapterTest.php) | `testBatchInsertExplicitKeys()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testBatchInsertExplicitKeys` | 验收 |
| `sql-generation-execution/oracle/` | [OracleBatchInsertAdapterTest.php](tests/thinkorm4/sql-generation-execution/oracle/OracleBatchInsertAdapterTest.php) | `testBatchInsertByKeys()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testBatchInsertByKeys` | 验收 |

## 元数据与主键

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `metadata-primary-key/mysql/` | [MySqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/mysql/MySqlMetadataTest.php) | `testFullFieldTypesAndColumnComment()` | mysql | `adapter.metadata.mysql.full-field-structure@thinkorm4` | 验收 |
| `metadata-primary-key/mysql/` | [MySqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/mysql/MySqlMetadataTest.php) | `testQuotedAndExpressionDefaults()` | mysql | `adapter.metadata.mysql.default-expressions@thinkorm4` | 验收 |
| `metadata-primary-key/mysql/` | [MySqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/mysql/MySqlMetadataTest.php) | `testFieldNamesAndTypes()` | mysql | `2.4.1@thinkorm4` | 验收 |
| `metadata-primary-key/oracle/` | [OracleConnectionAndFieldMetadataAdapterTest.php](tests/thinkorm4/metadata-primary-key/oracle/OracleConnectionAndFieldMetadataAdapterTest.php) | `testReadFieldNames()` | oracle | `thinkorm4.oracle.ConnectionMetadataTest::testReadFieldNames` | 验收 |
| `metadata-primary-key/mysql/` | [MySqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/mysql/MySqlMetadataTest.php) | `testNullableFlags()` | mysql | `2.4.2@thinkorm4` | 验收 |
| `metadata-primary-key/mysql/` | [MySqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/mysql/MySqlMetadataTest.php) | `testDefaultValues()` | mysql | `2.4.3@thinkorm4` | 验收 |
| `metadata-primary-key/oracle/` | [OracleMetadataTest.php](tests/thinkorm4/metadata-primary-key/oracle/OracleMetadataTest.php) | `testNullableFlags()` | oracle | `2.4.5@thinkorm4` | 单项运行；验收并入 `2.4.6@thinkorm4` |
| `metadata-primary-key/oracle/` | [OracleMetadataTest.php](tests/thinkorm4/metadata-primary-key/oracle/OracleMetadataTest.php) | `testExplicitDefaultMetadata()` | oracle | `adapter.metadata.oracle-explicit-default@thinkorm4` | 验收 |
| `metadata-primary-key/sqlserver/` | [SqlServerMetadataTest.php](tests/thinkorm4/metadata-primary-key/sqlserver/SqlServerMetadataTest.php) | `testOriginalFieldStructure()` | sqlserver | `2.4.9@thinkorm4` | 验收 |
| `metadata-primary-key/sqlserver/` | [SqlServerMetadataTest.php](tests/thinkorm4/metadata-primary-key/sqlserver/SqlServerMetadataTest.php) | `testQualifiedSchemaSameNameTables()` | sqlserver | `2.4.10@thinkorm4` | 验收 |
| `metadata-primary-key/sqlserver/` | [SqlServerMetadataTest.php](tests/thinkorm4/metadata-primary-key/sqlserver/SqlServerMetadataTest.php) | `testQualifiedSchemaTableNameVariants()` | sqlserver | `adapter.metadata.sqlsrv.qualified-table-name-variants@thinkorm4` | 验收 |
| `metadata-primary-key/sqlserver/` | [SqlServerMetadataTest.php](tests/thinkorm4/metadata-primary-key/sqlserver/SqlServerMetadataTest.php) | `testDefaultSchemaSameNameTable()` | sqlserver | `2.4.11@thinkorm4` | 验收 |
| `metadata-primary-key/sqlserver/` | [SqlServerMetadataTest.php](tests/thinkorm4/metadata-primary-key/sqlserver/SqlServerMetadataTest.php) | `testUnknownTableReturnsNoFields()` | sqlserver | `adapter.metadata.sqlserver.unknown-table@thinkorm4` | 验收 |
| `metadata-primary-key/shared/` | [SchemaMetadataTest.php](tests/thinkorm4/metadata-primary-key/shared/SchemaMetadataTest.php) | `testQualifiedSchemaSameNameTables()` | mysql、oracle | `adapter.metadata.qualified-schema@thinkorm4` | 验收 |
| `metadata-primary-key/shared/` | [SchemaMetadataTest.php](tests/thinkorm4/metadata-primary-key/shared/SchemaMetadataTest.php) | `testDefaultSchemaSameNameTable()` | mysql、oracle | `adapter.metadata.current-schema@thinkorm4` | 验收 |
| `metadata-primary-key/mysql/` | [MySqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/mysql/MySqlMetadataTest.php) | `testPrimaryAndAutoIncrementFlags()` | mysql | `2.4.4@thinkorm4` | 验收 |
| `metadata-primary-key/oracle/` | [OracleMetadataTest.php](tests/thinkorm4/metadata-primary-key/oracle/OracleMetadataTest.php) | `testPrimaryKeyFlags()` | oracle | `2.4.6@thinkorm4` | 验收：字段结构、可空和主键标记 |
| `metadata-primary-key/oracle/` | [OracleSequenceReturnTest.php](tests/thinkorm4/metadata-primary-key/oracle/OracleSequenceReturnTest.php) | `testSequenceInsertIdIsString()` | oracle | `2.4.8@thinkorm4` | 验收 |
| `metadata-primary-key/oracle/` | [OracleSequenceReturnTest.php](tests/thinkorm4/metadata-primary-key/oracle/OracleSequenceReturnTest.php) | `testReadCurrvalFailureAfterSuccessfulInsert()` | oracle | `adapter.key.oracle-currval-failure@thinkorm4` | 验收 |
| `metadata-primary-key/shared/` | [GeneratedKeySessionTest.php](tests/thinkorm4/metadata-primary-key/shared/GeneratedKeySessionTest.php) | `testExplicitKeyInsertDoesNotReuseGeneratedKey()` | mysql、oracle、sqlserver | `adapter.key.cross-table-generated-id@thinkorm4` | 验收 |
| `metadata-primary-key/sqlserver/` | [SqlServerColumnMetadataAdapterTest.php](tests/thinkorm4/metadata-primary-key/sqlserver/SqlServerColumnMetadataAdapterTest.php) | `testPrimaryMetadata()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testPrimaryMetadata` | 验收 |
| `metadata-primary-key/sqlserver/` | [SqlServerColumnMetadataAdapterTest.php](tests/thinkorm4/metadata-primary-key/sqlserver/SqlServerColumnMetadataAdapterTest.php) | `testIdentityMetadata()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testIdentityMetadata` | 验收 |

## 事务与数据类型

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `transaction-data-types/` | [ResultValueColumnTest.php](tests/thinkorm4/transaction-data-types/ResultValueColumnTest.php) | `testMySqlValueReturnTypes()` | mysql | `adapter.result.mysql.value@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultValueColumnTest.php](tests/thinkorm4/transaction-data-types/ResultValueColumnTest.php) | `testMySqlColumnReturnTypes()` | mysql | `adapter.result.mysql.column@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultValueColumnTest.php](tests/thinkorm4/transaction-data-types/ResultValueColumnTest.php) | `testSqlServerValueReturnTypes()` | sqlserver | `adapter.result.sqlserver.value@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultValueColumnTest.php](tests/thinkorm4/transaction-data-types/ResultValueColumnTest.php) | `testSqlServerColumnReturnTypes()` | sqlserver | `adapter.result.sqlserver.column@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultValueColumnTest.php](tests/thinkorm4/transaction-data-types/ResultValueColumnTest.php) | `testValueAndColumnCacheTypes()` | mysql、sqlserver | `adapter.result.value-column-cache@thinkorm4` | 验收 |
| `transaction-data-types/` | [ComplexTypeTextBindingTest.php](tests/thinkorm4/transaction-data-types/ComplexTypeTextBindingTest.php) | `testComplexTypesBoundWriteRoundTrip()` | mysql、oracle、sqlserver | `adapter.complex-types.text-bound-write@thinkorm4` | 验收 |
| `transaction-data-types/` | [BitStringBindingTest.php](tests/thinkorm4/transaction-data-types/BitStringBindingTest.php) | `testBitStringBoundWriteRoundTrip()` | oracle、sqlserver | `adapter.bit-string.bound-write@thinkorm4` | 验收 |
| `transaction-data-types/` | [MySqlBlobTest.php](tests/thinkorm4/transaction-data-types/MySqlBlobTest.php) | `testBinaryValueWrite()` | mysql | `2.5.3@thinkorm4` | 验收 |
| `transaction-data-types/` | [MySqlBlobTest.php](tests/thinkorm4/transaction-data-types/MySqlBlobTest.php) | `testBlobQueryReturnsBytes()` | mysql | `2.5.4@thinkorm4` | 验收 |
| `transaction-data-types/` | [MySqlBlobTest.php](tests/thinkorm4/transaction-data-types/MySqlBlobTest.php) | `testBlobSqlPreviewPreservesBytes()` | mysql | `adapter.mysql.blob-sql-preview@thinkorm4` | 验收 |
| `transaction-data-types/` | [MySqlBlobTest.php](tests/thinkorm4/transaction-data-types/MySqlBlobTest.php) | `testTinyBlobBoundRoundTrip()` | mysql | `adapter.mysql.tinyblob-roundtrip@thinkorm4` | 验收 |
| `transaction-data-types/` | [MySqlBlobTest.php](tests/thinkorm4/transaction-data-types/MySqlBlobTest.php) | `testMediumBlobBoundRoundTrip()` | mysql | `adapter.mysql.mediumblob-roundtrip@thinkorm4` | 验收 |
| `transaction-data-types/` | [MySqlBlobTest.php](tests/thinkorm4/transaction-data-types/MySqlBlobTest.php) | `testLongBlobBoundRoundTrip()` | mysql | `adapter.mysql.longblob-roundtrip@thinkorm4` | 验收 |
| `transaction-data-types/` | [MySqlModelBooleanTest.php](tests/thinkorm4/transaction-data-types/MySqlModelBooleanTest.php) | `testBooleanToIntegerColumn()` | mysql | `2.5.5@thinkorm4` | 验收 |
| `transaction-data-types/` | [MySqlBinaryTypeRoundTripAdapterTest.php](tests/thinkorm4/transaction-data-types/MySqlBinaryTypeRoundTripAdapterTest.php) | `testBinaryRoundTrip()` | mysql | `coverage.basic-types.mysql.binary@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [MySqlBinaryTypeRoundTripAdapterTest.php](tests/thinkorm4/transaction-data-types/MySqlBinaryTypeRoundTripAdapterTest.php) | `testVarbinaryRoundTrip()` | mysql | `coverage.basic-types.mysql.varbinary@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkorm4/transaction-data-types/ResultTypeCompatibilityTest.php) | `testMySqlScalarReturnTypes()` | mysql | `2.5.7@thinkorm4` | 验收 |
| `transaction-data-types/` | [MySqlUnsignedIntegerTest.php](tests/thinkorm4/transaction-data-types/MySqlUnsignedIntegerTest.php) | `testUnsignedIntegerBinding()` | mysql | `2.5.6@thinkorm4` | 验收 |
| `transaction-data-types/` | [MySqlNumericResultTest.php](tests/thinkorm4/transaction-data-types/MySqlNumericResultTest.php) | `testBitAndUnsignedQueryResultTypes()` | mysql | `adapter.mysql.bit-unsigned-return@thinkorm4` | 验收 |
| `transaction-data-types/` | [MySqlNumericResultTest.php](tests/thinkorm4/transaction-data-types/MySqlNumericResultTest.php) | `testBitBoundWriteRoundTrip()` | mysql | `adapter.mysql.bit-bound-write@thinkorm4` | 单项运行：保留失败记录 |
| `transaction-data-types/` | [MySqlNumericResultTest.php](tests/thinkorm4/transaction-data-types/MySqlNumericResultTest.php) | `testSinglePrecisionColumnRounding()` | mysql | `adapter.mysql.float-column-rounding@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkorm4/transaction-data-types/ResultTypeCompatibilityTest.php) | `testSqlServerDefaultIntegerReturn()` | sqlserver | `2.5.9@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkorm4/transaction-data-types/ResultTypeCompatibilityTest.php) | `testSqlServerExplicitNumericFetch()` | sqlserver | `2.5.10@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkorm4/transaction-data-types/ResultTypeCompatibilityTest.php) | `testSqlServerScalarReturnTypes()` | sqlserver | `adapter.sqlsrv.scalar-return@thinkorm4` | 验收 |

## 原框架功能测试

### MySQL 模式

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `../tests/orm/` | [DbTest.php](../tests/orm/DbTest.php) | `testWhereIn()` | mysql | `4.1.4::testWhereIn@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [QueryBuilderAdvancedTest.php](../tests/orm/QueryBuilderAdvancedTest.php) | `testFieldAlias()` | mysql | `4.1.5::testFieldAlias@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [ModelMorphTest.php](../tests/orm/ModelMorphTest.php) | `testMorphOne()` | mysql | `4.3.4::testMorphOne@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [ModelMorphTest.php](../tests/orm/ModelMorphTest.php) | `testMorphMany()` | mysql | `4.3.4::testMorphMany@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [ModelRelationSoftDeleteTest.php](../tests/orm/ModelRelationSoftDeleteTest.php) | `testMorphManyWithSoftDelete()` | mysql | `4.3.8::testMorphManyWithSoftDelete@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [QueryBuilderAdvancedTest.php](../tests/orm/QueryBuilderAdvancedTest.php) | `testSimpleJoin()` | mysql | `4.1.5::testSimpleJoin@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [QueryBuilderAdvancedTest.php](../tests/orm/QueryBuilderAdvancedTest.php) | `testSubQuery()` | mysql | `4.1.5::testSubQuery@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `framework-regression/mysql/` | [MySqlUnorderedResultsTest.php](tests/thinkorm4/framework-regression/mysql/MySqlUnorderedResultsTest.php) | `testAggregate()` | mysql | `regression.mysql.aggregate-unordered@thinkorm4` | 验收 |
| `framework-regression/mysql/` | [MySqlQueryRegressionTest.php](tests/thinkorm4/framework-regression/mysql/MySqlQueryRegressionTest.php) | `testUnionAllIncludesBothQueries()` | mysql | `regression.mysql.union-both-queries@thinkorm4` | 验收 |
| `framework-regression/mysql/` | [MySqlQueryRegressionTest.php](tests/thinkorm4/framework-regression/mysql/MySqlQueryRegressionTest.php) | `testOrderedOffsetAndPage()` | mysql | `regression.mysql.ordered-offset-page@thinkorm4` | 验收 |
| `../tests/orm/` | [ModelTest.php](../tests/orm/ModelTest.php) | `testCreate()` | mysql | `4.2.1::testCreate@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [ModelTest.php](../tests/orm/ModelTest.php) | `testUpdate()` | mysql | `4.2.1::testUpdate@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [ModelTest.php](../tests/orm/ModelTest.php) | `testDelete()` | mysql | `4.2.1::testDelete@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `framework-regression/mysql/` | [MySqlQueryRegressionTest.php](tests/thinkorm4/framework-regression/mysql/MySqlQueryRegressionTest.php) | `testInsertAllWritesEveryRow()` | mysql | `regression.mysql.insert-all@thinkorm4` | 验收 |
| `../tests/orm/` | [DbTest.php](../tests/orm/DbTest.php) | `testException()` | mysql | `4.1.4::testException@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [StreamQueryTest.php](../tests/orm/StreamQueryTest.php) | `testUnbufferedCursor()` | mysql | `4.4.2::testUnbufferedCursor@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [StreamQueryTest.php](../tests/orm/StreamQueryTest.php) | `testMySQLUnbufferedFeatures()` | mysql | `4.4.2::testMySQLUnbufferedFeatures@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [StreamQueryTest.php](../tests/orm/StreamQueryTest.php) | `testBasicCursor()` | mysql | `4.4.2::testBasicCursor@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `../tests/orm/` | [DbTest.php](../tests/orm/DbTest.php) | `testColumn()` | mysql | `4.1.4::testColumn@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |
| `framework-regression/mysql/` | [MySqlTableListTest.php](tests/thinkorm4/framework-regression/mysql/MySqlTableListTest.php) | `testReadTableNames()` | mysql | `regression.metadata.mysql-tables@thinkorm4` | 验收 |
| `framework-regression/mysql/` | [MySqlQueryRegressionTest.php](tests/thinkorm4/framework-regression/mysql/MySqlQueryRegressionTest.php) | `testOuterJoinsRetainUnmatchedRows()` | mysql | `regression.mysql.outer-join-unmatched-rows@thinkorm4` | 验收：左右外连接都保留未匹配记录，相对侧字段为 NULL。 |
| `framework-regression/mysql/` | [MySqlTransactionRecoveryTest.php](tests/thinkorm4/framework-regression/mysql/MySqlTransactionRecoveryTest.php) | `testSavepointRollbackAndOuterTransaction()` | mysql | `regression.mysql.tx.savepoint@thinkorm4` | 验收 |
| `framework-regression/mysql/` | [MySqlFailedWriteRollbackTest.php](tests/thinkorm4/framework-regression/mysql/MySqlFailedWriteRollbackTest.php) | `testMySqlFailedWriteRollback()` | mysql | `adapter.transaction.mysql-failed-write-rollback@thinkorm4` | 验收 |
| `framework-regression/mysql/` | [MySqlCharRoundTripTest.php](tests/thinkorm4/framework-regression/mysql/MySqlCharRoundTripTest.php) | `testCharRoundTrip()` | mysql | `coverage.basic-types.mysql.char@thinkorm4` | 单项运行 |
| `../tests/orm/` | [ModelFieldTypeTest.php](../tests/orm/ModelFieldTypeTest.php) | `testBasicTypeConversion()` | mysql | `4.2.7::testBasicTypeConversion@thinkorm4` | 验收：复用上游原样用例，使用独立的 `ksuite_*` 测试库，见 README。 |

### Oracle 模式

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `framework-regression/oracle/` | [OracleQueryExpressionTest.php](tests/thinkorm4/framework-regression/oracle/OracleQueryExpressionTest.php) | `testWhereIn()` | oracle | `thinkorm4.oracle.QueryExpressionTest::testWhereIn` | 验收：多值、单值、空列表。 |
| `framework-regression/oracle/` | [OracleQueryExpressionTest.php](tests/thinkorm4/framework-regression/oracle/OracleQueryExpressionTest.php) | `testWhereNotIn()` | oracle | `thinkorm4.oracle.QueryExpressionTest::testWhereNotIn` | 验收：多值、空列表。 |
| `framework-regression/oracle/` | [OracleQueryExpressionTest.php](tests/thinkorm4/framework-regression/oracle/OracleQueryExpressionTest.php) | `testSelectProjection()` | oracle | `thinkorm4.oracle.QueryExpressionTest::testSelectProjection` | 验收 |
| `framework-regression/oracle/` | [OracleQueryExpressionTest.php](tests/thinkorm4/framework-regression/oracle/OracleQueryExpressionTest.php) | `testColumnReadsValuesAndIndexedRows()` | oracle | `regression.oracle.column-values-and-indexed-rows@thinkorm4` | 验收：单列列表与按主键索引的多列记录。 |
| `framework-regression/oracle/` | [OracleAggregateJoinTest.php](tests/thinkorm4/framework-regression/oracle/OracleAggregateJoinTest.php) | `testInnerJoin()` | oracle | `thinkorm4.oracle.AggregateJoinTest::testInnerJoin` | 验收 |
| `framework-regression/oracle/` | [OracleAggregateJoinTest.php](tests/thinkorm4/framework-regression/oracle/OracleAggregateJoinTest.php) | `testSubQuery()` | oracle | `thinkorm4.oracle.AggregateJoinTest::testSubQuery` | 验收 |
| `framework-regression/oracle/` | [OracleAggregateJoinTest.php](tests/thinkorm4/framework-regression/oracle/OracleAggregateJoinTest.php) | `testGroupHaving()` | oracle | `thinkorm4.oracle.AggregateJoinTest::testGroupHaving` | 验收 |
| `framework-regression/oracle/` | [OracleAggregateJoinTest.php](tests/thinkorm4/framework-regression/oracle/OracleAggregateJoinTest.php) | `testUnionAll()` | oracle | `thinkorm4.oracle.AggregateJoinTest::testUnionAll` | 验收 |
| `framework-regression/oracle/` | [OracleUnionBuilderTest.php](tests/thinkorm4/framework-regression/oracle/OracleUnionBuilderTest.php) | `testUnionAllIncludesBothQueries()` | oracle | `regression.oracle.union-both-queries@thinkorm4` | 单项运行 |
| `framework-regression/oracle/` | [OracleOrderingPaginationTest.php](tests/thinkorm4/framework-regression/oracle/OracleOrderingPaginationTest.php) | `testLimitOffset()` | oracle | `thinkorm4.oracle.PaginationTest::testLimitOffset` | 验收 |
| `framework-regression/oracle/` | [OracleWriteTransactionTest.php](tests/thinkorm4/framework-regression/oracle/OracleWriteTransactionTest.php) | `testInsertExplicitPrimaryKey()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testInsertExplicitPrimaryKey` | 验收 |
| `framework-regression/oracle/` | [OracleWriteTransactionTest.php](tests/thinkorm4/framework-regression/oracle/OracleWriteTransactionTest.php) | `testUpdateByCondition()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testUpdateByCondition` | 验收 |
| `framework-regression/oracle/` | [OracleWriteTransactionTest.php](tests/thinkorm4/framework-regression/oracle/OracleWriteTransactionTest.php) | `testDeleteByPrimaryKey()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testDeleteByPrimaryKey` | 验收 |
| `framework-regression/oracle/` | [OracleWriteTransactionTest.php](tests/thinkorm4/framework-regression/oracle/OracleWriteTransactionTest.php) | `testInvalidQuery()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testInvalidQuery` | 验收 |
| `framework-regression/oracle/` | [OracleConnectionAndTableListTest.php](tests/thinkorm4/framework-regression/oracle/OracleConnectionAndTableListTest.php) | `testExecuteQuery()` | oracle | `thinkorm4.oracle.ConnectionMetadataTest::testExecuteQuery` | 验收 |
| `framework-regression/oracle/` | [OracleConnectionAndTableListTest.php](tests/thinkorm4/framework-regression/oracle/OracleConnectionAndTableListTest.php) | `testReadTableNames()` | oracle | `thinkorm4.oracle.ConnectionMetadataTest::testReadTableNames` | 验收 |
| `framework-regression/oracle/` | [OracleWriteTransactionTest.php](tests/thinkorm4/framework-regression/oracle/OracleWriteTransactionTest.php) | `testRollbackOnDuplicateKey()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testRollbackOnDuplicateKey` | 验收 |
| `framework-regression/oracle/` | [OracleSavepointRollbackTest.php](tests/thinkorm4/framework-regression/oracle/OracleSavepointRollbackTest.php) | `testOracleSavepointRollbackAndOuterCommit()` | oracle | `adapter.transaction.oracle-savepoint-rollback@thinkorm4` | 验收 |
| `framework-regression/oracle/` | [OracleBasicTypeRoundTripTest.php](tests/thinkorm4/framework-regression/oracle/OracleBasicTypeRoundTripTest.php) | `testCharRoundTrip()` | oracle | `coverage.basic-types.oracle.char@thinkorm4` | 单项运行 |
| `framework-regression/oracle/` | [OracleBasicTypeRoundTripTest.php](tests/thinkorm4/framework-regression/oracle/OracleBasicTypeRoundTripTest.php) | `testTimestampRoundTrip()` | oracle | `coverage.basic-types.oracle.timestamp@thinkorm4` | 单项运行 |
| `framework-regression/oracle/` | [OracleBasicTypeRoundTripTest.php](tests/thinkorm4/framework-regression/oracle/OracleBasicTypeRoundTripTest.php) | `testTimestampWithTimeZoneRoundTrip()` | oracle | `coverage.basic-types.oracle.timestamp-with-time-zone@thinkorm4` | 单项运行 |
| `framework-regression/oracle/` | [OracleResultValuesTest.php](tests/thinkorm4/framework-regression/oracle/OracleResultValuesTest.php) | `testOracleResultValues()` | oracle | `acceptance.oracle.result-values@thinkorm4` | 验收 |

### SQL Server 模式

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testInCondition()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testInCondition` | 验收：多值、单值、空列表。 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testNotInCondition()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testNotInCondition` | 验收：多值、空列表。 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testFieldProjection()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testFieldProjection` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testInnerJoin()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testInnerJoin` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testSubQuery()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testSubQuery` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testHaving()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testHaving` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testUnion()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testUnion` | 单项运行 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testLimitOffset()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testLimitOffset` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerPaginationTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerPaginationTest.php) | `testPaginationWithOrder()` | sqlserver | `2.3.4@thinkorm4` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerPaginationTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerPaginationTest.php) | `testPaginationWithoutOrder()` | sqlserver | `2.3.5@thinkorm4` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testModelCreate()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testModelCreate` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testUpdate()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testUpdate` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testDelete()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testDelete` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testBatchInsert()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testBatchInsert` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testInvalidQuery()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testInvalidQuery` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testInsert()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testInsert` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testSelectAll()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testSelectAll` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testGetTables()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testGetTables` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testIdentityReturn()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testIdentityReturn` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerExplicitKeyWriteTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerExplicitKeyWriteTest.php) | `testExplicitKeyWriteValues()` | sqlserver | `acceptance.sqlserver.explicit-key-write@thinkorm4` | 验收 |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testFailedWriteRollback()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testFailedWriteRollback` | 单项运行；验收并入 `testRecoveryAfterRollback()` |
| `framework-regression/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerCoreTest.php) | `testRecoveryAfterRollback()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testRecoveryAfterRollback` | 验收：写入失败后回滚并恢复写入 |
| `framework-regression/sqlserver/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerBasicTypeRoundTripTest.php) | `testBinaryRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.binary@thinkorm4` | 单项运行 |
| `framework-regression/sqlserver/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerBasicTypeRoundTripTest.php) | `testVarbinaryRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.varbinary@thinkorm4` | 单项运行 |
| `framework-regression/sqlserver/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerBasicTypeRoundTripTest.php) | `testCharRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.char@thinkorm4` | 单项运行 |
| `framework-regression/sqlserver/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkorm4/framework-regression/sqlserver/SqlServerBasicTypeRoundTripTest.php) | `testVarcharRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.varchar@thinkorm4` | 单项运行 |

### 多模式共用

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `framework-regression/shared/` | [ConnectionLifecycleRegressionTest.php](tests/thinkorm4/framework-regression/shared/ConnectionLifecycleRegressionTest.php) | `testReuseConnection()` | mysql、oracle、sqlserver | `2.2.2@thinkorm4` | 验收 |
| `framework-regression/shared/` | [ModeFixedFieldsBatchTest.php](tests/thinkorm4/framework-regression/shared/ModeFixedFieldsBatchTest.php) | `testInsertAllByKeysPreservesColumnOrder()` | mysql、sqlserver | `regression.batch.fixed-columns@thinkorm4` | 验收 |
| `framework-regression/shared/` | [ParameterBindingTest.php](tests/thinkorm4/framework-regression/shared/ParameterBindingTest.php) | `testNamedBindingUsesNameRatherThanOrder()` | mysql、oracle、sqlserver | `edge.bind.order@thinkorm4` | 验收 |
| `framework-regression/shared/` | [ParameterBindingTest.php](tests/thinkorm4/framework-regression/shared/ParameterBindingTest.php) | `testDistinctCaseParameterNames()` | mysql、oracle、sqlserver | `edge.bind.case@thinkorm4` | 验收 |
| `framework-regression/shared/` | [ParameterBindingTest.php](tests/thinkorm4/framework-regression/shared/ParameterBindingTest.php) | `testQuestionNamedAndDollarMarkersInString()` | mysql、oracle、sqlserver | `edge.bind.literal@thinkorm4` | 验收 |
| `framework-regression/shared/` | [ParameterBindingTest.php](tests/thinkorm4/framework-regression/shared/ParameterBindingTest.php) | `testMarkersInLineComment()` | mysql、oracle、sqlserver | `edge.bind.line-comment@thinkorm4` | 验收 |
| `framework-regression/shared/` | [ParameterBindingTest.php](tests/thinkorm4/framework-regression/shared/ParameterBindingTest.php) | `testMarkersInBlockComment()` | mysql、oracle、sqlserver | `edge.bind.block-comment@thinkorm4` | 验收 |
| `framework-regression/shared/` | [ParameterBindingTest.php](tests/thinkorm4/framework-regression/shared/ParameterBindingTest.php) | `testBoundArithmeticExpression()` | mysql、oracle、sqlserver | `edge.bind.arithmetic@thinkorm4` | 验收 |
| `framework-regression/shared/` | [ParameterBindingTest.php](tests/thinkorm4/framework-regression/shared/ParameterBindingTest.php) | `testRejectMissingNamedBinding()` | mysql、oracle、sqlserver | `regression.binding.missing-named@thinkorm4` | 验收 |
| `framework-regression/shared/` | [ModeCursorReadTest.php](tests/thinkorm4/framework-regression/shared/ModeCursorReadTest.php) | `testCursorReadsOrderedRows()` | mysql、oracle、sqlserver | `regression.cursor.ordered-rows@thinkorm4` | 验收 |
| `framework-regression/shared/` | [ModeCursorReadTest.php](tests/thinkorm4/framework-regression/shared/ModeCursorReadTest.php) | `testCursorCanStopEarly()` | mysql、oracle、sqlserver | `regression.cursor.early-stop@thinkorm4` | 验收 |
| `framework-regression/shared/` | [TransactionControlTest.php](tests/thinkorm4/framework-regression/shared/TransactionControlTest.php) | `testTransactionCallbackCommit()` | mysql、oracle、sqlserver | `adapter.transaction.callback-commit@thinkorm4` | 验收 |
| `framework-regression/shared/` | [TransactionControlTest.php](tests/thinkorm4/framework-regression/shared/TransactionControlTest.php) | `testTransactionCallbackRollback()` | mysql、oracle、sqlserver | `adapter.transaction.callback-rollback@thinkorm4` | 验收 |
| `framework-regression/shared/` | [TransactionControlTest.php](tests/thinkorm4/framework-regression/shared/TransactionControlTest.php) | `testCommitTransaction()` | mysql、oracle、sqlserver | `2.5.1@thinkorm4` | 验收 |
| `framework-regression/shared/` | [TransactionControlTest.php](tests/thinkorm4/framework-regression/shared/TransactionControlTest.php) | `testRollbackTransaction()` | mysql、oracle、sqlserver | `2.5.2@thinkorm4` | 验收 |

## 非需求模块

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `non-requirement/` | [SqlServerDateTimeOffsetDeclarationBoundaryTest.php](tests/thinkorm4/non-requirement/SqlServerDateTimeOffsetDeclarationBoundaryTest.php) | `testDateTimeOffsetDeclarationPrecisions()` | sqlserver | `coverage.basic-types.sqlserver.datetimeoffset@thinkorm4` | 单项运行 |
| `non-requirement/` | [ProcedureCallTest.php](tests/thinkorm4/non-requirement/ProcedureCallTest.php) | `testProcedureWithoutParameters()` | mysql、oracle、sqlserver | `3.1.1@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureCallTest.php](tests/thinkorm4/non-requirement/ProcedureCallTest.php) | `testProcedureInputParameters()` | mysql、oracle、sqlserver | `3.1.2@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureCallTest.php](tests/thinkorm4/non-requirement/ProcedureCallTest.php) | `testProcedureRepeatedCalls()` | mysql、oracle、sqlserver | `3.1.3@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureDmlTest.php](tests/thinkorm4/non-requirement/ProcedureDmlTest.php) | `testProcedureInsertRecord()` | mysql、oracle、sqlserver | `3.1.4@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureDmlTest.php](tests/thinkorm4/non-requirement/ProcedureDmlTest.php) | `testProcedureUpdateRecord()` | mysql、oracle、sqlserver | `3.1.5@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureDmlTest.php](tests/thinkorm4/non-requirement/ProcedureDmlTest.php) | `testProcedureDeleteRecord()` | mysql、oracle、sqlserver | `3.1.6@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureErrorTest.php](tests/thinkorm4/non-requirement/ProcedureErrorTest.php) | `testInvalidProcedureCall()` | mysql、oracle、sqlserver | `3.1.14@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureErrorTest.php](tests/thinkorm4/non-requirement/ProcedureErrorTest.php) | `testProcedureInternalSqlError()` | mysql、oracle | `3.1.15@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureErrorTest.php](tests/thinkorm4/non-requirement/ProcedureErrorTest.php) | `testProcedureInternalSqlError()` | sqlserver | `3.1.15@thinkorm4` | 单项运行 |
| `non-requirement/` | [ProcedureNestedCallTest.php](tests/thinkorm4/non-requirement/ProcedureNestedCallTest.php) | `testTwoLevelProcedureWrites()` | mysql、oracle、sqlserver | `3.1.10@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureNestedCallTest.php](tests/thinkorm4/non-requirement/ProcedureNestedCallTest.php) | `testThreeLevelProcedureWrites()` | mysql、oracle、sqlserver | `3.1.11@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureParameterTest.php](tests/thinkorm4/non-requirement/ProcedureParameterTest.php) | `testProcedureOutParameter()` | mysql、oracle | `3.1.8@thinkorm4` | 验收：由验收入口选择方案中的子场景。 |
| `non-requirement/` | [ProcedureParameterTest.php](tests/thinkorm4/non-requirement/ProcedureParameterTest.php) | `testProcedureInOutParameter()` | mysql、oracle | `3.1.9@thinkorm4` | 验收：由验收入口选择方案中的子场景。 |
| `non-requirement/` | [ProcedureParameterTest.php](tests/thinkorm4/non-requirement/ProcedureParameterTest.php) | `testSqlServerOutputValueStored()` | sqlserver | `coverage.procedure.sqlserver-output-value-stored@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureParameterTest.php](tests/thinkorm4/non-requirement/ProcedureParameterTest.php) | `testSqlServerInOutValueStored()` | sqlserver | `coverage.procedure.sqlserver-inout-value-stored@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureQueryTest.php](tests/thinkorm4/non-requirement/ProcedureQueryTest.php) | `testProcedureSingleResultSet()` | oracle | `3.1.7@thinkorm4` | 验收：由验收入口选择方案中的子场景。 |
| `non-requirement/` | [ProcedureQueryTest.php](tests/thinkorm4/non-requirement/ProcedureQueryTest.php) | `testProcedureReadsAndWritesResult()` | mysql、sqlserver | `coverage.procedure.read-then-write@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureTransactionTest.php](tests/thinkorm4/non-requirement/ProcedureTransactionTest.php) | `testCommitProcedureWrites()` | mysql、oracle、sqlserver | `3.1.12@thinkorm4` | 验收 |
| `non-requirement/` | [ProcedureTransactionTest.php](tests/thinkorm4/non-requirement/ProcedureTransactionTest.php) | `testRollbackProcedureWrites()` | mysql、oracle、sqlserver | `3.1.13@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlProcedureInputBindingTest.php](tests/thinkorm4/non-requirement/MySqlProcedureInputBindingTest.php) | `testMySqlCallBindsNamedInputs()` | mysql | `edge.proc.mysql-named@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlProcedureInputBindingTest.php](tests/thinkorm4/non-requirement/MySqlProcedureInputBindingTest.php) | `testMySqlCallBindsPositionalInputs()` | mysql | `edge.proc.mysql-positional@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlProcedureInputBindingTest.php](tests/thinkorm4/non-requirement/MySqlProcedureInputBindingTest.php) | `testMySqlCallIgnoresHashComment()` | mysql | `edge.proc.mysql-comments@thinkorm4` | 验收 |
| `non-requirement/` | [OracleProcedureInputBindingTest.php](tests/thinkorm4/non-requirement/OracleProcedureInputBindingTest.php) | `testOracleCallBindsNamedInputs()` | oracle | `edge.proc.oracle-named@thinkorm4` | 验收 |
| `non-requirement/` | [SqlServerProcedureInputBindingTest.php](tests/thinkorm4/non-requirement/SqlServerProcedureInputBindingTest.php) | `testSqlServerExecBindsNamedInputs()` | sqlserver | `edge.proc.sqlserver-named@thinkorm4` | 验收 |
| `non-requirement/` | [CustomFunctionTest.php](tests/thinkorm4/non-requirement/CustomFunctionTest.php) | `testCreateAndCallCustomFunction()` | mysql、oracle、sqlserver | `3.3.1@thinkorm4` | 验收 |
| `non-requirement/` | [CustomFunctionTest.php](tests/thinkorm4/non-requirement/CustomFunctionTest.php) | `testCustomFunctionInQuery()` | mysql、oracle、sqlserver | `3.3.2@thinkorm4` | 验收 |
| `non-requirement/` | [CustomFunctionTest.php](tests/thinkorm4/non-requirement/CustomFunctionTest.php) | `testCustomFunctionInWrite()` | mysql、oracle、sqlserver | `3.3.3@thinkorm4` | 验收 |
| `non-requirement/` | [CustomFunctionTest.php](tests/thinkorm4/non-requirement/CustomFunctionTest.php) | `testProcedureCallsCustomFunction()` | mysql、oracle、sqlserver | `3.3.4@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlJsonFunctionTest.php](tests/thinkorm4/non-requirement/MySqlJsonFunctionTest.php) | `testJsonInsertQuery()` | mysql | `3.2.1@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlJsonFunctionTest.php](tests/thinkorm4/non-requirement/MySqlJsonFunctionTest.php) | `testJsonInsertUpdate()` | mysql | `3.2.2@thinkorm4` | 验收 |
| `non-requirement/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/non-requirement/SqlServerJsonFunctionTest.php) | `testJsonModifyLiteral()` | sqlserver | `functions.sqlserver.json-modify-literal@thinkorm4` | 单项运行：调用报 `42883` |
| `non-requirement/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/non-requirement/SqlServerJsonFunctionTest.php) | `testJsonModifyLiteralUpdate()` | sqlserver | `functions.sqlserver.json-modify-literal-update@thinkorm4` | 单项运行：调用报 `42883` |
| `non-requirement/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/non-requirement/SqlServerJsonFunctionTest.php) | `testJsonModifyBoundUpdate()` | sqlserver | `functions.sqlserver.json-modify-bound-update@thinkorm4` | 单项运行：调用报 `42883` |
| `non-requirement/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/non-requirement/SqlServerJsonFunctionTest.php) | `testJsonValueLiteral()` | sqlserver | `functions.sqlserver.json-value-literal@thinkorm4` | 单项运行：调用报 `42883` |
| `non-requirement/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/non-requirement/SqlServerJsonFunctionTest.php) | `testJsonValueColumn()` | sqlserver | `functions.sqlserver.json-value-column@thinkorm4` | 单项运行：调用报 `42883` |
| `non-requirement/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/non-requirement/SqlServerJsonFunctionTest.php) | `testIsJsonValid()` | sqlserver | `functions.sqlserver.isjson-valid@thinkorm4` | 单项运行：调用报 `42883` |
| `non-requirement/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/non-requirement/SqlServerJsonFunctionTest.php) | `testIsJsonInvalid()` | sqlserver | `functions.sqlserver.isjson-invalid@thinkorm4` | 单项运行：调用报 `42883` |
| `non-requirement/` | [MySqlJsonFunctionTest.php](tests/thinkorm4/non-requirement/MySqlJsonFunctionTest.php) | `testBoundJsonFunctionArguments()` | mysql | `3.2.3@thinkorm4` | 验收：构造 JSON 数组并读取元素。 |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testFindInSetLiteral()` | mysql | `functions.mysql.find-in-set-literal@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testFindInSetBound()` | mysql | `functions.mysql.find-in-set-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testJsonSetLiteral()` | mysql | `functions.mysql.json-set-literal@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testJsonSetBound()` | mysql | `functions.mysql.json-set-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testJsonInsertBound()` | mysql | `functions.mysql.json-insert-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testJsonReplaceLiteral()` | mysql | `functions.mysql.json-replace-literal@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testJsonReplaceBound()` | mysql | `functions.mysql.json-replace-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testJsonObjectLiteral()` | mysql | `functions.mysql.json-object-literal@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testJsonObjectBound()` | mysql | `functions.mysql.json-object-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testJsonArrayLiteral()` | mysql | `functions.mysql.json-array-literal@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testJsonArrayBound()` | mysql | `functions.mysql.json-array-bound@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testConcatLiteral()` | mysql | `functions.mysql.concat-literal@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testConcatBound()` | mysql | `functions.mysql.concat-bound@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testConcatWsLiteral()` | mysql | `functions.mysql.concat-ws-literal@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testConcatLiteral()` | oracle、sqlserver | `functions.common.concat-literal@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testConcatBound()` | oracle、sqlserver | `functions.common.concat-bound@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testJsonArrayLiteral()` | oracle | `functions.oracle.json-array-literal@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testJsonArrayBound()` | oracle | `functions.oracle.json-array-bound@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testOracleNvl()` | oracle | `functions.oracle.nvl@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testOracleDecode()` | oracle | `functions.oracle.decode@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testOracleToChar()` | oracle | `functions.oracle.to-char@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testOracleAddMonths()` | oracle | `functions.oracle.add-months@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testSqlServerIsNull()` | sqlserver | `functions.sqlserver.is-null@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testSqlServerLen()` | sqlserver | `functions.sqlserver.len@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testSqlServerDateAdd()` | sqlserver | `functions.sqlserver.date-add@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testSqlServerDateDiff()` | sqlserver | `functions.sqlserver.date-diff@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testConcatWsLiteral()` | oracle、sqlserver | `functions.common.concat-ws-literal@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAndSqlServerBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/OracleAndSqlServerBuiltinFunctionTest.php) | `testConcatWsBound()` | oracle | `functions.oracle.concat-ws-bound@thinkorm4` | 验收 |
| `non-requirement/` | [MySqlBuiltinFunctionTest.php](tests/thinkorm4/non-requirement/MySqlBuiltinFunctionTest.php) | `testConcatWsBound()` | mysql | `functions.mysql.concat-ws-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `non-requirement/` | [MySqlAnonymousBlockBoundaryTest.php](tests/thinkorm4/non-requirement/MySqlAnonymousBlockBoundaryTest.php) | `testMySqlStandaloneAnonymousBlockBoundary()` | mysql | `3.4.7@thinkorm4` | 验收：由验收入口选择方案中的子场景。 |
| `non-requirement/` | [OracleAnonymousBlockTest.php](tests/thinkorm4/non-requirement/OracleAnonymousBlockTest.php) | `testAnonymousBlockDml()` | oracle | `3.4.1@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAnonymousBlockTest.php](tests/thinkorm4/non-requirement/OracleAnonymousBlockTest.php) | `testAnonymousBlockSelectInto()` | oracle | `3.4.2@thinkorm4` | 验收 |
| `non-requirement/` | [OracleAnonymousBlockTest.php](tests/thinkorm4/non-requirement/OracleAnonymousBlockTest.php) | `testAnonymousBlockInputAndRoutineCalls()` | oracle | `3.4.3@thinkorm4` | 验收 |
| `non-requirement/` | [MultiResultReadTest.php](tests/thinkorm4/non-requirement/MultiResultReadTest.php) | `testReadTwoResultSets()` | mysql、oracle、sqlserver | `3.5.1@thinkorm4` | 单项运行 |
| `non-requirement/` | [MultiResultReadTest.php](tests/thinkorm4/non-requirement/MultiResultReadTest.php) | `testNestedProcedureResultSets()` | mysql、oracle、sqlserver | `3.5.4@thinkorm4` | 单项运行 |
| `non-requirement/` | [SqlServerStatementBatchTest.php](tests/thinkorm4/non-requirement/SqlServerStatementBatchTest.php) | `testSqlServerBatchDmlAndVariables()` | sqlserver | `3.4.5@thinkorm4` | 验收 |
| `non-requirement/` | [SqlServerStatementBatchTest.php](tests/thinkorm4/non-requirement/SqlServerStatementBatchTest.php) | `testSqlServerBatchQueryWithVariable()` | sqlserver | `3.4.6@thinkorm4` | 单项运行 |
| `non-requirement/` | [SqlServerStatementBatchTest.php](tests/thinkorm4/non-requirement/SqlServerStatementBatchTest.php) | `testSqlServerBatchBoundInput()` | sqlserver | `edge.batch.bound-input@thinkorm4` | 单项运行 |
| `non-requirement/` | [IndependentSqlStatementsTest.php](tests/thinkorm4/non-requirement/IndependentSqlStatementsTest.php) | `testReadTwoIndependentSelectStatements()` | mysql、oracle、sqlserver | `coverage.batch.independent-select@thinkorm4` | 单项运行 |
| `non-requirement/` | [IndependentSqlStatementsTest.php](tests/thinkorm4/non-requirement/IndependentSqlStatementsTest.php) | `testExecuteTwoIndependentInsertStatements()` | mysql、oracle | `coverage.batch.independent-insert@thinkorm4` | 单项运行 |
| `non-requirement/` | [IndependentSqlStatementsTest.php](tests/thinkorm4/non-requirement/IndependentSqlStatementsTest.php) | `testExecuteTwoIndependentInsertStatements()` | sqlserver | `coverage.batch.independent-insert@thinkorm4` | 验收 |
