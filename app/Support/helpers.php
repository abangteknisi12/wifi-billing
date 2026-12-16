<?php

declare(strict_types=1);

use App\Support\Config;
use App\Support\Csrf;
use App\Support\Flash;

if (!function_exists('config')) {
    function config(?string $key = null, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        if (preg_match('~^https?://~i', $path)) {
            return $path;
        }

        $base = rtrim((string) config('url', ''), '/');

        if ($path === '') {
            return $base !== '' ? $base . '/' : '/';
        }

        return ($base !== '' ? $base : '') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url('assets/' . ltrim($path, '/'));
    }
}

if (!function_exists('current_path')) {
    function current_path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = '/' . trim($path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }
}

if (!function_exists('is_path')) {
    function is_path(string $prefix): bool
    {
        $path = current_path();
        $prefix = '/' . trim($prefix, '/');

        return $prefix === '/' ? $path === '/' : ($path === $prefix || str_starts_with($path, $prefix . '/'));
    }
}

if (!function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        return 'Rp ' . number_format((float) ($amount ?? 0), 0, ',', '.');
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, bool $withTime = false): string
    {
        if ($date === null || $date === '' || str_starts_with($date, '0000')) {
            return '-';
        }

        try {
            $value = new DateTimeImmutable($date, new DateTimeZone(config('timezone', 'Asia/Jakarta')));
        } catch (Exception) {
            return '-';
        }

        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        $formatted = $value->format('j') . ' ' . $months[(int) $value->format('n')] . ' ' . $value->format('Y');

        if ($withTime) {
            $formatted .= ' ' . $value->format('H:i');
        }

        return $formatted;
    }
}

if (!function_exists('format_period')) {
    function format_period(?string $period): string
    {
        if ($period === null || !preg_match('/^(\d{4})-(\d{2})$/', $period, $matches)) {
            return '-';
        }

        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        return ($months[(int) $matches[2]] ?? $matches[2]) . ' ' . $matches[1];
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $letters = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            if ($part !== '') {
                $letters .= mb_strtoupper(mb_substr($part, 0, 1));
            }
        }

        return $letters !== '' ? $letters : '?';
    }
}

if (!function_exists('status_class')) {
    function status_class(?string $status): string
    {
        return match ($status) {
            'active', 'paid' => 'success',
            'pending' => 'warning',
            'suspended', 'rejected', 'failed' => 'danger',
            'inactive', 'canceled', 'expired' => 'neutral',
            default => 'neutral',
        };
    }
}

if (!function_exists('status_label')) {
    function status_label(?string $status): string
    {
        return match ($status) {
            'active' => 'Aktif',
            'inactive' => 'Nonaktif',
            'pending' => 'Menunggu',
            'suspended' => 'Ditangguhkan',
            'paid' => 'Lunas',
            'unpaid' => 'Belum dibayar',
            'canceled' => 'Dibatalkan',
            'rejected' => 'Ditolak',
            'failed' => 'Gagal',
            'expired' => 'Kedaluwarsa',
            default => ucfirst((string) $status),
        };
    }
}

if (!function_exists('invoice_type_label')) {
    function invoice_type_label(?string $type): string
    {
        return match ($type) {
            'installation' => 'Instalasi',
            'monthly' => 'Bulanan',
            'manual' => 'Manual',
            default => ucfirst((string) $type),
        };
    }
}

if (!function_exists('provider_label')) {
    function provider_label(?string $provider): string
    {
        return match ($provider) {
            'manual' => 'Transfer Manual',
            'midtrans' => 'Midtrans',
            'cash' => 'Tunai',
            default => ucfirst((string) $provider),
        };
    }
}

if (!function_exists('method_label')) {
    function method_label(?string $method): string
    {
        return match ($method) {
            'bank_transfer' => 'Transfer Bank',
            'snap' => 'Online (Snap)',
            'cash' => 'Tunai',
            'qris' => 'QRIS',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'bank_transfer_va' => 'Virtual Account',
            'echannel' => 'Mandiri Bill',
            'cstore' => 'Gerai Retail',
            default => $method !== null && $method !== '' ? ucfirst(str_replace('_', ' ', $method)) : '-',
        };
    }
}

if (!function_exists('is_overdue')) {
    function is_overdue(array $invoice): bool
    {
        if (($invoice['status'] ?? '') !== 'unpaid' || empty($invoice['due_date'])) {
            return false;
        }

        return (string) $invoice['due_date'] < date('Y-m-d');
    }
}

if (!function_exists('invoice_payable')) {
    function invoice_payable(array $invoice): bool
    {
        return ($invoice['status'] ?? '') === 'unpaid' && (float) ($invoice['total'] ?? 0) > 0;
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('flash_messages')) {
    /**
     * @return array<int, array{type: string, message: string}>
     */
    function flash_messages(): array
    {
        return Flash::messages();
    }
}

if (!function_exists('validation_errors')) {
    /**
     * @return array<string, string>
     */
    function validation_errors(): array
    {
        return Flash::errors();
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        return Flash::old($key, $default);
    }
}

if (!function_exists('error')) {
    function error(string $field): ?string
    {
        return Flash::errors()[$field] ?? null;
    }
}

if (!function_exists('query_url')) {
    /**
     * Gabungkan query saat ini dengan parameter baru.
     *
     * @param array<string, mixed> $params
     */
    function query_url(array $params): string
    {
        $query = array_merge($_GET, $params);
        $query = array_filter($query, static fn ($value) => $value !== null && $value !== '');

        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

        return $path . ($query !== [] ? '?' . http_build_query($query) : '');
    }
}

if (!function_exists('wa_link')) {
    function wa_link(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62' . $digits;
        }

        return 'https://wa.me/' . $digits;
    }
}

if (!function_exists('payment_qr_url')) {
    /**
     * URL gambar QRIS: pakai unggahan terbaru bila ada, jika tidak gambar bawaan.
     *
     * @param array<string, mixed> $settings
     */
    function payment_qr_url(array $settings): string
    {
        $file = basename((string) ($settings['payment_qr_file'] ?? ''));
        $path = dirname(__DIR__, 2) . '/storage/payment/' . $file;

        if ($file !== '' && is_file($path)) {
            return url('/pembayaran/qr?v=' . (string) filemtime($path));
        }

        $image = trim((string) ($settings['payment_qr_image'] ?? 'img/qris-hf-media.jpg'));

        return $image !== '' ? asset($image) : '';
    }
}

if (!function_exists('feature_list')) {
    /**
     * @return array<int, string>
     */
    function feature_list(?string $features): array
    {
        $lines = preg_split('/\r\n|\r|\n/', (string) $features) ?: [];

        return array_values(array_filter(array_map('trim', $lines)));
    }
}
