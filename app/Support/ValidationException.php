<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class ValidationException extends RuntimeException
{
    /**
     * @param array<string, string> $errors
     * @param array<string, mixed> $old
     */
    public function __construct(
        public readonly string $redirectTo,
        public readonly array $errors,
        public readonly array $old = [],
        string $message = 'Data yang dikirim belum valid.',
    ) {
        parent::__construct($message);
    }
}
