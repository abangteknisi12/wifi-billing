<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class SettingRepository
{
    /** @var array<string, string>|null */
    private ?array $cache = null;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $defaults = [];
        foreach ((array) config('settings', []) as $key => $value) {
            $defaults[(string) $key] = (string) $value;
        }

        $rows = $this->pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        $values = $defaults;

        foreach ($rows as $row) {
            $values[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }

        return $this->cache = $values;
    }

    public function get(string $key, ?string $default = null): string
    {
        return $this->all()[$key] ?? $default ?? '';
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->get($key, (string) $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->get($key, $default ? '1' : '0');

        return in_array($value, ['1', 'true', 'on', 'yes'], true);
    }

    /**
     * @param array<string, string> $values
     */
    public function setMany(array $values): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = ?'
        );

        foreach ($values as $key => $value) {
            $statement->execute([$key, $value, $value]);
        }

        $this->cache = null;
    }

    public function flush(): void
    {
        $this->cache = null;
    }
}
