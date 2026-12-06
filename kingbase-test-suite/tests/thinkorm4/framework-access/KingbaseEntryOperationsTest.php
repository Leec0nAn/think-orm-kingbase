<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\Context;
use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;
use ReflectionClass;
use RuntimeException;
use think\db\BaseQuery;
use think\db\Query;
use think\db\Raw;
use think\db\connector\Kingbase;
use think\db\connector\KingbaseMysql;
use think\db\connector\KingbaseOracle;
use think\db\connector\KingbaseSqlsrv;

trait ValueForwardingProbe
{
    public array $received = [];

    public function __construct()
    {
        // 只记录框架参数，不创建数据库连接。
    }

    public function value(BaseQuery $query, string $field, $default = null, bool $one = true)
    {
        $this->received = [$query, $field, $default, $one];
        return 'forwarded';
    }
}

class KingbaseEntryOperationsTest extends ThinkORM4TestCase
{
    public function testCrudThroughUnifiedEntry(): void
    {
        [$context, $entry] = $this->unifiedEntry();
        $table = $this->createTable($context);
        $query = fn (): BaseQuery => $this->queryThroughEntry($entry, $table);

        $expected = [1, 'via unified entry'];
        $this->assertSame(1, $query()->insert(['id' => $expected[0], 'label' => $expected[1]]));
        $found = array_change_key_case($query()->where('id', 1)->find());
        $this->assertSame($expected, [(int) $found['id'], $found['label']]);

        $rows = $context->observe('SELECT ' . $context->quoteIdentifier('id') . ', '
            . $context->quoteIdentifier('label') . ' FROM ' . $context->quoteIdentifier($table));
        $this->assertCount(1, $rows);
        [$id, $label] = array_values($rows[0]);
        $this->assertSame($expected, [(int) $id, $label]);
    }

    public function testValueOptionThroughUnifiedEntry(): void
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证 KingbaseES 统一连接器的参数转发。');
        }

        $connector = match ($this->mode()) {
            'mysql' => new class extends KingbaseMysql { use ValueForwardingProbe; },
            'oracle' => new class extends KingbaseOracle { use ValueForwardingProbe; },
            'sqlserver' => new class extends KingbaseSqlsrv { use ValueForwardingProbe; },
        };
        // 保留真实统一连接器方法，只替换其委托目标，单独核对参数是否透传。
        $entryClass = new ReflectionClass(Kingbase::class);
        $entry = $entryClass->newInstanceWithoutConstructor();
        $property = $entryClass->getProperty('connector');
        $property->setAccessible(true);
        $property->setValue($entry, $connector);
        $query = new Query($entry);

        $this->assertSame('forwarded', $entry->value($query, 'price', 'fallback'));
        $this->assertSame([$query, 'price', 'fallback', true], $connector->received);
        $this->assertSame('forwarded', $entry->value($query, 'price', 'fallback', false));
        $this->assertSame([$query, 'price', 'fallback', false], $connector->received);
        $this->assertSame('forwarded', $entry->value($query, 'price', 'fallback', one: false));
        $this->assertSame([$query, 'price', 'fallback', false], $connector->received);
        $this->assertSame('forwarded', $query->value('price', 'fallback'));
        $this->assertSame([$query, 'price', 'fallback', true], $connector->received);
    }

    public function testTransactionAndReconnectThroughUnifiedEntry(): void
    {
        [$context, $entry] = $this->unifiedEntry();
        $table = $this->createTable($context);
        $query = fn (): BaseQuery => $this->queryThroughEntry($entry, $table);
        $pdo = $entry->connect();
        $this->assertSame('kdb', $pdo->getAttribute(PDO::ATTR_DRIVER_NAME));

        $result = $entry->transaction(static function () use ($query) {
            return $query()->insert(['id' => 11, 'label' => 'committed']);
        });
        $this->assertSame(1, $result);

        $entry->startTrans();
        $query()->insert(['id' => 12, 'label' => 'committed explicitly']);
        $entry->commit();
        $entry->startTrans();
        $query()->insert(['id' => 13, 'label' => 'rolled back']);
        $entry->rollback();

        $error = new RuntimeException('rollback unified transaction');
        $caught = $this->assertThrows(RuntimeException::class, static function () use ($entry, $query, $error) {
            $entry->transaction(static function () use ($query, $error) {
                $query()->insert(['id' => 14, 'label' => 'rolled back by callback']);
                throw $error;
            });
        });
        $this->assertSame($error, $caught);
        $this->assertSame([11, 12], $this->storedIds($context, $table));

        $this->assertSame($entry, $entry->close());
        $this->assertTrue($pdo !== $entry->connect(), '关闭后应建立新的 PDO 连接');
        $this->assertSame('committed', $query()->where('id', 11)->value('label'));
    }

    public function testGeneratedIdThroughUnifiedEntry(): void
    {
        [$context, $entry] = $this->unifiedEntry();
        $table = $context->uniqueName('entry_generated');
        $name = $context->quoteIdentifier($table);
        $id = $context->quoteIdentifier('id');
        $label = $context->quoteIdentifier('label');
        $sequence = null;
        $data = ['label' => 'generated'];

        if ($this->mode() === 'oracle') {
            $sequenceName = $context->uniqueName('entry_sequence');
            $sequence = $context->quoteIdentifier($sequenceName);
            $context->execute('CREATE SEQUENCE ' . $sequence . ' START WITH 100');
            $context->trackObject('SEQUENCE', $sequenceName);
            $key = 'NUMBER(10) PRIMARY KEY';
            $data['id'] = new Raw($sequence . '.NEXTVAL');
        } else {
            $key = $this->mode() === 'mysql' ? 'INT AUTO_INCREMENT PRIMARY KEY' : 'INT IDENTITY(1,1) PRIMARY KEY';
        }

        $context->execute('CREATE TABLE ' . $name . ' (' . $id . ' ' . $key . ', ' . $label . ' VARCHAR(40))');
        $context->trackObject('TABLE', $table);
        $query = $this->queryThroughEntry($entry, $table);
        if ($sequence !== null) {
            $query->sequence($sequence);
        }
        $insertedId = $query->insertGetId($data);
        $expected = $sequence === null ? '1' : '100';
        $this->assertSame($expected, (string) $insertedId);
        $this->assertSame($insertedId, $entry->getLastInsID($query, $sequence));
        $this->assertSame([(int) $expected], $this->storedIds($context, $table));
    }

    private function unifiedEntry(): array
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证 KingbaseES 统一连接入口。');
        }
        $context = $this->context()->newContext(['type' => 'kingbase', 'kingbase_mode' => 'auto']);
        $entry = $context->connection();
        $this->assertTrue($entry instanceof Kingbase, '从 DbManager 取得的是统一连接器');
        $this->assertSame($this->mode(), $entry->getKingbaseMode());
        return [$context, $entry];
    }

    private function queryThroughEntry(Kingbase $entry, string $table): BaseQuery
    {
        $queryClass = $entry->getQueryClass();
        $query = new $queryClass($entry);
        $this->assertSame($entry, $query->getConnection());
        return $query->table($table);
    }

    private function createTable(Context $context): string
    {
        $table = $context->uniqueName('entry_ops');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table) . ' ('
            . $context->quoteIdentifier('id') . ' INT PRIMARY KEY, ' . $context->quoteIdentifier('label') . ' VARCHAR(40))');
        $context->trackObject('TABLE', $table);
        return $table;
    }

    private function storedIds(Context $context, string $table): array
    {
        $id = $context->quoteIdentifier('id');
        $rows = $context->observe('SELECT ' . $id . ' FROM ' . $context->quoteIdentifier($table) . ' ORDER BY ' . $id);
        return array_map(static fn (array $row): int => (int) reset($row), $rows);
    }
}
