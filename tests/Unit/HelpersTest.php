<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function testEscapingUsesHtmlEntities(): void
    {
        self::assertSame('&lt;script&gt;alert(&#039;x&#039;)&lt;/script&gt;', e("<script>alert('x')</script>"));
        self::assertSame('Budi &amp; Siti', e('Budi & Siti'));
    }

    public function testMoneyFormatting(): void
    {
        self::assertSame('Rp 175.000', money(175000));
        self::assertSame('Rp 0', money(null));
    }

    public function testWhatsappLinkNormalizesIndonesianNumbers(): void
    {
        self::assertSame('https://wa.me/6281234567890', wa_link('0812-3456-7890'));
        self::assertSame('https://wa.me/6281234567890', wa_link('+62 812 3456 7890'));
    }

    public function testFeatureListSplitsLines(): void
    {
        self::assertSame(
            ['Unlimited', 'Gratis modem'],
            feature_list("Unlimited\r\n\r\n  Gratis modem  \n"),
        );
    }

    public function testPeriodAndOverdueHelpers(): void
    {
        self::assertSame('Desember 2026', format_period('2026-12'));
        self::assertSame('-', format_period(null));
        self::assertTrue(is_overdue(['status' => 'unpaid', 'due_date' => date('Y-m-d', strtotime('-1 day'))]));
        self::assertFalse(is_overdue(['status' => 'paid', 'due_date' => date('Y-m-d', strtotime('-1 day'))]));
        self::assertTrue(invoice_payable(['status' => 'unpaid', 'total' => 1000]));
        self::assertFalse(invoice_payable(['status' => 'unpaid', 'total' => 0]));
    }
}
