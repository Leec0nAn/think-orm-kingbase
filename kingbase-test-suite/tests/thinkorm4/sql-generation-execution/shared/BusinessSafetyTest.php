<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;
use Psr\SimpleCache\CacheInterface;
use think\db\Raw;
use think\db\exception\DbException;
use think\model\concern\OptimLock;
use think\Model;

class BusinessSafetyTest extends ThinkORM4TestCase
{
    private function fixture(): string
    {
        if ('kingbase' !== $this->backend()) {
            $this->notApplicable('此用例验证金仓 SQL 适配层。');
        }
        $ctx = $this->context();
        $table = $ctx->uniqueName('business_safety');
        $quoted = $ctx->quoteIdentifier($table);
        $ctx->execTrackedDdlOnObserver('TABLE', $table, 'CREATE TABLE ' . $quoted
            . ' (id INT PRIMARY KEY, label VARCHAR(80), score INT, lock_version INT DEFAULT 0)');
        $ctx->observerPDO()->exec('INSERT INTO ' . $quoted . " (id,label,score) VALUES (0,'zero',10),(123,'first',100),(456,'second',200)");
        return $table;
    }

    private function stored(string $table): array
    {
        $ctx = $this->context();
        $rows = $ctx->observe('SELECT id,label,score,lock_version FROM ' . $ctx->quoteIdentifier($table) . ' ORDER BY id');
        $result = [];
        foreach ($rows as $row) {
            $row = array_change_key_case($row);
            $result[(int) $row['id']] = [
                'label' => $row['label'],
                'score' => $row['score'] === null ? null : (int) $row['score'],
                'lock_version' => (int) $row['lock_version'],
            ];
        }
        return $result;
    }

    public function testEmptyWriteConditionsAreRejected(): void
    {
        $table = $this->fixture();
        $ctx = $this->context();
        $before = $this->stored($table);
        $empty = static function ($query) {};
        $this->assertThrows(DbException::class, fn () => $ctx->tableQuery($table)->where($empty)->update(['label' => 'changed']));
        $this->assertThrows(DbException::class, fn () => $ctx->tableQuery($table)->where($empty)->delete());
        $this->assertThrows(DbException::class, fn () => $ctx->tableQuery($table)->useSoftDelete('lock_version', ['=', 0])->where($empty)->update(['label' => 'changed']));
        $this->assertSame($before, $this->stored($table));
        $this->assertCount(3, $ctx->tableQuery($table)->where($empty)->select());
        $this->assertSame(3, $ctx->tableQuery($table)->whereRaw('1=1')->update(['label' => 'explicit']));
        $this->assertSame(['explicit', 'explicit', 'explicit'], array_column($this->stored($table), 'label'));
        $this->assertSame(3, $ctx->tableQuery($table)->useSoftDelete('lock_version', 1)->delete(true));
        $this->assertSame([1, 1, 1], array_column($this->stored($table), 'lock_version'));
        $this->assertSame(3, $ctx->tableQuery($table)->delete(true));
        $this->assertSame([], $this->stored($table));
    }

    public function testNullBindingsPreserveSqlNull(): void
    {
        $table = $this->fixture();
        $ctx = $this->context();
        $subquery = $ctx->tableQuery($table)->whereIn('id', [null, 123])->field('id')->buildSql();
        $this->assertSame(1, preg_match('/IN\s*\(NULL,123\)/i', $subquery));
        $inner = 'SELECT probe.' . $ctx->quoteIdentifier('id') . ' FROM ' . $subquery . ' probe';
        $this->assertEquals([123], $ctx->tableQuery($table)->whereIn('id', new Raw($inner))->column('id'));
        $this->assertSame(1, $ctx->tableQuery($table)->whereIn('id', [null, 123])->delete());
        $before = $this->stored($table);
        $this->assertSame([0, 456], array_keys($before));
        $this->assertSame(0, $ctx->tableQuery($table)->whereNotIn('id', [null, 123])->update(['score' => 999]));
        $this->assertSame($before, $this->stored($table));
        $this->assertSame(2, $ctx->tableQuery($table)->insertAllByKeys(['id', 'score'], [[789, null], [790, 12]]));
        $after = $this->stored($table);
        $this->assertSame(null, $after[789]['score']);
        $this->assertSame(12, $after[790]['score']);
    }

    public function testSqlTemplateTokensRemainLiteral(): void
    {
        $table = $this->fixture();
        $ctx = $this->context();
        $ctx->tableQuery($table)->where('id', 0)->update(['label'=>'ORDER-marker']);
        $matches = $ctx->tableQuery($table)->whereRaw("label LIKE '%ORDER%'")->order('id')->select()->toArray();
        $this->assertCount(1, $matches);
        $this->assertSame(0, (int) array_change_key_case($matches[0])['id']);

        $literal = 'x%COMMENT%y';
        $expression = static fn () => new Raw("'x%COMMENT%y'");
        $ctx->tableQuery($table)->where('id', 123)->update(['label'=>$expression()]);
        $ctx->tableQuery($table)->insert(['id'=>789, 'label'=>$expression()]);
        $ctx->tableQuery($table)->insertAll([
            ['id'=>790, 'label'=>$expression()], ['id'=>791, 'label'=>$expression()],
        ]);
        $ctx->tableQuery($table)->insertAllByKeys(['id','label'], [[792,$expression()], [793,$expression()]]);
        $ctx->tableQuery($table)->insert(['id'=>890, 'label'=>'xy']);
        $rows = $this->stored($table);
        foreach ([123, 789, 790, 791, 792, 793] as $id) {
            $this->assertSame($literal, $rows[$id]['label']);
        }
        $this->assertSame(6, $ctx->tableQuery($table)->whereRaw("label = 'x%COMMENT%y'")->delete());
        $rows = $this->stored($table);
        $this->assertSame([0, 456, 890], array_keys($rows));
        $this->assertSame('xy', $rows[890]['label']);
    }

    public function testSingleRowReadsPreserveOffset(): void
    {
        $table = $this->fixture();
        $query = fn () => $this->context()->tableQuery($table)->order('id');
        $row = $query()->limit(1, 1)->find();
        $this->assertSame(123, (int) array_change_key_case($row)['id']);
        $this->assertSame(123, (int) $query()->limit(1, 2)->value('id'));
        $this->assertSame(123, (int) array_change_key_case($query()->page(2, 1)->find())['id']);
        $this->assertSame(0, (int) $query()->value('id'));
    }

    public function testQueryCacheSeparatesBindingsAndResultShapes(): void
    {
        $table = $this->fixture();
        $ctx = $this->context();
        $cache = new BusinessSafetyArrayCache();
        $ctx->connection()->setCache($cache);
        $query = fn () => $ctx->tableQuery($table)->order('id');
        $byId = fn ($id) => $query()->whereRaw('id=:probe')->bind(['probe'=>[$id, PDO::PARAM_INT]])->cache(true);
        foreach (['select', 'find'] as $method) {
            $cache->clear();
            $read = function (int $id) use ($byId, $method) {
                $result = $byId($id)->$method();
                return (int) array_change_key_case($method === 'select' ? $result[0] : $result)['id'];
            };
            $this->assertSame(123, $read(123));
            $this->assertSame(456, $read(456));
            $hits = $cache->hits;
            $this->assertSame(123, $read(123));
            $this->assertTrue($cache->hits > $hits, '重复查询应命中缓存');
        }
        $cache->clear();
        $this->assertSame(0, (int) array_change_key_case($query()->cache(true)->find())['id']);
        $this->assertCount(3, $query()->cache(true)->select());
        $this->assertEquals([0, 123, 456], $query()->cache(true)->column('id'));
        $value = $query()->cache(true)->value('id');
        $this->assertTrue(is_scalar($value));
        $this->assertSame(0, (int) $value);

        $cache->clear();
        $first = $ctx->tableQuery($table)->cache(true)->find(123);
        $this->assertSame('first', array_change_key_case($first)['label']);
        $hits = $cache->hits;
        $ctx->tableQuery($table)->cache(true)->find(123);
        $this->assertTrue($cache->hits > $hits, '主键查询应保留原缓存命中');
        $filtered = $ctx->tableQuery($table)->whereRaw('label=:expected')->bind(['expected'=>['other', PDO::PARAM_STR]])->cache(true)->find(123);
        $this->assertTrue(empty($filtered), '附加绑定条件不得复用无条件主键缓存');
        $filtered = $ctx->tableQuery($table)->useSoftDelete('lock_version', ['=', 999])->cache(true)->find(123);
        $this->assertTrue(empty($filtered), '默认软删除条件不得被主键缓存跳过');
        $projected = array_change_key_case($ctx->tableQuery($table)->field('label')->cache(true)->find(123));
        $this->assertSame('first', $projected['label']);
        $this->assertFalse(array_key_exists('id', $projected));
        $this->assertSame(1, $ctx->tableQuery($table)->cache(true)->update(['id'=>123, 'label'=>'updated']));
        $this->assertSame('updated', array_change_key_case($ctx->tableQuery($table)->cache(true)->find(123))['label']);
    }

    public function testOptimisticLockRejectsStaleUpdates(): void
    {
        $table = $this->fixture();
        $ctx = $this->context();
        BusinessSafetyLockModel::$fixtureOptions = $ctx->modelOptions($table, [
            'pk'=>'id', 'schema'=>['id'=>'int', 'label'=>'string', 'score'=>'int', 'lock_version'=>'int'],
        ]);
        $first = BusinessSafetyLockModel::find(123);
        $second = BusinessSafetyLockModel::find(123);
        $this->assertTrue($first->save(['score'=>150]));
        $this->assertThrows(DbException::class, fn () => $second->save(['score'=>120]));
        $this->assertSame(['label'=>'first', 'score'=>150, 'lock_version'=>1], $this->stored($table)[123]);
        $this->assertThrows(DbException::class, fn () => $second->save(['score'=>90]));
        $this->assertSame(['label'=>'first', 'score'=>150, 'lock_version'=>1], $this->stored($table)[123]);
        $this->assertSame(0, $ctx->tableQuery($table)->where('id', 999)->update(['score'=>1]));
        $this->assertSame(0, BusinessSafetyLockModel::where('id', 999)->update(['score'=>1]));
    }
}

class BusinessSafetyLockModel extends Model
{
    use OptimLock;

    public static array $fixtureOptions = [];

    protected function getOptions(): array
    {
        return self::$fixtureOptions;
    }
}

/** 独立进程内的缓存，便于区分缓存命中与实际查询。 */
class BusinessSafetyArrayCache implements CacheInterface
{
    private array $items = [];
    public int $hits = 0;

    public function get(string $key, mixed $default = null): mixed
    {
        if (!$this->has($key)) return $default;
        ++$this->hits;
        return $this->items[$key];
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
        $this->hits = 0;
        return true;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        foreach ($keys as $key) yield $key => $this->get($key, $default);
    }

    public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
    {
        foreach ($values as $key => $value) $this->set($key, $value, $ttl);
        return true;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        foreach ($keys as $key) $this->delete($key);
        return true;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->items);
    }
}
