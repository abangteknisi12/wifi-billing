<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\SettingRepository;
use PDO;
use Throwable;

/**
 * Notifikasi WhatsApp untuk tagihan dan pembayaran pelanggan.
 *
 * Kegagalan pengiriman tidak pernah dilempar ke pemanggil agar tidak
 * mengganggu alur pendaftaran, penagihan, maupun pembayaran.
 */
final class WhatsAppNotificationService
{
    private WhatsAppClient $client;

    public function __construct(
        private readonly PDO $pdo,
        private readonly SettingRepository $settings,
        ?WhatsAppClient $client = null,
    ) {
        $this->client = $client ?? WhatsAppClient::fromConfig();
    }

    public function isConfigured(): bool
    {
        return $this->client->isConfigured();
    }

    public function autoEnabled(): bool
    {
        return $this->isConfigured() && $this->settings->bool('whatsapp_notify_enabled');
    }

    /**
     * Dipanggil otomatis setelah tagihan baru dibuat.
     *
     * @return array{ok: bool, skipped?: bool, message: string}
     */
    public function notifyInvoiceCreated(int $invoiceId): array
    {
        if (!$this->autoEnabled()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'Notifikasi WhatsApp otomatis tidak aktif.'];
        }

        $invoice = (new InvoiceRepository($this->pdo))->find($invoiceId);

        if ($invoice === null) {
            return ['ok' => false, 'message' => 'Tagihan tidak ditemukan.'];
        }

        $message = self::invoiceCreatedMessage($invoice, $this->settings->all());

        return $this->sendToPhone($invoice['customer_phone'] ?? null, $message, 'invoice_created');
    }

    /**
     * Kirim informasi/pengingat tagihan secara manual dari panel admin.
     *
     * @return array{ok: bool, message: string}
     */
    public function sendInvoiceInfo(int $invoiceId): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'message' => 'Gateway WhatsApp belum dikonfigurasi. Isi WA_API_URL dan WA_API_KEY di .env.'];
        }

        $invoice = (new InvoiceRepository($this->pdo))->find($invoiceId);

        if ($invoice === null) {
            return ['ok' => false, 'message' => 'Tagihan tidak ditemukan.'];
        }

        $message = self::invoiceReminderMessage($invoice, $this->settings->all());

        return $this->sendToPhone($invoice['customer_phone'] ?? null, $message, 'invoice_info');
    }

    /**
     * Dipanggil otomatis setelah pembayaran tagihan lunas.
     *
     * @return array{ok: bool, skipped?: bool, message: string}
     */
    public function notifyPaymentReceived(int $invoiceId): array
    {
        if (!$this->autoEnabled()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'Notifikasi WhatsApp otomatis tidak aktif.'];
        }

        $invoice = (new InvoiceRepository($this->pdo))->find($invoiceId);

        if ($invoice === null) {
            return ['ok' => false, 'message' => 'Tagihan tidak ditemukan.'];
        }

        $message = self::paymentReceivedMessage($invoice, $this->settings->all());

        return $this->sendToPhone($invoice['customer_phone'] ?? null, $message, 'payment_paid');
    }

    /**
     * Dipanggil otomatis setelah bukti pembayaran manual ditolak.
     *
     * @return array{ok: bool, skipped?: bool, message: string}
     */
    public function notifyPaymentRejected(int $paymentId, string $reason): array
    {
        if (!$this->autoEnabled()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'Notifikasi WhatsApp otomatis tidak aktif.'];
        }

        $payment = (new PaymentRepository($this->pdo))->find($paymentId);

        if ($payment === null) {
            return ['ok' => false, 'message' => 'Pembayaran tidak ditemukan.'];
        }

        $message = self::paymentRejectedMessage($payment, $reason, $this->settings->all());

        return $this->sendToPhone($payment['customer_phone'] ?? null, $message, 'payment_rejected');
    }

    /**
     * Kirim pesan uji dari halaman pengaturan.
     *
     * @return array{ok: bool, message: string}
     */
    public function sendTestMessage(string $phone, string $message = ''): array
    {
        $message = trim($message);

        if ($message === '') {
            $message = self::testMessage($this->settings->all());
        }

        return $this->sendToPhone($phone, $message, 'test_message');
    }

    /**
     * @param array<string, mixed> $settings
     */
    public static function testMessage(array $settings): string
    {
        return implode("\n", [
            '*' . self::companyName($settings) . '*',
            '',
            'Pesan tes notifikasi WhatsApp.',
            'Gateway terhubung dan siap mengirim notifikasi tagihan ke pelanggan.',
        ]);
    }

    /**
     * @param array<string, mixed> $invoice
     * @param array<string, mixed> $settings
     */
    public static function invoiceCreatedMessage(array $invoice, array $settings): string
    {
        $lines = [
            '*' . self::companyName($settings) . '*',
            '',
            'Halo ' . self::customerName($invoice) . ',',
            'Tagihan Anda telah terbit:',
            '',
            'No. Tagihan : ' . (string) ($invoice['invoice_number'] ?? '-'),
            'Jenis       : ' . invoice_type_label($invoice['type'] ?? null),
        ];

        if (!empty($invoice['period'])) {
            $lines[] = 'Periode     : ' . format_period((string) $invoice['period']);
        }

        $lines[] = 'Total       : ' . money($invoice['total'] ?? 0);
        $lines[] = 'Jatuh tempo : ' . format_date($invoice['due_date'] ?? null);
        $lines[] = '';
        $lines[] = 'Silakan lakukan pembayaran sebelum jatuh tempo melalui portal pelanggan:';
        $lines[] = url('/portal/tagihan/' . (int) ($invoice['id'] ?? 0));
        $lines[] = '';
        $lines[] = 'Terima kasih.';

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed> $invoice
     * @param array<string, mixed> $settings
     */
    public static function invoiceReminderMessage(array $invoice, array $settings): string
    {
        $lines = [
            '*' . self::companyName($settings) . '*',
            '',
            'Halo ' . self::customerName($invoice) . ',',
        ];

        if (($invoice['status'] ?? '') === 'paid') {
            $lines[] = 'Tagihan *' . (string) ($invoice['invoice_number'] ?? '-') . '* sebesar ' . money($invoice['total'] ?? 0) . ' sudah *LUNAS*.';
            $lines[] = '';
            $lines[] = 'Terima kasih telah melakukan pembayaran.';

            return implode("\n", $lines);
        }

        if (($invoice['status'] ?? '') === 'canceled') {
            $lines[] = 'Tagihan *' . (string) ($invoice['invoice_number'] ?? '-') . '* telah dibatalkan.';
            $lines[] = '';
            $lines[] = 'Jika ada pertanyaan, silakan hubungi kami.';

            return implode("\n", $lines);
        }

        $lines[] = is_overdue($invoice)
            ? 'Tagihan Anda telah melewati jatuh tempo:'
            : 'Berikut informasi tagihan Anda:';
        $lines[] = '';
        $lines[] = 'No. Tagihan : ' . (string) ($invoice['invoice_number'] ?? '-');

        if (!empty($invoice['period'])) {
            $lines[] = 'Periode     : ' . format_period((string) $invoice['period']);
        }

        $lines[] = 'Total       : ' . money($invoice['total'] ?? 0);
        $lines[] = 'Jatuh tempo : ' . format_date($invoice['due_date'] ?? null);

        if (is_overdue($invoice)) {
            $lines[] = 'Status      : Terlambat';
        }

        $lines[] = '';
        $lines[] = 'Cek dan bayar melalui portal pelanggan:';
        $lines[] = url('/portal/tagihan/' . (int) ($invoice['id'] ?? 0));
        $lines[] = '';
        $lines[] = 'Terima kasih.';

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed> $invoice
     * @param array<string, mixed> $settings
     */
    public static function paymentReceivedMessage(array $invoice, array $settings): string
    {
        $lines = [
            '*' . self::companyName($settings) . '*',
            '',
            'Halo ' . self::customerName($invoice) . ',',
            'Pembayaran tagihan *' . (string) ($invoice['invoice_number'] ?? '-') . '* sebesar ' . money($invoice['total'] ?? 0) . ' telah kami terima. Tagihan dinyatakan *LUNAS*.',
        ];

        $status = (string) ($invoice['customer_status'] ?? '');

        if (($invoice['type'] ?? '') === 'installation' || $status === 'active') {
            $lines[] = '';
            $lines[] = 'Layanan internet Anda sudah aktif dan dapat digunakan.';
        }

        $lines[] = '';
        $lines[] = 'Terima kasih.';

        return implode("\n", $lines);
    }

    /**
     * @param array<string, mixed> $payment
     * @param array<string, mixed> $settings
     */
    public static function paymentRejectedMessage(array $payment, string $reason, array $settings): string
    {
        $lines = [
            '*' . self::companyName($settings) . '*',
            '',
            'Halo ' . self::customerName($payment) . ',',
            'Mohon maaf, bukti pembayaran untuk tagihan ' . (string) ($payment['invoice_number'] ?? '-')
                . ' (kode ' . (string) ($payment['payment_code'] ?? '-') . ') belum dapat kami verifikasi.',
            'Alasan: ' . trim($reason),
            '',
            'Silakan unggah ulang bukti pembayaran melalui portal:',
            url('/portal/pembayaran/' . (int) ($payment['id'] ?? 0)),
            '',
            'Terima kasih.',
        ];

        return implode("\n", $lines);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function sendToPhone(mixed $phone, string $message, string $event): array
    {
        $phone = trim((string) $phone);

        if ($phone === '') {
            $result = ['ok' => false, 'message' => 'Pelanggan tidak memiliki nomor WhatsApp.'];
            $this->writeLog($event, $phone, false, $result['message']);

            return $result;
        }

        if (!$this->isConfigured()) {
            $result = ['ok' => false, 'message' => 'Gateway WhatsApp belum dikonfigurasi. Isi WA_API_URL dan WA_API_KEY di .env.'];
            $this->writeLog($event, $phone, false, $result['message']);

            return $result;
        }

        try {
            $this->client->sendMessage($phone, $message);
            $result = ['ok' => true, 'message' => 'Pesan WhatsApp berhasil dikirim ke ' . $phone . '.'];
            $this->writeLog($event, $phone, true, 'sent');
        } catch (Throwable $exception) {
            $result = ['ok' => false, 'message' => 'Gagal mengirim pesan WhatsApp: ' . $exception->getMessage()];
            $this->writeLog($event, $phone, false, $exception->getMessage());
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $settings
     */
    private static function companyName(array $settings): string
    {
        $name = trim((string) ($settings['company_name'] ?? ''));

        return $name !== '' ? $name : (string) config('name', 'NetBill');
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function customerName(array $row): string
    {
        $name = trim((string) ($row['customer_name'] ?? ''));

        return $name !== '' ? $name : 'Pelanggan';
    }

    private function writeLog(string $event, string $phone, bool $ok, string $detail): void
    {
        $directory = dirname(__DIR__, 2) . '/storage/logs';

        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $line = sprintf(
            "[%s] %s phone=%s status=%s detail=%s\n",
            date('c'),
            $event,
            $phone !== '' ? $phone : '-',
            $ok ? 'ok' : 'failed',
            str_replace(["\r", "\n"], ' ', $detail),
        );

        @file_put_contents($directory . '/whatsapp.log', $line, FILE_APPEND | LOCK_EX);
    }
}
