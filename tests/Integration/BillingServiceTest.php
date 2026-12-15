<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\ActivityLogRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\SettingRepository;
use App\Services\BillingService;
use App\Services\InvoiceService;
use App\Services\MikrotikService;
use App\Support\BillingDates;
use App\Support\Encrypter;
use Tests\Support\DatabaseTestCase;
use Tests\Support\FakeMikrotikClient;

final class BillingServiceTest extends DatabaseTestCase
{
    public function testRunGeneratesMonthlyInvoiceOnceAndAdvancesCycle(): void
    {
        $package = $this->createPackage(['price' => 175000]);
        $customer = $this->createCustomer([
            'package' => $package,
            'status' => 'active',
            'billing_day' => 20,
            'next_invoice_date' => '2026-12-20',
        ]);

        $result = $this->service()->run('2026-12-14');

        self::assertSame(1, $result['customers']);
        self::assertSame(1, $result['generated']);
        self::assertSame(0, $result['reactivated']);

        $invoices = (new InvoiceRepository($this->pdo))->byCustomer((int) $customer['id']);
        self::assertCount(1, $invoices);
        self::assertSame('monthly', $invoices[0]['type']);
        self::assertSame('2026-12', $invoices[0]['period']);
        self::assertSame('unpaid', $invoices[0]['status']);
        self::assertSame('2026-12-20', $invoices[0]['due_date']);
        self::assertSame(175000.0, (float) $invoices[0]['total']);

        $after = (new CustomerRepository($this->pdo))->findById((int) $customer['id']);
        self::assertNotNull($after);
        self::assertSame('2027-01-20', $after['next_invoice_date']);

        $second = $this->service()->run('2026-12-14');
        self::assertSame(0, $second['generated']);
        self::assertCount(1, (new InvoiceRepository($this->pdo))->byCustomer((int) $customer['id']));
    }

    public function testOverdueInvoiceSuspendsCustomerAfterGracePeriod(): void
    {
        $customer = $this->createCustomer([
            'status' => 'active',
            'billing_day' => 1,
            'next_invoice_date' => '2027-06-01',
        ]);

        $settings = new SettingRepository($this->pdo);
        $dueDate = BillingDates::addDays(date('Y-m-d'), -10);
        (new InvoiceService($this->pdo, $settings))->createManual(
            (int) $customer['id'],
            'Tagihan terlambat',
            100000,
            $dueDate,
        );

        $result = $this->service()->run();

        self::assertSame(1, $result['suspended']);

        $after = (new CustomerRepository($this->pdo))->findById((int) $customer['id']);
        self::assertNotNull($after);
        self::assertSame('suspended', $after['status']);
        self::assertSame(1, (int) $after['auto_suspended']);
    }

    public function testAutoSuspendedCustomerIsReactivatedWhenNoDebtRemains(): void
    {
        $customer = $this->createCustomer([
            'status' => 'active',
            'billing_day' => 1,
            'next_invoice_date' => '2027-06-01',
        ]);

        $customers = new CustomerRepository($this->pdo);
        $customers->setStatus((int) $customer['id'], 'suspended', true);

        $result = $this->service()->run();

        self::assertSame(1, $result['reactivated']);
        self::assertSame(0, $result['suspended']);

        $after = $customers->findById((int) $customer['id']);
        self::assertNotNull($after);
        self::assertSame('active', $after['status']);
        self::assertSame(0, (int) $after['auto_suspended']);
    }

    public function testAutoSuspendDisablesMikrotikAccount(): void
    {
        $settings = new SettingRepository($this->pdo);
        $settings->setMany([
            'mikrotik_enabled' => '1',
            'mikrotik_suspend_mode' => 'disable',
            'mikrotik_kick_active' => '1',
        ]);
        $encrypter = new Encrypter('kunci-rahasia-uji');
        $client = new FakeMikrotikClient();

        $customer = $this->createCustomer([
            'status' => 'active',
            'billing_day' => 1,
            'next_invoice_date' => '2027-06-01',
            'service_type' => 'pppoe',
            'mikrotik_username' => 'budi-pppoe',
            'mikrotik_password' => $encrypter->encrypt('rahasia123'),
        ]);

        $mikrotik = new MikrotikService(
            $this->pdo,
            $settings,
            new ActivityLogRepository($this->pdo),
            $client,
            $encrypter,
        );
        $mikrotik->syncCustomer($customer);

        $dueDate = BillingDates::addDays(date('Y-m-d'), -10);
        (new InvoiceService($this->pdo, $settings))->createManual(
            (int) $customer['id'],
            'Tagihan terlambat',
            100000,
            $dueDate,
        );

        $service = new BillingService(
            $this->pdo,
            $settings,
            new InvoiceService($this->pdo, $settings),
            new ActivityLogRepository($this->pdo),
            $mikrotik,
        );

        $result = $service->run();

        self::assertSame(1, $result['suspended']);
        self::assertCount(1, $client->callsOf('createUser'));

        $updates = $client->callsOf('updateUser');
        self::assertNotEmpty($updates);
        self::assertTrue($updates[count($updates) - 1]['fields']['disabled']);
        self::assertCount(1, $client->callsOf('kickActive'));

        $after = (new CustomerRepository($this->pdo))->findById((int) $customer['id']);
        self::assertNotNull($after);
        self::assertSame('suspended', $after['status']);
        self::assertNotNull($after['mikrotik_synced_at']);
    }

    private function service(): BillingService
    {
        $settings = new SettingRepository($this->pdo);

        return new BillingService(
            $this->pdo,
            $settings,
            new InvoiceService($this->pdo, $settings),
            new ActivityLogRepository($this->pdo),
        );
    }
}
