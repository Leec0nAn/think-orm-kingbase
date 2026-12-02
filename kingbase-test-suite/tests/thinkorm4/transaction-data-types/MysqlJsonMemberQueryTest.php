<?php
namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;

/** 用独立的金仓用例验证 JSON 成员过滤，官方原样用例保持原状。 */
class MysqlJsonMemberQueryTest extends ThinkORM4TestCase
{
    private $table;

    protected function setUp(): void
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('本组用例在金仓 MySQL 模式验证 JSON 成员查询。');
        }

        $context = $this->context();
        $this->table = $context->uniqueName('json_members');
        $quoted = $context->quoteIdentifier($this->table);
        // 不指定特定排序规则；准备只包含业务断言实际用到的表结构。
        $context->execute('CREATE TABLE ' . $quoted . ' (`id` INT PRIMARY KEY, `name` VARCHAR(32) NOT NULL, `extend` JSON NULL)');
        $context->trackObject('TABLE', $this->table);

        $fixtures = [
            ['id' => 1, 'name' => '肥皂', 'extend' => '{"brand":"TP6","standard":null,"type":"清洁"}'],
            ['id' => 2, 'name' => '牙膏', 'extend' => '{"brand":"TP8","standard":"大","type":"清洁"}'],
            ['id' => 3, 'name' => '牙刷', 'extend' => '{"brand":"TP8","standard":"大","type":"清洁"}'],
            ['id' => 4, 'name' => '卫生纸', 'extend' => '{"brand":null,"standard":null,"type":"日用品","amount":20}'],
            ['id' => 5, 'name' => '香肠', 'extend' => '{"brand":null,"weight":480,"type":"食品","pack":1}'],
        ];
        $context->tableQuery($this->table)->insertAll($fixtures);
        $seedCount = $context->observerPDO()->query('SELECT COUNT(*) FROM ' . $quoted)->fetchColumn();
        $this->assertSame(5, (int) $seedCount, '测试准备应从独立连接观察到全部五行');
    }

    public function testJsonFieldMemberNotExists(): void
    {
        $this->assertMatchingIds('weight', null, [1, 2, 3, 4]);
        $this->assertMatchingIds('amount', null, [1, 2, 3, 5]);
        $this->assertMatchingIds('pack', null, [1, 2, 3, 4]);
    }

    public function testJsonFieldMemberNotExistsOrNull(): void
    {
        $this->assertMatchingIds('brand', null, [4, 5]);
        $this->assertMatchingIds('standard', null, [1, 4, 5]);
    }

    public function testJsonFieldMemberEqual(): void
    {
        $this->assertMatchingIds('brand', 'TP8', [2, 3]);
        $this->assertMatchingIds('standard', '大', [2, 3]);
        $this->assertMatchingIds('type', '清洁', [1, 2, 3]);
    }

    public function testJsonFieldMemberNotEqual(): void
    {
        $this->assertMatchingIds('brand', 'TP8', [1, 4, 5], true);
        $this->assertMatchingIds('standard', '大', [1, 4, 5], true);
        $this->assertMatchingIds('type', '清洁', [4, 5], true);
    }

    private function assertMatchingIds(string $member, ?string $value, array $expectedIds, bool $notEqual = false): void
    {
        $context = $this->context();
        $query = $context->tableQuery($this->table);
        $path = 'extend->' . $member;
        if ($notEqual) {
            $query->where($path, '<>', $value)->whereNull($path, 'OR');
        } else {
            $query->where($path, $value);
        }

        $rows = $query->field('id')->order('id', 'asc')->select()->toArray();
        $actualIds = array_map('intval', array_column($rows, 'id'));
        $this->log('JSON_MEMBER_QUERY', [
            'member' => $member, 'value' => $value, 'not_equal' => $notEqual,
            'sql' => $context->getLastSql(), 'matched_ids' => $actualIds,
        ]);
        $this->assertSame($expectedIds, $actualIds, 'JSON 成员过滤命中的记录编号与预期不符：' . $member);
    }
}
