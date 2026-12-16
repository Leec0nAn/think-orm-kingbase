<?php

declare(strict_types=1);

namespace tests\kingbase\unit;

use PDO;
use PHPUnit\Framework\TestCase;
use think\db\connector\KingbaseOracle;

class KingbaseBitColumnBindingTest extends TestCase
{
    /**
     * @dataProvider catalogBitTypes
     */
    public function testRestoresOnlyMultibitLengthAndChoosesBindingType(
        string $catalogType,
        mixed $catalogLength,
        string $expectedType,
        int $expectedBinding
    ): void {
        $connector = new class (['type' => 'kingbaseOracle']) extends KingbaseOracle {
            public string $catalogType;
            public mixed $catalogLength;

            public function getFields(string $tableName): array
            {
                return ['mask' => ['type' => $this->completeKingbaseBitType($this->catalogType, $this->catalogLength)]];
            }
        };
        $connector->catalogType = $catalogType;
        $connector->catalogLength = $catalogLength;

        self::assertSame($expectedType, $connector->getFields('flags')['mask']['type']);
        $type = $connector->getTableFieldsInfo('flags')['mask'];
        self::assertSame($expectedBinding, $connector->getFieldBindType($type));
    }

    public static function catalogBitTypes(): array
    {
        return [
            'Oracle storage type' => ['pg_catalog.bit', 8, 'pg_catalog.bit(8)', PDO::PARAM_STR],
            'variable bit string width returned as text' => ['bit varying', '8', 'bit varying(8)', PDO::PARAM_STR],
            'variable bit string alias' => ['varbit', 8, 'varbit(8)', PDO::PARAM_STR],
            'single bit with reported length' => ['pg_catalog.bit', 1, 'pg_catalog.bit', PDO::PARAM_INT],
            'single bit without length' => ['bit', null, 'bit', PDO::PARAM_INT],
            'invalid bit length' => ['bit', '8 bits', 'bit', PDO::PARAM_INT],
            'already qualified type with length' => ['pg_catalog.bit(8)', 8, 'pg_catalog.bit(8)', PDO::PARAM_STR],
            'existing MySQL style' => ['bit(8)', null, 'bit(8)', PDO::PARAM_STR],
            'non-bit type with length' => ['character varying', 32, 'character varying', PDO::PARAM_STR],
        ];
    }
}
