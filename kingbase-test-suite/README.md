# ThinkORM 4 金仓测试

## 准备环境

启动 MySQL、Oracle、SQL Server 三种兼容模式的金仓专用测试库。测试账号需能创建、读写和清理测试对象；MySQL 模式还需能创建和删除隔离测试库。

安装 PHP 8.0 NTS 和所需扩展。以 Ubuntu 22.04 为例，配置 PHP 软件源后执行：

```bash
sudo apt update
sudo apt install php8.0-cli php8.0-xml php8.0-mbstring coreutils curl unzip
```

## 配置测试工程

在仓库根目录创建 `kingbase-driver/`，将 `KingbaseES_V9_X64_Linux_PHP_NTS_8.0.tar` 中的 `pdo_kdb.so` 和 `libkci.so.5` 放入该目录。在 `kingbase-test-suite/` 目录打开终端，安装依赖并下载 PHPUnit：

```bash
curl -fL https://getcomposer.org/download/2.11.3/composer.phar \
  -o runtime/installed/composer/composer.phar
runners/php80 runtime/installed/composer/composer.phar install

curl -fL https://phar.phpunit.de/phpunit-9.6.34.phar \
  -o runtime/installed/phpunit/phpunit-9.6.34.phar
```

测试工程直接加载本仓库的 ThinkORM 和金仓适配源码，MySQL 原框架测试复用仓库根目录的 `tests/orm/`。编辑 `config/local.jsonc`，填写三种兼容模式的测试库主机、端口、数据库名、账号和密码。

## 运行测试

在 `kingbase-test-suite/` 目录打开终端，执行以下命令：

```bash
# 运行全部交付用例
runners/php80 runtime/installed/composer/composer.phar test

# 运行指定测试类
runners/php80 runners/run_phpunit.php --run --delivery \
  --framework thinkorm4 --mode mysql --class DbManagerTest \
  --auto-isolated-database
```

指定测试类时，填写数据库模式及类名。用例与测试类的对应关系见 [PLAN-INDEX.md](PLAN-INDEX.md)。测试结果保存在 `results/`。MySQL 原框架测试使用本轮新建的隔离库，测试结束后自动清理。
