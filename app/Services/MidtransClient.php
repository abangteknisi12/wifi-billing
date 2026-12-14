<?php

declare(strict_types=1);

namespace App\Services;

use JsonException;
use RuntimeException;

/**
 * Klien minimal Midtrans Snap + status API.
 */
final class MidtransClient
{
    public function __construct(
        private readonly string $serverKey,
        private readonly string $clientKey,
        private readonly bool $production = false,
    ) {
    }

    public function isConfigured(): bool
    {
        return trim($this->serverKey) !== '' && trim($this->clientKey) !== '';
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createTransaction(array $payload): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Kredensial Midtrans belum dikonfigurasi.');
        }

        $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $this->request(
            $this->snapBaseUrl() . '/snap/v1/transactions',
            'POST',
            $body,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getStatus(string $orderId): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Kredensial Midtrans belum dikonfigurasi.');
        }

        return $this->request(
            $this->apiBaseUrl() . '/v2/' . rawurlencode($orderId) . '/status',
            'GET',
        );
    }

    public static function signature(string $orderId, string $statusCode, string $grossAmount, string $serverKey): string
    {
        return hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $url, string $method, ?string $body = null): array
    {
        $handle = curl_init($url);
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat menginisialisasi koneksi pembayaran.');
        }

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode($this->serverKey . ':'),
        ];

        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CUSTOMREQUEST => $method,
        ]);

        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }

        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);

        if ($response === false) {
            throw new RuntimeException('Koneksi ke Midtrans gagal: ' . $error);
        }

        try {
            $decoded = json_decode((string) $response, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException('Respons Midtrans tidak valid (HTTP ' . $status . ').');
        }

        if (!is_array($decoded)) {
            throw new RuntimeException('Respons Midtrans tidak valid (HTTP ' . $status . ').');
        }

        if ($status < 200 || $status >= 300) {
            $message = $decoded['status_message'] ?? $decoded['message'] ?? 'Permintaan pembayaran ditolak.';
            throw new RuntimeException('Midtrans: ' . $message . ' (HTTP ' . $status . ').');
        }

        return $decoded;
    }

    private function snapBaseUrl(): string
    {
        return $this->production ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
    }

    private function apiBaseUrl(): string
    {
        return $this->production ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
    }
}
