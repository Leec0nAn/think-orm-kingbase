# ThinkORM 4 KingbaseES 测试

本目录为 ThinkORM 4 的独立测试工程，测试代码不替换正式源码。默认加载上一级 Git 仓库中的适配源码，分别访问 KingbaseES 的 MySQL、Oracle、SQL Server 兼容实例。

## 环境准备

- Linux，PHP 8.0 NTS，以及本项目指定版本的 PDO_KDB 和匹配客户端库。
- PHPUnit 9.6.34，以及对应 PHP 的 DOM、XML、XMLWriter、mbstring、Tokenizer、Phar 扩展。
- GNU `timeout`，专用测试数据库及创建、读写、清理测试对象所需权限。

不要向业务数据库执行本工程用例。部分用例会创建、清空和删除测试表；完整执行由下述入口选择隔离测试范围。

在父仓库执行 `composer install` 准备依赖。本分支默认从父仓库读取 `src/`、`stubs/` 和 `vendor/`；若依赖放在别处，将 `config/source-paths.example.json` 复制为 `config/source-paths.json` 后修改 `deps`。MySQL 原样核心用例使用本轮独有的 `ksuite_*` 隔离库；三模式批量入口会自动创建该库并保留。

## 本地配置

在本目录执行：

```bash
cp config/targets.example.json config/local.json
```

编辑 `config/local.json`，填写 `kingbase_mysql`、`kingbase_oracle`、`kingbase_sqlserver` 三组测试连接。每组的主机、端口、数据库、账号及口令须对应实际兼容实例；不要将真实连接配置提交到 Git。

默认使用本机 PHP 8.0 的 ini 配置。PHP 可执行文件不在默认命令 `php8.0` 时，通过 `KS_TEST_PHP80_BIN` 指定其路径。

PHPUnit 默认位置为 `runtime/installed/phpunit/phpunit-9.6.34.phar`；也可用 `KS_PHPUNIT9_PHAR` 指向已安装的 PHAR。

已有独立运行时时，可设置 `KS_TEST_RUNTIME_PATH`。该目录需包含 `ini/php80/` 与 `installed/php80/`，其中保存适用于 PHP 8.0 的 ini、PDO_KDB 和客户端库。只有显式设置此变量，包装脚本才切换到独立 ini 和动态库目录；未设置时继续使用本机配置。

## 执行测试

以下命令均在仓库的 `kingbase-test-suite/` 目录执行。主入口使用 PHP 启动器，再按框架选择 PHP 8.0 与 PHPUnit 9.6.34；不要直接用系统 PHP 执行业务测试类文件。

按测试方案查找用例时，打开 [PLAN-INDEX.md](PLAN-INDEX.md)，该索引列出了用例包、源码文件、方法、模式和执行编号，并区分默认验收与单项运行。

列出本框架的交付用例，不连接数据库：

```bash
php runners/run_phpunit.php --list --delivery --framework thinkorm4
```

运行本框架全部三种兼容模式：

```bash
php runners/run_delivery_matrix.php
```

单独运行 Oracle 或 SQL Server 模式：

```bash
php runners/run_phpunit.php --run --delivery --framework thinkorm4 --mode oracle
php runners/run_phpunit.php --run --delivery --framework thinkorm4 --mode sqlserver
```

按测试类或方法运行，例如核对 MySQL 模式连接：

```bash
php runners/run_phpunit.php --run --delivery --framework thinkorm4 --mode mysql --class ConnectionLifecycleTest
php runners/run_phpunit.php --run --delivery --framework thinkorm4 --mode mysql --class ConnectionLifecycleTest --method testConnectDatabase
```

`--delivery` 按交付清单选择用例。需要单独复现未纳入交付统计的限制或补充场景时，去掉该参数，并明确指定测试类、方法和模式。例如：

```bash
php runners/run_phpunit.php --run --framework thinkorm4 --mode sqlserver --class IndependentSqlStatementsTest
```

运行输出给出逐用例日志和结果目录。`LIMITATION`、`BLOCKED`、不适用与失败分别记录，不应作为通过；接口返回值与实际存值按各用例独立核对。

## VS Code

打开当前仓库中的 `kingbase-test-suite/` 子目录，从“终端 → 运行任务”选择相应任务。任务与上述命令使用相同入口；不需要启动 Web 服务。远程环境下，先连接测试机再打开该目录。

## 文件边界

本框架用例位于 `tests/thinkorm4/`；`tests/support/`、`fixtures/` 和清单提供运行辅助。正式源码来自父仓库，框架基础代码及依赖的路径按前文配置。

本地 `config/local.json`、`config/source-paths.json`、`runtime/installed/` 和运行生成的 `results/` 不提交。不要将个人连接配置、历史日志、数据库数据目录或驱动安装包加入测试分支。
