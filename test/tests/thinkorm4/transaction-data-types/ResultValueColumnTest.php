<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use Psr\SimpleCache\CacheInterface;

class ResultValueColumnTest extends ThinkORM4TestCase
{
    private function mysqlFixture(): string
    {
        $context = $this->context();
        $table = $context->uniqueName('value_column');
        $name = $context->quoteIdentifier($table);
        $context->execute('CREATE TABLE ' . $name . ' (`id` INT PRIMARY KEY, `code` VARCHAR(20),'
            . ' `score` FLOAT, `exact_value` DECIMAL(12,3), `enabled` BOOLEAN NULL, `payload` BLOB NULL)');
        $context->trackObject('TABLE', $table);
        $context->execute('INSERT INTO ' . $name . " (`id`,`code`,`score`,`exact_value`,`enabled`) VALUES "
            . "(1,'00123',1.25,12.500,true),(2,'second',2.5,8.000,false)");
        $context->tableQuery($table)->insert(['id' => 3, 'code' => 'binary', 'payload' => "A\x00B"]);
        return $table;
    }

    private function sqlsrvFixture(): string
    {
        $context = $this->context();
        $table = $context->uniqueName('value_column');
        $name = $context->quoteIdentifier($table);
        $context->execute('CREATE TABLE ' . $name . ' ([id] INT PRIMARY KEY,[code] VARCHAR(20),'
            . '[score] SMALLINT,[total] BIGINT,[stored_text] NVARCHAR(20) NULL)');
        $context->trackObject('TABLE', $table);
        $context->execute('INSERT INTO ' . $name . ' ([id],[code],[score],[total],[stored_text]) VALUES '
            . "(1,'first',-7,244791959321042944,N'00123'),(2,'second',42,0,NULL)");
        return $table;
    }

    public function testMySqlValueReturnTypes(): void
    {
        $context = $this->context();
        $table = $this->mysqlFixture();
        $value = fn (int $id, string $field) => $context->tableQuery($table)->where('id', $id)->value($field, 'missing');

        $this->assertSame(1.25, $value(1, 'score'));
        $this->assertSame('12.500', $value(1, 'exact_value'));
        $this->assertSame('00123', $value(1, 'code'));
        $this->assertSame(1, $value(1, 'enabled'));
        $this->assertSame(0, $value(2, 'enabled'), '布尔假值不能被当作未找到记录');
        $this->assertSame(null, $value(3, 'enabled'), '已找到记录的 SQL NULL 保留');
        $this->assertSame('missing', $value(99, 'enabled'), '仅未找到记录时返回默认值');
        $this->assertSame("A\x00B", $value(3, 'payload'));
    }

    public function testMySqlColumnReturnTypes(): void
    {
        $context = $this->context();
        $table = $this->mysqlFixture();
        $query = fn () => $context->tableQuery($table)->order('id');

        $this->assertSame([1.25, 2.5, null], $query()->column('score AS result_score'));
        $this->assertSame(['00123' => null, 'second' => null, 'binary' => "A\x00B"], $query()->column('payload', 'code'));
        $this->assertSame([
            '00123' => ['enabled' => 1, 'exact_value' => '12.500', 'code' => '00123'],
            'second' => ['enabled' => 0, 'exact_value' => '8.000', 'code' => 'second'],
            'binary' => ['enabled' => null, 'exact_value' => null, 'code' => 'binary'],
        ], $query()->column(['enabled', 'exact_value'], 'code'));
        $this->assertSame([], $query()->where('id', 99)->column('score'));
    }

    public function testSqlServerValueReturnTypes(): void
    {
        $context = $this->context();
        $table = $this->sqlsrvFixture();
        $value = fn (int $id, string $field) => $context->tableQuery($table)->where('id', $id)->value($field, 'missing');

        $this->assertSame('-7', $value(1, 'score'));
        $this->assertSame('244791959321042944', $value(1, 'total'));
        $this->assertSame('0', $value(2, 'total'));
        $this->assertSame('00123', $value(1, 'stored_text'));
        $this->assertSame(null, $value(2, 'stored_text'));
        $this->assertSame('missing', $value(99, 'stored_text'));
    }

    public function testSqlServerColumnReturnTypes(): void
    {
        $context = $this->context();
        $table = $this->sqlsrvFixture();
        $query = fn () => $context->tableQuery($table);

        $this->assertSame(['244791959321042944'], $query()->where('id', 1)->column('total AS result_total'));
        $this->assertSame(['0'], $query()->where('id', 2)->column('total AS result_total'));
        $scores = $query()->column('score', 'code');
        ksort($scores);
        $this->assertSame(['first' => '-7', 'second' => '42'], $scores);

        $rows = $query()->column(['score', 'stored_text'], 'code');
        // SQL Server 原构造器还返回分页辅助列；这里核对应用请求的字段及类型。
        $selectedFields = array_flip(['score', 'stored_text', 'code']);
        $rows = array_map(fn (array $row) => array_intersect_key($row, $selectedFields), $rows);
        ksort($rows);
        $this->assertSame([
            'first' => ['score' => '-7', 'stored_text' => '00123', 'code' => 'first'],
            'second' => ['score' => '42', 'stored_text' => null, 'code' => 'second'],
        ], $rows);
        $this->assertSame([], $query()->where('id', 99)->column('score'));
    }

    public function testValueAndColumnCacheTypes(): void
    {
        $context = $this->context();
        $mysql = $this->mode() === 'mysql';
        $table = $mysql ? $this->mysqlFixture() : $this->sqlsrvFixture();
        $cache = new class implements CacheInterface {
            private array $items = [];

            public function get(string $key, mixed $default = null): mixed
            {
                return $this->has($key) ? $this->items[$key] : $default;
            }

            public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
            {
                $this->items[$key] = $value;
                return true;
            }

            public function delete(string $key): bool
            {
                unset($this->items[$key]);
                return true;
            }

            public function clear(): bool
            {
                $this->items = [];
                return true;
            }

            public function getMultiple(iterable $keys, mixed $default = null): iterable
            {
                foreach ($keys as $key) {
                    yield $key => $this->get($key, $default);
                }
            }

            public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
            {
                foreach ($values as $key => $value) {
                    $this->set($key, $value, $ttl);
                }
                return true;
            }

            public function deleteMultiple(iterable $keys): bool
            {
                foreach ($keys as $key) {
                    $this->delete($key);
                }
                return true;
            }

            public function has(string $key): bool
            {
                return array_key_exists($key, $this->items);
            }
        };
        $context->driver()->setCache($cache);

        $query = fn () => $context->tableQuery($table)->where('id', 1);
        $expected = $mysql ? 1.25 : '-7';
        $this->assertSame($expected, $query()->cache('value_score')->value('score'));
        $this->assertSame([$expected], $query()->cache('column_score')->column('score'));
        $this->assertSame($expected, $cache->get('value_score'));
        $this->assertSame([$expected], $cache->get('column_score'));

        // 从独立连接修改实表，排除第二次读取只是重新查询相同内容。
        $quote = fn (string $name) => $context->quoteIdentifier($name);
        $context->observerPDO()->exec('UPDATE ' . $quote($table) . ' SET ' . $quote('score') . ' = 9 WHERE ' . $quote('id') . ' = 1');
        $this->assertSame($mysql ? 9.0 : '9', $query()->value('score'));
        $this->assertSame($expected, $query()->cache('value_score')->value('score'));
        $this->assertSame([$expected], $query()->cache('column_score')->column('score'));
    }
}
