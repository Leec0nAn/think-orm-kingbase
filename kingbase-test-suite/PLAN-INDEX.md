# ThinkORM 4 测试方案用例索引

索引按测试方案 v0.88 的功能和测试点整理；v0.89 补齐了源码导航。
本文件中的源码链接和运行命令均相对于本分支的 `kingbase-test-suite/`。

先按 [测试环境说明](README.md) 配置，再从下表选择模式和用例编号。以下两条命令是可直接运行的示例。
「验收」使用 `--delivery`；「单项运行」不带 `--delivery`，不会计入默认验收。
单项运行包含基础类型的独立验证或兼容性限制复现；出现限制或失败时请以日志和实际数据为准。

```bash
php runners/run_phpunit.php --run --delivery --framework thinkorm4 --mode mysql --case '2.1.1@thinkorm4'
php runners/run_phpunit.php --run --framework thinkorm4 --mode sqlserver --case 'coverage.basic-types.sqlserver.datetimeoffset@thinkorm4'
```

模式使用 `mysql`、`oracle` 或 `sqlserver`。若只想核对清单，将 `--run` 改成 `--list`，不会访问数据库。

方案中汇总列出的「原框架功能测试」，可用 `--list --delivery --group core` 查看验收方法；去掉 `--delivery` 可查看包括单项验证在内的完整清单。

## 框架接入

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `framework-access/` | [DriverLoadingTest.php](tests/thinkorm4/framework-access/DriverLoadingTest.php) | `testLoadKingbaseDriver()` | mysql、oracle、sqlserver | `2.1.1@thinkorm4` | 验收 |

## 连接与会话

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testConnectDatabase()` | mysql、oracle、sqlserver | `2.2.1@thinkorm4` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testReuseConnection()` | mysql、oracle、sqlserver | `2.2.2@thinkorm4` | 验收 |
| `connection-session/` | [ConnectionLifecycleTest.php](tests/thinkorm4/connection-session/ConnectionLifecycleTest.php) | `testReconnectAfterClose()` | mysql、oracle、sqlserver | `2.2.3@thinkorm4` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkorm4/connection-session/ModeDetectionTest.php) | `testDetectModeAutomatically()` | mysql、oracle、sqlserver | `2.2.4@thinkorm4` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkorm4/connection-session/ModeDetectionTest.php) | `testAcceptMatchingMode()` | mysql、oracle、sqlserver | `2.2.5@thinkorm4` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkorm4/connection-session/ModeDetectionTest.php) | `testRejectInvalidMode()` | mysql、oracle、sqlserver | `2.2.6@thinkorm4` | 验收 |
| `connection-session/` | [ModeDetectionTest.php](tests/thinkorm4/connection-session/ModeDetectionTest.php) | `testRejectMismatchedMode()` | mysql、oracle、sqlserver | `2.2.7@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testCanonicalModeOverridesAlias()` | mysql、oracle、sqlserver | `edge.mode.canonical@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testAliasOverridesGenericMode()` | mysql、oracle、sqlserver | `edge.mode.alias@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testGenericModeAppliesWhenHigherModesAreBlank()` | mysql、oracle、sqlserver | `edge.mode.fallback@thinkorm4` | 验收 |
| `connection-session/` | [ModeConfigurationPriorityTest.php](tests/thinkorm4/connection-session/ModeConfigurationPriorityTest.php) | `testAutoOverridesLowerExplicitMode()` | mysql、oracle、sqlserver | `edge.mode.auto@thinkorm4` | 验收 |

## SQL生成与执行

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `sql-generation-execution/` | [MysqlAssociationSqlTest.php](tests/thinkorm4/sql-generation-execution/MysqlAssociationSqlTest.php) | `testMorphTypeLiteral()` | mysql | `2.3.1@thinkorm4` | 验收 |
| `sql-generation-execution/` | [ModelMorphTest.php](tests/thinkorm4/sql-generation-execution/ModelMorphTest.php) | `testMorphOne()` | mysql | `4.3.4::testMorphOne@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [ModelMorphTest.php](tests/thinkorm4/sql-generation-execution/ModelMorphTest.php) | `testMorphMany()` | mysql | `4.3.4::testMorphMany@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [ModelRelationSoftDeleteTest.php](tests/thinkorm4/sql-generation-execution/ModelRelationSoftDeleteTest.php) | `testMorphManyWithSoftDelete()` | mysql | `4.3.8::testMorphManyWithSoftDelete@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/oracle/` | [WriteTransactionTest.php](tests/thinkorm4/sql-generation-execution/oracle/WriteTransactionTest.php) | `testBatchInsertExplicitKeys()` | oracle | `thinkorm4.oracle.WriteTransactionTest::testBatchInsertExplicitKeys` | 验收 |
| `sql-generation-execution/` | [StreamQueryTest.php](tests/thinkorm4/sql-generation-execution/StreamQueryTest.php) | `testUnbufferedCursor()` | mysql | `4.4.2::testUnbufferedCursor@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `sql-generation-execution/` | [StreamQueryTest.php](tests/thinkorm4/sql-generation-execution/StreamQueryTest.php) | `testMySQLUnbufferedFeatures()` | mysql | `4.4.2::testMySQLUnbufferedFeatures@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |

## 元数据与主键

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/MysqlMetadataTest.php) | `testFieldNamesAndTypes()` | mysql | `2.4.1@thinkorm4` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/MysqlMetadataTest.php) | `testNullableFlags()` | mysql | `2.4.2@thinkorm4` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/MysqlMetadataTest.php) | `testDefaultValues()` | mysql | `2.4.3@thinkorm4` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkorm4/metadata-primary-key/OracleMetadataTest.php) | `testNullableFlags()` | oracle | `2.4.5@thinkorm4` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkorm4/metadata-primary-key/SqlsrvMetadataTest.php) | `testOriginalFieldStructure()` | sqlserver | `2.4.9@thinkorm4` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkorm4/metadata-primary-key/SqlsrvMetadataTest.php) | `testQualifiedSchemaSameNameTables()` | sqlserver | `2.4.10@thinkorm4` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkorm4/metadata-primary-key/SqlsrvMetadataTest.php) | `testDefaultSchemaSameNameTable()` | sqlserver | `2.4.11@thinkorm4` | 验收 |
| `metadata-primary-key/` | [SqlsrvMetadataTest.php](tests/thinkorm4/metadata-primary-key/SqlsrvMetadataTest.php) | `testUnknownTableReturnsNoFields()` | sqlserver | `adapter.metadata.sqlserver.unknown-table@thinkorm4` | 验收 |
| `metadata-primary-key/` | [MysqlMetadataTest.php](tests/thinkorm4/metadata-primary-key/MysqlMetadataTest.php) | `testPrimaryAndAutoIncrementFlags()` | mysql | `2.4.4@thinkorm4` | 验收 |
| `metadata-primary-key/` | [OracleMetadataTest.php](tests/thinkorm4/metadata-primary-key/OracleMetadataTest.php) | `testPrimaryKeyFlags()` | oracle | `2.4.6@thinkorm4` | 验收 |
| `metadata-primary-key/` | [OracleSequenceReturnTest.php](tests/thinkorm4/metadata-primary-key/OracleSequenceReturnTest.php) | `testSequenceInsertIdIsString()` | oracle | `2.4.8@thinkorm4` | 验收 |

## 事务与数据类型

| 用例包 | 测试类文件 | 方法 | 模式 | 用例编号 | 运行方式 |
| --- | --- | --- | --- | --- | --- |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkorm4/transaction-data-types/MysqlBinaryFieldTest.php) | `testBinaryValueWrite()` | mysql | `2.5.3@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlBinaryFieldTest.php](tests/thinkorm4/transaction-data-types/MysqlBinaryFieldTest.php) | `testBlobQueryReturnsBytes()` | mysql | `2.5.4@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlModelBooleanTest.php](tests/thinkorm4/transaction-data-types/MysqlModelBooleanTest.php) | `testBooleanToIntegerColumn()` | mysql | `2.5.5@thinkorm4` | 验收 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testBinaryRoundTrip()` | mysql | `coverage.basic-types.mysql.binary@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testVarbinaryRoundTrip()` | mysql | `coverage.basic-types.mysql.varbinary@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [MysqlBasicTypeRoundTripTest.php](tests/thinkorm4/transaction-data-types/MysqlBasicTypeRoundTripTest.php) | `testCharRoundTrip()` | mysql | `coverage.basic-types.mysql.char@thinkorm4` | 单项运行 |
| `transaction-data-types/` | [ResultTypeCompatibilityTest.php](tests/thinkorm4/transaction-data-types/ResultTypeCompatibilityTest.php) | `testMysqlScalarReturnTypes()` | mysql | `2.5.7@thinkorm4` | 验收 |
| `transaction-data-types/` | [ModelFieldTypeTest.php](tests/thinkorm4/transaction-data-types/ModelFieldTypeTest.php) | `testBasicTypeConversion()` | mysql | `4.2.7::testBasicTypeConversion@thinkorm4` | 验收：MySQL 原样核心用例需使用独立的 `ksuite_*` 测试库，见 README。 |
| `transaction-data-types/` | [MysqlUnsignedIntegerTest.php](tests/thinkorm4/transaction-data-types/MysqlUnsignedIntegerTest.php) | `testUnsignedIntegerBinding()` | mysql | `2.5.6@thinkorm4` | 验收 |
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
| `stored-programs-resultsets/` | [ProcedureQueryTest.php](tests/thinkorm4/stored-programs-resultsets/ProcedureQueryTest.php) | `testProcedureSingleResultSet()` | oracle | `3.1.7@thinkorm4` | 验收：由验收入口选择方案中的子场景。 |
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
| `stored-programs-resultsets/` | [MysqlJsonFunctionTest.php](tests/thinkorm4/stored-programs-resultsets/MysqlJsonFunctionTest.php) | `testBoundJsonFunctionArguments()` | mysql | `3.2.3@thinkorm4` | 单项运行：运行方案列出的全部 JSON 子场景；默认验收只选数组提取。 |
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
