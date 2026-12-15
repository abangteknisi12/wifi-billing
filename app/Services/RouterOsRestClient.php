<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Klien RouterOS REST API (RouterOS v7) untuk PPPoE dan hotspot.
 */
final class RouterOsRestClient implements MikrotikClient
{
    public function __construct(private readonly MikrotikConfig $config)
    {
    }

    public function identity(): array
    {
        $identity = $this->firstObject($this->request('GET', '/system/identity'));
        $resource = $this->firstObject($this->request('GET', '/system/resource'));

        return [
            'name' => (string) ($identity['name'] ?? ''),
            'version' => (string) ($resource['version'] ?? ''),
        ];
    }

    public function findUser(string $serviceType, string $username): ?array
    {
        $rows = $this->request('GET', $this->basePath($serviceType), null, ['name' => $username]);
        $row = $this->firstObject($rows);

        return $row === null ? null : $this->normalizeRow($row, $serviceType);
    }

    public function createUser(
        string $serviceType,
        string $username,
        string $password,
        string $profile,
        bool $disabled = false,
    ): array {
        $payload = [
            'name' => $username,
            'password' => $password,
            'profile' => $profile,
            'disabled' => $disabled ? 'true' : 'false',
        ];

        if ($serviceType === 'pppoe') {
            $payload['service'] = 'pppoe';
        }

        $response = $this->request('PUT', $this->basePath($serviceType), $payload);
        $row = $this->firstObject($response);

        if ($row === null) {
            $found = $this->findUser($serviceType, $username);

            return $found ?? throw new MikrotikException('Pengguna MikroTik dibuat tetapi tidak ditemukan saat verifikasi.');
        }

        return $this->normalizeRow($row, $serviceType);
    }

    public function updateUser(string $serviceType, string $id, array $fields): void
    {
        $payload = [];

        if (array_key_exists('name', $fields)) {
            $payload['name'] = (string) $fields['name'];
        }

        if (array_key_exists('password', $fields)) {
            $payload['password'] = (string) $fields['password'];
        }

        if (array_key_exists('profile', $fields)) {
            $payload['profile'] = (string) $fields['profile'];
        }

        if (array_key_exists('disabled', $fields)) {
            $payload['disabled'] = $fields['disabled'] ? 'true' : 'false';
        }

        if ($payload === []) {
            return;
        }

        $this->request('PATCH', $this->basePath($serviceType) . '/' . $this->safeId($id), $payload);
    }

    public function removeUser(string $serviceType, string $id): void
    {
        $this->request('DELETE', $this->basePath($serviceType) . '/' . $this->safeId($id));
    }

    public function kickActive(string $serviceType, string $username): int
    {
        $path = $this->activePath($serviceType);
        $rows = $this->request('GET', $path, null, ['name' => $username]);
        $removed = 0;

        foreach ($this->asList($rows) as $row) {
            $id = (string) ($row['.id'] ?? $row['id'] ?? '');

            if ($id === '') {
                continue;
            }

            $this->request('DELETE', $path . '/' . $this->safeId($id));
            $removed++;
        }

        return $removed;
    }

    /**
     * @param array<string, string>|null $query
     * @param array<string, mixed>|null $body
     * @return array<mixed>
     */
    private function request(string $method, string $path, ?array $body = null, ?array $query = null): array
    {
        $url = $this->config->baseUrl() . $path;

        if ($query !== null && $query !== []) {
            $url .= '?' . http_build_query($query);
        }

        $handle = curl_init($url);

        if ($handle === false) {
            throw new MikrotikException('Klien HTTP MikroTik tidak dapat dijalankan.');
        }

        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_USERPWD => $this->config->username . ':' . $this->config->password,
            CURLOPT_CONNECTTIMEOUT => $this->config->timeout,
            CURLOPT_TIMEOUT => $this->config->timeout,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Content-Type: application/json'],
            CURLOPT_SSL_VERIFYPEER => $this->config->verifyTls,
            CURLOPT_SSL_VERIFYHOST => $this->config->verifyTls ? 2 : 0,
        ];

        if (!$this->config->verifyTls) {
            $options[CURLOPT_SSL_VERIFYPEER] = false;
            $options[CURLOPT_SSL_VERIFYHOST] = 0;
        }

        if ($body !== null) {
            $encoded = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            if ($encoded === false) {
                curl_close($handle);
                throw new MikrotikException('Data perintah MikroTik gagal diubah ke JSON.');
            }

            $options[CURLOPT_POSTFIELDS] = $encoded;
        }

        curl_setopt_array($handle, $options);
        $raw = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $error = curl_error($handle);
        curl_close($handle);

        if ($raw === false) {
            throw new MikrotikException(
                'Tidak dapat terhubung ke MikroTik REST API di ' . $this->config->host . ':'
                . $this->config->effectivePort() . ($error !== '' ? ' (' . $error . ')' : '') . '.'
            );
        }

        $decoded = $raw === '' ? [] : json_decode((string) $raw, true);

        if (!is_array($decoded)) {
            throw new MikrotikException('Respons MikroTik REST API bukan JSON yang valid.');
        }

        if ($status >= 400) {
            $message = (string) ($decoded['message'] ?? $decoded['detail'] ?? $decoded['error'] ?? '');
            throw new MikrotikException('Perintah MikroTik gagal.' . ($message !== '' ? ' ' . $message : ''));
        }

        return $decoded;
    }

    /**
     * @param array<mixed> $response
     * @return array<string, mixed>|null
     */
    private function firstObject(array $response): ?array
    {
        $list = $this->asList($response);

        return $list[0] ?? null;
    }

    /**
     * @param array<mixed> $response
     * @return array<int, array<string, mixed>>
     */
    private function asList(array $response): array
    {
        if ($response === []) {
            return [];
        }

        if (array_is_list($response)) {
            return array_values(array_filter($response, 'is_array'));
        }

        return [$response];
    }

    /**
     * @param array<string, mixed> $row
     * @return array{id: string, name: string, profile: string, disabled: bool, service: string}
     */
    private function normalizeRow(array $row, string $serviceType): array
    {
        return [
            'id' => (string) ($row['.id'] ?? $row['id'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'profile' => (string) ($row['profile'] ?? ''),
            'disabled' => in_array(strtolower((string) ($row['disabled'] ?? 'false')), ['true', 'yes', '1'], true),
            'service' => (string) ($row['service'] ?? $serviceType),
        ];
    }

    private function safeId(string $id): string
    {
        if (!preg_match('/^\*?[A-Za-z0-9]+$/', $id)) {
            throw new MikrotikException('ID pengguna MikroTik tidak valid.');
        }

        return $id;
    }

    private function basePath(string $serviceType): string
    {
        return match ($serviceType) {
            'pppoe' => '/ppp/secret',
            'hotspot' => '/ip/hotspot/user',
            default => throw new MikrotikException('Tipe layanan MikroTik tidak dikenal: ' . $serviceType),
        };
    }

    private function activePath(string $serviceType): string
    {
        return match ($serviceType) {
            'pppoe' => '/ppp/active',
            'hotspot' => '/ip/hotspot/active',
            default => throw new MikrotikException('Tipe layanan MikroTik tidak dikenal: ' . $serviceType),
        };
    }
}
