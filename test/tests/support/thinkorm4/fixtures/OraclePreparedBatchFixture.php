<?php
namespace KingbaseTestSuite\Support\thinkorm4\fixtures;

/** 读取真实执行的批量 INSERT 和四个绑定项；不规定各列的值或绑定类型。 */
trait OraclePreparedBatchFixture
{
    protected function readPreparedBatch($statementMessage = '')
    {
        $driver = $this->context()->driver();
        $statementProperty = new \ReflectionProperty($driver, 'PDOStatement');
        $statementProperty->setAccessible(true);
        $statement = $statementProperty->getValue($driver);
        $this->assertTrue($statement instanceof \PDOStatement, $statementMessage);
        $sql = $statement->queryString;

        $bindProperty = new \ReflectionProperty($driver, 'bind');
        $bindProperty->setAccessible(true);
        return array($sql, $bindProperty->getValue($driver));
    }

    protected function assertTwoRowValuesBindings($sql, $bindings, $selectMessage = '', $valuesMessage = '', $bindingMessage = '')
    {
        $placeholder = ':([A-Za-z_][A-Za-z0-9_]*)';
        $row = '\(\s*' . $placeholder . '\s*,\s*' . $placeholder . '\s*\)';
        $this->assertSame(0, preg_match('/\bSELECT\b|\bUNION\s+ALL\b/i', $sql), $selectMessage);
        $this->assertSame(1, preg_match('/\A\s*INSERT\s+INTO\s+.+?\bVALUES\s*'
            . $row . '\s*,\s*' . $row . '\s*\z/is', $sql, $matches), $valuesMessage);

        $keys = array_slice($matches, 1);
        $this->assertCount(4, array_unique($keys));
        $this->assertCount(4, $bindings);
        $this->assertSame([], array_diff($keys, array_keys($bindings)), $bindingMessage);

        return $keys;
    }
}
