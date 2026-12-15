<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Kesalahan komunikasi, autentikasi, atau operasi pada router MikroTik.
 */
final class MikrotikException extends RuntimeException
{
}
