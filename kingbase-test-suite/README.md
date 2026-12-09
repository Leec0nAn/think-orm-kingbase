# ThinkORM 4 KingbaseES 测试

本目录为 ThinkORM 4 的独立测试工程，测试代码不替换正式源码。默认加载上一级 Git 仓库中的适配源码，分别访问 KingbaseES 的 MySQL、Oracle、SQL Server 兼容实例。

## 运行环境

本测试工程使用 **Linux x86_64 和 PHP 8.0 NTS**。以下命令用于准备测试所用的 PHP 命令行环境。

### 1. 安装 PHP 命令行环境

安装 PHP 8.0 CLI 及 PHPUnit 所需的 PHP 扩展。如果使用 Debian 或 Ubuntu，且已配置提供 PHP 8.0 的软件源，可执行：

```bash
sudo apt update
sudo apt install php8.0-cli php8.0-xml php8.0-mbstring coreutils curl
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

从[电科金仓驱动下载中心](https://www.kingbase.com.cn/download.html#drive)获取与目标环境匹配的 PDO_KDB 驱动。交付用例会校验驱动和客户端库的文件指纹，使用 `KingbaseES_V9_X64_Linux_PHP_NTS_8.0.tar`，并确认解压后的文件与下列校验值一致。同名包若校验不符，需向驱动提供方获取匹配构建。

```bash
tar -xf KingbaseES_V9_X64_Linux_PHP_NTS_8.0.tar
cd KingbaseES_V9_X64_Linux_PHP_NTS_8.0
sha256sum -c <<'CHECKSUMS'
ff3fcc51bb3f28e4ca63a9064b87aa237e5a954e8e8556d5defe3b1b4f55b255  pdo_kdb.so
0a242ddc4fe55728ddd5966d3d158aa9b1bc5db4d36a9ca651d13177e503a3ff  libkci.so.5
CHECKSUMS
```

将校验通过的两个文件放入测试工程的独立运行时，不替换系统 PHP 的扩展或客户端库。回到 `kingbase-test-suite/` 目录执行以下命令，将 `DRIVER_DIR` 换成驱动包解压后的绝对路径：

```bash
DRIVER_DIR='<驱动包解压后的目录>'
install -d runtime/installed/php80
install -m 0644 "$DRIVER_DIR/pdo_kdb.so" "$DRIVER_DIR/libkci.so.5" runtime/installed/php80/
ldd runtime/installed/php80/pdo_kdb.so
```

`ldd` 应将 `libkci.so.5` 解析到上面安装的同目录文件，且不应出现 `not found`。如果加载了其他客户端库，或找不到依赖，请先核对选用的 PHP、驱动包和动态库配置。

### 3. 启用扩展并检查

测试分支已提供 `config/php.ini`，不需要新建配置文件，也不需要修改系统的 `php.ini`。默认配置适用于第 1 步的 Debian 或 Ubuntu 软件包。若使用的 PHP 已内置某项扩展（可用 `"$PHP_BIN" -n -m` 核对），在 `config/php.ini` 中对应的 `extension=` 行前加分号。

安装驱动后，`runners/php80` 和 VS Code 测试任务会自动读取 `config/php.ini`，并加载工程 `runtime/installed/php80/` 下的驱动和客户端库。如果使用的 PHP 命令名不是 `php8.0`，在启动 VS Code 或执行测试命令前设置 `KS_TEST_PHP80_BIN` 指向该可执行文件。

在 `kingbase-test-suite/` 目录执行以下命令，确认测试入口使用的 PHP 版本、PDO_KDB 及客户端库。此检查不连接数据库：

```bash
runners/php80 -v
runners/php80 --ini
runners/php80 --ri pdo_kdb
runners/php80 -r 'require "tests/support/bootstrap.php"; \KingbaseTestSuite\Support\Bootstrap::driverGuard(); echo "驱动及客户端库校验通过\n";'
```

`--ini` 应显示当前测试工程的 `config/php.ini`。

## 准备 PHPUnit

使用 PHPUnit 9.6.34。确认该 PHP 已启用 DOM、XML、XMLWriter、mbstring、Tokenizer 和 Phar 扩展。在 `kingbase-test-suite/` 目录执行以下命令；下载前先确认 `runtime/installed/phpunit/` 目录已存在，如未创建，可在 VS Code 文件树中新建该目录。

```bash
curl -fL https://phar.phpunit.de/phpunit-9.6.34.phar \
  -o runtime/installed/phpunit/phpunit-9.6.34.phar
```

下载后，执行 `runners/php80 runtime/installed/phpunit/phpunit-9.6.34.phar --version`，确认 PHPUnit 版本。

已有同版本的 PHAR 时，可以复制到上述默认位置，无需重新下载。

## 配置测试工程

在仓库根目录用 PHP 8.0 执行 `composer install` 安装依赖。如果有多个 PHP 版本，可显式执行 `php8.0 /path/to/composer.phar install`，将 PHAR 路径换成实际路径。测试直接使用仓库里的源码；如果依赖装在默认的 `vendor/` 下，不需要修改 `config/source-paths.json`。只有将依赖装到其他目录时，才需要设置里面的 `deps`。

`config/source-paths.json` 支持绝对路径；相对路径以 `kingbase-test-suite/` 为起点。

按 `config/local.jsonc` 中的行尾注释填写专用测试库的主机、端口、库名、账号和密码。直接编辑文件，不需要复制或改名。执行全部交付用例前，确认 `kingbase_mysql`、`kingbase_oracle` 和 `kingbase_sqlserver` 对应的三套金仓测试实例已启动，且各自的端口可连接。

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

在 VS Code 中打开仓库下的 `kingbase-test-suite/`，确认集成终端中的 `php -v` 可运行，再选择「终端 → 运行任务」。初次配置后，可先用「金仓测试：运行指定测试类」选择模式，运行默认的 `ConnectionLifecycleTest` 检查连接。需要运行其他类时，填写类名，不带 `.php`。「金仓测试：运行全部交付用例」执行三种兼容模式。不需要启动 Web 服务。

## 文件边界

本框架用例位于 `tests/thinkorm4/`；`tests/support/`、`fixtures/` 和清单提供运行辅助。正式源码来自父仓库，框架基础代码及依赖的路径按前文配置。

不要将填写后的数据库连接信息、个人绝对路径、运行时文件、测试结果、数据库数据或驱动安装包提交到 Git。
