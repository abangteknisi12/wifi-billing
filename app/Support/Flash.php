<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pesan flash dan data form lama untuk satu request berikutnya.
 */
final class Flash
{
    public static function boot(): void
    {
        $_SESSION['_flash_prev'] = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
    }

    public static function success(string $message): void
    {
        self::push('success', $message);
    }

    public static function error(string $message): void
    {
        self::push('danger', $message);
    }

    public static function warning(string $message): void
    {
        self::push('warning', $message);
    }

    public static function info(string $message): void
    {
        self::push('info', $message);
    }

    private static function push(string $type, string $message): void
    {
        $_SESSION['_flash']['messages'][] = ['type' => $type, 'message' => $message];
    }

    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    public static function validation(array $errors, array $old = [], ?string $message = null): void
    {
        $_SESSION['_flash']['errors'] = $errors;
        $_SESSION['_flash']['old'] = $old;

        if ($message !== null) {
            self::error($message);
        }
    }

    /**
     * @return array<int, array{type: string, message: string}>
     */
    public static function messages(): array
    {
        return $_SESSION['_flash_prev']['messages'] ?? [];
    }

    /**
     * @return array<string, string>
     */
    public static function errors(): array
    {
        return $_SESSION['_flash_prev']['errors'] ?? [];
    }

    public static function old(string $key, mixed $default = null): mixed
    {
        return $_SESSION['_flash_prev']['old'][$key] ?? $default;
    }
}
