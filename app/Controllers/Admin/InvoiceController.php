<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Controller;
use App\Http\HttpException;
use App\Repositories\CustomerRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentRepository;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\WhatsAppNotificationService;
use App\Support\Flash;
use App\Support\Validator;
use RuntimeException;

final class InvoiceController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $filters = [
            'q' => (string) $this->query('q', ''),
            'status' => (string) $this->query('status', ''),
            'type' => (string) $this->query('type', ''),
            'month' => (string) $this->query('month', ''),
        ];
        $result = (new InvoiceRepository($this->pdo))->paginate($filters, $this->page(), 15);

        $this->render('admin/invoices/index', [
            'pageTitle' => 'Tagihan',
            'invoices' => $result,
            'filters' => $filters,
        ], 'admin');
    }

    public function show(string $id): void
    {
        $this->requireAdmin();
        $invoices = new InvoiceRepository($this->pdo);
        $invoice = $invoices->find((int) $id);

        if ($invoice === null) {
            throw new HttpException(404, 'Tagihan tidak ditemukan.');
        }

        $paymentService = new PaymentService($this->pdo, $this->settings, new \App\Repositories\ActivityLogRepository($this->pdo));

        $this->render('admin/invoices/show', [
            'pageTitle' => 'Tagihan ' . (string) $invoice['invoice_number'],
            'invoice' => $invoice,
            'items' => $invoices->items((int) $invoice['id']),
            'payments' => (new PaymentRepository($this->pdo))->forInvoice((int) $invoice['id']),
            'midtransEnabled' => $paymentService->midtransEnabled(),
            'whatsappConfigured' => (new WhatsAppNotificationService($this->pdo, $this->settings))->isConfigured(),
        ], 'admin');
    }

    public function printInvoice(string $id): void
    {
        $this->requireAdmin();
        $invoices = new InvoiceRepository($this->pdo);
        $invoice = $invoices->find((int) $id);

        if ($invoice === null) {
            throw new HttpException(404, 'Tagihan tidak ditemukan.');
        }

        $this->render('print/invoice', [
            'pageTitle' => 'Cetak ' . (string) $invoice['invoice_number'],
            'invoice' => $invoice,
            'items' => $invoices->items((int) $invoice['id']),
            'backUrl' => '/admin/tagihan/' . $invoice['id'],
            'backLabel' => 'Kembali ke Tagihan',
        ], 'print');
    }

    public function create(): void
    {
        $this->requireAdmin();

        $this->render('admin/invoices/create', [
            'pageTitle' => 'Buat Tagihan Manual',
            'customers' => (new CustomerRepository($this->pdo))->allForSelect(),
            'defaultDueDate' => date('Y-m-d', strtotime('+7 days')),
        ], 'admin');
    }

    public function store(): void
    {
        $admin = $this->requireAdmin();
        $input = $this->inputAll();
        $validator = new Validator($input);
        $validator
            ->required('customer_id', 'Pelanggan')
            ->numeric('customer_id', 'Pelanggan')
            ->required('description', 'Deskripsi tagihan')
            ->max('description', 190, 'Deskripsi tagihan')
            ->required('amount', 'Nominal')
            ->numeric('amount', 'Nominal')
            ->minValue('amount', 1, 'Nominal')
            ->required('due_date', 'Jatuh tempo')
            ->date('due_date', 'Jatuh tempo')
            ->max('notes', 500, 'Catatan');
        $this->validate($validator, '/admin/tagihan/baru');

        $customer = (new CustomerRepository($this->pdo))->findById((int) $input['customer_id']);
        if ($customer === null) {
            $this->fail('/admin/tagihan/baru', 'Pelanggan tidak ditemukan.');
        }

        $invoiceId = (new InvoiceService($this->pdo, $this->settings))->createManual(
            (int) $customer['id'],
            trim((string) $input['description']),
            (float) $input['amount'],
            (string) $input['due_date'],
            (int) $admin['id'],
            trim((string) ($input['notes'] ?? '')) ?: null,
        );

        try {
            (new WhatsAppNotificationService($this->pdo, $this->settings))->notifyInvoiceCreated($invoiceId);
        } catch (\Throwable) {
            // Notifikasi best-effort; tagihan manual tetap tersimpan.
        }

        $this->logActivity('invoice_created', 'Membuat tagihan manual untuk ' . (string) $customer['customer_code'], (int) $admin['id']);
        Flash::success('Tagihan manual berhasil dibuat.');
        $this->redirect('/admin/tagihan/' . $invoiceId);
    }

    public function markCashPaid(string $id): void
    {
        $admin = $this->requireAdmin();
        $invoice = (new InvoiceRepository($this->pdo))->find((int) $id);

        if ($invoice === null) {
            throw new HttpException(404, 'Tagihan tidak ditemukan.');
        }

        $service = new PaymentService($this->pdo, $this->settings, new \App\Repositories\ActivityLogRepository($this->pdo));

        try {
            $service->recordCashPayment($invoice, (int) $admin['id'], trim((string) $this->input('note', '')) ?: null);
            Flash::success('Tagihan ditandai lunas dengan pembayaran tunai.');
        } catch (RuntimeException $exception) {
            Flash::error($exception->getMessage());
        }

        $this->redirect('/admin/tagihan/' . $invoice['id']);
    }

    public function sendWhatsapp(string $id): void
    {
        $admin = $this->requireAdmin();
        $invoice = (new InvoiceRepository($this->pdo))->find((int) $id);

        if ($invoice === null) {
            throw new HttpException(404, 'Tagihan tidak ditemukan.');
        }

        $result = (new WhatsAppNotificationService($this->pdo, $this->settings))->sendInvoiceInfo((int) $invoice['id']);

        if ($result['ok']) {
            Flash::success($result['message']);
        } else {
            Flash::error($result['message']);
        }

        $this->logActivity(
            'whatsapp_invoice_sent',
            ($result['ok'] ? 'Mengirim' : 'Gagal mengirim') . ' info tagihan ' . (string) $invoice['invoice_number'] . ' via WhatsApp',
            (int) $admin['id'],
        );
        $this->redirect('/admin/tagihan/' . $invoice['id']);
    }

    public function cancel(string $id): void
    {
        $admin = $this->requireAdmin();
        $invoices = new InvoiceRepository($this->pdo);
        $invoice = $invoices->find((int) $id);

        if ($invoice === null) {
            throw new HttpException(404, 'Tagihan tidak ditemukan.');
        }

        if ($invoice['status'] !== 'unpaid') {
            $this->fail('/admin/tagihan/' . $invoice['id'], 'Hanya tagihan belum dibayar yang dapat dibatalkan.');
        }

        $invoices->cancel((int) $invoice['id']);
        (new PaymentRepository($this->pdo))->expirePendingForInvoice((int) $invoice['id']);
        $this->logActivity('invoice_canceled', 'Membatalkan tagihan ' . (string) $invoice['invoice_number'], (int) $admin['id']);
        Flash::success('Tagihan berhasil dibatalkan.');
        $this->redirect('/admin/tagihan/' . $invoice['id']);
    }
}
