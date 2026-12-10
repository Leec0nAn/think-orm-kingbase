<?php
namespace KingbaseTestSuite\Support;

/** 先执行原接口写入，再通过该场景的独立读取路径核对落库主键和字段。 */
trait WriteReadbackScenario
{
    final protected function verifyWrittenRows(callable $write, callable $readback, array $expectedIds,
        array $expectedColumnsById, array $integerColumns = array())
    {
        $returned = $write();
        $stored = $readback();
        $actualIds = array();
        foreach ($stored as $row) {
            $actualIds[] = (int) $row['id'];
        }
        $this->assertSame($expectedIds, $actualIds);

        foreach ($expectedIds as $index => $id) {
            if (!isset($expectedColumnsById[$id])) {
                continue;
            }
            foreach ($expectedColumnsById[$id] as $field => $expected) {
                $actual = $stored[$index][$field];
                if (in_array($field, $integerColumns, true)) {
                    $actual = (int) $actual;
                }
                $this->assertSame($expected, $actual);
            }
        }
        return $returned;
    }
}
