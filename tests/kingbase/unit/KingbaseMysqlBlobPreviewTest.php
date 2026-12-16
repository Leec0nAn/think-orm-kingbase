<?php

declare(strict_types=1);

namespace tests\kingbase\unit;

use PDO;
use PHPUnit\Framework\TestCase;
use think\db\connector\KingbaseMysql;

class KingbaseMysqlBlobPreviewTest extends TestCase
{
    public function testBlobBytesAreRenderedAsHexWithoutConnecting(): void
    {
        $connector = new KingbaseMysql(['type' => 'kingbaseMysql']);
        $bytes = "\x00\x27\x5c\xff\x3f";

        self::assertSame(
            "INSERT INTO files (payload) VALUES (X'00275cff3f')",
            $connector->getRealSql('INSERT INTO files (payload) VALUES (:payload)', [
                'payload' => [$bytes, PDO::PARAM_LOB],
            ])
        );
    }

    public function testEmptyBlobAndNullRemainDistinct(): void
    {
        $connector = new KingbaseMysql(['type' => 'kingbaseMysql']);

        self::assertSame(
            "UPDATE files SET payload = X'', optional_payload = NULL",
            $connector->getRealSql(
                'UPDATE files SET payload = :payload, optional_payload = :optional_payload',
                [
                    'payload' => ['', PDO::PARAM_LOB],
                    'optional_payload' => [null, PDO::PARAM_LOB],
                ]
            )
        );
    }

    public function testLobStreamIsNotReadAndLaterPositionIsRendered(): void
    {
        $connector = new KingbaseMysql(['type' => 'kingbaseMysql']);
        $stream = fopen('php://temp', 'w+b');
        self::assertIsResource($stream);
        fwrite($stream, 'data');
        fseek($stream, 1);

        try {
            self::assertSame(
                "INSERT INTO files (payload, backup, id) VALUES (?, X'0102', 123)",
                $connector->getRealSql('INSERT INTO files (payload, backup, id) VALUES (?, ?, ?)', [
                    [$stream, PDO::PARAM_LOB],
                    ["\x01\x02", PDO::PARAM_LOB],
                    [123, PDO::PARAM_INT],
                ])
            );
            self::assertSame(1, ftell($stream));
        } finally {
            fclose($stream);
        }
    }

    public function testOrdinaryBindingsKeepExistingStringAndNumberRendering(): void
    {
        $connector = new KingbaseMysql(['type' => 'kingbaseMysql']);

        self::assertSame(
            "SELECT E'A?B\\'C', 0, E'1.5'",
            $connector->getRealSql('SELECT ?, ?, ?', [
                ["A?B'C", PDO::PARAM_STR],
                ['', PDO::PARAM_INT],
                [1.5, KingbaseMysql::PARAM_FLOAT],
            ])
        );
    }
}
