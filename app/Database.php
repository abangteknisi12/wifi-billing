<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

/**
 * PDO connection factory untuk MySQL (prepared statements only).
 */
final class Database
{
    private static ?PDO $connection = null;

    /**
     * @param array{host: string, port: int, database: string, username: string, password: string} $config
     */
    public static function connect(array $config): PDO
    {
        if (self::$connection instanceof PDO) {
            return self::$connection;
        }

        try {
            self::$connection = new PDO(self::dsn($config), $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);

            // Samakan zona waktu MySQL dengan zona waktu aplikasi agar CURDATE()
            // dan NOW() konsisten dengan tanggal yang dipakai PHP (mis. cron malam).
            $offset = (new \DateTimeImmutable('now', new \DateTimeZone(date_default_timezone_get())))->format('P');
            self::$connection->exec('SET time_zone = ' . self::$connection->quote($offset));
        } catch (PDOException $exception) {
            throw new RuntimeException('Koneksi database gagal: ' . $exception->getMessage(), (int) $exception->getCode(), $exception);
        }

        return self::$connection;
    }

    /**
     * @param array{host: string, port: int, database: string, username: string, password: string} $config
     */
    public static function dsn(array $config): string
    {
        return sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['port'],
            $config['database'],
        );
    }

    public static function disconnect(): void
    {
        self::$connection = null;
    }
}
