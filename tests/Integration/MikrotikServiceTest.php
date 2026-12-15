<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\ActivityLogRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\SettingRepository;
use App\Services\MikrotikException;
use App\Services\MikrotikService;
use App\Support\Encrypter;
use Tests\Support\DatabaseTestCase;
use Tests\Support\FakeMikrotikClient;

final class MikrotikServiceTest extends DatabaseTestCase
{
    private FakeMikrotikClient $client;
    private SettingRepository $settings;
    private Encrypter $encrypter;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = new FakeMikrotikClient();
        $this->settings = new SettingRepository($this->pdo);
        $this->encrypter = new Encrypter('kunci-rahasia-uji');
        $this->settings->setMany([
            'mikrotik_enabled' => '1',
            'mikrotik_default_profile' => 'default',
            'mikrotik_isolir_profile' => 'isolir',
            'mikrotik_suspend_mode' => 'disable',
            'mikrotik_kick_active' => '1',
        ]);
    }

    public function testActiveCustomerIsCreatedOnRouter(): void
    {
        $customer = $this->customer('active');

        $result = $this->service()->syncCustomer($customer);

        self::assertSame('synced', $result['status']);
        self::assertSame('created', $result['action']);

        $created = $this->client->callsOf('createUser');
        self::assertCount(1, $created);
        self::assertSame('budi-pppoe', $created[0]['username']);
        self::assertSame('rahasia123', $created[0]['password']);
        self::assertSame('default', $created[0]['profile']);
        self::assertFalse($created[0]['disabled']);

        $after = (new CustomerRepository($this->pdo))->findById((int) $customer['id']);
        self::assertNotNull($after);
        self::assertNotNull($after['mikrotik_synced_at']);
        self::assertNull($after['mikrotik_last_error']);
    }

    public function testSuspendedCustomerIsDisabledAndKicked(): void
    {
        $customer = $this->customer('active');
        $this->service()->syncCustomer($customer);

        $customer = (new CustomerRepository($this->pdo))->findById((int) $customer['id']);
        self::assertNotNull($customer);
        $customer['status'] = 'suspended';

        $result = $this->service()->syncCustomer($customer);

        self::assertSame('synced', $result['status']);
        self::assertSame('updated', $result['action']);

        $updates = $this->client->callsOf('updateUser');
        self::assertNotEmpty($updates);
        self::assertTrue($updates[count($updates) - 1]['fields']['disabled']);
        self::assertCount(1, $this->client->callsOf('kickActive'));
    }

    public function testSuspensionCanMoveCustomerToIsolirProfile(): void
    {
        $this->settings->setMany([
            'mikrotik_suspend_mode' => 'profile',
            'mikrotik_isolir_profile' => 'isolir',
        ]);

        $customer = $this->customer('active');
        $this->service()->syncCustomer($customer);

        $customer = (new CustomerRepository($this->pdo))->findById((int) $customer['id']);
        self::assertNotNull($customer);
        $customer['status'] = 'suspended';

        $this->service()->syncCustomer($customer);

        $updates = $this->client->callsOf('updateUser');
        self::assertNotEmpty($updates);
        $fields = $updates[count($updates) - 1]['fields'];
        self::assertSame('isolir', $fields['profile']);
        self::assertArrayNotHasKey('disabled', $fields);
    }

    public function testSyncIsIdempotentWhenRouterAlreadyMatches(): void
    {
        $customer = $this->customer('active');
        $this->service()->syncCustomer($customer);

        $result = $this->service()->syncCustomer($customer);

        self::assertSame('synced', $result['status']);
        self::assertSame('unchanged', $result['action']);
        self::assertCount(1, $this->client->callsOf('createUser'));
        self::assertCount(0, $this->client->callsOf('updateUser'));
    }

    public function testRouterFailureIsRecordedWithoutThrowing(): void
    {
        $customer = $this->customer('active');
        $this->client->exception = new MikrotikException('Router tidak dapat dihubungi.');

        $result = $this->service()->syncCustomer($customer);

        self::assertSame('failed', $result['status']);
        self::assertStringContainsString('tidak dapat dihubungi', $result['message']);

        $after = (new CustomerRepository($this->pdo))->findById((int) $customer['id']);
        self::assertNotNull($after);
        self::assertSame('Router tidak dapat dihubungi.', $after['mikrotik_last_error']);
    }

    public function testDisabledIntegrationSkipsSync(): void
    {
        $this->settings->setMany(['mikrotik_enabled' => '0']);
        $customer = $this->customer('active');

        $result = $this->service()->syncCustomer($customer);

        self::assertSame('skipped', $result['status']);
        self::assertSame([], $this->client->calls);
    }

    public function testCustomerWithoutMikrotikServiceIsSkipped(): void
    {
        $customer = $this->createCustomer(['status' => 'active']);

        $result = $this->service()->syncCustomer($customer);

        self::assertSame('skipped', $result['status']);
        self::assertSame([], $this->client->calls);
    }

    public function testRemoveCustomerDeletesAccountFromRouter(): void
    {
        $customer = $this->customer('active');
        $this->service()->syncCustomer($customer);

        $result = $this->service()->removeCustomer($customer);

        self::assertSame('synced', $result['status']);
        self::assertCount(1, $this->client->callsOf('removeUser'));
        self::assertCount(1, $this->client->callsOf('kickActive'));
        self::assertSame([], $this->client->users);
    }

    public function testSyncAllCountsEveryCustomer(): void
    {
        $this->customer('active');
        $this->createCustomer(['status' => 'active']);

        $result = $this->service()->syncAll();

        self::assertSame(2, $result['total']);
        self::assertSame(1, $result['synced']);
        self::assertSame(1, $result['skipped']);
        self::assertSame(0, $result['failed']);
    }

    /**
     * @return array<string, mixed>
     */
    private function customer(string $status): array
    {
        return $this->createCustomer([
            'status' => $status,
            'service_type' => 'pppoe',
            'mikrotik_username' => 'budi-pppoe',
            'mikrotik_password' => $this->encrypter->encrypt('rahasia123'),
            'mikrotik_profile' => null,
        ]);
    }

    private function service(): MikrotikService
    {
        return new MikrotikService(
            $this->pdo,
            $this->settings,
            new ActivityLogRepository($this->pdo),
            $this->client,
            $this->encrypter,
        );
    }
}
