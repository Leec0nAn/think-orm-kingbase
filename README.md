# ThinkORM4.0

基于PHP8.0+ 和PDO实现的轻量级ORM，完全重构的Model层，支持实体模型和分层（[新特性盘点](https://doc.thinkphp.cn/@think-orm/v4_0/new-features.html)），并基本兼容3.0（参考[升级指导](https://doc.thinkphp.cn/@think-orm/v4_0/upgrade.html)）。

## 特性

* 基于PDO和PHP强类型实现
* 原生查询支持
* 灵活的查询构造器和链式查询
* 自动参数绑定和预查询
* 聚合查询
* 强大的模型及关联定义
* 模型获取器和修改器
* 虚拟模型支持
* 实体模型和视图模型支持
* 支持ActiveRecord模式和仓储模式
* 模型事件和类型自动转换
* 数据自动写入和延迟写入
* 搜索器和查询范围
* 预载入关联查询和延迟关联查询
* 数据写入自动验证
* 多数据库和`MongoDb`支持
* 分布式及事务、断点重连
* `JSON`及枚举类支持
* `PSR-16`缓存及`PSR-3`日志规范

## KingbaseES 数据库适配

本分支基于 ThinkORM 4.0.51，支持 KingbaseES 的 MySQL、Oracle 和 SQL Server 兼容模式。金仓连接器和 SQL 方言位于 `src/db/`，原有数据库接口保持不变。

### 准备环境

使用 PHP 8.0 或更高版本及 Composer 2，安装匹配的 `pdo_kdb.so`、`libkci.so.5`，并在相应 PHP 的 `php.ini` 中启用 `pdo_kdb`。

在项目根目录执行 `composer show topthink/think-orm`，确认已安装 ThinkORM 4.x。

### Composer 安装独立适配包

在现有依赖满足要求的 ThinkORM 4 项目根目录（如 ThinkPHP 8 项目）执行以下命令，安装金仓适配插件：

```bash
composer config repositories.kingbase-adapter composer https://raw.githubusercontent.com/king-db/thinkorm-4-kingbase/4.0.51_kingbase/packaging/thinkorm4-kingbase
composer require kingbase/thinkorm4-kingbase
```

已安装的项目可执行 `composer update kingbase/thinkorm4-kingbase` 更新适配包。

插件安装后，原框架及 ORM 版本保持不变，不影响原有功能的使用。

### 连接配置

在 ThinkPHP 8 的 `config/database.php` 中向 `connections` 添加金仓连接：

```php
'kingbase' => [
    'type'          => 'kingbase',
    'hostname'      => '金仓主机',
    'hostport'      => '金仓端口',
    'database'      => '数据库名',
    'username'      => '数据库账号',
    'password'      => getenv('KES_PASSWORD') ?: '',
    'kingbase_mode' => 'auto',
],
```

`kingbase_mode` 默认为 `auto`，也可指定 `mysql`、`oracle` 或 `sqlserver` 校验数据库实际兼容模式。设置数据库密码后，通过 `Db::connect('kingbase')` 使用金仓连接，保留原有默认连接及业务接口。例如：

```php
use think\facade\Db;

$connection = Db::connect('kingbase');
$user = $connection->table('kes_demo_user')->where('id', 123)->find();
```

### 测试

金仓测试工程位于 `test/`，配置和执行方法见[测试工程说明](test/README.md)。

## 构建适配包

构建需要 Bash、PHP CLI 和 `zip`。在仓库根目录执行，以下以 1.0.5 为例：

```bash
bash packaging/thinkorm4-kingbase/build.sh 1.0.5 /tmp/thinkorm4-kingbase-build
```

发布新版时，先在 [Composer 索引](packaging/thinkorm4-kingbase/packages.json)中添加版本和下载地址，再将新版本的 ZIP 构建到 `packaging/thinkorm4-kingbase/dist/`，与索引一起提交。旧包保留。

## 文档

独立适配包的发布见[发布说明](packaging/thinkorm4-kingbase/README.md)。

详细参考 [ThinkORM开发指南](https://doc.thinkphp.cn/@think-orm)

基于官方手册的数据训练和提供精准解答服务
[官方专家智能体](https://chat.topthink.com/chat/e7m6qe)

你可以使用官方提供的[ThinkChat](https://chat.topthink.com/)，让你在学习 ThinkPHP 的旅途中享受私人 AI 助理服务！

[![](https://www.topthink.com/uploads/assistant/20230630/4d1a3f0ad2958b49bb8189b7ef824cb0.png)](https://chat.topthink.com/)

ThinkPHP 生态服务由[顶想云](https://www.topthink.com)（TOPThink Cloud）提供，为生态提供专业的开发者服务和价值之选。
