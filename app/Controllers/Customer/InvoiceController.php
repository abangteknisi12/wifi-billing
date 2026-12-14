<?php

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Http\Controller;
use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentRepository;
use App\Services\PaymentService;

final class InvoiceController extends Controller
{
    public function index(): void
    {
        [, $customer] = $this->requireCustomer();
        $repository = new InvoiceRepository($this->pdo);
        $status = (string) $this->query('status', '');
        $filters = [
            'customer_id' => (int) $customer['id'],
            'status' => $status,
        ];
        $result = $repository->paginate($filters, $this->page(), 10);

        $this->render('customer/invoices/index', [
            'pageTitle' => 'Tagihan Saya',
            'customer' => $customer,
            'invoices' => $result,
            'status' => $status,
        ], 'customer');
    }

    public function show(string $id): void
    {
        [, $customer] = $this->requireCustomer();
        $invoices = new InvoiceRepository($this->pdo);
        $invoice = $invoices->findForCustomer((int) $id, (int) $customer['id']);

        if ($invoice === null) {
            throw new \App\Http\HttpException(404, 'Tagihan tidak ditemukan.');
        }

        $items = $invoices->items((int) $invoice['id']);
        $payments = (new PaymentRepository($this->pdo))->forInvoice((int) $invoice['id']);
        $paymentService = new PaymentService($this->pdo, $this->settings, new \App\Repositories\ActivityLogRepository($this->pdo));
        $pendingProof = null;

        foreach ($payments as $payment) {
            if ($payment['status'] === 'pending' && !empty($payment['proof_path'])) {
                $pendingProof = $payment;
                break;
            }
        }

        $data = [
            'pageTitle' => 'Tagihan ' . (string) $invoice['invoice_number'],
            'customer' => $customer,
            'invoice' => $invoice,
            'items' => $items,
            'payments' => $payments,
            'midtransEnabled' => $paymentService->midtransEnabled(),
            'pendingProof' => $pendingProof,
        ];

        if ((string) $this->query('cetak', '') === '1') {
            $this->render('print/invoice', $data, 'print');
            return;
        }

        $this->render('customer/invoices/show', $data, 'customer');
    }
}
