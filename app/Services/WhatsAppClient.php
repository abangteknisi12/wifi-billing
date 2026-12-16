<?php

declare(strict_types=1);

namespace App\Services;

use JsonException;
use RuntimeException;

/**
 * Klien HTTP untuk WhatsApp Gateway API (wa-api lokal).
 */
final class WhatsAppClient
{
    public function __construct(
        private readonly string $apiUrl,
        private readonly string $apiKey,
        private readonly int $timeout = 10,
    ) {
    }

    public static function fromConfig(): self
    {
        return new self(
            (string) config('whatsapp.api_url', 'http://127.0.0.1:3001'),
            (string) config('whatsapp.api_key', ''),
            (int) config('whatsapp.timeout', 10),
        );
    }

    public function isConfigured(): bool
    {
        return trim($this->apiUrl) !== '' && trim($this->apiKey) !== '';
    }

    /**
     * @return array<string, mixed>
     */
    public function status(): array
    {
        return $this->request('GET', '/api/status');
    }

    /**
     * @return array<string, mixed>
     */
    public function sendMessage(string $to, string $message): array
    {
        return $this->request('POST', '/api/send-message', [
            'to' => $to,
            'message' => $message,
        ]);
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $payload = null): array
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Gateway WhatsApp belum dikonfigurasi (WA_API_URL / WA_API_KEY).');
        }

        $url = rtrim($this->apiUrl, '/') . $path;
        $handle = curl_init($url);

        if ($handle === false) {
            throw new RuntimeException('Tidak dapat menginisialisasi koneksi ke gateway WhatsApp.');
        }

        $headers = [
            'Accept: application/json',
            'Authorization: Bearer ' . $this->apiKey,
        ];
        $timeout = max(1, $this->timeout);

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(3, $timeout),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CUSTOMREQUEST => $method,
        ];

        if ($payload !== null) {
            try {
                $body = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } catch (JsonException) {
                throw new RuntimeException('Payload permintaan WhatsApp tidak dapat diubah ke JSON.');
            }

            $headers[] = 'Content-Type: application/json';
            $options[CURLOPT_HTTPHEADER] = $headers;
            $options[CURLOPT_POSTFIELDS] = $body;
        }

        curl_setopt_array($handle, $options);
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);

        if ($response === false) {
            throw new RuntimeException('Koneksi ke gateway WhatsApp gagal: ' . $error);
        }

        try {
            $decoded = json_decode((string) $response, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException('Respons gateway WhatsApp tidak valid (HTTP ' . $status . ').');
        }

        if (!is_array($decoded)) {
            throw new RuntimeException('Respons gateway WhatsApp tidak valid (HTTP ' . $status . ').');
        }

        if ($status < 200 || $status >= 300 || ($decoded['success'] ?? false) !== true) {
            $errorData = $decoded['error'] ?? null;
            $message = is_array($errorData)
                ? (string) ($errorData['message'] ?? 'Permintaan ditolak.')
                : (string) ($decoded['message'] ?? 'Permintaan ditolak.');

            throw new RuntimeException('Gateway WhatsApp: ' . $message . ' (HTTP ' . $status . ').');
        }

        $data = $decoded['data'] ?? [];

        return is_array($data) ? $data : [];
    }
}
