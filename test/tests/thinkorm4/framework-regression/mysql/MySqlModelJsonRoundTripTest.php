<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use think\Model;

class MySqlModelJsonRoundTripTest extends ThinkORM4TestCase
{
    protected function setUp(): void
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证金仓 MySQL 兼容模式。');
        }
    }

    public function testModelJsonWriteAndRead(): void
    {
        $context = $this->context();
        $table = $context->uniqueName('model_json');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table)
            . ' (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `name` VARCHAR(32) NOT NULL, '
            . '`info` JSON DEFAULT NULL, `tags` JSON DEFAULT NULL, `create_time` DATETIME DEFAULT NULL)');
        $context->trackObject('TABLE', $table);
        AcceptedJsonFixtureModel::$fixtureOptions = $context->modelOptions($table, [
            'pk' => 'id',
            'autoWriteTimestamp' => true,
            'jsonAssoc' => true,
        ]);
        $data = ['name' => 'test3', 'info' => ['age' => 25, 'city' => 'guangzhou'], 'tags' => ['python', 'mongodb']];

        $result = AcceptedJsonFixtureModel::create($data);
        $this->assertTrue($result instanceof Model);
        $this->assertNotEmpty($result->id);
        $this->assertEquals($data['name'], $result->name);
        $this->assertEquals($data['info'], $result->info);
        $this->assertEquals($data['tags'], $result->tags);

        $found = AcceptedJsonFixtureModel::where('info->age', 25)->find();
        $this->assertTrue($found instanceof AcceptedJsonFixtureModel);
        $this->assertEquals(25, $found->info['age']);

        $withTag = AcceptedJsonFixtureModel::where('tags', 'like', '%python%')->find();
        $this->assertTrue($withTag instanceof AcceptedJsonFixtureModel);
        $this->assertTrue(in_array('python', $withTag->tags, true));
    }
}

class AcceptedJsonFixtureModel extends Model
{
    public static array $fixtureOptions = [];

    protected function getOptions(): array
    {
        return self::$fixtureOptions;
    }
}
