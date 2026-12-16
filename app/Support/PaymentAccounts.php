<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Daftar rekening bank/e-wallet yang disimpan sebagai JSON pada tabel settings.
 */
final class PaymentAccounts
{
    /** @var array<int, string> */
    public const TYPES = ['bank', 'ewallet'];

    /**
     * @param array<string, mixed> $settings
     * @return array<int, array{label: string, number: string, holder: string, type: string}>
     */
    public static function fromSettings(array $settings): array
    {
        $raw = trim((string) ($settings['payment_accounts'] ?? ''));
        $decoded = $raw !== '' ? json_decode($raw, true) : null;
        $accounts = is_array($decoded) ? self::normalize($decoded) : [];

        if ($accounts !== []) {
            return $accounts;
        }

        $label = trim((string) ($settings['bank_name'] ?? ''));
        $number = trim((string) ($settings['bank_account_number'] ?? ''));
        $holder = trim((string) ($settings['bank_account_name'] ?? ''));

        if ($label === '' || $number === '') {
            return [];
        }

        return [[
            'label' => $label,
            'number' => $number,
            'holder' => $holder,
            'type' => 'bank',
        ]];
    }

    /**
     * @param array<int|string, mixed> $rows
     * @return array<int, array{label: string, number: string, holder: string, type: string}>
     */
    public static function normalize(array $rows): array
    {
        $accounts = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $label = trim((string) ($row['label'] ?? ''));
            $number = trim((string) ($row['number'] ?? ''));
            $holder = trim((string) ($row['holder'] ?? ''));
            $type = (string) ($row['type'] ?? 'bank');

            if ($label === '' && $number === '' && $holder === '') {
                continue;
            }

            if ($label === '' || $number === '') {
                continue;
            }

            $accounts[] = [
                'label' => $label,
                'number' => $number,
                'holder' => $holder,
                'type' => in_array($type, self::TYPES, true) ? $type : 'bank',
            ];
        }

        return $accounts;
    }

    /**
     * @param array<int, array{label: string, number: string, holder: string, type: string}> $accounts
     */
    public static function toJson(array $accounts): string
    {
        return (string) json_encode($accounts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param array<int, array{label: string, number: string, holder: string, type: string}> $accounts
     * @return array{label: string, number: string, holder: string, type: string}|null
     */
    public static function primary(array $accounts): ?array
    {
        foreach ($accounts as $account) {
            if ($account['type'] === 'bank') {
                return $account;
            }
        }

        return $accounts[0] ?? null;
    }

    /**
     * @param array<int, array{label: string, number: string, holder: string, type: string}> $accounts
     * @return array<int, array{label: string, number: string, holder: string, type: string}>
     */
    public static function byType(array $accounts, string $type): array
    {
        return array_values(array_filter(
            $accounts,
            static fn (array $account): bool => $account['type'] === $type,
        ));
    }
}
