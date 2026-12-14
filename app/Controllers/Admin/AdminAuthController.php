<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Auth\LoginThrottle;
use App\Http\Controller;
use App\Support\Flash;
use App\Support\Validator;

final class AdminAuthController extends Controller
{
    public function showLogin(): void
    {
        $user = $this->auth->user();

        if ($user !== null) {
            $this->redirect($user['role'] === 'admin' ? '/admin' : '/portal');
        }

        $this->render('auth/admin-login', [
            'pageTitle' => 'Masuk Admin',
        ], 'auth');
    }

    public function login(): void
    {
        $email = (string) $this->input('email', '');
        $password = (string) $this->input('password', '');
        $validator = new Validator(['email' => $email, 'password' => $password]);
        $validator->required('email', 'Email')->email('email')->required('password', 'Password');
        $this->validate($validator, '/admin/login', ['email' => $email]);

        $throttle = new LoginThrottle($this->pdo);
        $ip = (string) ($this->ip() ?? '0.0.0.0');

        if ($throttle->tooManyAttempts($email, $ip)) {
            $wait = (int) ceil($throttle->remainingSeconds($email, $ip) / 60);
            $this->fail('/admin/login', 'Terlalu banyak percobaan login. Coba lagi dalam ' . max(1, $wait) . ' menit.', ['email' => $email]);
        }

        $user = $this->auth->attempt($email, $password, 'admin');
        $throttle->record($email, $ip, $user !== null);

        if ($user === null) {
            $this->fail('/admin/login', 'Email atau password admin salah.', ['email' => $email]);
        }

        $throttle->clear($email);
        $this->auth->login($user);
        $this->logActivity('admin_login', 'Admin masuk ke panel', (int) $user['id']);

        Flash::success('Selamat datang di panel admin.');
        $this->redirect('/admin');
    }

    public function logout(): void
    {
        $user = $this->auth->user();
        $this->auth->logout();

        if ($user !== null) {
            $this->logActivity('admin_logout', 'Admin keluar dari panel', (int) $user['id']);
        }

        Flash::success('Anda telah keluar dari panel admin.');
        $this->redirect('/admin/login');
    }
}
