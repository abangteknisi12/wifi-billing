<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Controller;
use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentRepository;

final class ReportController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $month = $this->selectedMonth();
        $invoices = new InvoiceRepository($this->pdo);
        $payments = new PaymentRepository($this->pdo);

        $history = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = (new \DateTimeImmutable('first day of this month'))->modify('-' . $i . ' months');
            $key = $date->format('Y-m');
            $history[] = [
                'month' => $key,
                'label' => format_period($key),
                'invoice' => $invoices->monthSummary($key),
                'payment' => $payments->monthSummary($key),
            ];
        }

        $this->render('admin/reports/index', [
            'pageTitle' => 'Laporan',
            'month' => $month,
            'invoiceSummary' => $invoices->monthSummary($month),
            'paymentSummary' => $payments->monthSummary($month),
            'history' => $history,
            'payments' => $payments->paginate(['month' => $month, 'status' => 'paid'], $this->page(), 10),
        ], 'admin');
    }

    public function export(): void
    {
        $this->requireAdmin();
        $month = $this->selectedMonth();
        $type = (string) $this->query('type', 'payments');

        if ($type === 'invoices') {
            $rows = (new InvoiceRepository($this->pdo))->allForMonth($month);
            $filename = 'tagihan-' . $month . '.csv';
            $header = ['Nomor Tagihan', 'Kode Pelanggan', 'Nama Pelanggan', 'Tipe', 'Periode', 'Jatuh Tempo', 'Status', 'Subtotal', 'Diskon', 'Total', 'Dibayar Pada'];
            $data = array_map(static fn (array $row): array => [
                $row['invoice_number'],
                $row['customer_code'],
                $row['customer_name'],
                invoice_type_label($row['type']),
                $row['period'] ?? '-',
                $row['due_date'],
                status_label($row['status']),
                (float) $row['subtotal'],
                (float) $row['discount'],
                (float) $row['total'],
                $row['paid_at'] ?? '-',
            ], $rows);
        } else {
            $rows = (new PaymentRepository($this->pdo))->allForMonth($month);
            $filename = 'pembayaran-' . $month . '.csv';
            $header = ['Kode Pembayaran', 'Nomor Tagihan', 'Kode Pelanggan', 'Nama Pelanggan', 'Provider', 'Metode', 'Nominal', 'Status', 'Dibuat', 'Dibayar'];
            $data = array_map(static fn (array $row): array => [
                $row['payment_code'],
                $row['invoice_number'],
                $row['customer_code'],
                $row['customer_name'],
                provider_label($row['provider']),
                method_label($row['method']),
                (float) $row['amount'],
                status_label($row['status']),
                $row['created_at'],
                $row['paid_at'] ?? '-',
            ], $rows);
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');

        $output = fopen('php://output', 'wb');
        if ($output === false) {
            return;
        }

        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, $header, ';');

        foreach ($data as $line) {
            fputcsv($output, array_map([$this, 'csvCell'], $line), ';');
        }

        fclose($output);
        exit;
    }

    private function selectedMonth(): string
    {
        $month = (string) $this->query('month', date('Y-m'));

        return preg_match('/^\d{4}-\d{2}$/', $month) ? $month : date('Y-m');
    }

    private function csvCell(mixed $value): string
    {
        $value = (string) $value;

        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
