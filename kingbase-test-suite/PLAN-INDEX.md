# ThinkORM 4 测试方案用例索引

按测试功能列出用例包、方法、适用模式和运行编号。
本文件中的源码链接和运行命令均相对于本分支的 `kingbase-test-suite/`。

先按 [测试环境说明](README.md) 配置，再从下表选择模式和用例编号。以下两条命令是可直接运行的示例。
「验收」使用 `--delivery`；「单项运行」不带 `--delivery`，不会计入默认验收。
单项运行包含基础类型的独立验证或兼容性限制复现；出现限制或失败时请以日志和实际数据为准。

```bash
php runners/run_phpunit.php --run --delivery --framework thinkorm4 --mode mysql --case 'adapter.entry.component-selection@thinkorm4'
php runners/run_phpunit.php --run --framework thinkorm4 --mode sqlserver --case 'coverage.basic-types.sqlserver.datetimeoffset@thinkorm4'
```

模式使用 `mysql`、`oracle` 或 `sqlserver`。若只想核对清单，将 `--run` 改成 `--list`，不会访问数据库。

方案中汇总列出的「原框架功能测试」，可用 `--list --delivery --group core` 查看验收方法；去掉 `--delivery` 可查看包括单项验证在内的完整清单。

## 框架接入

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `framework-access/` | [KingbaseEntryOperationsTest.php](tests/thinkorm4/framework-access/KingbaseEntryOperationsTest.php) | `testCrudThroughUnifiedEntry()` | mysql、oracle、sqlserver | `adapter.entry.crud@thinkorm4` | 验收 |
| `framework-access/` | [KingbaseEntryOperationsTest.php](tests/thinkorm4/framework-access/KingbaseEntryOperationsTest.php) | `testValueOptionThroughUnifiedEntry()` | mysql、oracle、sqlserver | `adapter.entry.value-option@thinkorm4` | 验收（参数转发，不连接数据库） |
| `framework-access/` | [KingbaseEntrySelectionTest.php](tests/thinkorm4/framework-access/KingbaseEntrySelectionTest.php) | `testResolvesModeSpecificComponent()` | mysql、oracle、sqlserver | `adapter.entry.component-selection@thinkorm4` | 验收 |

## 连接与会话

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testConnectDatabase()` | mysql、oracle、sqlserver | `2.2.1@thinkorm4` | 验收 |
| `connection-session/` | [KingbaseDsnGenerationTest.php](tests/thinkorm4/connection-session/KingbaseDsnGenerationTest.php) | `testActualKdbDsnGeneration()` | mysql、oracle、sqlserver | `adapter.connection.dsn@thinkorm4` | 验收 |
| `connection-session/` | [KingbaseConnectionFailureTest.php](tests/thinkorm4/connection-session/KingbaseConnectionFailureTest.php) | `testConnectorReportsUnreachableEndpoint()` | mysql | `adapter.connection.unreachable@thinkorm4` | 验收 |
| `connection-session/` | [KingbaseConnectionFailureTest.php](tests/thinkorm4/connection-session/KingbaseConnectionFailureTest.php) | `testProbeReportsUnreachableEndpoint()` | mysql | `adapter.connection.probe-unreachable@thinkorm4` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testReuseConnection()` | mysql、oracle、sqlserver | `2.2.2@thinkorm4` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testReconnectAfterClose()` | mysql、oracle、sqlserver | `2.2.3@thinkorm4` | 验收 |
| `framework-access/` | [KingbaseEntryOperationsTest.php](tests/thinkorm4/framework-access/KingbaseEntryOperationsTest.php) | `testTransactionAndReconnectThroughUnifiedEntry()` | mysql、oracle、sqlserver | `adapter.entry.transaction-reconnect@thinkorm4` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkorm4/connection-session/ModeDetectionTest.php) | `testRejectInvalidMode()` | mysql | `2.2.6@thinkorm4` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkorm4/connection-session/ModeDetectionTest.php) | `testRejectMismatchedMode()` | mysql、oracle、sqlserver | `2.2.7@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testCanonicalModeOverridesAlias()` | mysql、oracle、sqlserver | `edge.mode.canonical@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testAliasOverridesGenericMode()` | mysql、oracle、sqlserver | `edge.mode.alias@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testGenericModeAppliesWhenHigherModesAreBlank()` | mysql、oracle、sqlserver | `edge.mode.fallback@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testAutoOverridesLowerExplicitMode()` | mysql、oracle、sqlserver | `edge.mode.auto@thinkorm4` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testReconnectRejectsMismatchedServerMode()` | mysql、oracle、sqlserver | `adapter.connection.reconnect-mode-mismatch@thinkorm4` | 验收 |

## SQL生成与执行

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `sql-generation-execution/oracle/` | [OracleBlobBatchWriteTest.php](tests/thinkorm4/sql-generation-execution/oracle/OracleBlobBatchWriteTest.php) | `testInsertAllBindsBlobBytes()` | oracle | `adapter.oracle.batch-insert-blob@thinkorm4` | 验收 |
| `sql-generation-execution/oracle/` | [OracleBlobBatchWriteTest.php](tests/thinkorm4/sql-generation-execution/oracle/OracleBlobBatchWriteTest.php) | `testInsertAllByKeysBindsBlobBytes()` | oracle | `adapter.oracle.batch-insert-by-keys-blob@thinkorm4` | 验收 |
| `sql-generation-execution/` | [CursorResultTypeTest.php](tests/thinkorm4/sql-generation-execution/CursorResultTypeTest.php) | `testMysqlCursorPreservesBinaryAndFloatTypes()` | mysql | `adapter.result.mysql.cursor-types@thinkorm4` | 验收 |
| `sql-generation-execution/` | [CursorResultTypeTest.php](tests/thinkorm4/sql-generation-execution/CursorResultTypeTest.php) | `testSqlsrvCursorReturnsIntegerStrings()` | sqlserver | `adapter.result.sqlserver.cursor-types@thinkorm4` | 验收 |
| `sql-generation-execution/` | [DbTest.php](tests/thinkorm4/sql-generation-execution/DbTest.php) | `testWhereIn()` | mysql | `4.1.4::testWhereIn@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/oracle/` | [QueryExpressionTest.php](tests/thinkorm4/sql-generation-execution/oracle/QueryExpressionTest.php) | `testWhereIn()` | oracle | `thinkorm4.oracle.QueryExpressionTest::testWhereIn` | 验收 |
| `sql-generation-execution/oracle/` | [QueryExpressionTest.php](tests/thinkorm4/sql-generation-execution/oracle/QueryExpressionTest.php) | `testSelectProjection()` | oracle | `thinkorm4.oracle.QueryExpressionTest::testSelectProjection` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testInCondition()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testInCondition` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testFieldProjection()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testFieldProjection` | 验收 |
| `sql-generation-execution/` | [QueryBuilderAdvancedTest.php](tests/thinkorm4/sql-generation-execution/QueryBuilderAdvancedTest.php) | `testFieldAlias()` | mysql | `4.1.5::testFieldAlias@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [MysqlAssociationSqlTest.php](tests/thinkorm4/sql-generation-execution/MysqlAssociationSqlTest.php) | `testMorphTypeLiteral()` | mysql | `2.3.1@thinkorm4` | 验收 |
| `sql-generation-execution/` | [ModelMorphTest.php](tests/thinkorm4/sql-generation-execution/ModelMorphTest.php) | `testMorphOne()` | mysql | `4.3.4::testMorphOne@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [ModelMorphTest.php](tests/thinkorm4/sql-generation-execution/ModelMorphTest.php) | `testMorphMany()` | mysql | `4.3.4::testMorphMany@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [ModelRelationSoftDeleteTest.php](tests/thinkorm4/sql-generation-execution/ModelRelationSoftDeleteTest.php) | `testMorphManyWithSoftDelete()` | mysql | `4.3.8::testMorphManyWithSoftDelete@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [QueryBuilderAdvancedTest.php](tests/thinkorm4/sql-generation-execution/QueryBuilderAdvancedTest.php) | `testSimpleJoin()` | mysql | `4.1.5::testSimpleJoin@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [QueryBuilderAdvancedTest.php](tests/thinkorm4/sql-generation-execution/QueryBuilderAdvancedTest.php) | `testSubQuery()` | mysql | `4.1.5::testSubQuery@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/oracle/` | [AggregateJoinTest.php](tests/thinkorm4/sql-generation-execution/oracle/AggregateJoinTest.php) | `testInnerJoin()` | oracle | `thinkorm4.oracle.AggregateJoinTest::testInnerJoin` | 验收 |
| `sql-generation-execution/oracle/` | [AggregateJoinTest.php](tests/thinkorm4/sql-generation-execution/oracle/AggregateJoinTest.php) | `testSubQuery()` | oracle | `thinkorm4.oracle.AggregateJoinTest::testSubQuery` | 验收 |
| `sql-generation-execution/oracle/` | [AggregateJoinTest.php](tests/thinkorm4/sql-generation-execution/oracle/AggregateJoinTest.php) | `testGroupHaving()` | oracle | `thinkorm4.oracle.AggregateJoinTest::testGroupHaving` | 验收 |
| `sql-generation-execution/oracle/` | [AggregateJoinTest.php](tests/thinkorm4/sql-generation-execution/oracle/AggregateJoinTest.php) | `testUnionAll()` | oracle | `thinkorm4.oracle.AggregateJoinTest::testUnionAll` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testInnerJoin()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testInnerJoin` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testSubQuery()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testSubQuery` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testHaving()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testHaving` | 验收 |
| `sql-generation-execution/` | [MysqlUnorderedResultsTest.php](tests/thinkorm4/sql-generation-execution/MysqlUnorderedResultsTest.php) | `testAggregate()` | mysql | `regression.mysql.aggregate-unordered@thinkorm4` | 验收 |
| `sql-generation-execution/` | [MysqlQueryRegressionTest.php](tests/thinkorm4/sql-generation-execution/MysqlQueryRegressionTest.php) | `testUnionAllIncludesBothQueries()` | mysql | `regression.mysql.union-both-queries@thinkorm4` | 验收 |
| `sql-generation-execution/oracle/` | [OracleUnionBuilderTest.php](tests/thinkorm4/sql-generation-execution/oracle/OracleUnionBuilderTest.php) | `testUnionAllIncludesBothQueries()` | oracle | `regression.oracle.union-both-queries@thinkorm4` | 单项运行 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testUnion()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testUnion` | 单项运行 |
| `sql-generation-execution/` | [MysqlQueryRegressionTest.php](tests/thinkorm4/sql-generation-execution/MysqlQueryRegressionTest.php) | `testOrderedOffsetAndPage()` | mysql | `regression.mysql.ordered-offset-page@thinkorm4` | 验收 |
| `sql-generation-execution/oracle/` | [PaginationTest.php](tests/thinkorm4/sql-generation-execution/oracle/PaginationTest.php) | `testLimitOffset()` | oracle | `thinkorm4.oracle.PaginationTest::testLimitOffset` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testLimitOffset()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testLimitOffset` | 验收 |
| `sql-generation-execution/` | [SqlsrvPaginationTest.php](tests/thinkorm4/sql-generation-execution/SqlsrvPaginationTest.php) | `testPaginationWithOrder()` | sqlserver | `2.3.4@thinkorm4` | 验收 |
| `sql-generation-execution/` | [SqlsrvPaginationTest.php](tests/thinkorm4/sql-generation-execution/SqlsrvPaginationTest.php) | `testPaginationWithoutOrder()` | sqlserver | `2.3.5@thinkorm4` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkorm4/sql-generation-execution/oracle/WriteTransactionTest.php) | `testBatchInsertExplicitKeys()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testBatchInsertExplicitKeys` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkorm4/sql-generation-execution/oracle/WriteTransactionTest.php) | `testInsertExplicitPrimaryKey()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testInsertExplicitPrimaryKey` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkorm4/sql-generation-execution/oracle/WriteTransactionTest.php) | `testUpdateByCondition()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testUpdateByCondition` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkorm4/sql-generation-execution/oracle/WriteTransactionTest.php) | `testDeleteByPrimaryKey()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testDeleteByPrimaryKey` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkorm4/sql-generation-execution/oracle/WriteTransactionTest.php) | `testBatchInsertByKeys()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testBatchInsertByKeys` | 验收 |
| `sql-generation-execution/` | [ModelTest.php](tests/thinkorm4/sql-generation-execution/ModelTest.php) | `testCreate()` | mysql | `4.2.1::testCreate@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [ModelTest.php](tests/thinkorm4/sql-generation-execution/ModelTest.php) | `testUpdate()` | mysql | `4.2.1::testUpdate@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [ModelTest.php](tests/thinkorm4/sql-generation-execution/ModelTest.php) | `testDelete()` | mysql | `4.2.1::testDelete@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testModelCreate()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testModelCreate` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testUpdate()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testUpdate` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testDelete()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testDelete` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testBatchInsert()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testBatchInsert` | 验收 |
| `sql-generation-execution/` | [MysqlQueryRegressionTest.php](tests/thinkorm4/sql-generation-execution/MysqlQueryRegressionTest.php) | `testInsertAllWritesEveryRow()` | mysql | `regression.mysql.insert-all@thinkorm4` | 验收 |
| `sql-generation-execution/` | [ModeFixedFieldsBatchTest.php](tests/thinkorm4/sql-generation-execution/ModeFixedFieldsBatchTest.php) | `testInsertAllByKeysPreservesColumnOrder()` | mysql、sqlserver | `regression.batch.fixed-columns@thinkorm4` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkorm4/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testNamedBindingUsesNameRatherThanOrder()` | mysql、oracle、sqlserver | `edge.bind.order@thinkorm4` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkorm4/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testDistinctCaseParameterNames()` | mysql、oracle、sqlserver | `edge.bind.case@thinkorm4` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkorm4/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testQuestionNamedAndDollarMarkersInString()` | mysql、oracle、sqlserver | `edge.bind.literal@thinkorm4` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkorm4/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testMarkersInLineComment()` | mysql、oracle、sqlserver | `edge.bind.line-comment@thinkorm4` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkorm4/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testMarkersInBlockComment()` | mysql、oracle、sqlserver | `edge.bind.block-comment@thinkorm4` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkorm4/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testBoundArithmeticExpression()` | mysql、oracle、sqlserver | `edge.bind.arithmetic@thinkorm4` | 验收 |
| `sql-generation-execution/` | [ParameterBindingBoundaryTest.php](tests/thinkorm4/sql-generation-execution/ParameterBindingBoundaryTest.php) | `testRejectMissingNamedBinding()` | mysql、oracle、sqlserver | `regression.binding.missing-named@thinkorm4` | 验收 |
| `sql-generation-execution/` | [DbTest.php](tests/thinkorm4/sql-generation-execution/DbTest.php) | `testException()` | mysql | `4.1.4::testException@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkorm4/sql-generation-execution/oracle/WriteTransactionTest.php) | `testInvalidQuery()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testInvalidQuery` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testInvalidQuery()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testInvalidQuery` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testInsert()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testInsert` | 验收 |
| `sql-generation-execution/` | [StreamQueryTest.php](tests/thinkorm4/sql-generation-execution/StreamQueryTest.php) | `testUnbufferedCursor()` | mysql | `4.4.2::testUnbufferedCursor@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [StreamQueryTest.php](tests/thinkorm4/sql-generation-execution/StreamQueryTest.php) | `testMySQLUnbufferedFeatures()` | mysql | `4.4.2::testMySQLUnbufferedFeatures@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [StreamQueryTest.php](tests/thinkorm4/sql-generation-execution/StreamQueryTest.php) | `testBasicCursor()` | mysql | `4.4.2::testBasicCursor@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [DbTest.php](tests/thinkorm4/sql-generation-execution/DbTest.php) | `testColumn()` | mysql | `4.1.4::testColumn@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `metadata-primary-key/oracle/` | [ConnectionMetadataTest.php](tests/thinkorm4/metadata-primary-key/oracle/ConnectionMetadataTest.php) | `testExecuteQuery()` | oracle | `thinkorm4.oracle.ConnectionMetadataTest::testExecuteQuery` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testSelectAll()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testSelectAll` | 验收 |
| `sql-generation-execution/` | [ModeCursorReadTest.php](tests/thinkorm4/sql-generation-execution/ModeCursorReadTest.php) | `testCursorReadsOrderedRows()` | oracle、sqlserver | `regression.cursor.ordered-rows@thinkorm4` | 验收 |
| `sql-generation-execution/` | [ModeCursorReadTest.php](tests/thinkorm4/sql-generation-execution/ModeCursorReadTest.php) | `testCursorCanStopEarly()` | oracle、sqlserver | `regression.cursor.early-stop@thinkorm4` | 验收 |

## 元数据与主键

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/MysqlMetadataTest.php) | `testFullFieldTypesAndColumnComment()` | mysql | `adapter.metadata.mysql.full-field-structure@thinkorm4` | 验收 |
| `framework-access/` | [KingbaseEntryOperationsTest.php](tests/thinkorm4/framework-access/KingbaseEntryOperationsTest.php) | `testGeneratedIdThroughUnifiedEntry()` | mysql、oracle、sqlserver | `adapter.entry.generated-id@thinkorm4` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/MysqlMetadataTest.php) | `testQuotedAndExpressionDefaults()` | mysql | `adapter.metadata.mysql.default-expressions@thinkorm4` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/MysqlMetadataTest.php) | `testFieldNamesAndTypes()` | mysql | `2.4.1@thinkorm4` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/MysqlMetadataTest.php) | `testReadTableNames()` | mysql | `regression.metadata.mysql-tables@thinkorm4` | 验收 |
| `metadata-primary-key/oracle/` | [ConnectionMetadataTest.php](tests/thinkorm4/metadata-primary-key/oracle/ConnectionMetadataTest.php) | `testReadTableNames()` | oracle | `thinkorm4.oracle.ConnectionMetadataTest::testReadTableNames` | 验收 |
| `metadata-primary-key/oracle/` | [ConnectionMetadataTest.php](tests/thinkorm4/metadata-primary-key/oracle/ConnectionMetadataTest.php) | `testReadFieldNames()` | oracle | `thinkorm4.oracle.ConnectionMetadataTest::testReadFieldNames` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testGetTables()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testGetTables` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/MysqlMetadataTest.php) | `testNullableFlags()` | mysql | `2.4.2@thinkorm4` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/MysqlMetadataTest.php) | `testDefaultValues()` | mysql | `2.4.3@thinkorm4` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkorm4/metadata-primary-key/OracleMetadataTest.php) | `testNullableFlags()` | oracle | `2.4.5@thinkorm4` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkorm4/metadata-primary-key/OracleMetadataTest.php) | `testExplicitDefaultMetadata()` | oracle | `adapter.metadata.oracle-explicit-default@thinkorm4` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkorm4/metadata-primary-key/SqlsrvMetadataTest.php) | `testOriginalFieldStructure()` | sqlserver | `2.4.9@thinkorm4` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkorm4/metadata-primary-key/SqlsrvMetadataTest.php) | `testQualifiedSchemaSameNameTables()` | sqlserver | `2.4.10@thinkorm4` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkorm4/metadata-primary-key/SqlsrvMetadataTest.php) | `testQualifiedSchemaTableNameVariants()` | sqlserver | `adapter.metadata.sqlsrv.qualified-table-name-variants@thinkorm4` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkorm4/metadata-primary-key/SqlsrvMetadataTest.php) | `testDefaultSchemaSameNameTable()` | sqlserver | `2.4.11@thinkorm4` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkorm4/metadata-primary-key/SqlsrvMetadataTest.php) | `testUnknownTableReturnsNoFields()` | sqlserver | `adapter.metadata.sqlserver.unknown-table@thinkorm4` | 验收 |
| `metadata-primary-key/` | [SchemaMetadataTest.php](tests/thinkorm4/metadata-primary-key/SchemaMetadataTest.php) | `testQualifiedSchemaSameNameTables()` | mysql、oracle | `adapter.metadata.qualified-schema@thinkorm4` | 验收 |
| `metadata-primary-key/` | [SchemaMetadataTest.php](tests/thinkorm4/metadata-primary-key/SchemaMetadataTest.php) | `testDefaultSchemaSameNameTable()` | mysql、oracle | `adapter.metadata.current-schema@thinkorm4` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/MysqlMetadataTest.php) | `testPrimaryAndAutoIncrementFlags()` | mysql | `2.4.4@thinkorm4` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkorm4/metadata-primary-key/OracleMetadataTest.php) | `testPrimaryKeyFlags()` | oracle | `2.4.6@thinkorm4` | 验收 |
| `metadata-primary-key/` | [OracleSequenceReturnTest.php](tests/thinkorm4/metadata-primary-key/OracleSequenceReturnTest.php) | `testSequenceInsertIdIsString()` | oracle | `2.4.8@thinkorm4` | 验收 |
| `metadata-primary-key/` | [OracleSequenceReturnTest.php](tests/thinkorm4/metadata-primary-key/OracleSequenceReturnTest.php) | `testReadCurrvalFailureAfterSuccessfulInsert()` | oracle | `adapter.key.oracle-currval-failure@thinkorm4` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testPrimaryMetadata()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testPrimaryMetadata` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testIdentityMetadata()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testIdentityMetadata` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testIdentityReturn()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testIdentityReturn` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerAcceptedWritesTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerAcceptedWritesTest.php) | `testExplicitKeyWriteValues()` | sqlserver | `acceptance.sqlserver.explicit-key-write@thinkorm4` | 验收 |

## 事务与数据类型

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `transaction-data-types/` | [ResultValueColumnTest.php](tests/thinkorm4/transaction-data-types/ResultValueColumnTest.php) | `testMysqlValueReturnTypes()` | mysql | `adapter.result.mysql.value@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultValueColumnTest.php](tests/thinkorm4/transaction-data-types/ResultValueColumnTest.php) | `testMysqlColumnReturnTypes()` | mysql | `adapter.result.mysql.column@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultValueColumnTest.php](tests/thinkorm4/transaction-data-types/ResultValueColumnTest.php) | `testSqlsrvValueReturnTypes()` | sqlserver | `adapter.result.sqlserver.value@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultValueColumnTest.php](tests/thinkorm4/transaction-data-types/ResultValueColumnTest.php) | `testSqlsrvColumnReturnTypes()` | sqlserver | `adapter.result.sqlserver.column@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultValueColumnTest.php](tests/thinkorm4/transaction-data-types/ResultValueColumnTest.php) | `testValueAndColumnCacheTypes()` | mysql、sqlserver | `adapter.result.value-column-cache@thinkorm4` | 验收 |
| `transaction-data-types/` | [TransactionControlTest.php](tests/thinkorm4/transaction-data-types/TransactionControlTest.php) | `testTransactionCallbackCommit()` | mysql、oracle、sqlserver | `adapter.transaction.callback-commit@thinkorm4` | 验收 |
| `transaction-data-types/` | [TransactionControlTest.php](tests/thinkorm4/transaction-data-types/TransactionControlTest.php) | `testTransactionCallbackRollback()` | mysql、oracle、sqlserver | `adapter.transaction.callback-rollback@thinkorm4` | 验收 |
| `transaction-data-types/` | [TransactionControlTest.php](tests/thinkorm4/transaction-data-types/TransactionControlTest.php) | `testCommitTransaction()` | mysql、oracle、sqlserver | `2.5.1@thinkorm4` | 验收 |
| `transaction-data-types/` | [TransactionControlTest.php](tests/thinkorm4/transaction-data-types/TransactionControlTest.php) | `testRollbackTransaction()` | mysql、oracle、sqlserver | `2.5.2@thinkorm4` | 验收 |
| `transaction-data-types/` | [TransactionControlTest.php](tests/thinkorm4/transaction-data-types/TransactionControlTest.php) | `testMysqlFailedWriteRollback()` | mysql | `adapter.transaction.mysql-failed-write-rollback@thinkorm4` | 验收 |
| `transaction-data-types/` | [TransactionControlTest.php](tests/thinkorm4/transaction-data-types/TransactionControlTest.php) | `testOracleSavepointRollbackAndOuterCommit()` | oracle | `adapter.transaction.oracle-savepoint-rollback@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlTransactionRecoveryTest.php](tests/thinkorm4/transaction-data-types/MysqlTransactionRecoveryTest.php) | `testSavepointRollbackAndOuterTransaction()` | mysql | `regression.mysql.tx.savepoint@thinkorm4` | 验收 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkorm4/sql-generation-execution/oracle/WriteTransactionTest.php) | `testRollbackOnDuplicateKey()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testRollbackOnDuplicateKey` | 验收 |
| `sql-generation-execution/sqlserver/` | [SqlServerCoreTest.php](tests/thinkorm4/sql-generation-execution/sqlserver/SqlServerCoreTest.php) | `testFailedWriteRollback()` | sqlserver | `thinkorm4.sqlserver.SqlServerCoreTest::testFailedWriteRollback` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkorm4/transaction-data-types/MysqlBinaryFieldTest.php) | `testBinaryValueWrite()` | mysql | `2.5.3@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkorm4/transaction-data-types/MysqlBinaryFieldTest.php) | `testBlobQueryReturnsBytes()` | mysql | `2.5.4@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkorm4/transaction-data-types/MysqlBinaryFieldTest.php) | `testTinyBlobBoundRoundTrip()` | mysql | `adapter.mysql.tinyblob-roundtrip@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkorm4/transaction-data-types/MysqlBinaryFieldTest.php) | `testMediumBlobBoundRoundTrip()` | mysql | `adapter.mysql.mediumblob-roundtrip@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkorm4/transaction-data-types/MysqlBinaryFieldTest.php) | `testLongBlobBoundRoundTrip()` | mysql | `adapter.mysql.longblob-roundtrip@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlModelBooleanTest.php](tests/thinkorm4/transaction-data-types/MysqlModelBooleanTest.php) | `testBooleanToIntegerColumn()` | mysql | `2.5.5@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testBinaryRoundTrip()` | mysql | `coverage.basic-types.mysql.binary@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testVarbinaryRoundTrip()` | mysql | `coverage.basic-types.mysql.varbinary@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testCharRoundTrip()` | mysql | `coverage.basic-types.mysql.char@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkorm4/transaction-data-types/ResultTypeCompatibilityTest.php) | `testMysqlScalarReturnTypes()` | mysql | `2.5.7@thinkorm4` | 验收 |
| `transaction-data-types/` | [ModelFieldTypeTest.php](tests/thinkorm4/transaction-data-types/ModelFieldTypeTest.php) | `testBasicTypeConversion()` | mysql | `4.2.7::testBasicTypeConversion@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `transaction-data-types/` | [MysqlUnsignedIntegerTest.php](tests/thinkorm4/transaction-data-types/MysqlUnsignedIntegerTest.php) | `testUnsignedIntegerBinding()` | mysql | `2.5.6@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlNumericResultTest.php](tests/thinkorm4/transaction-data-types/MysqlNumericResultTest.php) | `testBitAndUnsignedQueryResultTypes()` | mysql | `adapter.mysql.bit-unsigned-return@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlNumericResultTest.php](tests/thinkorm4/transaction-data-types/MysqlNumericResultTest.php) | `testBitBoundWriteRoundTrip()` | mysql | `adapter.mysql.bit-bound-write@thinkorm4` | 单项运行：保留失败记录 |
| `transaction-data-types/` | [MysqlNumericResultTest.php](tests/thinkorm4/transaction-data-types/MysqlNumericResultTest.php) | `testSinglePrecisionColumnRounding()` | mysql | `adapter.mysql.float-column-rounding@thinkorm4` | 验收 |
| `transaction-data-types/` | [OracleBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/OracleBasicTypeRoundTripTest.php) | `testCharRoundTrip()` | oracle | `coverage.basic-types.oracle.char@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [OracleBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/OracleBasicTypeRoundTripTest.php) | `testTimestampRoundTrip()` | oracle | `coverage.basic-types.oracle.timestamp@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [OracleBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/OracleBasicTypeRoundTripTest.php) | `testTimestampWithTimeZoneRoundTrip()` | oracle | `coverage.basic-types.oracle.timestamp-with-time-zone@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkorm4/transaction-data-types/ResultTypeCompatibilityTest.php) | `testOracleResultValues()` | oracle | `acceptance.oracle.result-values@thinkorm4` | 验收 |
| `transaction-data-types/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/SqlServerBasicTypeRoundTripTest.php) | `testBinaryRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.binary@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/SqlServerBasicTypeRoundTripTest.php) | `testVarbinaryRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.varbinary@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/SqlServerBasicTypeRoundTripTest.php) | `testCharRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.char@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/SqlServerBasicTypeRoundTripTest.php) | `testVarcharRoundTrip()` | sqlserver | `coverage.basic-types.sqlserver.varchar@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [SqlServerBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/SqlServerBasicTypeRoundTripTest.php) | `testDateTimeOffsetDeclarationPrecisions()` | sqlserver | `coverage.basic-types.sqlserver.datetimeoffset@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkorm4/transaction-data-types/ResultTypeCompatibilityTest.php) | `testSqlsrvDefaultIntegerReturn()` | sqlserver | `2.5.9@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkorm4/transaction-data-types/ResultTypeCompatibilityTest.php) | `testSqlsrvExplicitNumericFetch()` | sqlserver | `2.5.10@thinkorm4` | 验收 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkorm4/transaction-data-types/ResultTypeCompatibilityTest.php) | `testSqlsrvScalarReturnTypes()` | sqlserver | `adapter.sqlsrv.scalar-return@thinkorm4` | 验收 |

## 非需求模块

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `stored-programs-resultsets/` | [ProcedureCallTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureCallTest.php) | `testProcedureWithoutParameters()` | mysql、oracle、sqlserver | `3.1.1@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureCallTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureCallTest.php) | `testProcedureInputParameters()` | mysql、oracle、sqlserver | `3.1.2@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureCallTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureCallTest.php) | `testProcedureRepeatedCalls()` | mysql、oracle、sqlserver | `3.1.3@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureDmlTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureDmlTest.php) | `testProcedureInsertRecord()` | mysql、oracle、sqlserver | `3.1.4@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureDmlTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureDmlTest.php) | `testProcedureUpdateRecord()` | mysql、oracle、sqlserver | `3.1.5@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureDmlTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureDmlTest.php) | `testProcedureDeleteRecord()` | mysql、oracle、sqlserver | `3.1.6@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureErrorTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureErrorTest.php) | `testInvalidProcedureCall()` | mysql、oracle、sqlserver | `3.1.14@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureErrorTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureErrorTest.php) | `testProcedureInternalSqlError()` | mysql、oracle | `3.1.15@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureErrorTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureErrorTest.php) | `testProcedureInternalSqlError()` | sqlserver | `3.1.15@thinkorm4` | 单项运行 |
| `stored-programs-resultsets/` | [ProcedureNestedCallTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureNestedCallTest.php) | `testTwoLevelProcedureWrites()` | mysql、oracle、sqlserver | `3.1.10@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureNestedCallTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureNestedCallTest.php) | `testThreeLevelProcedureWrites()` | mysql、oracle、sqlserver | `3.1.11@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureParameterTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureParameterTest.php) | `testProcedureOutParameter()` | mysql、oracle | `3.1.8@thinkorm4` | 验收：由验收入口选择方案中的子场景。 |
| `stored-programs-resultsets/` | [ProcedureParameterTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureParameterTest.php) | `testProcedureInOutParameter()` | mysql、oracle | `3.1.9@thinkorm4` | 验收：由验收入口选择方案中的子场景。 |
| `stored-programs-resultsets/` | [ProcedureParameterTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureParameterTest.php) | `testSqlServerOutputValueStored()` | sqlserver | `coverage.procedure.sqlserver-output-value-stored@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureParameterTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureParameterTest.php) | `testSqlServerInOutValueStored()` | sqlserver | `coverage.procedure.sqlserver-inout-value-stored@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureQueryTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureQueryTest.php) | `testProcedureSingleResultSet()` | oracle | `3.1.7@thinkorm4` | 验收：由验收入口选择方案中的子场景。 |
| `stored-programs-resultsets/` | [ProcedureQueryTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureQueryTest.php) | `testProcedureReadsAndWritesResult()` | mysql、sqlserver | `coverage.procedure.read-then-write@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureTransactionTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureTransactionTest.php) | `testCommitProcedureWrites()` | mysql、oracle、sqlserver | `3.1.12@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [ProcedureTransactionTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureTransactionTest.php) | `testRollbackProcedureWrites()` | mysql、oracle、sqlserver | `3.1.13@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlProcedureInputBindingTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlProcedureInputBindingTest.php) | `testMysqlCallBindsNamedInputs()` | mysql | `edge.proc.mysql-named@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlProcedureInputBindingTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlProcedureInputBindingTest.php) | `testMysqlCallBindsPositionalInputs()` | mysql | `edge.proc.mysql-positional@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlProcedureInputBindingTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlProcedureInputBindingTest.php) | `testMysqlCallIgnoresHashComment()` | mysql | `edge.proc.mysql-comments@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [OracleProcedureInputBindingTest.php](tests/thinkorm4/stored-programs-resultsets/OracleProcedureInputBindingTest.php) | `testOracleCallBindsNamedInputs()` | oracle | `edge.proc.oracle-named@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [SqlServerProcedureInputBindingTest.php](tests/thinkorm4/stored-programs-resultsets/SqlServerProcedureInputBindingTest.php) | `testSqlServerExecBindsNamedInputs()` | sqlserver | `edge.proc.sqlserver-named@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/CustomFunctionTest.php) | `testCreateAndCallCustomFunction()` | mysql、oracle、sqlserver | `3.3.1@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/CustomFunctionTest.php) | `testCustomFunctionInQuery()` | mysql、oracle、sqlserver | `3.3.2@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/CustomFunctionTest.php) | `testCustomFunctionInWrite()` | mysql、oracle、sqlserver | `3.3.3@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [CustomFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/CustomFunctionTest.php) | `testProcedureCallsCustomFunction()` | mysql、oracle、sqlserver | `3.3.4@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlJsonFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlJsonFunctionTest.php) | `testJsonInsertQuery()` | mysql | `3.2.1@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlJsonFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlJsonFunctionTest.php) | `testJsonInsertUpdate()` | mysql | `3.2.2@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testJsonModifyLiteral()` | sqlserver | `functions.sqlserver.json-modify-literal@thinkorm4` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testJsonModifyLiteralUpdate()` | sqlserver | `functions.sqlserver.json-modify-literal-update@thinkorm4` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testJsonModifyBoundUpdate()` | sqlserver | `functions.sqlserver.json-modify-bound-update@thinkorm4` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testJsonValueLiteral()` | sqlserver | `functions.sqlserver.json-value-literal@thinkorm4` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testJsonValueColumn()` | sqlserver | `functions.sqlserver.json-value-column@thinkorm4` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testIsJsonValid()` | sqlserver | `functions.sqlserver.isjson-valid@thinkorm4` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [SqlServerJsonFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/SqlServerJsonFunctionTest.php) | `testIsJsonInvalid()` | sqlserver | `functions.sqlserver.isjson-invalid@thinkorm4` | 单项运行：调用报 `42883` |
| `stored-programs-resultsets/` | [MysqlJsonFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlJsonFunctionTest.php) | `testBoundJsonFunctionArguments()` | mysql | `3.2.3@thinkorm4` | 验收：构造 JSON 数组并读取元素。 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testFindInSetLiteral()` | mysql | `functions.mysql.find-in-set-literal@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testFindInSetBound()` | mysql | `functions.mysql.find-in-set-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonSetLiteral()` | mysql | `functions.mysql.json-set-literal@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonSetBound()` | mysql | `functions.mysql.json-set-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonInsertBound()` | mysql | `functions.mysql.json-insert-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonReplaceLiteral()` | mysql | `functions.mysql.json-replace-literal@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonReplaceBound()` | mysql | `functions.mysql.json-replace-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonObjectLiteral()` | mysql | `functions.mysql.json-object-literal@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonObjectBound()` | mysql | `functions.mysql.json-object-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonArrayLiteral()` | mysql | `functions.mysql.json-array-literal@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testJsonArrayBound()` | mysql | `functions.mysql.json-array-bound@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testConcatLiteral()` | mysql | `functions.mysql.concat-literal@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testConcatBound()` | mysql | `functions.mysql.concat-bound@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testConcatWsLiteral()` | mysql | `functions.mysql.concat-ws-literal@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testConcatLiteral()` | oracle、sqlserver | `functions.common.concat-literal@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testConcatBound()` | oracle、sqlserver | `functions.common.concat-bound@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testJsonArrayLiteral()` | oracle | `functions.oracle.json-array-literal@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testJsonArrayBound()` | oracle | `functions.oracle.json-array-bound@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testOracleNvl()` | oracle | `functions.oracle.nvl@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testOracleDecode()` | oracle | `functions.oracle.decode@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testOracleToChar()` | oracle | `functions.oracle.to-char@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testOracleAddMonths()` | oracle | `functions.oracle.add-months@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testSqlServerIsNull()` | sqlserver | `functions.sqlserver.is-null@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testSqlServerLen()` | sqlserver | `functions.sqlserver.len@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testSqlServerDateAdd()` | sqlserver | `functions.sqlserver.date-add@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testSqlServerDateDiff()` | sqlserver | `functions.sqlserver.date-diff@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testConcatWsLiteral()` | oracle、sqlserver | `functions.common.concat-ws-literal@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [BuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/BuiltinFunctionTest.php) | `testConcatWsBound()` | oracle | `functions.oracle.concat-ws-bound@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MysqlBuiltinFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlBuiltinFunctionTest.php) | `testConcatWsBound()` | mysql | `functions.mysql.concat-ws-bound@thinkorm4` | 单项运行：绑定文本参数报 `42P18` |
| `stored-programs-resultsets/` | [MysqlAnonymousBlockBoundaryTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlAnonymousBlockBoundaryTest.php) | `testMysqlStandaloneAnonymousBlockBoundary()` | mysql | `3.4.7@thinkorm4` | 验收：由验收入口选择方案中的子场景。 |
| `stored-programs-resultsets/` | [OracleAnonymousBlockTest.php](tests/thinkorm4/stored-programs-resultsets/OracleAnonymousBlockTest.php) | `testAnonymousBlockDml()` | oracle | `3.4.1@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [OracleAnonymousBlockTest.php](tests/thinkorm4/stored-programs-resultsets/OracleAnonymousBlockTest.php) | `testAnonymousBlockSelectInto()` | oracle | `3.4.2@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [OracleAnonymousBlockTest.php](tests/thinkorm4/stored-programs-resultsets/OracleAnonymousBlockTest.php) | `testAnonymousBlockInputAndRoutineCalls()` | oracle | `3.4.3@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [MultiResultReadTest.php](tests/thinkorm4/stored-programs-resultsets/MultiResultReadTest.php) | `testReadTwoResultSets()` | mysql、oracle、sqlserver | `3.5.1@thinkorm4` | 单项运行 |
| `stored-programs-resultsets/` | [MultiResultReadTest.php](tests/thinkorm4/stored-programs-resultsets/MultiResultReadTest.php) | `testNestedProcedureResultSets()` | mysql、oracle、sqlserver | `3.5.4@thinkorm4` | 单项运行 |
| `stored-programs-resultsets/` | [SqlServerStatementBatchTest.php](tests/thinkorm4/stored-programs-resultsets/SqlServerStatementBatchTest.php) | `testSqlServerBatchDmlAndVariables()` | sqlserver | `3.4.5@thinkorm4` | 验收 |
| `stored-programs-resultsets/` | [SqlServerStatementBatchTest.php](tests/thinkorm4/stored-programs-resultsets/SqlServerStatementBatchTest.php) | `testSqlServerBatchQueryWithVariable()` | sqlserver | `3.4.6@thinkorm4` | 单项运行 |
| `stored-programs-resultsets/` | [SqlServerStatementBatchTest.php](tests/thinkorm4/stored-programs-resultsets/SqlServerStatementBatchTest.php) | `testSqlServerBatchBoundInput()` | sqlserver | `edge.batch.bound-input@thinkorm4` | 单项运行 |
| `stored-programs-resultsets/` | [IndependentSqlStatementsTest.php](tests/thinkorm4/stored-programs-resultsets/IndependentSqlStatementsTest.php) | `testReadTwoIndependentSelectStatements()` | mysql、oracle、sqlserver | `coverage.batch.independent-select@thinkorm4` | 单项运行 |
| `stored-programs-resultsets/` | [IndependentSqlStatementsTest.php](tests/thinkorm4/stored-programs-resultsets/IndependentSqlStatementsTest.php) | `testExecuteTwoIndependentInsertStatements()` | mysql、oracle | `coverage.batch.independent-insert@thinkorm4` | 单项运行 |
| `stored-programs-resultsets/` | [IndependentSqlStatementsTest.php](tests/thinkorm4/stored-programs-resultsets/IndependentSqlStatementsTest.php) | `testExecuteTwoIndependentInsertStatements()` | sqlserver | `coverage.batch.independent-insert@thinkorm4` | 验收 |
