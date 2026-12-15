<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

/**
 * Enkripsi nilai sensitif (mis. password PPPoE/hotspot pelanggan) dengan
 * AES-256-GCM menggunakan APP_KEY. Format: v1:<base64(iv + tag + ciphertext)>.
 */
final class Encrypter
{
    private const CIPHER = 'aes-256-gcm';
    private const PREFIX = 'v1:';
    private const IV_BYTES = 12;
    private const TAG_BYTES = 16;
    private const AAD = 'netbill';

    public function __construct(private readonly string $key)
    {
    }

    public static function fromConfig(): self
    {
        return new self((string) config('key', ''));
    }

    public function isConfigured(): bool
    {
        return trim($this->key) !== '';
    }

    public function encrypt(string $plain): string
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('APP_KEY belum diatur di .env sehingga password tidak dapat disimpan.');
        }

        $iv = random_bytes(self::IV_BYTES);
        $tag = '';
        $cipher = openssl_encrypt($plain, self::CIPHER, $this->secretKey(), OPENSSL_RAW_DATA, $iv, $tag, self::AAD, self::TAG_BYTES);

        if ($cipher === false || strlen($tag) !== self::TAG_BYTES) {
            throw new RuntimeException('Password gagal dienkripsi.');
        }

        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    public function decrypt(?string $payload): string
    {
        if ($payload === null || $payload === '') {
            return '';
        }

        // Dukung nilai lama yang belum terenkripsi agar migrasi tidak memutus layanan.
        if (!str_starts_with($payload, self::PREFIX)) {
            return $payload;
        }

        if (!$this->isConfigured()) {
            return '';
        }

        $raw = base64_decode(substr($payload, strlen(self::PREFIX)), true);

        if ($raw === false || strlen($raw) <= self::IV_BYTES + self::TAG_BYTES) {
            return '';
        }

        $iv = substr($raw, 0, self::IV_BYTES);
        $tag = substr($raw, self::IV_BYTES, self::TAG_BYTES);
        $cipher = substr($raw, self::IV_BYTES + self::TAG_BYTES);
        $plain = openssl_decrypt($cipher, self::CIPHER, $this->secretKey(), OPENSSL_RAW_DATA, $iv, $tag, self::AAD);

        return $plain === false ? '' : $plain;
    }

    private function secretKey(): string
    {
        return hash('sha256', $this->key, true);
    }
}
