<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Auth\LoginThrottle;
use App\Http\Controller;
use App\Support\Flash;
use App\Support\Validator;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        $user = $this->auth->user();

        if ($user !== null) {
            $this->redirect($user['role'] === 'admin' ? '/admin' : '/portal');
        }

        $this->render('auth/login', [
            'pageTitle' => 'Masuk ke Portal',
        ], 'auth');
    }

    public function login(): void
    {
        $email = (string) $this->input('email', '');
        $password = (string) $this->input('password', '');
        $next = (string) $this->input('next', '');
        $redirect = '/login' . ($next !== '' ? '?next=' . urlencode($next) : '');

        $validator = new Validator(['email' => $email, 'password' => $password]);
        $validator->required('email', 'Email')->email('email')->required('password', 'Password');
        $this->validate($validator, $redirect, ['email' => $email]);

        $throttle = new LoginThrottle($this->pdo);
        $ip = (string) ($this->ip() ?? '0.0.0.0');

        if ($throttle->tooManyAttempts($email, $ip)) {
            $wait = (int) ceil($throttle->remainingSeconds($email, $ip) / 60);
            $this->fail($redirect, 'Terlalu banyak percobaan login. Coba lagi dalam ' . max(1, $wait) . ' menit.', ['email' => $email]);
        }

        $user = $this->auth->attempt($email, $password, 'customer');
        $throttle->record($email, $ip, $user !== null);

        if ($user === null) {
            $this->fail($redirect, 'Email atau password salah.', ['email' => $email]);
        }

        $throttle->clear($email);
        $this->auth->login($user);
        $this->logActivity('login', 'Pelanggan masuk ke portal', (int) $user['id']);

        Flash::success('Selamat datang, ' . (string) $user['name'] . '.');

        $target = $next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//') ? $next : '/portal';
        $this->redirect($target);
    }

    public function logout(): void
    {
        $user = $this->auth->user();
        $this->auth->logout();

        if ($user !== null) {
            $this->logActivity('logout', 'Pelanggan keluar dari portal', (int) $user['id']);
        }

        Flash::success('Anda telah keluar dari portal.');
        $this->redirect('/login');
    }
}
