<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Registry konfigurasi aplikasi dengan akses notasi titik.
 */
final class Config
{
    /** @var array<string, mixed> */
    private static array $items = [];

    /**
     * @param array<string, mixed> $items
     */
    public static function set(array $items): void
    {
        self::$items = $items;
    }

    public static function get(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return self::$items;
        }

        $value = self::$items;

        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}
