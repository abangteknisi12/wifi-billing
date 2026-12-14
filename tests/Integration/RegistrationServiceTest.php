<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\ActivityLogRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\SettingRepository;
use App\Repositories\UserRepository;
use App\Services\InvoiceService;
use App\Services\RegistrationService;
use App\Support\BillingDates;
use RuntimeException;
use Tests\Support\DatabaseTestCase;

final class RegistrationServiceTest extends DatabaseTestCase
{
    public function testRegistrationCreatesPendingCustomerAndInstallationInvoice(): void
    {
        $package = $this->createPackage(['name' => 'Home 20', 'speed_mbps' => 20, 'price' => 175000]);
        $service = $this->service();

        $result = $service->register([
            'name' => '  Budi Santoso ',
            'email' => 'BUDI@Example.Test',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'address' => 'Jl. Merdeka No. 10',
            'city' => 'Bandung',
            'notes' => 'Rumah pagar hijau',
        ], $package);

        $user = (new UserRepository($this->pdo))->findById($result['user_id']);
        self::assertNotNull($user);
        self::assertSame('customer', $user['role']);
        self::assertSame('budi@example.test', $user['email']);
        self::assertSame('Budi Santoso', $user['name']);

        $customer = (new CustomerRepository($this->pdo))->findById($result['customer_id']);
        self::assertNotNull($customer);
        self::assertSame('pending', $customer['status']);
        self::assertSame('Jl. Merdeka No. 10', $customer['address']);
        self::assertSame('Bandung', $customer['city']);
        self::assertSame('Rumah pagar hijau', $customer['notes']);
        self::assertSame(1, $this->countRows('customers'));
        self::assertSame(1, $this->countRows('invoices'));
        self::assertSame('WB-00001', $customer['customer_code']);

        $billingDay = (int) $customer['billing_day'];
        self::assertSame(min((int) date('j'), 28), $billingDay);
        self::assertSame(
            BillingDates::addMonths(date('Y-m-d'), 1, $billingDay),
            $customer['next_invoice_date'],
        );

        $invoiceRepository = new InvoiceRepository($this->pdo);
        $invoice = $invoiceRepository->find($result['invoice_id']);
        self::assertNotNull($invoice);
        self::assertSame('installation', $invoice['type']);
        self::assertSame('unpaid', $invoice['status']);
        self::assertSame(325000.0, (float) $invoice['total']);
        self::assertSame(BillingDates::addDays(date('Y-m-d'), 3), $invoice['due_date']);
        self::assertCount(2, $invoiceRepository->items($result['invoice_id']));
    }

    public function testInactivePackageIsRejectedWithoutSideEffects(): void
    {
        $package = $this->createPackage(['is_active' => 0]);
        $service = $this->service();

        try {
            $service->register([
                'name' => 'Siti Aminah',
                'email' => 'siti@example.test',
                'phone' => '081298765432',
                'password' => 'rahasia123',
                'address' => 'Jl. Uji No. 2',
                'city' => 'Jakarta',
            ], $package);
            self::fail('Pendaftaran dengan paket nonaktif seharusnya ditolak.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('tidak tersedia', $exception->getMessage());
        }

        self::assertSame(0, $this->countRows('users'));
        self::assertSame(0, $this->countRows('customers'));
        self::assertSame(0, $this->countRows('invoices'));
    }

    private function service(): RegistrationService
    {
        $settings = new SettingRepository($this->pdo);

        return new RegistrationService(
            $this->pdo,
            $settings,
            new InvoiceService($this->pdo, $settings),
            new ActivityLogRepository($this->pdo),
        );
    }
}
