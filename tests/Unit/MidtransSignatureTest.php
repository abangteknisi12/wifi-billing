<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\MidtransClient;
use PHPUnit\Framework\TestCase;

final class MidtransSignatureTest extends TestCase
{
    public function testSignatureMatchesMidtransSha512Formula(): void
    {
        $signature = MidtransClient::signature(
            'PAY-20261214-ABC123',
            '200',
            '175000.00',
            'SB-Mid-server-test',
        );

        self::assertSame(
            'de6b778a0cb053227cd678d0d1b5fcb517d5b29d519f27358d4cf144f6b242cc37e914082bc178c66491481e14c4bee4aac870d2c56cc8b319b38a157fcf3e36',
            $signature,
        );
        self::assertMatchesRegularExpression('/^[0-9a-f]{128}$/', $signature);
    }

    public function testDifferentInputProducesDifferentSignature(): void
    {
        $first = MidtransClient::signature('ORDER-1', '200', '10000.00', 'server-key');
        $second = MidtransClient::signature('ORDER-2', '200', '10000.00', 'server-key');

        self::assertNotSame($first, $second);
    }
}
