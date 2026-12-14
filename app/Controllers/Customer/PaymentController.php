<?php

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Http\Controller;
use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentRepository;
use App\Services\PaymentService;
use App\Support\Flash;
use RuntimeException;
use Throwable;

final class PaymentController extends Controller
{
    public function index(): void
    {
        [, $customer] = $this->requireCustomer();
        $repository = new PaymentRepository($this->pdo);
        $status = (string) $this->query('status', '');
        $result = $repository->paginate([
            'customer_id' => (int) $customer['id'],
            'status' => $status,
        ], $this->page(), 10);

        $this->render('customer/payments/index', [
            'pageTitle' => 'Riwayat Pembayaran',
            'customer' => $customer,
            'payments' => $result,
            'status' => $status,
        ], 'customer');
    }

    public function start(string $invoiceId): void
    {
        [, $customer] = $this->requireCustomer();
        $invoice = (new InvoiceRepository($this->pdo))->findForCustomer((int) $invoiceId, (int) $customer['id']);

        if ($invoice === null) {
            throw new \App\Http\HttpException(404, 'Tagihan tidak ditemukan.');
        }

        $method = (string) $this->input('method', 'manual');
        $service = new PaymentService($this->pdo, $this->settings, new \App\Repositories\ActivityLogRepository($this->pdo));

        try {
            if ($method === 'midtrans') {
                $payment = $service->startMidtrans($invoice, $customer);
                $redirectUrl = (string) ($payment['redirect_url'] ?? '');

                if ($redirectUrl === '') {
                    throw new RuntimeException('URL pembayaran online tidak tersedia.');
                }

                $this->redirectTo($redirectUrl);
            }

            $payment = $service->startManual($invoice, $customer);
            Flash::success('Instruksi pembayaran dibuat. Silakan transfer sesuai nominal, lalu unggah bukti.');
            $this->redirect('/portal/pembayaran/' . $payment['id']);
        } catch (RuntimeException $exception) {
            Flash::error($exception->getMessage());
            $this->redirect('/portal/tagihan/' . $invoice['id']);
        }
    }

    public function show(string $id): void
    {
        [, $customer] = $this->requireCustomer();
        $payment = (new PaymentRepository($this->pdo))->findForCustomer((int) $id, (int) $customer['id']);

        if ($payment === null) {
            throw new \App\Http\HttpException(404, 'Pembayaran tidak ditemukan.');
        }

        $invoice = (new InvoiceRepository($this->pdo))->findForCustomer((int) $payment['invoice_id'], (int) $customer['id']);
        if ($invoice === null) {
            throw new \App\Http\HttpException(404, 'Tagihan tidak ditemukan.');
        }

        $this->render('customer/payments/show', [
            'pageTitle' => 'Pembayaran ' . (string) $payment['payment_code'],
            'customer' => $customer,
            'payment' => $payment,
            'invoice' => $invoice,
        ], 'customer');
    }

    public function uploadProof(string $id): void
    {
        [, $customer] = $this->requireCustomer();
        $payment = (new PaymentRepository($this->pdo))->findForCustomer((int) $id, (int) $customer['id']);

        if ($payment === null) {
            throw new \App\Http\HttpException(404, 'Pembayaran tidak ditemukan.');
        }

        $service = new PaymentService($this->pdo, $this->settings, new \App\Repositories\ActivityLogRepository($this->pdo));
        $file = $_FILES['proof'] ?? [];

        try {
            if (!is_array($file)) {
                throw new RuntimeException('Pilih berkas bukti pembayaran.');
            }

            $service->uploadProof($payment, $file);
            Flash::success('Bukti pembayaran berhasil diunggah. Admin akan memverifikasi pembayaran Anda.');
        } catch (RuntimeException $exception) {
            Flash::error($exception->getMessage());
        } catch (Throwable) {
            Flash::error('Bukti pembayaran gagal diunggah.');
        }

        $this->redirect('/portal/pembayaran/' . $payment['id']);
    }

    public function finish(): void
    {
        [, $customer] = $this->requireCustomer();
        $orderId = (string) $this->query('order_id', '');

        if ($orderId === '') {
            Flash::warning('Transaksi pembayaran tidak ditemukan.');
            $this->redirect('/portal/pembayaran');
        }

        $repository = new PaymentRepository($this->pdo);
        $payment = $repository->findForCustomerAndCode((int) $customer['id'], $orderId);

        if ($payment === null) {
            Flash::warning('Transaksi pembayaran tidak ditemukan.');
            $this->redirect('/portal/pembayaran');
        }

        $service = new PaymentService($this->pdo, $this->settings, new \App\Repositories\ActivityLogRepository($this->pdo));
        $payment = $service->syncMidtrans($payment);

        if ($payment['status'] === 'paid') {
            Flash::success('Pembayaran berhasil. Terima kasih!');
        } elseif ($payment['status'] === 'pending') {
            Flash::info('Pembayaran sedang diproses. Status akan diperbarui otomatis setelah pembayaran dikonfirmasi.');
        } else {
            Flash::warning('Pembayaran belum berhasil. Status: ' . status_label($payment['status']) . '.');
        }

        $this->redirect('/portal/pembayaran/' . $payment['id']);
    }
}
