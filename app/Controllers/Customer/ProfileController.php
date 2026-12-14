<?php

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Http\Controller;
use App\Repositories\CustomerRepository;
use App\Repositories\UserRepository;
use App\Support\Flash;
use App\Support\Validator;

final class ProfileController extends Controller
{
    public function show(): void
    {
        [$user, $customer] = $this->requireCustomer();

        $this->render('customer/profile', [
            'pageTitle' => 'Profil Saya',
            'user' => $user,
            'customer' => $customer,
        ], 'customer');
    }

    public function update(): void
    {
        [$user, $customer] = $this->requireCustomer();
        $input = $this->inputAll();
        $validator = new Validator($input);
        $validator
            ->required('name', 'Nama lengkap')
            ->max('name', 120, 'Nama lengkap')
            ->required('phone', 'Nomor WhatsApp')
            ->phone('phone')
            ->required('address', 'Alamat')
            ->max('address', 255, 'Alamat')
            ->required('city', 'Kota / kecamatan')
            ->max('city', 100, 'Kota / kecamatan');
        $this->validate($validator, '/portal/profil');

        (new UserRepository($this->pdo))->updateProfile((int) $user['id'], (string) $input['name'], (string) $input['phone']);
        (new CustomerRepository($this->pdo))->updateBilling(
            (int) $customer['id'],
            (int) $customer['billing_day'],
            $customer['next_invoice_date'] !== null ? (string) $customer['next_invoice_date'] : null,
            (string) $input['address'],
            (string) $input['city'],
            $customer['notes'] !== null ? (string) $customer['notes'] : null,
        );

        $this->logActivity('profile_updated', 'Pelanggan memperbarui profil', (int) $user['id']);
        Flash::success('Profil berhasil diperbarui.');
        $this->redirect('/portal/profil');
    }

    public function updatePassword(): void
    {
        [$user] = $this->requireCustomer();
        $input = $this->inputAll();
        $validator = new Validator($input);
        $validator
            ->required('current_password', 'Password saat ini')
            ->required('password', 'Password baru')
            ->min('password', 8, 'Password baru')
            ->confirmed('password', 'password_confirmation', 'Konfirmasi password baru');
        $this->validate($validator, '/portal/profil');

        $users = new UserRepository($this->pdo);
        $record = $users->findByEmail((string) $user['email']);

        if ($record === null || !password_verify((string) $input['current_password'], (string) $record['password_hash'])) {
            $this->fail('/portal/profil', 'Password saat ini salah.');
        }

        if (!preg_match('/[A-Za-z]/', (string) $input['password']) || !preg_match('/\d/', (string) $input['password'])) {
            $this->fail('/portal/profil', 'Password baru harus mengandung huruf dan angka.');
        }

        $users->updatePassword((int) $user['id'], password_hash((string) $input['password'], PASSWORD_DEFAULT));
        $this->logActivity('password_changed', 'Pelanggan mengganti password', (int) $user['id']);
        Flash::success('Password berhasil diganti.');
        $this->redirect('/portal/profil');
    }
}
