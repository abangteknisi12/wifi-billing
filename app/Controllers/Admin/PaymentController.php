<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Controller;
use App\Http\HttpException;
use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentRepository;
use App\Services\PaymentService;
use App\Support\Flash;
use App\Support\Validator;
use RuntimeException;

final class PaymentController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $filters = [
            'q' => (string) $this->query('q', ''),
            'status' => (string) $this->query('status', ''),
            'provider' => (string) $this->query('provider', ''),
            'month' => (string) $this->query('month', ''),
        ];
        $result = (new PaymentRepository($this->pdo))->paginate($filters, $this->page(), 15);

        $this->render('admin/payments/index', [
            'pageTitle' => 'Pembayaran',
            'payments' => $result,
            'filters' => $filters,
        ], 'admin');
    }

    public function show(string $id): void
    {
        $this->requireAdmin();
        $payments = new PaymentRepository($this->pdo);
        $payment = $payments->find((int) $id);

        if ($payment === null) {
            throw new HttpException(404, 'Pembayaran tidak ditemukan.');
        }

        $invoice = (new InvoiceRepository($this->pdo))->find((int) $payment['invoice_id']);

        if ($invoice === null) {
            throw new HttpException(404, 'Tagihan terkait tidak ditemukan.');
        }

        $this->render('admin/payments/show', [
            'pageTitle' => 'Pembayaran ' . (string) $payment['payment_code'],
            'payment' => $payment,
            'invoice' => $invoice,
            'events' => $payments->events((int) $payment['id']),
        ], 'admin');
    }

    public function proof(string $id): void
    {
        $this->requireAdmin();
        $payment = (new PaymentRepository($this->pdo))->find((int) $id);
        $relative = (string) ($payment['proof_path'] ?? '');

        if ($payment === null || $relative === '') {
            throw new HttpException(404, 'Bukti pembayaran tidak tersedia.');
        }

        $root = realpath(dirname(__DIR__, 3) . '/storage/proofs');
        $file = realpath(dirname(__DIR__, 3) . '/' . $relative);

        if ($root === false || $file === false || !str_starts_with($file, $root . DIRECTORY_SEPARATOR) || !is_file($file)) {
            throw new HttpException(404, 'Berkas bukti pembayaran tidak ditemukan.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file);
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];

        if (!in_array($mime, $allowed, true)) {
            throw new HttpException(404, 'Format bukti pembayaran tidak didukung.');
        }

        header('Content-Type: ' . $mime);
        header('Content-Disposition: inline; filename="' . basename($file) . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($file);
        exit;
    }

    public function verify(string $id): void
    {
        $admin = $this->requireAdmin();
        $payment = (new PaymentRepository($this->pdo))->find((int) $id);

        if ($payment === null) {
            throw new HttpException(404, 'Pembayaran tidak ditemukan.');
        }

        $service = new PaymentService($this->pdo, $this->settings, new \App\Repositories\ActivityLogRepository($this->pdo));

        try {
            $service->verifyManual((int) $payment['id'], (int) $admin['id'], trim((string) $this->input('note', '')) ?: null);
            Flash::success('Pembayaran berhasil diverifikasi. Tagihan telah lunas.');
        } catch (RuntimeException $exception) {
            Flash::error($exception->getMessage());
        }

        $this->redirect('/admin/pembayaran/' . $payment['id']);
    }

    public function reject(string $id): void
    {
        $admin = $this->requireAdmin();
        $payment = (new PaymentRepository($this->pdo))->find((int) $id);

        if ($payment === null) {
            throw new HttpException(404, 'Pembayaran tidak ditemukan.');
        }

        $validator = new Validator(['reason' => $this->input('reason', '')]);
        $validator->required('reason', 'Alasan penolakan')->max('reason', 300, 'Alasan penolakan');
        $this->validate($validator, '/admin/pembayaran/' . $payment['id']);

        (new PaymentService($this->pdo, $this->settings, new \App\Repositories\ActivityLogRepository($this->pdo)))
            ->rejectManual((int) $payment['id'], (int) $admin['id'], (string) $this->input('reason'));

        Flash::success('Pembayaran ditolak. Pelanggan dapat mengunggah bukti baru.');
        $this->redirect('/admin/pembayaran/' . $payment['id']);
    }
}
