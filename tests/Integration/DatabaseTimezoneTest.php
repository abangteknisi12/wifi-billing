<?php

declare(strict_types=1);

namespace Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use Tests\Support\DatabaseTestCase;

final class DatabaseTimezoneTest extends DatabaseTestCase
{
    public function testSessionTimezoneMatchesApplicationTimezone(): void
    {
        $expected = (new DateTimeImmutable('now', new DateTimeZone(date_default_timezone_get())))->format('P');
        $actual = (string) $this->pdo->query('SELECT @@session.time_zone')->fetchColumn();

        self::assertSame($expected, $actual);
    }

    public function testDatabaseDateMatchesPhpDate(): void
    {
        $databaseDate = (string) $this->pdo->query('SELECT CURDATE()')->fetchColumn();

        self::assertSame(date('Y-m-d'), $databaseDate);
    }
}
