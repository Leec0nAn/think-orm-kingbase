<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;

class MySqlQueryRegressionTest extends ThinkORM4TestCase
{
    private function fixture(): string
    {
        $context = $this->context();
        $table = $context->uniqueName('query_regression');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table)
            . ' (`id` INT PRIMARY KEY, `priority` INT NOT NULL, `active` TINYINT NOT NULL, `label` VARCHAR(30) NOT NULL)');
        $context->trackObject('TABLE', $table);
        return $table;
    }

    private function seed(string $table, array $rows): void
    {
        $context = $this->context();
        $sql = 'INSERT INTO ' . $context->quoteIdentifier($table)
            . ' (`id`,`priority`,`active`,`label`) VALUES (:id,:priority,:active,:label)';
        foreach ($rows as [$id, $priority, $active, $label]) {
            $context->execute($sql, ['id' => $id, 'priority' => $priority, 'active' => $active, 'label' => $label]);
        }
    }

    public function testOrderedOffsetAndPage(): void
    {
        $context = $this->context();
        $table = $this->fixture();
        // 插入次序、主键次序与优先级次序不同，避免少拼 ORDER BY 也能命中同一批记录。
        $this->seed($table, [[5, 10, 1, 'last'], [7, 50, 0, 'inactive'],
            [9, 30, 1, 'second'], [11, 20, 1, 'third'], [13, 40, 1, 'first']]);

        $offsetRows = $context->tableQuery($table)->field('id')->where('active', 1)
            ->order('priority', 'desc')->limit(1, 2)->select()->toArray();
        $pageRows = $context->tableQuery($table)->field('id')->where('active', 1)
            ->order('priority', 'desc')->page(2, 2)->select()->toArray();

        $this->assertSame([9, 11], array_map('intval', array_column($offsetRows, 'id')));
        $this->assertSame([11, 5], array_map('intval', array_column($pageRows, 'id')));
        foreach (array_merge($offsetRows, $pageRows) as $row) {
            $this->assertSame(['id'], array_keys($row));
        }
    }

    public function testUnionAllIncludesBothQueries(): void
    {
        $context = $this->context();
        $table = $this->fixture();
        $this->seed($table, [[1, 10, 1, 'first'], [2, 20, 1, 'excluded'], [3, 30, 1, 'second']]);
        $query = $context->tableQuery($table)->field('id,label')->where('id', 1)
            ->unionAll(function ($other) use ($table) {
                $other->table($table)->field('id,label')->where('id', 3);
            });
        $rows = $query->select()->toArray();
        $sql = $context->getLastSql();
        $actual = [];
        foreach ($rows as $row) {
            $actual[(int) $row['id']] = $row['label'];
        }
        ksort($actual);
        $this->log('union_builder_result', ['sql' => $sql, 'rows' => $rows]);
        $this->assertTrue((bool) preg_match('/\bUNION\s+ALL\b/i', $sql));
        // 不用主键索引替代总行数断言，重复返回同一行也应失败。
        $this->assertCount(2, $rows);
        $this->assertSame([1 => 'first', 3 => 'second'], $actual);
    }

    public function testOuterJoinsRetainUnmatchedRows(): void
    {
        $context = $this->context();
        $users = $this->fixture();
        $profiles = $this->fixture();
        $this->seed($users, [[1, 0, 1, 'matched user'], [2, 0, 1, 'user without profile']]);
        $this->seed($profiles, [[3, 1, 1, 'matched profile'], [4, 99, 1, 'profile without user']]);

        $query = fn () => $context->tableQuery($users)->alias('u');
        $join = [$profiles => 'p'];
        $left = $query()->leftJoin($join, 'u.id=p.priority')
            ->field('u.id,p.label AS profile_label')->order('u.id')->select()->toArray();
        $right = $query()->rightJoin($join, 'u.id=p.priority')
            ->field('p.id,u.label AS user_label')->order('p.id')->select()->toArray();

        $this->assertSame([[1, 'matched profile'], [2, null]], array_map(static function (array $row): array {
            return [(int) $row['id'], $row['profile_label']];
        }, $left));
        $this->assertSame([[3, 'matched user'], [4, null]], array_map(static function (array $row): array {
            return [(int) $row['id'], $row['user_label']];
        }, $right));
    }

    public function testInsertAllWritesEveryRow(): void
    {
        $context = $this->context();
        $table = $this->fixture();
        $written = $context->tableQuery($table)->insertAll([
            ['id' => 11, 'priority' => 31, 'active' => 1, 'label' => 'plain-a'],
            ['id' => 29, 'priority' => 72, 'active' => 0, 'label' => "plain-b's"],
        ]);
        $this->assertSame(2, $written);
        $actual = $context->observe('SELECT `id`,`priority`,`active`,`label` FROM '
            . $context->quoteIdentifier($table) . ' ORDER BY `id`');
        $values = array_map(static function (array $row): array {
            return [(int) $row['id'], (int) $row['priority'], (int) $row['active'], $row['label']];
        }, $actual);

        $this->assertSame([[11, 31, 1, 'plain-a'], [29, 72, 0, "plain-b's"]], $values);
    }
}
