<?php
declare(strict_types=1);

namespace KingbaseTestSuite\ThinkORM4\AdapterPoints;

use KingbaseTestSuite\Support\ThinkORM4TestCase;
use PDO;

final class BitStringBindingTest extends ThinkORM4TestCase
{
    public function testBitStringBoundWriteRoundTrip(): void
    {
        if ('kingbase' !== $this->backend() || !in_array($this->mode(), ['oracle', 'sqlserver'], true)) {
            $this->notApplicable('验证 KingbaseES Oracle 和 SQL Server 模式支持的多位位串。');
        }

        $context = $this->context();
        $table = $context->uniqueName('bit_string_binding');
        $qualified = $context->quoteIdentifier($table);
        $types = ['variable_bits' => 'BIT VARYING(8)'];
        if ('oracle' === $this->mode()) {
            $types['fixed_bits'] = 'BIT(8)';
        }

        $definition = ['id INT PRIMARY KEY', 'single_bit BIT NULL'];
        foreach ($types as $column => $type) {
            $definition[] = $context->quoteIdentifier($column) . ' ' . $type . ' NOT NULL';
        }
        $context->execute('CREATE TABLE ' . $qualified . ' (' . implode(', ', $definition) . ')');
        $context->trackObject('TABLE', $table);
        $fields = array_change_key_case($context->connection()->getFields($table));
        $binding = array_change_key_case($context->connection()->getTableInfo($table, 'bind'));

        $this->assertSame(PDO::PARAM_INT, $binding['single_bit']);
        $data = ['id' => 123];
        $columns = [];
        foreach (array_keys($types) as $column) {
            $this->assertSame(1, preg_match('/\(\s*8\s*\)$/', $fields[$column]['type']));
            $this->assertSame(PDO::PARAM_STR, $binding[$column]);
            $data[$column] = '00000101';
            $quotedColumn = $context->quoteIdentifier($column);
            $columns[] = 'CAST(' . $quotedColumn . ' AS TEXT) AS ' . $quotedColumn;
        }

        try {
            $this->assertSame(1, $context->tableQuery($table)->insert($data));
        } finally {
            $context->releaseStatement();
        }

        $stored = $context->observe('SELECT ' . implode(', ', $columns) . ' FROM ' . $qualified . ' WHERE id = 123');
        $this->assertCount(1, $stored);
        $actual = array_change_key_case($stored[0]);
        foreach (array_keys($types) as $column) {
            $this->assertSame($data[$column], $actual[$column]);
        }
    }
}
