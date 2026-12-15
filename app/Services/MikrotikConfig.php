<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Nilai konfigurasi koneksi MikroTik dari environment variable.
 */
final class MikrotikConfig
{
    public function __construct(
        public readonly string $mode,
        public readonly string $host,
        public readonly int $port,
        public readonly string $username,
        public readonly string $password,
        public readonly bool $ssl,
        public readonly bool $verifyTls,
        public readonly int $timeout,
    ) {
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function fromArray(array $config): self
    {
        $mode = strtolower(trim((string) ($config['mode'] ?? 'api')));

        if (!in_array($mode, ['api', 'rest'], true)) {
            $mode = 'api';
        }

        return new self(
            $mode,
            trim((string) ($config['host'] ?? '')),
            max(0, (int) ($config['port'] ?? 0)),
            trim((string) ($config['username'] ?? '')),
            (string) ($config['password'] ?? ''),
            (bool) ($config['ssl'] ?? false),
            (bool) ($config['verify_tls'] ?? true),
            max(1, min(30, (int) ($config['timeout'] ?? 5))),
        );
    }

    public static function fromConfig(): self
    {
        return self::fromArray((array) config('mikrotik', []));
    }

    public function isConfigured(): bool
    {
        return $this->host !== '' && $this->username !== '' && $this->password !== '';
    }

    /**
     * Port default menyesuaikan mode dan penggunaan TLS.
     */
    public function effectivePort(): int
    {
        if ($this->port > 0) {
            return $this->port;
        }

        if ($this->mode === 'rest') {
            return $this->ssl ? 443 : 80;
        }

        return $this->ssl ? 8729 : 8728;
    }

    public function baseUrl(): string
    {
        return ($this->ssl ? 'https' : 'http') . '://' . $this->host . ':' . $this->effectivePort() . '/rest';
    }
}
