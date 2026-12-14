<?php

declare(strict_types=1);

namespace App\Http;

use RuntimeException;

final class HttpException extends RuntimeException
{
    /** @var array<string, string> */
    public readonly array $headers;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $statusCode,
        string $message = '',
        array $headers = [],
    ) {
        parent::__construct($message !== '' ? $message : self::defaultMessage($statusCode));
        $this->headers = $headers;
    }

    private static function defaultMessage(int $status): string
    {
        return match ($status) {
            403 => 'Anda tidak memiliki akses ke halaman ini.',
            404 => 'Halaman yang Anda cari tidak ditemukan.',
            405 => 'Metode request tidak diizinkan.',
            419 => 'Sesi formulir kedaluwarsa. Silakan muat ulang halaman.',
            429 => 'Terlalu banyak percobaan. Coba lagi beberapa saat lagi.',
            default => 'Terjadi kesalahan pada server.',
        };
    }
}
