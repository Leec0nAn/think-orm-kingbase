<?php
namespace KingbaseTestSuite\Support;

// Only loaded in the PHP8.0 ThinkORM process.
class OrmFixtureModel extends \think\Model
{
    public static array $fixtureOptions = [];
    protected function getOptions(): array { return self::$fixtureOptions; }
}
