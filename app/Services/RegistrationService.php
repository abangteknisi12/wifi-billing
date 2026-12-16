<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ActivityLogRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\SequenceRepository;
use App\Repositories\SettingRepository;
use App\Repositories\UserRepository;
use App\Support\BillingDates;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Alur pendaftaran pelanggan baru: akun, data pelanggan, dan tagihan instalasi.
 */
final class RegistrationService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly SettingRepository $settings,
        private readonly InvoiceService $invoiceService,
        private readonly ActivityLogRepository $activityLog,
    ) {
    }

    /**
     * @param array{name: string, email: string, phone: string, password: string, address: string, city: string, notes?: string} $input
     * @param array<string, mixed> $package
     * @return array{user_id: int, customer_id: int, invoice_id: int}
     */
    public function register(array $input, array $package): array
    {
        if ((int) ($package['is_active'] ?? 0) !== 1) {
            throw new RuntimeException('Paket yang dipilih sedang tidak tersedia.');
        }

        $this->pdo->beginTransaction();

        try {
            $users = new UserRepository($this->pdo);
            $customers = new CustomerRepository($this->pdo);
            $sequences = new SequenceRepository($this->pdo);

            $userId = $users->create(
                trim($input['name']),
                mb_strtolower(trim($input['email'])),
                trim($input['phone']),
                password_hash($input['password'], PASSWORD_DEFAULT),
                'customer',
            );

            $customerCode = 'WB-' . str_pad((string) $sequences->next('customer'), 5, '0', STR_PAD_LEFT);
            $billingDay = min((int) date('j'), 28);
            $nextInvoiceDate = BillingDates::addMonths(date('Y-m-d'), 1, $billingDay);

            $customerId = $customers->create([
                'user_id' => $userId,
                'package_id' => (int) $package['id'],
                'customer_code' => $customerCode,
                'address' => trim($input['address']),
                'city' => trim($input['city']),
                'billing_day' => $billingDay,
                'next_invoice_date' => $nextInvoiceDate,
                'notes' => trim((string) ($input['notes'] ?? '')) ?: null,
            ]);

            $customer = $customers->findById($customerId);
            if ($customer === null) {
                throw new RuntimeException('Data pelanggan gagal dibuat.');
            }

            $invoiceId = $this->invoiceService->createInstallation($customer, $package);

            $this->activityLog->log(
                $userId,
                'registration',
                'Pendaftaran baru ' . $customerCode . ' paket ' . (string) $package['name'],
                $this->ip(),
            );

            $this->pdo->commit();
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        try {
            (new WhatsAppNotificationService($this->pdo, $this->settings))->notifyInvoiceCreated($invoiceId);
        } catch (Throwable) {
            // Notifikasi best-effort; jangan menggagalkan pendaftaran yang sudah tersimpan.
        }

        return [
            'user_id' => $userId,
            'customer_id' => $customerId,
            'invoice_id' => $invoiceId,
        ];
    }

    private function ip(): ?string
    {
        return $_SERVER['REMOTE_ADDR'] ?? null;
    }
}
