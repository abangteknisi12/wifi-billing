<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Token CSRF per session.
 */
final class Csrf
{
    public static function token(): string
    {
        $token = $_SESSION['_csrf_token'] ?? null;

        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $_SESSION['_csrf_token'] = $token;
        }

        return $token;
    }

    public static function verify(?string $token): bool
    {
        $expected = $_SESSION['_csrf_token'] ?? null;

        return is_string($expected) && is_string($token) && $token !== '' && hash_equals($expected, $token);
    }

    public static function rotate(): void
    {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
}
