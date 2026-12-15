<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\RouterOsProtocol;
use PHPUnit\Framework\TestCase;

final class RouterOsProtocolTest extends TestCase
{
    public function testEncodesLengthBoundaries(): void
    {
        self::assertSame("\x7F", RouterOsProtocol::encodeLength(0x7F));
        self::assertSame("\x80\x80", RouterOsProtocol::encodeLength(0x80));
        self::assertSame("\xBF\xFF", RouterOsProtocol::encodeLength(0x3FFF));
        self::assertSame("\xC0\x40\x00", RouterOsProtocol::encodeLength(0x4000));
        self::assertSame("\xDF\xFF\xFF", RouterOsProtocol::encodeLength(0x1FFFFF));
        self::assertSame("\xE0\x20\x00\x00", RouterOsProtocol::encodeLength(0x200000));
        self::assertSame("\xEF\xFF\xFF\xFF", RouterOsProtocol::encodeLength(0x0FFFFFFF));
        self::assertSame("\xF0\x10\x00\x00\x00", RouterOsProtocol::encodeLength(0x10000000));
    }

    public function testEncodesSentenceWithTerminator(): void
    {
        $encoded = RouterOsProtocol::encodeSentence(['/login', '=name=admin', '']);

        self::assertSame(
            "\x06/login\x0B=name=admin\x00\x00",
            $encoded,
        );
    }

    public function testReadSentenceRoundTrip(): void
    {
        $words = ['/ppp/secret/add', '=name=budi', '=profile=default', '=disabled=no'];
        $stream = fopen('php://temp', 'r+');

        self::assertIsResource($stream);
        fwrite($stream, RouterOsProtocol::encodeSentence($words));
        rewind($stream);

        self::assertSame($words, RouterOsProtocol::readSentence($stream));

        fclose($stream);
    }

    public function testReadWordHandlesLongValues(): void
    {
        $value = str_repeat('a', 20000);
        $stream = fopen('php://temp', 'r+');

        self::assertIsResource($stream);
        fwrite($stream, RouterOsProtocol::encodeWord($value) . "\x00");
        rewind($stream);

        self::assertSame($value, RouterOsProtocol::readWord($stream));
        self::assertSame('', RouterOsProtocol::readWord($stream));

        fclose($stream);
    }

    public function testReadSentenceReturnsNullOnEof(): void
    {
        $stream = fopen('php://temp', 'r+');

        self::assertIsResource($stream);
        self::assertNull(RouterOsProtocol::readSentence($stream));

        fclose($stream);
    }
}
