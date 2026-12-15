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
use App\Services\MikrotikService;
use App\Support\Encrypter;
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
            'mikrotikEnabled' => $this->settings->bool('mikrotik_enabled'),
            'mikrotikConfigured' => \App\Services\MikrotikConfig::fromConfig()->isConfigured(),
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
            ->max('mikrotik_username', 64, 'Username MikroTik')
            ->max('mikrotik_profile', 64, 'Profil MikroTik')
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

        $passwordChanged = false;
        if (array_key_exists('service_type', $input)) {
            $passwordChanged = $this->updateMikrotikFields($customers, $customer, $input);
        }

        $this->logActivity('customer_updated', 'Memperbarui data pelanggan ' . (string) $customer['customer_code'], (int) $admin['id']);
        Flash::success('Data pelanggan berhasil diperbarui.');

        if (($input['service_type'] ?? 'none') !== 'none') {
            $updated = $customers->findById((int) $customer['id']);

            if ($updated !== null) {
                $sync = $this->mikrotikService()->syncCustomer($updated, (int) $admin['id'], $passwordChanged);

                if ($sync['status'] === 'failed') {
                    Flash::warning('Data tersimpan, tetapi sinkronisasi MikroTik gagal: ' . $sync['message']);
                }
            }
        }

        $this->redirect('/admin/pelanggan/' . $customer['id']);
    }

    /**
     * @param array<string, mixed> $customer
     * @param array<string, mixed> $input
     */
    private function updateMikrotikFields(CustomerRepository $customers, array $customer, array $input): bool
    {
        $redirect = '/admin/pelanggan/' . $customer['id'];
        $serviceType = (string) ($input['service_type'] ?? 'none');

        if (!in_array($serviceType, ['none', 'pppoe', 'hotspot'], true)) {
            $this->fail($redirect, 'Tipe layanan MikroTik tidak valid.');
        }

        $username = trim((string) ($input['mikrotik_username'] ?? ''));
        $profile = trim((string) ($input['mikrotik_profile'] ?? ''));
        $newPassword = (string) ($input['mikrotik_password'] ?? '');
        $encryptedPassword = null;

        if ($serviceType !== 'none') {
            if (!preg_match('/^[A-Za-z0-9_.@-]{3,64}$/', $username)) {
                $this->fail($redirect, 'Username MikroTik harus 3-64 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, strip, atau @.');
            }

            if ($customers->mikrotikUsernameExists($username, (int) $customer['id'])) {
                $this->fail($redirect, 'Username MikroTik sudah dipakai pelanggan lain.');
            }

            if ($profile !== '' && !preg_match('/^[A-Za-z0-9_.-]{1,64}$/', $profile)) {
                $this->fail($redirect, 'Nama profil MikroTik tidak valid.');
            }

            $storedPassword = (string) ($customer['mikrotik_password'] ?? '');
            if ($newPassword === '' && $storedPassword === '') {
                $this->fail($redirect, 'Password PPPoE/hotspot wajib diisi saat pertama kali menghubungkan layanan.');
            }

            if ($newPassword !== '') {
                $encrypter = Encrypter::fromConfig();

                if (!$encrypter->isConfigured()) {
                    $this->fail($redirect, 'APP_KEY belum diatur di .env sehingga password MikroTik tidak dapat disimpan.');
                }

                $encryptedPassword = $encrypter->encrypt($newPassword);
            }
        }

        if ($serviceType === 'none') {
            $username = '';
            $profile = '';
        }

        $customers->updateMikrotik(
            (int) $customer['id'],
            $serviceType,
            $username !== '' ? $username : null,
            $encryptedPassword,
            $profile !== '' ? $profile : null,
        );

        return $encryptedPassword !== null;
    }

    public function syncMikrotik(string $id): void
    {
        $admin = $this->requireAdmin();
        $customer = (new CustomerRepository($this->pdo))->findById((int) $id);

        if ($customer === null) {
            throw new HttpException(404, 'Pelanggan tidak ditemukan.');
        }

        $result = $this->mikrotikService()->syncCustomer($customer, (int) $admin['id']);

        if ($result['status'] === 'failed') {
            Flash::error('Sinkronisasi MikroTik gagal: ' . $result['message']);
        } elseif ($result['status'] === 'skipped') {
            Flash::warning('Sinkronisasi dilewati: ' . $result['message']);
        } else {
            Flash::success($result['message']);
        }

        $this->redirect('/admin/pelanggan/' . $customer['id']);
    }

    public function removeMikrotik(string $id): void
    {
        $admin = $this->requireAdmin();
        $customer = (new CustomerRepository($this->pdo))->findById((int) $id);

        if ($customer === null) {
            throw new HttpException(404, 'Pelanggan tidak ditemukan.');
        }

        $result = $this->mikrotikService()->removeCustomer($customer, (int) $admin['id']);

        if ($result['status'] === 'failed') {
            Flash::error('Penghapusan akun MikroTik gagal: ' . $result['message']);
        } elseif ($result['status'] === 'skipped') {
            Flash::warning('Penghapusan dilewati: ' . $result['message']);
        } else {
            Flash::success($result['message']);
        }

        $this->redirect('/admin/pelanggan/' . $customer['id']);
    }

    private function mikrotikService(): MikrotikService
    {
        return new MikrotikService(
            $this->pdo,
            $this->settings,
            new \App\Repositories\ActivityLogRepository($this->pdo),
        );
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
        $updated = $customers->findById((int) $customer['id']);

        if ($updated !== null && $status === 'active') {
            $service = new BillingService(
                $this->pdo,
                $this->settings,
                new InvoiceService($this->pdo, $this->settings),
                new \App\Repositories\ActivityLogRepository($this->pdo),
            );
            $service->resumeBilling($updated);
        }

        $syncWarning = null;
        if ($updated !== null) {
            $sync = $this->mikrotikService()->syncCustomer($updated, (int) $admin['id']);

            if ($sync['status'] === 'failed') {
                $syncWarning = $sync['message'];
            }
        }

        $labels = ['active' => 'diaktifkan', 'suspended' => 'ditangguhkan', 'inactive' => 'dinonaktifkan'];
        $this->logActivity('customer_status', 'Pelanggan ' . (string) $customer['customer_code'] . ' ' . ($labels[$status] ?? $status), (int) $admin['id']);
        Flash::success('Pelanggan ' . (string) $customer['customer_code'] . ' berhasil ' . ($labels[$status] ?? $status) . '.');

        if ($syncWarning !== null) {
            Flash::warning('Namun sinkronisasi MikroTik gagal: ' . $syncWarning);
        }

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
