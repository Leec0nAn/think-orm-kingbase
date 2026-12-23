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

## 安装
~~~
composer require topthink/think-orm
~~~

## KingbaseES 数据库适配

本分支基于 ThinkORM 4.0.51，支持 KingbaseES 的 MySQL、Oracle 和 SQL Server 兼容模式。金仓连接器和 SQL 方言位于 `src/db/`，原有数据库接口保持不变。

### 准备环境

使用 PHP 8.0 或更高版本，安装与 PHP 版本及运行环境匹配的 PDO_KDB 驱动和客户端库（`pdo_kdb.so`、`libkci.so.5`），在 PHP 的 `php.ini` 中启用 `pdo_kdb` 扩展。执行 Composer 命令时使用已加载该扩展的 PHP。

### 安装

#### 方式一：Composer 安装独立适配包（推荐）

适用于已有的原版 ThinkORM 4 项目（如 ThinkPHP 8 项目）。在项目根目录执行 `composer show topthink/think-orm` 确认 ThinkORM 版本；尚未使用 4.x 的项目确认兼容后，可执行 `composer require topthink/think-orm:^4.0` 安装。

执行以下命令，安装与当前项目兼容的最新稳定版本：

```bash
composer config repositories.kingbase-adapter vcs https://github.com/Leec0nAn/thinkorm4-kingbase-adapter.git
composer require kingbase/thinkorm4-kingbase
```

独立适配包通过 Composer 自动加载金仓连接器及 SQL 方言，原有框架和 ORM 源码保持不变。已安装的项目可执行 `composer update kingbase/thinkorm4-kingbase` 更新适配包。

#### 方式二：使用已适配的 ThinkORM 源码

如需使用本仓库中包含金仓连接器的完整 ThinkORM 4.0.51，执行：

```bash
composer config repositories.kingbase-orm vcs https://github.com/king-db/thinkorm-4-kingbase.git
composer require "topthink/think-orm:dev-4.0.51_kingbase as 4.0.51"
```

两种安装方式选择其一，不要在已包含金仓连接器的 ThinkORM 中重复安装独立适配包。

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

## 文档

详细参考 [ThinkORM开发指南](https://doc.thinkphp.cn/@think-orm)

基于官方手册的数据训练和提供精准解答服务
[官方专家智能体](https://chat.topthink.com/chat/e7m6qe)

你可以使用官方提供的[ThinkChat](https://chat.topthink.com/)，让你在学习 ThinkPHP 的旅途中享受私人 AI 助理服务！

[![](https://www.topthink.com/uploads/assistant/20230630/4d1a3f0ad2958b49bb8189b7ef824cb0.png)](https://chat.topthink.com/)

ThinkPHP 生态服务由[顶想云](https://www.topthink.com)（TOPThink Cloud）提供，为生态提供专业的开发者服务和价值之选。
