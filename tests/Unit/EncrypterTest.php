<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Encrypter;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EncrypterTest extends TestCase
{
    public function testEncryptDecryptRoundTrip(): void
    {
        $encrypter = new Encrypter('kunci-rahasia-aplikasi');
        $cipher = $encrypter->encrypt('password-pppoe-123');

        self::assertNotSame('password-pppoe-123', $cipher);
        self::assertStringStartsWith('v1:', $cipher);
        self::assertSame('password-pppoe-123', $encrypter->decrypt($cipher));
    }

    public function testCiphertextIsRandomized(): void
    {
        $encrypter = new Encrypter('kunci-rahasia-aplikasi');

        self::assertNotSame($encrypter->encrypt('sama'), $encrypter->encrypt('sama'));
    }

    public function testTamperedCiphertextFailsSafely(): void
    {
        $encrypter = new Encrypter('kunci-rahasia-aplikasi');
        $cipher = $encrypter->encrypt('password-pppoe-123');
        $tampered = substr($cipher, 0, -2) . 'AA';

        self::assertSame('', $encrypter->decrypt($tampered));
        self::assertSame('', (new Encrypter('kunci-lain'))->decrypt($cipher));
    }

    public function testLegacyPlaintextIsPassedThrough(): void
    {
        self::assertSame('password-lama', (new Encrypter('kunci'))->decrypt('password-lama'));
    }

    public function testEncryptRequiresKey(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('APP_KEY');

        (new Encrypter(''))->encrypt('rahasia');
    }

    public function testEmptyValueDecryptsToEmptyString(): void
    {
        self::assertSame('', (new Encrypter('kunci'))->decrypt(null));
        self::assertSame('', (new Encrypter('kunci'))->decrypt(''));
    }
}
