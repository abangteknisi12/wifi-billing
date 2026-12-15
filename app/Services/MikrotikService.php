<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ActivityLogRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\SettingRepository;
use App\Support\Encrypter;
use PDO;
use Throwable;

/**
 * Menyelaraskan status layanan pelanggan dengan router MikroTik.
 *
 * Kegagalan router tidak boleh menggagalkan pembayaran atau penagihan; pesan
 * error disimpan di kolom mikrotik_last_error untuk ditinjau admin.
 */
final class MikrotikService
{
    private ?MikrotikClient $client;
    private readonly Encrypter $encrypter;
    private bool $connectionDown = false;

    public function __construct(
        private readonly PDO $pdo,
        private readonly SettingRepository $settings,
        private readonly ActivityLogRepository $activityLog,
        ?MikrotikClient $client = null,
        ?Encrypter $encrypter = null,
    ) {
        $this->client = $client;
        $this->encrypter = $encrypter ?? Encrypter::fromConfig();
    }

    public function enabled(): bool
    {
        return $this->settings->bool('mikrotik_enabled');
    }

    public function configured(): bool
    {
        return $this->client !== null || MikrotikConfig::fromConfig()->isConfigured();
    }

    /**
     * @return array{mode: string, host: string, port: int, configured: bool}
     */
    public function summary(): array
    {
        $config = MikrotikConfig::fromConfig();

        return [
            'mode' => $config->mode,
            'host' => $config->host,
            'port' => $config->effectivePort(),
            'configured' => $this->configured(),
        ];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function testConnection(?int $actorId = null): array
    {
        if (!$this->configured()) {
            return [
                'ok' => false,
                'message' => 'Kredensial MikroTik belum diisi. Lengkapi MIKROTIK_* di .env terlebih dahulu.',
            ];
        }

        try {
            $identity = $this->client()->identity();
            $name = trim($identity['name']) !== '' ? $identity['name'] : 'router';
            $version = trim($identity['version']);
            $message = 'Terhubung ke ' . $name . ($version !== '' ? ' (RouterOS ' . $version . ')' : '') . '.';

            $this->activityLog->log(
                $actorId,
                'mikrotik_test',
                mb_substr('Tes koneksi MikroTik berhasil: ' . $message, 0, 255),
                null,
            );

            return ['ok' => true, 'message' => $message];
        } catch (Throwable $exception) {
            $this->connectionDown = true;
            $this->activityLog->log(
                $actorId,
                'mikrotik_test_failed',
                mb_substr('Tes koneksi MikroTik gagal: ' . $exception->getMessage(), 0, 255),
                null,
            );

            return ['ok' => false, 'message' => $exception->getMessage()];
        }
    }

    /**
     * @param array<string, mixed> $customer
     * @return array{status: string, message: string, action?: string}
     */
    public function syncCustomer(array $customer, ?int $actorId = null, bool $includePassword = false): array
    {
        if (!$this->enabled()) {
            return $this->skipped('Integrasi MikroTik belum diaktifkan.');
        }

        if (!$this->configured()) {
            return $this->skipped('Kredensial MikroTik belum diisi di .env.');
        }

        $serviceType = (string) ($customer['service_type'] ?? 'none');
        $status = (string) ($customer['status'] ?? 'pending');

        if (!in_array($serviceType, ['pppoe', 'hotspot'], true)) {
            return $this->skipped('Pelanggan tidak memakai layanan MikroTik.');
        }

        if ($status === 'pending') {
            return $this->skipped('Pelanggan belum diaktivasi.');
        }

        $customerId = (int) ($customer['id'] ?? 0);
        $code = (string) ($customer['customer_code'] ?? ('#' . $customerId));
        $username = trim((string) ($customer['mikrotik_username'] ?? ''));

        if ($username === '') {
            $message = 'Username PPPoE/hotspot pelanggan belum diisi.';
            $this->markFailed($customerId, $message);

            return ['status' => 'failed', 'message' => $message];
        }

        if ($this->connectionDown) {
            return ['status' => 'failed', 'message' => 'Router MikroTik sebelumnya tidak dapat dihubungi.'];
        }

        $password = $this->encrypter->decrypt((string) ($customer['mikrotik_password'] ?? ''));
        $customerProfile = trim((string) ($customer['mikrotik_profile'] ?? ''));
        $defaultProfile = trim($this->settings->get('mikrotik_default_profile', 'default'));
        $defaultProfile = $defaultProfile !== '' ? $defaultProfile : 'default';
        $profile = $customerProfile !== '' ? $customerProfile : $defaultProfile;
        $desiredDisabled = $status !== 'active';

        if ($status === 'suspended' && $this->settings->get('mikrotik_suspend_mode', 'disable') === 'profile') {
            $isolir = trim($this->settings->get('mikrotik_isolir_profile', 'isolir'));
            $profile = $isolir !== '' ? $isolir : 'isolir';
            $desiredDisabled = false;
        }

        try {
            $client = $this->client();
            $existing = $client->findUser($serviceType, $username);

            if ($existing === null) {
                if ($password === '') {
                    throw new MikrotikException('Password PPPoE/hotspot pelanggan belum diisi.');
                }

                $client->createUser($serviceType, $username, $password, $profile, $desiredDisabled);
                $action = 'created';
            } else {
                $changes = [];

                if ($existing['profile'] !== $profile) {
                    $changes['profile'] = $profile;
                }

                if ($existing['disabled'] !== $desiredDisabled) {
                    $changes['disabled'] = $desiredDisabled;
                }

                if ($includePassword && $password !== '') {
                    $changes['password'] = $password;
                }

                if ($changes === []) {
                    $action = 'unchanged';
                } else {
                    $client->updateUser($serviceType, $existing['id'], $changes);
                    $action = 'updated';

                    $mustKick = $this->settings->bool('mikrotik_kick_active')
                        && (array_key_exists('disabled', $changes) || array_key_exists('profile', $changes));

                    if ($mustKick) {
                        $client->kickActive($serviceType, $username);
                    }
                }
            }

            (new CustomerRepository($this->pdo))->markMikrotikSynced($customerId);
            $this->activityLog->log(
                $actorId,
                'mikrotik_synced',
                mb_substr('Sinkronisasi MikroTik ' . $code . ' berhasil (' . $action . ')', 0, 255),
                null,
            );

            return [
                'status' => 'synced',
                'message' => $action === 'unchanged'
                    ? 'Layanan MikroTik sudah sesuai.'
                    : 'Layanan MikroTik berhasil disinkronkan.',
                'action' => $action,
            ];
        } catch (Throwable $exception) {
            $this->connectionDown = true;
            $this->markFailed($customerId, $exception->getMessage());
            $this->activityLog->log(
                $actorId,
                'mikrotik_failed',
                mb_substr('Sinkronisasi MikroTik ' . $code . ' gagal: ' . $exception->getMessage(), 0, 255),
                null,
            );

            return ['status' => 'failed', 'message' => $exception->getMessage()];
        }
    }

    /**
     * @param array<string, mixed> $customer
     * @return array{status: string, message: string}
     */
    public function removeCustomer(array $customer, ?int $actorId = null): array
    {
        if (!$this->enabled() || !$this->configured()) {
            return $this->skipped('Integrasi MikroTik belum aktif atau belum dikonfigurasi.');
        }

        $serviceType = (string) ($customer['service_type'] ?? 'none');
        $username = trim((string) ($customer['mikrotik_username'] ?? ''));

        if (!in_array($serviceType, ['pppoe', 'hotspot'], true) || $username === '') {
            return $this->skipped('Pelanggan tidak memiliki akun MikroTik.');
        }

        try {
            $client = $this->client();
            $existing = $client->findUser($serviceType, $username);

            if ($existing !== null) {
                $client->removeUser($serviceType, $existing['id']);
                $client->kickActive($serviceType, $username);
            }

            (new CustomerRepository($this->pdo))->markMikrotikSynced((int) ($customer['id'] ?? 0));
            $this->activityLog->log(
                $actorId,
                'mikrotik_removed',
                mb_substr('Akun MikroTik ' . $username . ' dihapus dari router', 0, 255),
                null,
            );

            return ['status' => 'synced', 'message' => 'Akun MikroTik berhasil dihapus dari router.'];
        } catch (Throwable $exception) {
            $this->connectionDown = true;
            $this->markFailed((int) ($customer['id'] ?? 0), $exception->getMessage());

            return ['status' => 'failed', 'message' => $exception->getMessage()];
        }
    }

    /**
     * Sinkronkan satu pelanggan atau seluruh pelanggan yang memakai MikroTik.
     *
     * @return array{total: int, synced: int, failed: int, skipped: int}
     */
    public function syncAll(?int $customerId = null, ?int $actorId = null): array
    {
        $customers = new CustomerRepository($this->pdo);
        $rows = $customerId !== null
            ? array_filter([$customers->findById($customerId)])
            : $customers->allForSelect();

        $result = ['total' => 0, 'synced' => 0, 'failed' => 0, 'skipped' => 0];

        foreach ($rows as $customer) {
            if (!is_array($customer)) {
                continue;
            }

            $result['total']++;
            $sync = $this->syncCustomer($customer, $actorId);

            if ($sync['status'] === 'synced') {
                $result['synced']++;
            } elseif ($sync['status'] === 'failed') {
                $result['failed']++;
            } else {
                $result['skipped']++;
            }
        }

        return $result;
    }

    private function client(): MikrotikClient
    {
        if ($this->client !== null) {
            return $this->client;
        }

        $config = MikrotikConfig::fromConfig();
        $this->client = $config->mode === 'rest'
            ? new RouterOsRestClient($config)
            : new RouterOsApiClient($config);

        return $this->client;
    }

    private function markFailed(int $customerId, string $message): void
    {
        if ($customerId <= 0) {
            return;
        }

        (new CustomerRepository($this->pdo))->markMikrotikSynced($customerId, $message);
    }

    /**
     * @return array{status: string, message: string}
     */
    private function skipped(string $message): array
    {
        return ['status' => 'skipped', 'message' => $message];
    }
}
