<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ActivityLogRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\SettingRepository;
use App\Support\BillingDates;
use PDO;

/**
 * Penagihan bulanan otomatis, penangguhan, dan pemulihan pelanggan.
 */
final class BillingService
{
    private CustomerRepository $customers;
    private InvoiceRepository $invoices;
    private MikrotikService $mikrotik;

    public function __construct(
        private readonly PDO $pdo,
        private readonly SettingRepository $settings,
        private readonly InvoiceService $invoiceService,
        private readonly ActivityLogRepository $activityLog,
        ?MikrotikService $mikrotik = null,
    ) {
        $this->customers = new CustomerRepository($pdo);
        $this->invoices = new InvoiceRepository($pdo);
        $this->mikrotik = $mikrotik ?? new MikrotikService($pdo, $settings, $activityLog);
    }

    /**
     * Dijalankan harian melalui cron: buat tagihan + evaluasi status pelanggan.
     *
     * @return array{generated: int, suspended: int, reactivated: int, customers: int}
     */
    public function run(?string $today = null): array
    {
        $today = $today ?? date('Y-m-d');
        $leadDays = max(0, min(30, $this->settings->int('invoice_lead_days', 7)));
        $graceDays = max(0, min(30, $this->settings->int('grace_days', 3)));
        $generateUntil = BillingDates::addDays($today, $leadDays);

        $generated = 0;
        $customersChecked = 0;

        foreach ($this->customers->activeForBilling() as $customer) {
            $customersChecked++;
            $generated += $this->generateForCustomer($customer, $generateUntil);
        }

        $suspended = 0;
        foreach ($this->customers->overdueCustomers($graceDays) as $customer) {
            $this->customers->setStatus((int) $customer['id'], 'suspended', true);
            $this->activityLog->log(
                null,
                'auto_suspended',
                'Pelanggan ' . (string) $customer['customer_code'] . ' ditangguhkan otomatis karena tagihan lewat jatuh tempo',
                null,
            );
            $this->syncMikrotik((int) $customer['id']);
            $suspended++;
        }

        $reactivated = 0;
        foreach ($this->customers->autoSuspendedWithNoDebt($graceDays) as $customer) {
            $nextInvoice = (string) ($customer['next_invoice_date'] ?? '');

            if ($nextInvoice === '' || BillingDates::isPast($nextInvoice, $today)) {
                $nextInvoice = BillingDates::upcomingBillingDate((int) $customer['billing_day'], $today);
            }

            $this->pdo->prepare(
                'UPDATE customers SET status = "active", auto_suspended = 0, next_invoice_date = ? WHERE id = ?'
            )->execute([$nextInvoice, (int) $customer['id']]);

            $this->activityLog->log(
                null,
                'auto_reactivated',
                'Pelanggan ' . (string) $customer['customer_code'] . ' diaktifkan kembali otomatis',
                null,
            );
            $this->syncMikrotik((int) $customer['id']);
            $reactivated++;
        }

        return [
            'generated' => $generated,
            'suspended' => $suspended,
            'reactivated' => $reactivated,
            'customers' => $customersChecked,
        ];
    }

    /**
     * @param array<string, mixed> $customer
     */
    public function generateForCustomer(array $customer, ?string $until = null): int
    {
        $billingDay = max(1, min(28, (int) $customer['billing_day']));
        $nextInvoice = (string) ($customer['next_invoice_date'] ?? '');

        if ($nextInvoice === '') {
            $nextInvoice = BillingDates::upcomingBillingDate($billingDay);
            $this->customers->updateNextInvoiceDate((int) $customer['id'], $nextInvoice);

            return 0;
        }

        if ((int) ($customer['package_id'] ?? 0) <= 0 || ($customer['package_name'] ?? null) === null) {
            return 0;
        }

        $until = $until ?? date('Y-m-d');
        $package = [
            'id' => (int) $customer['package_id'],
            'name' => (string) $customer['package_name'],
            'speed_mbps' => (int) ($customer['speed_mbps'] ?? 0),
            'price' => (float) ($customer['package_price'] ?? 0),
        ];

        $generated = 0;
        $guard = 0;

        while ($nextInvoice <= $until && $guard < 12) {
            $guard++;
            $period = BillingDates::periodKey($nextInvoice);

            if (!$this->invoices->existsForPeriod((int) $customer['id'], 'monthly', $period)) {
                $invoiceId = $this->invoiceService->createMonthly($customer, $package, $period, $nextInvoice);
                $generated++;

                try {
                    (new WhatsAppNotificationService($this->pdo, $this->settings))->notifyInvoiceCreated($invoiceId);
                } catch (\Throwable) {
                    // Kegagalan notifikasi tidak boleh menggagalkan penagihan.
                }
            }

            $nextInvoice = BillingDates::addMonths($nextInvoice, 1, $billingDay);
            $this->customers->updateNextInvoiceDate((int) $customer['id'], $nextInvoice);
        }

        if ($generated > 0) {
            $this->activityLog->log(
                null,
                'invoices_generated',
                $generated . ' tagihan bulanan dibuat untuk ' . (string) $customer['customer_code'],
                null,
            );
        }

        return $generated;
    }

    /**
     * Set tanggal tagihan berikutnya ke siklus mendatang setelah aktivasi/pembayaran.
     */
    public function resumeBilling(array $customer, ?string $today = null): void
    {
        $today = $today ?? date('Y-m-d');
        $nextInvoice = (string) ($customer['next_invoice_date'] ?? '');

        if ($nextInvoice === '' || BillingDates::isPast($nextInvoice, $today)) {
            $this->customers->updateNextInvoiceDate(
                (int) $customer['id'],
                BillingDates::upcomingBillingDate((int) $customer['billing_day'], $today),
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeCustomers(): array
    {
        return $this->customers->activeForBilling();
    }

    private function syncMikrotik(int $customerId): void
    {
        $customer = $this->customers->findById($customerId);

        if ($customer === null) {
            return;
        }

        try {
            $this->mikrotik->syncCustomer($customer);
        } catch (\Throwable) {
            // Kegagalan router tidak boleh menggagalkan proses penagihan.
        }
    }
}
