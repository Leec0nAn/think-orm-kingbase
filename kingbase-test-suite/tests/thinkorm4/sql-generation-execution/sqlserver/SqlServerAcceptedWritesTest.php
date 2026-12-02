<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\ThinkORM4\CoreModes\SqlServer\SqlServerCoreTest;

require_once __DIR__ . '/SqlServerCoreTest.php';

class SqlServerAcceptedWritesTest extends SqlServerCoreTest
{
    protected function setUp(): void
    {
        if ($this->backend() !== 'kingbase') {
            $this->notApplicable('本用例验证金仓 SQL Server 兼容模式。');
        }
        parent::setUp();
    }

    public function testExplicitKeyWriteValues(): void
    {
        $this->modeTable($this->table)->insertGetId(['id' => 42, 'name' => 'explicit-key']);

        $stored = $this->modeStored($this->table);
        $this->assertSame([1, 2, 3, 42], $this->ids($stored));
        $this->assertSame('explicit-key', $stored[3]['name']);
    }
}
