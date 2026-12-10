<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\FrameworkRegression;

use KingbaseTestSuite\ThinkORM4\CoreModes\SqlServer\SqlServerCoreTest;

require_once __DIR__ . '/SqlServerCoreTest.php';

class SqlServerExplicitKeyWriteTest extends SqlServerCoreTest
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
        $this->verifyModeWrittenRows($this->table, function () {
            return $this->modeTable($this->table)->insertGetId(['id' => 123, 'name' => 'explicit-key']);
        }, [1, 2, 3, 123], [123 => ['name' => 'explicit-key']]);
    }
}
