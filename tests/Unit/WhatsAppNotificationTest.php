<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\WhatsAppClient;
use App\Services\WhatsAppNotificationService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class WhatsAppNotificationTest extends TestCase
{
    /**
     * @return array<string, string>
     */
    private function settings(): array
    {
        return [
            'company_name' => 'HF Media',
            'support_whatsapp' => '082284665609',
        ];
    }

    public function testInvoiceCreatedMessageContainsBillingDetailsAndPortalLink(): void
    {
        $message = WhatsAppNotificationService::invoiceCreatedMessage([
            'id' => 42,
            'invoice_number' => 'INV-202612-00001',
            'type' => 'monthly',
            'period' => '2026-12',
            'total' => 175000,
            'due_date' => '2026-12-20',
            'customer_name' => 'Budi Santoso',
            'status' => 'unpaid',
        ], $this->settings());

        self::assertStringContainsString('*HF Media*', $message);
        self::assertStringContainsString('Halo Budi Santoso,', $message);
        self::assertStringContainsString('INV-202612-00001', $message);
        self::assertStringContainsString('Desember 2026', $message);
        self::assertStringContainsString('Rp 175.000', $message);
        self::assertStringContainsString('20 Desember 2026', $message);
        self::assertStringContainsString('http://127.0.0.1:8080/portal/tagihan/42', $message);
    }

    public function testInvoiceReminderAdaptsToStatus(): void
    {
        $base = [
            'id' => 7,
            'invoice_number' => 'INV-202612-00007',
            'type' => 'monthly',
            'period' => '2026-12',
            'total' => 150000,
            'due_date' => date('Y-m-d', strtotime('-2 days')),
            'customer_name' => 'Siti Aminah',
            'status' => 'unpaid',
        ];

        $overdue = WhatsAppNotificationService::invoiceReminderMessage($base, $this->settings());
        self::assertStringContainsString('melewati jatuh tempo', $overdue);
        self::assertStringContainsString('Status      : Terlambat', $overdue);

        $paid = WhatsAppNotificationService::invoiceReminderMessage(array_merge($base, ['status' => 'paid']), $this->settings());
        self::assertStringContainsString('sudah *LUNAS*', $paid);

        $canceled = WhatsAppNotificationService::invoiceReminderMessage(array_merge($base, ['status' => 'canceled']), $this->settings());
        self::assertStringContainsString('telah dibatalkan', $canceled);
    }

    public function testPaymentReceivedMessageMentionsServiceActivation(): void
    {
        $message = WhatsAppNotificationService::paymentReceivedMessage([
            'invoice_number' => 'INV-202612-00002',
            'type' => 'installation',
            'total' => 325000,
            'customer_name' => 'Budi Santoso',
            'customer_status' => 'active',
        ], $this->settings());

        self::assertStringContainsString('INV-202612-00002', $message);
        self::assertStringContainsString('Rp 325.000', $message);
        self::assertStringContainsString('*LUNAS*', $message);
        self::assertStringContainsString('sudah aktif', $message);
    }

    public function testPaymentRejectedMessageIncludesReasonAndUploadLink(): void
    {
        $message = WhatsAppNotificationService::paymentRejectedMessage([
            'id' => 9,
            'invoice_number' => 'INV-202612-00009',
            'payment_code' => 'PAY-20261216-ABC123',
            'customer_name' => 'Budi Santoso',
        ], 'Nominal tidak sesuai', $this->settings());

        self::assertStringContainsString('PAY-20261216-ABC123', $message);
        self::assertStringContainsString('Alasan: Nominal tidak sesuai', $message);
        self::assertStringContainsString('http://127.0.0.1:8080/portal/pembayaran/9', $message);
    }

    public function testTestMessageContainsCompanyName(): void
    {
        $message = WhatsAppNotificationService::testMessage($this->settings());

        self::assertStringContainsString('*HF Media*', $message);
        self::assertStringContainsString('Pesan tes notifikasi WhatsApp.', $message);
    }

    public function testClientRequiresUrlAndApiKey(): void
    {
        self::assertFalse((new WhatsAppClient('http://127.0.0.1:3001', ''))->isConfigured());
        self::assertTrue((new WhatsAppClient('http://127.0.0.1:3001', 'secret'))->isConfigured());
    }

    public function testUnconfiguredClientRefusesToSendMessage(): void
    {
        $client = new WhatsAppClient('http://127.0.0.1:3001', '');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('belum dikonfigurasi');

        $client->sendMessage('081234567890', 'Halo');
    }
}
