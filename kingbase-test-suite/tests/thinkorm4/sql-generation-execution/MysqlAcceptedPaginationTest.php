<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\Support\ThinkORM4TestCase;

class MysqlAcceptedPaginationTest extends ThinkORM4TestCase
{
    protected function setUp(): void
    {
        if ($this->mode() !== 'mysql' || $this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证金仓 MySQL 兼容模式。');
        }
    }

    public function testPaginationEdges(): void
    {
        $context = $this->context();
        $table = $context->uniqueName('page_edges');
        $context->execute('CREATE TABLE ' . $context->quoteIdentifier($table)
            . ' (`id` INT PRIMARY KEY, `status` TINYINT(1) NOT NULL)');
        $context->trackObject('TABLE', $table);
        $rows = [];
        for ($id = 1; $id <= 100; $id++) {
            $rows[] = ['id' => $id, 'status' => $id % 2];
        }
        $context->tableQuery($table)->insertAll($rows);

        $last = $context->tableQuery($table)->where('status', 1)->order('id')
            ->paginate(['list_rows' => 10, 'page' => 100]);
        $this->assertEquals(5, $last->currentPage());
        $this->assertEquals(5, $last->lastPage());

        $first = $context->tableQuery($table)->where('status', 1)->order('id')
            ->paginate(['list_rows' => 10, 'page' => 0]);
        $this->assertEquals(1, $first->currentPage());
        $this->assertCount(10, $first);

        $empty = $context->tableQuery($table)->where('status', 2)->order('id')->paginate(10, false);
        $this->assertEquals(0, $empty->total());
        $this->assertEquals(0, $empty->lastPage());
        $this->assertCount(0, $empty);
        $this->assertFalse($empty->hasPages());
    }
}
