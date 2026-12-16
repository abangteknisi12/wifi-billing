<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ActivityLogRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\SettingRepository;
use App\Support\BillingDates;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Alur pembayaran: transfer manual (verifikasi admin) dan Midtrans Snap.
 */
final class PaymentService
{
    private PaymentRepository $payments;
    private InvoiceRepository $invoices;
    private CustomerRepository $customers;
    private MikrotikService $mikrotik;

    public function __construct(
        private readonly PDO $pdo,
        private readonly SettingRepository $settings,
        private readonly ActivityLogRepository $activityLog,
        ?MikrotikService $mikrotik = null,
    ) {
        $this->payments = new PaymentRepository($pdo);
        $this->invoices = new InvoiceRepository($pdo);
        $this->customers = new CustomerRepository($pdo);
        $this->mikrotik = $mikrotik ?? new MikrotikService($pdo, $settings, $activityLog);
    }

    public function midtransEnabled(): bool
    {
        return $this->settings->bool('midtrans_enabled') && $this->midtransClient()->isConfigured();
    }

    /**
     * @param array<string, mixed> $invoice
     * @param array<string, mixed> $customer
     * @return array<string, mixed>
     */
    public function startManual(array $invoice, array $customer): array
    {
        $this->assertPayable($invoice);
        $this->guardPendingProof($invoice);

        $this->pdo->beginTransaction();

        try {
            $this->payments->expirePendingForInvoice((int) $invoice['id']);
            $paymentId = $this->createPayment($invoice, $customer, 'manual', 'bank_transfer');
            $this->activityLog->log(
                (int) ($customer['user_id'] ?? 0) ?: null,
                'payment_created',
                'Membuat pembayaran transfer untuk ' . (string) $invoice['invoice_number'],
                $this->ip(),
            );
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        return $this->payments->find($paymentId) ?? throw new RuntimeException('Pembayaran gagal dibuat.');
    }

    /**
     * @param array<string, mixed> $invoice
     * @param array<string, mixed> $customer
     * @return array<string, mixed>
     */
    public function startMidtrans(array $invoice, array $customer): array
    {
        $this->assertPayable($invoice);
        $this->guardPendingProof($invoice);

        if (!$this->midtransEnabled()) {
            throw new RuntimeException('Pembayaran online belum diaktifkan. Gunakan transfer manual.');
        }

        $this->pdo->beginTransaction();

        try {
            $this->payments->expirePendingForInvoice((int) $invoice['id']);
            $paymentId = $this->createPayment($invoice, $customer, 'midtrans', 'snap');
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        $payment = $this->payments->find($paymentId);
        if ($payment === null) {
            throw new RuntimeException('Pembayaran gagal dibuat.');
        }

        $items = [];
        foreach ($this->invoices->items((int) $invoice['id']) as $item) {
            $items[] = [
                'id' => 'ITEM-' . $item['id'],
                'price' => (int) round((float) $item['unit_price']),
                'quantity' => (int) $item['qty'],
                'name' => mb_substr((string) $item['description'], 0, 50),
            ];
        }

        $payload = [
            'transaction_details' => [
                'order_id' => (string) $payment['payment_code'],
                'gross_amount' => (int) round((float) $invoice['total']),
            ],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => mb_substr((string) ($customer['name'] ?? 'Pelanggan'), 0, 50),
                'email' => (string) ($customer['email'] ?? ''),
                'phone' => (string) ($customer['phone'] ?? ''),
            ],
            'callbacks' => [
                'finish' => url('/pembayaran/selesai'),
                'unfinish' => url('/portal/pembayaran/' . $paymentId),
                'error' => url('/portal/pembayaran/' . $paymentId),
            ],
            'expiry' => [
                'unit' => 'hours',
                'duration' => 24,
            ],
        ];

        try {
            $response = $this->midtransClient()->createTransaction($payload);
            $token = (string) ($response['token'] ?? '');
            $redirect = (string) ($response['redirect_url'] ?? '');

            if ($token === '' || $redirect === '') {
                throw new RuntimeException('Midtrans tidak mengembalikan URL pembayaran.');
            }

            $this->payments->updateGateway($paymentId, $token, $redirect, 'snap');
            $this->activityLog->log(
                (int) ($customer['user_id'] ?? 0) ?: null,
                'payment_created',
                'Membuat pembayaran Midtrans untuk ' . (string) $invoice['invoice_number'],
                $this->ip(),
            );
        } catch (Throwable $exception) {
            $this->payments->markStatus($paymentId, 'failed', mb_substr('Gagal membuat transaksi: ' . $exception->getMessage(), 0, 500));
            throw new RuntimeException('Pembayaran online gagal dibuat: ' . $exception->getMessage(), 0, $exception);
        }

        return $this->payments->find($paymentId) ?? $payment;
    }

    /**
     * @param array{name?: string, tmp_name?: string, error?: int, size?: int} $file
     */
    public function uploadProof(array $payment, array $file): string
    {
        if (($payment['provider'] ?? '') !== 'manual' || ($payment['status'] ?? '') !== 'pending') {
            throw new RuntimeException('Bukti pembayaran tidak dapat diunggah untuk transaksi ini.');
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Berkas bukti pembayaran gagal diunggah.');
        }

        $size = (int) ($file['size'] ?? 0);
        $maxSize = (int) config('uploads.max_bytes', 4 * 1024 * 1024);
        if ($size <= 0 || $size > $maxSize) {
            throw new RuntimeException('Ukuran berkas maksimal ' . round($maxSize / 1024 / 1024, 1) . ' MB.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Berkas bukti pembayaran tidak valid.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmp);
        $allowed = (array) config('uploads.mimes', []);
        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Format berkas harus JPG, PNG, WEBP, atau PDF.');
        }

        $extension = $allowed[$mime];
        $relativeDir = 'storage/proofs/' . date('Y/m');
        $absoluteDir = $this->projectRoot() . '/' . $relativeDir;
        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
            throw new RuntimeException('Direktori bukti pembayaran tidak dapat dibuat.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $absolutePath = $absoluteDir . '/' . $filename;

        if (!move_uploaded_file($tmp, $absolutePath)) {
            throw new RuntimeException('Berkas bukti pembayaran gagal disimpan.');
        }

        $oldProof = (string) ($payment['proof_path'] ?? '');
        $relativePath = $relativeDir . '/' . $filename;
        $this->payments->updateProof((int) $payment['id'], $relativePath);
        $this->deleteProof($oldProof);

        $this->activityLog->log(
            null,
            'payment_proof',
            'Bukti pembayaran diunggah untuk ' . (string) $payment['payment_code'],
            $this->ip(),
        );

        return $relativePath;
    }

    public function verifyManual(int $paymentId, int $adminId, ?string $note = null): void
    {
        $payment = $this->payments->find($paymentId);

        if ($payment === null || $payment['provider'] !== 'manual') {
            throw new RuntimeException('Pembayaran tidak ditemukan.');
        }

        if ($payment['status'] !== 'pending') {
            throw new RuntimeException('Pembayaran ini sudah diproses.');
        }

        $this->settle($payment, $adminId, 'Diverifikasi admin', null, $note);
    }

    public function rejectManual(int $paymentId, int $adminId, string $reason): void
    {
        $payment = $this->payments->find($paymentId);

        if ($payment === null || $payment['provider'] !== 'manual') {
            throw new RuntimeException('Pembayaran tidak ditemukan.');
        }

        if ($payment['status'] !== 'pending') {
            throw new RuntimeException('Pembayaran ini sudah diproses.');
        }

        $this->payments->markStatus($paymentId, 'rejected', mb_substr('Ditolak: ' . $reason, 0, 500));
        $this->activityLog->log(
            $adminId,
            'payment_rejected',
            'Menolak pembayaran ' . (string) $payment['payment_code'] . ': ' . $reason,
            $this->ip(),
        );

        try {
            (new WhatsAppNotificationService($this->pdo, $this->settings))->notifyPaymentRejected($paymentId, $reason);
        } catch (Throwable) {
            // Notifikasi best-effort; penolakan pembayaran sudah tersimpan.
        }
    }

    public function recordCashPayment(array $invoice, int $adminId, ?string $note = null): void
    {
        $this->assertPayable($invoice);
        $customer = $this->customers->findById((int) $invoice['customer_id']);

        if ($customer === null) {
            throw new RuntimeException('Pelanggan tidak ditemukan.');
        }

        $this->pdo->beginTransaction();

        try {
            $this->payments->expirePendingForInvoice((int) $invoice['id']);
            $paymentId = $this->createPayment($invoice, $customer, 'cash', 'cash');
            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        $payment = $this->payments->find($paymentId);
        if ($payment === null) {
            throw new RuntimeException('Pembayaran tunai gagal dibuat.');
        }

        $this->settle($payment, $adminId, 'Pembayaran tunai', 'cash', $note);
    }

    /**
     * @param array<string, mixed> $payment
     * @return array<string, mixed>
     */
    public function syncMidtrans(array $payment): array
    {
        if (($payment['provider'] ?? '') !== 'midtrans' || ($payment['status'] ?? '') !== 'pending') {
            return $payment;
        }

        try {
            $status = $this->midtransClient()->getStatus((string) $payment['payment_code']);
            $this->applyMidtransStatus($payment, $status);
        } catch (Throwable $exception) {
            $this->activityLog->log(
                null,
                'payment_sync_failed',
                'Sinkronisasi Midtrans gagal untuk ' . (string) $payment['payment_code'] . ': ' . $exception->getMessage(),
                $this->ip(),
            );
        }

        return $this->payments->find((int) $payment['id']) ?? $payment;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function handleMidtransNotification(array $payload): array
    {
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');
        $serverKey = (string) config('midtrans.server_key', '');

        if ($serverKey === '' || $orderId === '' || $signature === '') {
            throw new RuntimeException('Notifikasi pembayaran tidak valid.');
        }

        $expected = MidtransClient::signature($orderId, $statusCode, $grossAmount, $serverKey);
        if (!hash_equals($expected, $signature)) {
            throw new RuntimeException('Signature notifikasi tidak valid.');
        }

        $payment = $this->payments->findByCode($orderId);

        if ($payment === null) {
            $this->payments->addEvent(null, $orderId, (string) ($payload['transaction_status'] ?? 'unknown'), $payload);
            return $payload;
        }

        if (abs((float) $grossAmount - (float) $payment['amount']) > 0.01) {
            $this->payments->addEvent((int) $payment['id'], $orderId, 'amount_mismatch', $payload);
            throw new RuntimeException('Nominal notifikasi tidak sesuai.');
        }

        $this->applyMidtransStatus($payment, $payload);

        return $payload;
    }

    /**
     * @param array<string, mixed> $payment
     * @param array<string, mixed> $payload
     */
    private function applyMidtransStatus(array $payment, array $payload): void
    {
        $paymentId = (int) $payment['id'];
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');
        $paymentType = (string) ($payload['payment_type'] ?? '');
        $method = $paymentType !== '' ? $paymentType : null;

        $this->payments->addEvent($paymentId, (string) $payment['payment_code'], $transactionStatus !== '' ? $transactionStatus : 'unknown', $payload);

        if ($method !== null) {
            $this->pdo->prepare('UPDATE payments SET method = COALESCE(?, method) WHERE id = ?')->execute([$method, $paymentId]);
        }

        if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && in_array($fraudStatus, ['', 'accept'], true))) {
            $this->settle($payment, null, 'Pembayaran online', $method, null);
            return;
        }

        if ($transactionStatus === 'pending' || ($transactionStatus === 'capture' && $fraudStatus === 'challenge')) {
            if ($transactionStatus === 'capture') {
                $this->payments->markStatus($paymentId, 'pending', 'Transaksi ditinjau oleh Midtrans (challenge).');
            }
            return;
        }

        if ($transactionStatus === 'deny') {
            $this->payments->markStatus($paymentId, 'rejected', 'Transaksi ditolak oleh Midtrans.');
            return;
        }

        if (in_array($transactionStatus, ['cancel', 'expire'], true)) {
            $this->payments->markStatus($paymentId, 'expired', 'Transaksi ' . $transactionStatus . ' oleh Midtrans.');
            return;
        }

        if (in_array($transactionStatus, ['failure', 'refund', 'partial_refund', 'chargeback'], true)) {
            $this->payments->markStatus($paymentId, 'failed', 'Status Midtrans: ' . $transactionStatus);
        }
    }

    /**
     * @param array<string, mixed> $payment
     */
    private function settle(array $payment, ?int $actorId, string $source, ?string $gatewayMethod = null, ?string $note = null): void
    {
        $syncCustomerId = null;
        $paidInvoiceId = null;
        $this->pdo->beginTransaction();

        try {
            $lockPayment = $this->pdo->prepare('SELECT * FROM payments WHERE id = ? FOR UPDATE');
            $lockPayment->execute([(int) $payment['id']]);
            $lockedPayment = $lockPayment->fetch();

            if (!is_array($lockedPayment)) {
                throw new RuntimeException('Pembayaran tidak ditemukan.');
            }

            if ($lockedPayment['status'] === 'paid') {
                $this->pdo->commit();
                return;
            }

            $lockInvoice = $this->pdo->prepare('SELECT * FROM invoices WHERE id = ? FOR UPDATE');
            $lockInvoice->execute([(int) $lockedPayment['invoice_id']]);
            $invoice = $lockInvoice->fetch();

            if (!is_array($invoice)) {
                throw new RuntimeException('Invoice tidak ditemukan.');
            }

            if ($invoice['status'] === 'canceled') {
                throw new RuntimeException('Invoice sudah dibatalkan.');
            }

            $isDuplicate = $invoice['status'] === 'paid';
            $noteText = 'Sumber: ' . $source . ($note !== null && trim($note) !== '' ? '. ' . trim($note) : '') . ($isDuplicate ? ' (pembayaran ganda, perlu peninjauan)' : '');

            $this->payments->markPaid(
                (int) $lockedPayment['id'],
                null,
                $gatewayMethod,
                mb_substr($noteText, 0, 500),
            );

            if (!$isDuplicate) {
                $this->invoices->markPaid((int) $invoice['id']);
                $paidInvoiceId = (int) $invoice['id'];
                $this->payments->expirePendingForInvoice((int) $invoice['id'], (int) $lockedPayment['id']);

                $lockCustomer = $this->pdo->prepare('SELECT * FROM customers WHERE id = ? FOR UPDATE');
                $lockCustomer->execute([(int) $invoice['customer_id']]);
                $customer = $lockCustomer->fetch();

                if (is_array($customer)) {
                    if ($invoice['type'] === 'installation') {
                        $nextInvoice = BillingDates::addMonths(date('Y-m-d'), 1, (int) $customer['billing_day']);
                        $this->pdo->prepare(
                            'UPDATE customers SET status = "active", auto_suspended = 0, activated_at = CURDATE(), next_invoice_date = ? WHERE id = ?'
                        )->execute([$nextInvoice, (int) $customer['id']]);
                        $syncCustomerId = (int) $customer['id'];
                    } elseif ($customer['status'] === 'suspended' && (int) $customer['auto_suspended'] === 1) {
                        $hasDebt = $this->customers->hasOverdueInvoice((int) $customer['id'], $this->settings->int('grace_days', 3));
                        if (!$hasDebt) {
                            $nextInvoice = (string) ($customer['next_invoice_date'] ?? '');
                            if ($nextInvoice === '' || BillingDates::isPast($nextInvoice)) {
                                $nextInvoice = BillingDates::upcomingBillingDate((int) $customer['billing_day']);
                            }
                            $this->pdo->prepare(
                                'UPDATE customers SET status = "active", auto_suspended = 0, next_invoice_date = ? WHERE id = ?'
                            )->execute([$nextInvoice, (int) $customer['id']]);
                            $syncCustomerId = (int) $customer['id'];
                        }
                    }
                }
            }

            $this->activityLog->log(
                $actorId,
                'payment_paid',
                'Pembayaran ' . (string) $lockedPayment['payment_code'] . ' lunas (' . $source . ')',
                $this->ip(),
            );

            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        if ($syncCustomerId !== null) {
            $this->syncMikrotik($syncCustomerId);
        }

        if ($paidInvoiceId !== null) {
            try {
                (new WhatsAppNotificationService($this->pdo, $this->settings))->notifyPaymentReceived($paidInvoiceId);
            } catch (Throwable) {
                // Notifikasi best-effort; pembayaran sudah lunas.
            }
        }
    }

    private function syncMikrotik(int $customerId): void
    {
        $customer = $this->customers->findById($customerId);

        if ($customer === null) {
            return;
        }

        try {
            $this->mikrotik->syncCustomer($customer);
        } catch (Throwable) {
            // Pembayaran sudah lunas; kegagalan router ditangani terpisah.
        }
    }

    /**
     * @param array<string, mixed> $invoice
     * @param array<string, mixed> $customer
     */
    private function createPayment(array $invoice, array $customer, string $provider, string $method): int
    {
        $code = $this->generatePaymentCode();

        return $this->payments->create([
            'payment_code' => $code,
            'invoice_id' => (int) $invoice['id'],
            'customer_id' => (int) $invoice['customer_id'],
            'provider' => $provider,
            'method' => $method,
            'amount' => (float) $invoice['total'],
            'status' => 'pending',
            'notes' => null,
        ]);
    }

    private function generatePaymentCode(): string
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            if ($this->payments->findByCode($code) === null) {
                return $code;
            }
        }

        throw new RuntimeException('Gagal membuat kode pembayaran unik.');
    }

    /**
     * @param array<string, mixed> $invoice
     */
    private function assertPayable(array $invoice): void
    {
        if (($invoice['status'] ?? '') !== 'unpaid') {
            throw new RuntimeException('Tagihan ini tidak dapat dibayar.');
        }

        if ((float) ($invoice['total'] ?? 0) <= 0) {
            throw new RuntimeException('Nominal tagihan tidak valid.');
        }
    }

    /**
     * @param array<string, mixed> $invoice
     */
    private function guardPendingProof(array $invoice): void
    {
        foreach ($this->payments->pendingForInvoice((int) $invoice['id']) as $pending) {
            if (!empty($pending['proof_path'])) {
                throw new RuntimeException('Masih ada pembayaran yang menunggu verifikasi admin.');
            }
        }
    }

    private function deleteProof(string $relativePath): void
    {
        if ($relativePath === '' || !str_starts_with($relativePath, 'storage/proofs/')) {
            return;
        }

        $base = realpath($this->projectRoot() . '/storage/proofs');
        $file = realpath($this->projectRoot() . '/' . $relativePath);

        if ($base !== false && $file !== false && str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
            @unlink($file);
        }
    }

    private function projectRoot(): string
    {
        return dirname(__DIR__, 2);
    }

    private function ip(): ?string
    {
        return $_SERVER['REMOTE_ADDR'] ?? null;
    }

    private function midtransClient(): MidtransClient
    {
        return new MidtransClient(
            (string) config('midtrans.server_key', ''),
            (string) config('midtrans.client_key', ''),
            (bool) config('midtrans.production', false),
        );
    }
}
