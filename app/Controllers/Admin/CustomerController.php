<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Controller;
use App\Http\HttpException;
use App\Repositories\CustomerRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\PackageRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\UserRepository;
use App\Services\BillingService;
use App\Services\InvoiceService;
use App\Support\Flash;
use App\Support\Validator;

final class CustomerController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $filters = [
            'q' => (string) $this->query('q', ''),
            'status' => (string) $this->query('status', ''),
            'package_id' => (int) $this->query('package_id', 0),
        ];
        $result = (new CustomerRepository($this->pdo))->paginate($filters, $this->page(), 15);

        $this->render('admin/customers/index', [
            'pageTitle' => 'Pelanggan',
            'customers' => $result,
            'filters' => $filters,
            'packages' => (new PackageRepository($this->pdo))->all(),
        ], 'admin');
    }

    public function show(string $id): void
    {
        $this->requireAdmin();
        $customers = new CustomerRepository($this->pdo);
        $customer = $customers->findById((int) $id);

        if ($customer === null) {
            throw new HttpException(404, 'Pelanggan tidak ditemukan.');
        }

        $invoices = (new InvoiceRepository($this->pdo))->byCustomer((int) $customer['id']);
        $unpaidTotal = 0.0;
        foreach ($invoices as $invoice) {
            if ($invoice['status'] === 'unpaid') {
                $unpaidTotal += (float) $invoice['total'];
            }
        }

        $this->render('admin/customers/show', [
            'pageTitle' => 'Pelanggan ' . (string) $customer['customer_code'],
            'customer' => $customer,
            'invoices' => $invoices,
            'unpaidTotal' => $unpaidTotal,
            'payments' => (new PaymentRepository($this->pdo))->paginate(['customer_id' => (int) $customer['id']], $this->page(), 10),
            'packages' => (new PackageRepository($this->pdo))->all(),
        ], 'admin');
    }

    public function update(string $id): void
    {
        $admin = $this->requireAdmin();
        $customers = new CustomerRepository($this->pdo);
        $customer = $customers->findById((int) $id);

        if ($customer === null) {
            throw new HttpException(404, 'Pelanggan tidak ditemukan.');
        }

        $input = $this->inputAll();
        $validator = new Validator($input);
        $validator
            ->required('package_id', 'Paket')
            ->numeric('package_id', 'Paket')
            ->required('billing_day', 'Tanggal tagihan')
            ->numeric('billing_day', 'Tanggal tagihan')
            ->required('address', 'Alamat')
            ->max('address', 255, 'Alamat')
            ->required('city', 'Kota')
            ->max('city', 100, 'Kota')
            ->max('notes', 1000, 'Catatan')
            ->date('next_invoice_date', 'Tanggal tagihan berikutnya');
        $this->validate($validator, '/admin/pelanggan/' . $customer['id']);

        $billingDay = (int) $input['billing_day'];
        if ($billingDay < 1 || $billingDay > 28) {
            $this->fail('/admin/pelanggan/' . $customer['id'], 'Tanggal tagihan harus antara 1 sampai 28.');
        }

        $package = (new PackageRepository($this->pdo))->find((int) $input['package_id']);
        if ($package === null) {
            $this->fail('/admin/pelanggan/' . $customer['id'], 'Paket tidak ditemukan.');
        }

        if ((int) $customer['package_id'] !== (int) $package['id']) {
            $customers->updatePackage((int) $customer['id'], (int) $package['id']);
        }

        $nextInvoice = trim((string) ($input['next_invoice_date'] ?? ''));
        if ($nextInvoice === '') {
            $nextInvoice = $customer['next_invoice_date'] !== null ? (string) $customer['next_invoice_date'] : null;
        }

        $customers->updateBilling(
            (int) $customer['id'],
            $billingDay,
            $nextInvoice,
            trim((string) $input['address']),
            trim((string) $input['city']),
            trim((string) ($input['notes'] ?? '')) ?: null,
        );

        $this->logActivity('customer_updated', 'Memperbarui data pelanggan ' . (string) $customer['customer_code'], (int) $admin['id']);
        Flash::success('Data pelanggan berhasil diperbarui.');
        $this->redirect('/admin/pelanggan/' . $customer['id']);
    }

    public function updateStatus(string $id): void
    {
        $admin = $this->requireAdmin();
        $customers = new CustomerRepository($this->pdo);
        $customer = $customers->findById((int) $id);

        if ($customer === null) {
            throw new HttpException(404, 'Pelanggan tidak ditemukan.');
        }

        $status = (string) $this->input('status', '');
        if (!in_array($status, ['active', 'suspended', 'inactive'], true)) {
            $this->fail('/admin/pelanggan/' . $customer['id'], 'Status pelanggan tidak valid.');
        }

        $customers->setStatus((int) $customer['id'], $status, false);

        if ($status === 'active') {
            $service = new BillingService(
                $this->pdo,
                $this->settings,
                new InvoiceService($this->pdo, $this->settings),
                new \App\Repositories\ActivityLogRepository($this->pdo),
            );
            $updated = $customers->findById((int) $customer['id']);
            if ($updated !== null) {
                $service->resumeBilling($updated);
            }
        }

        $labels = ['active' => 'diaktifkan', 'suspended' => 'ditangguhkan', 'inactive' => 'dinonaktifkan'];
        $this->logActivity('customer_status', 'Pelanggan ' . (string) $customer['customer_code'] . ' ' . ($labels[$status] ?? $status), (int) $admin['id']);
        Flash::success('Pelanggan ' . (string) $customer['customer_code'] . ' berhasil ' . ($labels[$status] ?? $status) . '.');
        $this->redirect('/admin/pelanggan/' . $customer['id']);
    }

    public function resetPassword(string $id): void
    {
        $admin = $this->requireAdmin();
        $customer = (new CustomerRepository($this->pdo))->findById((int) $id);

        if ($customer === null) {
            throw new HttpException(404, 'Pelanggan tidak ditemukan.');
        }

        $input = $this->inputAll();
        $validator = new Validator($input);
        $validator
            ->required('password', 'Password baru')
            ->min('password', 8, 'Password baru')
            ->confirmed('password', 'password_confirmation', 'Konfirmasi password');
        $this->validate($validator, '/admin/pelanggan/' . $customer['id']);

        if (!preg_match('/[A-Za-z]/', (string) $input['password']) || !preg_match('/\d/', (string) $input['password'])) {
            $this->fail('/admin/pelanggan/' . $customer['id'], 'Password harus mengandung huruf dan angka.');
        }

        (new UserRepository($this->pdo))->updatePassword((int) $customer['user_id'], password_hash((string) $input['password'], PASSWORD_DEFAULT));
        $this->logActivity('customer_password', 'Mereset password pelanggan ' . (string) $customer['customer_code'], (int) $admin['id']);
        Flash::success('Password pelanggan berhasil direset.');
        $this->redirect('/admin/pelanggan/' . $customer['id']);
    }
}
