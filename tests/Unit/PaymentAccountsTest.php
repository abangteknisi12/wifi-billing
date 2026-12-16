<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\PaymentAccounts;
use PHPUnit\Framework\TestCase;

final class PaymentAccountsTest extends TestCase
{
    public function testParsesAccountsFromJsonSetting(): void
    {
        $settings = [
            'payment_accounts' => json_encode([
                ['label' => 'BRI', 'number' => '548701015172538', 'holder' => 'HENDRA YONO', 'type' => 'bank'],
                ['label' => 'DANA', 'number' => '082284665609', 'holder' => 'HENDRA YONO', 'type' => 'ewallet'],
            ]),
        ];

        $accounts = PaymentAccounts::fromSettings($settings);

        self::assertCount(2, $accounts);
        self::assertSame('BRI', $accounts[0]['label']);
        self::assertSame('bank', $accounts[0]['type']);
        self::assertSame('ewallet', $accounts[1]['type']);
    }

    public function testFallsBackToLegacySingleBankSettings(): void
    {
        $accounts = PaymentAccounts::fromSettings([
            'payment_accounts' => '',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'NetBill Internet',
        ]);

        self::assertSame([[
            'label' => 'BCA',
            'number' => '1234567890',
            'holder' => 'NetBill Internet',
            'type' => 'bank',
        ]], $accounts);
    }

    public function testMalformedJsonFallsBackToLegacySettings(): void
    {
        $accounts = PaymentAccounts::fromSettings([
            'payment_accounts' => '{bukan json',
            'bank_name' => 'BNI',
            'bank_account_number' => '1387519982',
            'bank_account_name' => 'HENDRA YONO',
        ]);

        self::assertCount(1, $accounts);
        self::assertSame('BNI', $accounts[0]['label']);
    }

    public function testNormalizeSkipsEmptyRowsAndFixesUnknownType(): void
    {
        $accounts = PaymentAccounts::normalize([
            ['label' => '', 'number' => '', 'holder' => '', 'type' => 'bank'],
            ['label' => 'OVO', 'number' => '082284665609', 'holder' => 'HENDRA YONO', 'type' => 'lainnya'],
        ]);

        self::assertCount(1, $accounts);
        self::assertSame('bank', $accounts[0]['type']);
    }

    public function testPrimaryPrefersFirstBankAccount(): void
    {
        $accounts = PaymentAccounts::normalize([
            ['label' => 'DANA', 'number' => '082284665609', 'holder' => 'HENDRA YONO', 'type' => 'ewallet'],
            ['label' => 'BRI', 'number' => '548701015172538', 'holder' => 'HENDRA YONO', 'type' => 'bank'],
        ]);

        self::assertSame('BRI', PaymentAccounts::primary($accounts)['label'] ?? null);
    }

    public function testToJsonRoundTrip(): void
    {
        $accounts = PaymentAccounts::normalize([
            ['label' => 'BTN', 'number' => '119301500010783', 'holder' => 'HENDRA YONO', 'type' => 'bank'],
        ]);

        self::assertSame($accounts, PaymentAccounts::normalize(
            json_decode(PaymentAccounts::toJson($accounts), true) ?? [],
        ));
    }
}
