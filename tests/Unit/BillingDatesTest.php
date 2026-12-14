<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\BillingDates;
use PHPUnit\Framework\TestCase;

final class BillingDatesTest extends TestCase
{
    public function testAddMonthsKeepsBillingDayAndClampsToMonthEnd(): void
    {
        self::assertSame('2026-02-28', BillingDates::addMonths('2026-01-31', 1, 31));
        self::assertSame('2026-03-31', BillingDates::addMonths('2026-01-31', 2, 31));
        self::assertSame('2026-04-30', BillingDates::addMonths('2026-03-15', 1, 31));
        self::assertSame('2025-12-15', BillingDates::addMonths('2026-01-15', -1, 15));
    }

    public function testUpcomingBillingDate(): void
    {
        self::assertSame('2026-12-15', BillingDates::upcomingBillingDate(15, '2026-12-10'));
        self::assertSame('2027-01-15', BillingDates::upcomingBillingDate(15, '2026-12-15'));
        self::assertSame('2026-12-31', BillingDates::upcomingBillingDate(31, '2026-12-01'));
        self::assertSame('2026-02-28', BillingDates::upcomingBillingDate(31, '2026-02-01'));
    }

    public function testPeriodAndDayHelpers(): void
    {
        self::assertSame('2026-12', BillingDates::periodKey('2026-12-14'));
        self::assertSame('2026-12-17', BillingDates::addDays('2026-12-14', 3));
        self::assertSame('2026-12-11', BillingDates::addDays('2026-12-14', -3));
        self::assertTrue(BillingDates::isPast('2026-12-13', '2026-12-14'));
        self::assertFalse(BillingDates::isPast('2026-12-14', '2026-12-14'));
        self::assertSame(29, BillingDates::daysInMonth(2028, 2));
    }
}
