<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\InvoiceRepository;
use App\Repositories\SequenceRepository;
use App\Repositories\SettingRepository;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Pembuatan invoice (instalasi, bulanan, manual) beserta nomor unik.
 */
final class InvoiceService
{
    private InvoiceRepository $invoices;
    private SequenceRepository $sequences;

    public function __construct(
        private readonly PDO $pdo,
        private readonly SettingRepository $settings,
    ) {
        $this->invoices = new InvoiceRepository($pdo);
        $this->sequences = new SequenceRepository($pdo);
    }

    /**
     * @param array<int, array{description: string, qty: int, unit_price: float, amount: float}> $items
     */
    public function create(
        int $customerId,
        string $type,
        ?string $period,
        array $items,
        string $dueDate,
        ?string $notes = null,
        ?int $createdBy = null,
        float $discount = 0.0,
    ): int {
        $items = array_values(array_filter($items, static fn (array $item): bool => $item['amount'] > 0));

        if ($items === []) {
            throw new RuntimeException('Invoice harus memiliki minimal satu item.');
        }

        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += (float) $item['amount'];
        }

        $discount = max(0.0, min($discount, $subtotal));
        $total = $subtotal - $discount;
        $invoiceNumber = $this->nextNumber();

        $ownsTransaction = !$this->pdo->inTransaction();

        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $invoiceId = $this->invoices->create([
                'invoice_number' => $invoiceNumber,
                'customer_id' => $customerId,
                'type' => $type,
                'period' => $period,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'status' => $total > 0 ? 'unpaid' : 'paid',
                'due_date' => $dueDate,
                'notes' => $notes,
                'created_by' => $createdBy,
            ], $items);

            if ($total <= 0) {
                $this->invoices->markPaid($invoiceId);
                $this->pdo->prepare('UPDATE customers SET status = "active", auto_suspended = 0, activated_at = COALESCE(activated_at, CURDATE()) WHERE id = ?')
                    ->execute([$customerId]);
            }

            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }

        return $invoiceId;
    }

    public function nextNumber(?string $date = null): string
    {
        $date = $date ?? date('Y-m-d');
        $period = date('Ym', strtotime($date));
        $sequence = $this->sequences->next('invoice:' . $period);

        return 'INV-' . $period . '-' . str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
    }

    /**
     * @param array<string, mixed> $customer
     * @param array<string, mixed> $package
     */
    public function createInstallation(array $customer, array $package, ?int $createdBy = null, ?string $today = null): int
    {
        $today = $today ?? date('Y-m-d');
        $installationFee = (float) $this->settings->get('installation_fee', '0');
        $dueDays = max(0, $this->settings->int('installation_due_days', 3));
        $items = [];

        if ($installationFee > 0) {
            $items[] = [
                'description' => 'Biaya instalasi & aktivasi',
                'qty' => 1,
                'unit_price' => $installationFee,
                'amount' => $installationFee,
            ];
        }

        $items[] = [
            'description' => 'Langganan pertama - ' . (string) $package['name'] . ' (' . (int) $package['speed_mbps'] . ' Mbps)',
            'qty' => 1,
            'unit_price' => (float) $package['price'],
            'amount' => (float) $package['price'],
        ];

        return $this->create(
            (int) $customer['id'],
            'installation',
            null,
            $items,
            \App\Support\BillingDates::addDays($today, $dueDays),
            'Pendaftaran baru paket ' . (string) $package['name'],
            $createdBy,
        );
    }

    /**
     * @param array<string, mixed> $customer
     * @param array<string, mixed> $package
     */
    public function createMonthly(array $customer, array $package, string $period, string $dueDate, ?int $createdBy = null): int
    {
        return $this->create(
            (int) $customer['id'],
            'monthly',
            $period,
            [[
                'description' => 'Langganan ' . format_period($period) . ' - ' . (string) $package['name'] . ' (' . (int) $package['speed_mbps'] . ' Mbps)',
                'qty' => 1,
                'unit_price' => (float) $package['price'],
                'amount' => (float) $package['price'],
            ]],
            $dueDate,
            'Tagihan bulanan ' . format_period($period),
            $createdBy,
        );
    }

    public function createManual(int $customerId, string $description, float $amount, string $dueDate, ?int $createdBy = null, ?string $notes = null): int
    {
        return $this->create(
            $customerId,
            'manual',
            null,
            [[
                'description' => $description,
                'qty' => 1,
                'unit_price' => $amount,
                'amount' => $amount,
            ]],
            $dueDate,
            $notes,
            $createdBy,
        );
    }
}
