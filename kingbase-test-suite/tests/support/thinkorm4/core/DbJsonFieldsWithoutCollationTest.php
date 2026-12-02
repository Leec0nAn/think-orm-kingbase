<?php

namespace KingbaseTestSuite\Support\ThinkORM4\Core;

use tests\orm\DbJsonFieldsTest;
use think\facade\Db;

/** 金仓隔离库只使用默认排序规则；数据、查询和断言全部继承原用例。 */
final class DbJsonFieldsWithoutCollationTest extends DbJsonFieldsTest
{
    public static function setUpBeforeClass(): void
    {
        Db::execute('DROP TABLE IF EXISTS `' . self::$table . '`;');
        Db::execute(
            <<<'SQL'
CREATE TABLE `test_goods` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(32) NOT NULL DEFAULT '',
  `extend` json DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL
        );
    }
}
