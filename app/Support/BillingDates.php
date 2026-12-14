<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;

/**
 * Perhitungan tanggal siklus tagihan bulanan.
 */
final class BillingDates
{
    public static function daysInMonth(int $year, int $month): int
    {
        return (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)))->format('t');
    }

    public static function periodKey(string $date): string
    {
        return (new DateTimeImmutable($date))->format('Y-m');
    }

    /**
     * Tambah (atau kurangi) bulan dengan anchor hari tagihan.
     */
    public static function addMonths(string $date, int $months, int $billingDay): string
    {
        $base = new DateTimeImmutable($date);
        $firstOfTarget = $base->modify('first day of this month')->modify(($months >= 0 ? '+' : '') . $months . ' months');
        $day = min(max(1, $billingDay), (int) $firstOfTarget->format('t'));

        return $firstOfTarget->setDate(
            (int) $firstOfTarget->format('Y'),
            (int) $firstOfTarget->format('m'),
            $day,
        )->format('Y-m-d');
    }

    public static function nextBillingDate(string $from, int $billingDay): string
    {
        return self::addMonths($from, 1, $billingDay);
    }

    /**
     * Tanggal tagihan berikutnya yang masih akan datang (setelah $today).
     */
    public static function upcomingBillingDate(int $billingDay, ?string $today = null): string
    {
        $today = $today ?? date('Y-m-d');
        $current = new DateTimeImmutable($today);
        $billingDay = min(max(1, $billingDay), (int) $current->format('t'));

        if ((int) $current->format('j') < $billingDay) {
            return $current->setDate(
                (int) $current->format('Y'),
                (int) $current->format('m'),
                $billingDay,
            )->format('Y-m-d');
        }

        return self::nextBillingDate($today, $billingDay);
    }

    public static function addDays(string $date, int $days): string
    {
        return (new DateTimeImmutable($date))->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
    }

    public static function isPast(string $date, ?string $today = null): bool
    {
        return $date < ($today ?? date('Y-m-d'));
    }
}
