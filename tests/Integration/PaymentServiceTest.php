<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Repositories\ActivityLogRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\SettingRepository;
use App\Services\InvoiceService;
use App\Services\MidtransClient;
use App\Services\MikrotikException;
use App\Services\MikrotikService;
use App\Services\PaymentService;
use App\Support\BillingDates;
use App\Support\Encrypter;
use RuntimeException;
use Tests\Support\DatabaseTestCase;
use Tests\Support\FakeMikrotikClient;

final class PaymentServiceTest extends DatabaseTestCase
{
    public function testManualPaymentSettlesInstallationInvoiceAndActivatesCustomer(): void
    {
        $package = $this->createPackage(['price' => 175000]);
        $customer = $this->createCustomer([
            'package' => $package,
            'status' => 'pending',
            'billing_day' => 14,
            'next_invoice_date' => date('Y-m-d'),
        ]);
        $invoice = $this->makeInstallationInvoice($customer, $package);

        $service = $this->service();
        $payment = $service->startManual($invoice, $customer);

        self::assertSame('manual', $payment['provider']);
        self::assertSame('bank_transfer', $payment['method']);
        self::assertSame('pending', $payment['status']);
        self::assertSame((float) $invoice['total'], (float) $payment['amount']);
        self::assertMatchesRegularExpression('/^PAY-\d{8}-[A-F0-9]{6}$/', (string) $payment['payment_code']);

        $service->verifyManual((int) $payment['id'], 1, 'Dana diterima');

        $paymentAfter = (new PaymentRepository($this->pdo))->find((int) $payment['id']);
        self::assertNotNull($paymentAfter);
        self::assertSame('paid', $paymentAfter['status']);
        self::assertNotNull($paymentAfter['paid_at']);
        self::assertStringContainsString('Diverifikasi admin', (string) $paymentAfter['notes']);
        self::assertStringContainsString('Dana diterima', (string) $paymentAfter['notes']);

        $invoiceAfter = (new InvoiceRepository($this->pdo))->find((int) $invoice['id']);
        self::assertNotNull($invoiceAfter);
        self::assertSame('paid', $invoiceAfter['status']);
        self::assertNotNull($invoiceAfter['paid_at']);

        $customerAfter = (new CustomerRepository($this->pdo))->findById((int) $customer['id']);
        self::assertNotNull($customerAfter);
        self::assertSame('active', $customerAfter['status']);
        self::assertSame(0, (int) $customerAfter['auto_suspended']);
        self::assertNotNull($customerAfter['activated_at']);
        self::assertSame(BillingDates::addMonths(date('Y-m-d'), 1, 14), $customerAfter['next_invoice_date']);

        self::assertSame(2, $this->countRows('activity_logs'));
    }

    public function testProcessedPaymentCannotBeVerifiedTwice(): void
    {
        $customer = $this->createCustomer(['status' => 'active']);
        $invoice = $this->makeManualInvoice($customer, 100000);
        $service = $this->service();
        $payment = $service->startManual($invoice, $customer);

        $service->verifyManual((int) $payment['id'], 1);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sudah diproses');

        $service->verifyManual((int) $payment['id'], 1);
    }

    public function testPaidInvoiceCannotStartAnotherPayment(): void
    {
        $customer = $this->createCustomer(['status' => 'active']);
        $invoice = $this->makeManualInvoice($customer, 100000);
        $service = $this->service();
        $payment = $service->startManual($invoice, $customer);
        $service->verifyManual((int) $payment['id'], 1);

        $paidInvoice = (new InvoiceRepository($this->pdo))->find((int) $invoice['id']);
        self::assertNotNull($paidInvoice);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('tidak dapat dibayar');

        $service->startManual($paidInvoice, $customer);
    }

    public function testCashPaymentIsSettledImmediately(): void
    {
        $customer = $this->createCustomer(['status' => 'active']);
        $invoice = $this->makeManualInvoice($customer, 150000);

        $this->service()->recordCashPayment($invoice, 1, 'Bayar di kantor');

        $payments = (new PaymentRepository($this->pdo))->forInvoice((int) $invoice['id']);
        self::assertCount(1, $payments);
        self::assertSame('cash', $payments[0]['provider']);
        self::assertSame('cash', $payments[0]['method']);
        self::assertSame('paid', $payments[0]['status']);

        $invoiceAfter = (new InvoiceRepository($this->pdo))->find((int) $invoice['id']);
        self::assertNotNull($invoiceAfter);
        self::assertSame('paid', $invoiceAfter['status']);
    }

    public function testMidtransSettlementNotificationSettlesInvoice(): void
    {
        $customer = $this->createCustomer(['status' => 'active']);
        $invoice = $this->makeManualInvoice($customer, 175000);
        $code = 'PAY-20261214-ABC123';

        $payments = new PaymentRepository($this->pdo);
        $paymentId = $payments->create([
            'payment_code' => $code,
            'invoice_id' => (int) $invoice['id'],
            'customer_id' => (int) $customer['id'],
            'provider' => 'midtrans',
            'method' => 'snap',
            'amount' => 175000,
            'status' => 'pending',
            'notes' => null,
        ]);

        $payload = [
            'order_id' => $code,
            'status_code' => '200',
            'gross_amount' => '175000.00',
            'signature_key' => MidtransClient::signature(
                $code,
                '200',
                '175000.00',
                (string) config('midtrans.server_key'),
            ),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
        ];

        $this->service()->handleMidtransNotification($payload);

        $paymentAfter = $payments->find($paymentId);
        self::assertNotNull($paymentAfter);
        self::assertSame('paid', $paymentAfter['status']);
        self::assertSame('qris', $paymentAfter['method']);

        $invoiceAfter = (new InvoiceRepository($this->pdo))->find((int) $invoice['id']);
        self::assertNotNull($invoiceAfter);
        self::assertSame('paid', $invoiceAfter['status']);

        self::assertSame(1, $this->countRows('payment_events'));
    }

    public function testMidtransNotificationWithInvalidSignatureIsRejected(): void
    {
        $customer = $this->createCustomer(['status' => 'active']);
        $invoice = $this->makeManualInvoice($customer, 175000);
        $code = 'PAY-20261214-INVALID';

        $payments = new PaymentRepository($this->pdo);
        $paymentId = $payments->create([
            'payment_code' => $code,
            'invoice_id' => (int) $invoice['id'],
            'customer_id' => (int) $customer['id'],
            'provider' => 'midtrans',
            'method' => 'snap',
            'amount' => 175000,
            'status' => 'pending',
            'notes' => null,
        ]);

        try {
            $this->service()->handleMidtransNotification([
                'order_id' => $code,
                'status_code' => '200',
                'gross_amount' => '175000.00',
                'signature_key' => str_repeat('0', 128),
                'transaction_status' => 'settlement',
            ]);
            self::fail('Signature tidak valid seharusnya ditolak.');
        } catch (RuntimeException $exception) {
            self::assertStringContainsString('Signature', $exception->getMessage());
        }

        self::assertSame('pending', $payments->find($paymentId)['status']);
        self::assertSame('unpaid', (new InvoiceRepository($this->pdo))->find((int) $invoice['id'])['status']);
        self::assertSame(0, $this->countRows('payment_events'));
    }

    public function testMidtransNotificationAmountMismatchIsRejected(): void
    {
        $customer = $this->createCustomer(['status' => 'active']);
        $invoice = $this->makeManualInvoice($customer, 175000);
        $code = 'PAY-20261214-MISMATCH';

        $payments = new PaymentRepository($this->pdo);
        $payments->create([
            'payment_code' => $code,
            'invoice_id' => (int) $invoice['id'],
            'customer_id' => (int) $customer['id'],
            'provider' => 'midtrans',
            'method' => 'snap',
            'amount' => 175000,
            'status' => 'pending',
            'notes' => null,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Nominal');

        $this->service()->handleMidtransNotification([
            'order_id' => $code,
            'status_code' => '200',
            'gross_amount' => '1000.00',
            'signature_key' => MidtransClient::signature(
                $code,
                '200',
                '1000.00',
                (string) config('midtrans.server_key'),
            ),
            'transaction_status' => 'settlement',
        ]);
    }

    public function testInstallationPaymentProvisionsMikrotikAccount(): void
    {
        $settings = new SettingRepository($this->pdo);
        $settings->setMany([
            'mikrotik_enabled' => '1',
            'mikrotik_default_profile' => 'default',
        ]);
        $encrypter = new Encrypter('kunci-rahasia-uji');
        $client = new FakeMikrotikClient();

        $package = $this->createPackage(['price' => 175000]);
        $customer = $this->createCustomer([
            'package' => $package,
            'status' => 'pending',
            'billing_day' => 14,
            'next_invoice_date' => date('Y-m-d'),
            'service_type' => 'pppoe',
            'mikrotik_username' => 'budi-pppoe',
            'mikrotik_password' => $encrypter->encrypt('rahasia123'),
        ]);
        $invoice = $this->makeInstallationInvoice($customer, $package);
        $service = $this->serviceWithMikrotik($settings, $client, $encrypter);

        $payment = $service->startManual($invoice, $customer);
        $service->verifyManual((int) $payment['id'], 1);

        $created = $client->callsOf('createUser');
        self::assertCount(1, $created);
        self::assertSame('budi-pppoe', $created[0]['username']);
        self::assertSame('rahasia123', $created[0]['password']);
        self::assertFalse($created[0]['disabled']);

        $after = (new CustomerRepository($this->pdo))->findById((int) $customer['id']);
        self::assertNotNull($after);
        self::assertSame('active', $after['status']);
        self::assertNotNull($after['mikrotik_synced_at']);
    }

    public function testInstallationPaymentSucceedsWhenRouterIsUnreachable(): void
    {
        $settings = new SettingRepository($this->pdo);
        $settings->setMany(['mikrotik_enabled' => '1']);
        $encrypter = new Encrypter('kunci-rahasia-uji');
        $client = new FakeMikrotikClient();
        $client->exception = new MikrotikException('Router offline.');

        $package = $this->createPackage(['price' => 175000]);
        $customer = $this->createCustomer([
            'package' => $package,
            'status' => 'pending',
            'billing_day' => 14,
            'next_invoice_date' => date('Y-m-d'),
            'service_type' => 'pppoe',
            'mikrotik_username' => 'budi-pppoe',
            'mikrotik_password' => $encrypter->encrypt('rahasia123'),
        ]);
        $invoice = $this->makeInstallationInvoice($customer, $package);
        $service = $this->serviceWithMikrotik($settings, $client, $encrypter);

        $payment = $service->startManual($invoice, $customer);
        $service->verifyManual((int) $payment['id'], 1);

        $paymentAfter = (new PaymentRepository($this->pdo))->find((int) $payment['id']);
        self::assertNotNull($paymentAfter);
        self::assertSame('paid', $paymentAfter['status']);

        $invoiceAfter = (new InvoiceRepository($this->pdo))->find((int) $invoice['id']);
        self::assertNotNull($invoiceAfter);
        self::assertSame('paid', $invoiceAfter['status']);

        $customerAfter = (new CustomerRepository($this->pdo))->findById((int) $customer['id']);
        self::assertNotNull($customerAfter);
        self::assertSame('active', $customerAfter['status']);
        self::assertSame('Router offline.', $customerAfter['mikrotik_last_error']);
    }

    /**
     * @param array<string, mixed> $customer
     * @param array<string, mixed> $package
     * @return array<string, mixed>
     */
    private function makeInstallationInvoice(array $customer, array $package): array
    {
        $settings = new SettingRepository($this->pdo);
        $invoiceId = (new InvoiceService($this->pdo, $settings))->createInstallation($customer, $package);

        return (new InvoiceRepository($this->pdo))->find($invoiceId)
            ?? throw new RuntimeException('Invoice instalasi uji gagal dibuat.');
    }

    /**
     * @param array<string, mixed> $customer
     * @return array<string, mixed>
     */
    private function makeManualInvoice(array $customer, float $amount): array
    {
        $settings = new SettingRepository($this->pdo);
        $invoiceId = (new InvoiceService($this->pdo, $settings))->createManual(
            (int) $customer['id'],
            'Tagihan pengujian',
            $amount,
            date('Y-m-d'),
        );

        return (new InvoiceRepository($this->pdo))->find($invoiceId)
            ?? throw new RuntimeException('Invoice uji gagal dibuat.');
    }

    private function service(): PaymentService
    {
        return new PaymentService(
            $this->pdo,
            new SettingRepository($this->pdo),
            new ActivityLogRepository($this->pdo),
        );
    }

    private function serviceWithMikrotik(
        SettingRepository $settings,
        FakeMikrotikClient $client,
        Encrypter $encrypter,
    ): PaymentService {
        return new PaymentService(
            $this->pdo,
            $settings,
            new ActivityLogRepository($this->pdo),
            new MikrotikService(
                $this->pdo,
                $settings,
                new ActivityLogRepository($this->pdo),
                $client,
                $encrypter,
            ),
        );
    }
}
