# ThinkORM 4 KingbaseES 测试

本目录为 ThinkORM 4 的独立测试工程，测试代码不替换正式源码。默认加载上一级 Git 仓库中的适配源码，分别访问 KingbaseES 的 MySQL、Oracle、SQL Server 兼容实例。

## 运行环境

本测试工程使用 Linux 和 PHP 8.0 NTS。按[正式分支的安装指南](https://github.com/Leec0nAn/think-orm-kingbase/blob/feat/kingbase/docs/KingbaseES%E8%BF%9E%E6%8E%A5%E9%85%8D%E7%BD%AE%E6%8C%87%E5%8D%97.md)准备匹配的 PDO_KDB 扩展及客户端库，并在所用 PHP 的配置中启用扩展。执行入口还需要 GNU `timeout`。

## 准备 PHPUnit

使用 PHPUnit 9.6.34。确认该 PHP 已启用 DOM、XML、XMLWriter、mbstring、Tokenizer 和 Phar 扩展。在 `kingbase-test-suite/` 目录执行以下命令；下载前先确认 `runtime/installed/phpunit/` 目录已存在，如未创建，可在 VS Code 文件树中新建该目录。

```bash
curl -fL https://phar.phpunit.de/phpunit-9.6.34.phar \
  -o runtime/installed/phpunit/phpunit-9.6.34.phar
```

下载后，执行 `runners/php80 runtime/installed/phpunit/phpunit-9.6.34.phar --version`，确认 PHPUnit 版本。

已有同版本的 PHAR 时，可以用 `KS_PHPUNIT9_PHAR` 指定文件路径。测试默认调用 `php8.0`；如需指定 PHP 的安装路径，设置 `KS_TEST_PHP80_BIN`。仅在需要单独指定 ini 和动态库时，设置 `KS_TEST_RUNTIME_PATH`，其下应包含 `ini/php80/` 与 `installed/php80/`。

## 配置测试工程

在仓库根目录执行 `composer install` 安装依赖。测试直接使用仓库里的源码；如果依赖装在默认的 `vendor/` 下，不需要修改 `config/source-paths.json`。只有将依赖装到其他目录时，才需要设置里面的 `deps`。

`config/source-paths.json` 支持绝对路径；相对路径以 `kingbase-test-suite/` 为起点。

按 `config/local.jsonc` 中的行尾注释填写专用测试库的主机、端口、库名、账号和密码。三组连接分别是 `kingbase_mysql`、`kingbase_oracle` 和 `kingbase_sqlserver`；执行全部交付用例前应配齐。直接编辑文件，不需要复制或改名。

仅使用具有创建、读写和清理测试对象权限的专用测试库，勿连接业务数据库。

完整运行 MySQL 用例时，测试账号还需具备创建隔离测试库的权限。批量运行任务会自动创建独立的 `ksuite_*` 测试库。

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

在 VS Code 中打开仓库下的 `kingbase-test-suite/`，选择「终端 → 运行任务」。「金仓测试：运行全部交付用例」执行三种兼容模式；要运行某个测试类，选择「金仓测试：运行指定测试类」，按提示选择模式并填写类名。不需要启动 Web 服务。

## 文件边界

本框架用例位于 `tests/thinkorm4/`；`tests/support/`、`fixtures/` 和清单提供运行辅助。正式源码来自父仓库，框架基础代码及依赖的路径按前文配置。

不要将填写后的数据库连接信息、个人绝对路径、运行时文件、测试结果、数据库数据或驱动安装包提交到 Git。
