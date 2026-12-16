<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\Auth;
use App\Http\Controller;
use App\Http\HttpException;
use App\Repositories\CustomerRepository;
use App\Repositories\PackageRepository;
use App\Repositories\UserRepository;
use App\Services\InvoiceService;
use App\Services\RegistrationService;
use App\Support\Flash;
use App\Support\Validator;
use PDOException;

final class HomeController extends Controller
{
    public function index(): void
    {
        $packages = (new PackageRepository($this->pdo))->active();
        $customers = new CustomerRepository($this->pdo);
        $prices = array_map(static fn (array $package): float => (float) $package['price'], $packages);

        $this->render('public/home', [
            'packages' => $packages,
            'activeCustomers' => $customers->countByStatus('active'),
            'totalCustomers' => $customers->countAll(),
            'lowestPrice' => $prices !== [] ? min($prices) : 0,
            'pageTitle' => 'Internet Cepat & Tagihan Mudah',
        ]);
    }

    public function paymentQr(): void
    {
        $file = basename((string) $this->settings->get('payment_qr_file'));
        $path = dirname(__DIR__, 2) . '/storage/payment/' . $file;

        if ($file === '' || !is_file($path)) {
            header('Location: ' . asset('img/qris-hf-media.jpg'), true, 302);
            exit;
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: '';

        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new HttpException(404, 'Gambar QR tidak ditemukan.');
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($path));
        header('Cache-Control: public, max-age=300');
        readfile($path);
        exit;
    }

    public function registerForm(): void
    {
        $packages = (new PackageRepository($this->pdo))->active();

        if ($packages === []) {
            Flash::warning('Belum ada paket yang tersedia. Silakan hubungi admin.');
            $this->redirect('/');
        }

        $selectedId = (int) $this->query('package_id', 0);

        $this->render('public/register', [
            'packages' => $packages,
            'selectedId' => $selectedId,
            'installationFee' => $this->settings->int('installation_fee', 0),
            'pageTitle' => 'Daftar Layanan',
        ]);
    }

    public function register(): void
    {
        $input = $this->inputAll();
        $redirect = '/daftar?package_id=' . (int) $this->input('package_id', 0);

        if (trim((string) ($input['website'] ?? '')) !== '') {
            $this->fail($redirect, 'Pendaftaran tidak dapat diproses.');
        }

        $validator = new Validator($input);
        $validator
            ->required('name', 'Nama lengkap')
            ->max('name', 120, 'Nama lengkap')
            ->required('email', 'Email')
            ->email('email')
            ->max('email', 190, 'Email')
            ->required('phone', 'Nomor WhatsApp')
            ->phone('phone')
            ->required('address', 'Alamat pemasangan')
            ->max('address', 255, 'Alamat')
            ->required('city', 'Kota / kecamatan')
            ->max('city', 100, 'Kota / kecamatan')
            ->required('password', 'Password')
            ->min('password', 8, 'Password')
            ->confirmed('password', 'password_confirmation', 'Konfirmasi password')
            ->accepted('terms', 'Persetujuan syarat layanan')
            ->max('notes', 500, 'Catatan');

        if (!preg_match('/[A-Za-z]/', (string) ($input['password'] ?? '')) || !preg_match('/\d/', (string) ($input['password'] ?? ''))) {
            $validator->add('password', 'Password harus mengandung huruf dan angka.');
        }

        $this->validate($validator, $redirect);

        $packageId = (int) ($input['package_id'] ?? 0);
        $package = (new PackageRepository($this->pdo))->find($packageId);

        if ($package === null || (int) $package['is_active'] !== 1) {
            $this->fail($redirect, 'Paket yang dipilih tidak tersedia.', $input);
        }

        $users = new UserRepository($this->pdo);
        if ($users->emailExists((string) $input['email'])) {
            $this->fail($redirect, 'Email sudah terdaftar. Silakan masuk ke portal.', $input);
        }

        try {
            $registration = (new RegistrationService(
                $this->pdo,
                $this->settings,
                new InvoiceService($this->pdo, $this->settings),
                new \App\Repositories\ActivityLogRepository($this->pdo),
            ))->register([
                'name' => (string) $input['name'],
                'email' => (string) $input['email'],
                'phone' => (string) $input['phone'],
                'password' => (string) $input['password'],
                'address' => (string) $input['address'],
                'city' => (string) $input['city'],
                'notes' => (string) ($input['notes'] ?? ''),
            ], $package);
        } catch (PDOException $exception) {
            if (str_contains($exception->getMessage(), 'uniq_users_email') || (int) $exception->errorInfo[1] === 1062) {
                $this->fail($redirect, 'Email sudah terdaftar.', $input);
            }

            throw $exception;
        }

        $user = $users->findById($registration['user_id']);

        if ($user !== null) {
            (new Auth($this->pdo))->login($user);
        }

        $this->logActivity(
            'registration',
            'Pendaftaran online berhasil',
            $registration['user_id'],
        );

        Flash::success('Pendaftaran berhasil! Selesaikan pembayaran tagihan instalasi untuk aktivasi layanan.');
        $this->redirect('/portal/tagihan/' . $registration['invoice_id']);
    }
}
