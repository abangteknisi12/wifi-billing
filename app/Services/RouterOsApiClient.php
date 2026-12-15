<?php

declare(strict_types=1);

namespace App\Services;

use Throwable;

/**
 * Klien RouterOS API (port 8728 / api-ssl 8729) untuk RouterOS v6 dan v7.
 */
final class RouterOsApiClient implements MikrotikClient
{
    /** @var resource|null */
    private $socket = null;

    public function __construct(private readonly MikrotikConfig $config)
    {
    }

    public function identity(): array
    {
        return $this->withConnection(function (): array {
            $identity = $this->firstRow($this->execute(['/system/identity/print']));
            $resource = $this->firstRow($this->execute(['/system/resource/print']));

            return [
                'name' => (string) ($identity['name'] ?? ''),
                'version' => (string) ($resource['version'] ?? ''),
            ];
        });
    }

    public function findUser(string $serviceType, string $username): ?array
    {
        $base = $this->basePath($serviceType);

        return $this->withConnection(function () use ($base, $serviceType, $username): ?array {
            $responses = $this->execute([
                $base . '/print',
                '?name=' . $username,
                '=.proplist=.id,name,profile,disabled,service',
            ]);
            $row = $this->firstRow($responses);

            return $row === null ? null : $this->normalizeRow($row, $serviceType);
        });
    }

    public function createUser(
        string $serviceType,
        string $username,
        string $password,
        string $profile,
        bool $disabled = false,
    ): array {
        $base = $this->basePath($serviceType);

        return $this->withConnection(function () use ($base, $serviceType, $username, $password, $profile, $disabled): array {
            $words = [
                $base . '/add',
                '=name=' . $username,
                '=password=' . $password,
                '=profile=' . $profile,
                '=disabled=' . ($disabled ? 'yes' : 'no'),
            ];

            if ($serviceType === 'pppoe') {
                $words[] = '=service=pppoe';
            }

            $responses = $this->execute($words);
            $last = $responses[count($responses) - 1] ?? [];
            $id = (string) ($last['data']['ret'] ?? '');

            if ($id === '') {
                $found = $this->firstRow($this->execute([
                    $base . '/print',
                    '?name=' . $username,
                    '=.proplist=.id,name,profile,disabled,service',
                ]));

                if ($found === null) {
                    throw new MikrotikException('Pengguna MikroTik dibuat tetapi tidak ditemukan saat verifikasi.');
                }

                return $this->normalizeRow($found, $serviceType);
            }

            return [
                'id' => $id,
                'name' => $username,
                'profile' => $profile,
                'disabled' => $disabled,
                'service' => $serviceType,
            ];
        });
    }

    public function updateUser(string $serviceType, string $id, array $fields): void
    {
        $base = $this->basePath($serviceType);
        $words = [$base . '/set', '=.id=' . $id];

        if (array_key_exists('name', $fields)) {
            $words[] = '=name=' . (string) $fields['name'];
        }

        if (array_key_exists('password', $fields)) {
            $words[] = '=password=' . (string) $fields['password'];
        }

        if (array_key_exists('profile', $fields)) {
            $words[] = '=profile=' . (string) $fields['profile'];
        }

        if (array_key_exists('disabled', $fields)) {
            $words[] = '=disabled=' . ($fields['disabled'] ? 'yes' : 'no');
        }

        if (count($words) <= 2) {
            return;
        }

        $this->withConnection(fn (): array => $this->execute($words));
    }

    public function removeUser(string $serviceType, string $id): void
    {
        $base = $this->basePath($serviceType);

        $this->withConnection(fn (): array => $this->execute([
            $base . '/remove',
            '=.id=' . $id,
        ]));
    }

    public function kickActive(string $serviceType, string $username): int
    {
        $active = $this->activePath($serviceType);

        return $this->withConnection(function () use ($active, $username): int {
            $responses = $this->execute([
                $active . '/print',
                '?name=' . $username,
                '=.proplist=.id,name',
            ]);

            $removed = 0;

            foreach ($responses as $response) {
                if ($response['type'] !== '!re') {
                    continue;
                }

                $id = (string) ($response['data']['.id'] ?? $response['data']['id'] ?? '');

                if ($id === '') {
                    continue;
                }

                $this->execute([$active . '/remove', '=.id=' . $id]);
                $removed++;
            }

            return $removed;
        });
    }

    private function connect(): void
    {
        if (is_resource($this->socket)) {
            return;
        }

        $transport = $this->config->ssl ? 'tls' : 'tcp';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => $this->config->verifyTls,
                'verify_peer_name' => $this->config->verifyTls,
                'allow_self_signed' => !$this->config->verifyTls,
            ],
        ]);

        $errno = 0;
        $errstr = '';
        $socket = @stream_socket_client(
            $transport . '://' . $this->config->host . ':' . $this->config->effectivePort(),
            $errno,
            $errstr,
            $this->config->timeout,
            STREAM_CLIENT_CONNECT,
            $context,
        );

        if ($socket === false) {
            throw new MikrotikException(
                'Tidak dapat terhubung ke MikroTik di ' . $this->config->host . ':' . $this->config->effectivePort()
                . ($errstr !== '' ? ' (' . $errstr . ')' : '') . '.'
            );
        }

        $this->socket = $socket;
        stream_set_timeout($socket, $this->config->timeout);

        try {
            $this->login();
        } catch (Throwable $exception) {
            $this->disconnect();
            throw $exception;
        }
    }

    private function disconnect(): void
    {
        if (is_resource($this->socket)) {
            @fclose($this->socket);
        }

        $this->socket = null;
    }

    /**
     * @param callable(): mixed $callback
     */
    private function withConnection(callable $callback): mixed
    {
        $this->connect();

        try {
            return $callback();
        } finally {
            $this->disconnect();
        }
    }

    private function login(): void
    {
        $responses = $this->talk([
            '/login',
            '=name=' . $this->config->username,
            '=password=' . $this->config->password,
        ]);
        $last = $responses[count($responses) - 1] ?? [];
        $ret = (string) ($last['data']['ret'] ?? '');

        // RouterOS modern (>= 6.43) menjawab !done tanpa challenge.
        if (($last['type'] ?? '') === '!done' && $ret === '') {
            if ($this->isLoggedIn($responses)) {
                return;
            }
        }

        // RouterOS lama: minta challenge, lalu kirim response MD5.
        if ($ret === '') {
            $responses = $this->talk(['/login', '=name=' . $this->config->username]);

            foreach ($responses as $response) {
                if (isset($response['data']['ret'])) {
                    $ret = (string) $response['data']['ret'];
                    break;
                }
            }

            if ($ret === '') {
                $responses = $this->talk(['/login']);

                foreach ($responses as $response) {
                    if (isset($response['data']['ret'])) {
                        $ret = (string) $response['data']['ret'];
                        break;
                    }
                }
            }
        }

        if ($ret !== '') {
            $binary = @hex2bin($ret);

            if ($binary !== false && $binary !== '') {
                $response = '00' . md5(chr(0) . $this->config->password . $binary);
                $final = $this->talk([
                    '/login',
                    '=name=' . $this->config->username,
                    '=response=' . $response,
                ]);
                $last = $final[count($final) - 1] ?? [];

                if (($last['type'] ?? '') === '!done' && !isset($last['data']['ret'])) {
                    return;
                }

                throw new MikrotikException($this->message($final, 'Autentikasi MikroTik gagal.'));
            }
        }

        throw new MikrotikException($this->message($responses, 'Autentikasi MikroTik gagal.'));
    }

    /**
     * @param array<int, array{type: string, data: array<string, string>}> $responses
     */
    private function isLoggedIn(array $responses): bool
    {
        $last = $responses[count($responses) - 1] ?? [];

        return ($last['type'] ?? '') === '!done' && !isset($last['data']['ret']);
    }

    /**
     * @param array<int, array{type: string, data: array<string, string>}> $responses
     */
    private function message(array $responses, string $fallback): string
    {
        foreach (array_reverse($responses) as $response) {
            if (($response['type'] ?? '') === '!trap' || ($response['type'] ?? '') === '!fatal') {
                $message = trim((string) ($response['data']['message'] ?? ''));

                return $message !== '' ? $fallback . ' ' . $message : $fallback;
            }
        }

        return $fallback;
    }

    /**
     * @param array<int, string> $words
     * @return array<int, array{type: string, data: array<string, string>}>
     */
    private function execute(array $words): array
    {
        $responses = $this->talk($words);
        $last = $responses[count($responses) - 1] ?? [];

        if (($last['type'] ?? '') === '!trap' || ($last['type'] ?? '') === '!fatal') {
            throw new MikrotikException($this->message($responses, 'Perintah MikroTik gagal.'));
        }

        if (($last['type'] ?? '') !== '!done') {
            throw new MikrotikException('Router MikroTik tidak memberikan respons yang diharapkan.');
        }

        return $responses;
    }

    /**
     * @param array<int, string> $words
     * @return array<int, array{type: string, data: array<string, string>}>
     */
    private function talk(array $words): array
    {
        if (!is_resource($this->socket)) {
            throw new MikrotikException('Koneksi MikroTik belum dibuka.');
        }

        $payload = RouterOsProtocol::encodeSentence($words);
        $written = 0;

        while ($written < strlen($payload)) {
            $chunk = @fwrite($this->socket, substr($payload, $written));

            if ($chunk === false || $chunk === 0) {
                throw new MikrotikException('Gagal mengirim perintah ke MikroTik.');
            }

            $written += $chunk;
        }

        $responses = [];

        while (true) {
            $sentence = RouterOsProtocol::readSentence($this->socket);

            if ($sentence === null) {
                $meta = is_resource($this->socket) ? stream_get_meta_data($this->socket) : [];
                $message = !empty($meta['timed_out'])
                    ? 'MikroTik tidak merespons dalam batas waktu ' . $this->config->timeout . ' detik.'
                    : 'Koneksi ke MikroTik terputus.';
                throw new MikrotikException($message);
            }

            $type = array_shift($sentence);

            if (!is_string($type) || !str_starts_with($type, '!')) {
                throw new MikrotikException('Respons RouterOS API tidak valid.');
            }

            $data = [];

            foreach ($sentence as $word) {
                if (!str_starts_with($word, '=')) {
                    continue;
                }

                $pair = explode('=', substr($word, 1), 2);
                $data[$pair[0]] = $pair[1] ?? '';
            }

            $responses[] = ['type' => $type, 'data' => $data];

            if ($type !== '!re') {
                break;
            }
        }

        return $responses;
    }

    /**
     * @param array<int, array{type: string, data: array<string, string>}> $responses
     * @return array<string, string>|null
     */
    private function firstRow(array $responses): ?array
    {
        foreach ($responses as $response) {
            if ($response['type'] === '!re') {
                return $response['data'];
            }
        }

        return null;
    }

    /**
     * @param array<string, string> $row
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
