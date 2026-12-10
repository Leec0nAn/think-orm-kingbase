# ThinkORM 4 KingbaseES 测试

本目录为 ThinkORM 4 的独立测试工程，测试代码不替换正式源码。默认加载上一级 Git 仓库中的适配源码，分别访问 KingbaseES 的 MySQL、Oracle、SQL Server 兼容实例。

## 运行环境

本测试工程使用 **Linux x86_64 和 PHP 8.0 NTS**。使用 `test/kingbase-integration` 分支，在 VS Code 打开 `kingbase-test-suite/` 目录和集成终端。以下配置和执行命令都在该目录进行，不需要切换目录。

准备以下版本的金仓专用测试库。数据库服务端在测试工程之外部署，服务端安装包不放进测试工程。

| 兼容模式 | KingbaseES 服务端版本 |
| --- | --- |
| MySQL | `V009R003C018PS008` |
| Oracle | `V009R002C016PS003` |
| SQL Server | `V009R004C019` |

### 1. 安装 PHP 命令行环境

安装 PHP 8.0 CLI 及 PHPUnit 所需的 PHP 扩展。如果使用 Debian 或 Ubuntu，且已配置提供 PHP 8.0 的软件源，可执行：

```bash
sudo apt update
sudo apt install php8.0-cli php8.0-xml php8.0-mbstring coreutils curl unzip
```

如软件源不提供该版本，请使用适合测试环境的软件源，或参考 [PHP 的 Linux 安装说明](https://www.php.net/manual/zh/install.unix.php)安装对应版本，不要改用其他 PHP 版本。将 `PHP_BIN` 设置为测试使用的 PHP 命令或可执行文件路径，后续安装和检查使用同一个终端：

```bash
PHP_BIN=php8.0
"$PHP_BIN" -v
"$PHP_BIN" -i | grep '^Thread Safety'
uname -m
timeout --version
```

PHP 主次版本应为 8.0，`Thread Safety` 应为 `disabled`（NTS），CPU 架构应为 `x86_64`。

### 2. 安装 PDO_KDB 扩展和客户端库

使用 KingbaseES V9 Linux x86_64 PHP 8.0 NTS 驱动包 `KingbaseES_V9_X64_Linux_PHP_NTS_8.0.tar`。压缩包可放在任意位置，只需将解出的 `pdo_kdb.so` 和 `libkci.so.5` 一并放到测试工程的 `runtime/installed/php80/`。如果将 TAR 放在 `runtime/packages/`，可在创建好这两个目录后执行：

```bash
tar -xf runtime/packages/KingbaseES_V9_X64_Linux_PHP_NTS_8.0.tar \
  -C runtime/installed/php80/ --strip-components=1 \
  KingbaseES_V9_X64_Linux_PHP_NTS_8.0/pdo_kdb.so \
  KingbaseES_V9_X64_Linux_PHP_NTS_8.0/libkci.so.5
```

核对解包后的两个文件，避免混用其他版本的驱动或客户端库：

```bash
sha256sum -c <<'CHECKSUMS'
ff3fcc51bb3f28e4ca63a9064b87aa237e5a954e8e8556d5defe3b1b4f55b255  runtime/installed/php80/pdo_kdb.so
0a242ddc4fe55728ddd5966d3d158aa9b1bc5db4d36a9ca651d13177e503a3ff  runtime/installed/php80/libkci.so.5
CHECKSUMS
ldd runtime/installed/php80/pdo_kdb.so
```

两个文件的校验都应通过；同名包若校验不符，需向驱动提供方获取匹配版本。`ldd` 应显示同目录下的 `libkci.so.5`，且不应出现 `not found`。不需要替换系统的驱动或客户端库。

### 3. 启用扩展并检查

测试分支已提供 `config/php.ini`，不需要新建配置文件，也不需要修改系统的 `php.ini`。默认配置适用于第 1 步的 Debian 或 Ubuntu 软件包。若使用的 PHP 已内置某项扩展（可用 `"$PHP_BIN" -n -m` 核对），在 `config/php.ini` 中对应的 `extension=` 行前加分号。

安装驱动后，`runners/php80` 和 VS Code 测试任务会自动读取 `config/php.ini`，并加载工程 `runtime/installed/php80/` 下的驱动和客户端库。如果使用的 PHP 命令名不是 `php8.0`，在启动 VS Code 或执行测试命令前设置 `KS_TEST_PHP80_BIN` 指向该可执行文件。

确认测试入口使用的 PHP 版本、配置文件和 PDO_KDB 加载状态。此检查不连接数据库：

```bash
runners/php80 -v
runners/php80 --ini
runners/php80 --ri pdo_kdb
```

`--ini` 应显示当前测试工程的 `config/php.ini`，`--ri pdo_kdb` 应显示 PDO_KDB 的信息。

## 准备 PHPUnit

使用 PHPUnit 9.6.34。确认该 PHP 已启用 DOM、XML、XMLWriter、mbstring、Tokenizer 和 Phar 扩展。在同一个终端把 PHPUnit 下载到测试工程自带的 `runtime/installed/phpunit/`：

```bash
curl -fL https://phar.phpunit.de/phpunit-9.6.34.phar \
  -o runtime/installed/phpunit/phpunit-9.6.34.phar
```

下载后，执行 `runners/php80 runtime/installed/phpunit/phpunit-9.6.34.phar --version`，确认 PHPUnit 版本。

已有同版本的 PHAR 时，可以复制到上述默认位置，无需重新下载。

## 配置测试工程

在同一个终端把 Composer 2.11.3 下载到测试工程自带的 `runtime/installed/composer/`，然后安装依赖：

```bash
curl -fL https://getcomposer.org/download/2.11.3/composer.phar \
  -o runtime/installed/composer/composer.phar
php8.0 runtime/installed/composer/composer.phar --working-dir=.. install
```

`--working-dir=..` 让 Composer 使用上一级的 `composer.json`，把依赖安装到上一级的 `vendor/`，不会改变终端目录。使用该默认位置时，不需要修改 `config/source-paths.json`；只有将依赖装到其他目录时，才需要设置里面的 `deps`。

`config/source-paths.json` 支持绝对路径；相对路径以 `kingbase-test-suite/` 为起点。

直接编辑 `config/local.jsonc`，不用复制或改名。在 `targets` 下分别为 `kingbase_mysql`、`kingbase_oracle`、`kingbase_sqlserver` 填写 `hostname`（主机）、`hostport`（端口）、`database`（库名）、`username`（账号）和 `password`（密码）。执行全部交付用例前，启动这三套测试实例并确认端口可连接。

仅使用具有创建、读写和清理测试对象权限的专用测试库，勿连接业务数据库。

运行 MySQL 官方原样用例时，测试账号还需具备创建隔离测试库的权限。全量任务会自动创建独立的 `ksuite_*` 测试库；单独运行的测试类包含这类用例时，也由任务自动创建，不用手填库名。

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

命令行单跑含 MySQL 官方原样用例的测试类时，加 `--auto-isolated-database` 自动创建隔离库；VS Code 的「金仓测试：运行指定测试类」已包含此选项。

`--delivery` 按交付清单选择用例。需要单独复现未纳入交付统计的限制或补充场景时，去掉该参数，并明确指定测试类、方法和模式。例如：

```bash
php runners/run_phpunit.php --run --framework thinkorm4 --mode sqlserver --class IndependentSqlStatementsTest
```

运行输出给出逐用例日志和结果目录。`LIMITATION`、`BLOCKED`、不适用与失败分别记录，不应作为通过；接口返回值与实际存值按各用例独立核对。

## VS Code

在 VS Code 中打开仓库下的 `kingbase-test-suite/`，确认集成终端中的 `php -v` 可运行，再选择「终端 → 运行任务」。初次配置后，可先用「金仓测试：运行指定测试类」选择模式，运行默认的 `ConnectionLifecycleTest` 检查连接。需要运行其他类时，填写类名，不带 `.php`。「金仓测试：运行全部交付用例」执行三种兼容模式。不需要启动 Web 服务。

## 文件边界

本框架用例位于 `tests/thinkorm4/`。五个适配目录仅保留项目适配断言；原框架功能回归位于 `framework-regression/{mysql,oracle,sqlserver,shared}/`；存储程序、结果集与兼容边界位于 `non-requirement/`。混合项目类按测试方法拆分为独立类；方法体与断言未改写。37 个上游来源文件完整迁入 MySQL 回归目录，保持原样。

`--group adapter-points`、`framework-regression`、`non-requirement` 按物理分类筛选；`core`、`core-modes-reference`、`stored-programs` 仍兼容原分组。用例编号和验收范围不变，原类名和方法名仍可作为命令行筛选条件。

自编测试的文件名与类名一致。单模式测试用 `MySql`、`Oracle` 或 `SqlServer` 作前缀，覆盖多种模式的共用测试按功能命名；仅在需要区分适配专项或边界时使用 `Adapter` 或 `Boundary`。查找测试时以 [用例索引](PLAN-INDEX.md) 中的现行名称为准，上游原样测试保留原名。

新增场景时，在对应的测试类中直接定义公开的测试方法。多个模式重复的建表、清理登记和核对步骤可放进 `tests/support/` 的抽象基类或辅助类；不同模式的 SQL、所测框架接口和预期结果保留在对应测试中。辅助代码不登记为用例。

`tests/support/`、`fixtures/` 和清单提供运行辅助。正式源码来自父仓库，框架基础代码及依赖的路径按前文配置。

不要将填写后的数据库连接信息、个人绝对路径、运行时文件、测试结果、数据库数据或驱动安装包提交到 Git。
