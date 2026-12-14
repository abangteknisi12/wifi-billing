<?php

declare(strict_types=1);

namespace App\Http;

use App\Auth\Auth;
use App\Database;
use App\Repositories\ActivityLogRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\SettingRepository;
use App\Support\ValidationException;
use App\Support\Validator;
use App\View;
use PDO;

abstract class Controller
{
    protected PDO $pdo;
    protected Auth $auth;
    protected View $view;
    protected SettingRepository $settings;

    public function __construct()
    {
        $this->pdo = Database::connect((array) config('database'));
        $this->auth = new Auth($this->pdo);
        $this->view = new View();
        $this->settings = new SettingRepository($this->pdo);
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $template, array $data = [], string $layout = 'public'): void
    {
        $data['authUser'] = $this->auth->user();
        $data['settings'] = $this->settings->all();
        $data['currentPath'] = current_path();
        $data['pageTitle'] = $data['pageTitle'] ?? (string) config('name', 'NetBill');
        $data['view'] = $this->view;

        if ($data['authUser'] !== null && $data['authUser']['role'] === 'customer' && !isset($data['customer'])) {
            $data['customer'] = (new CustomerRepository($this->pdo))->findByUserId((int) $data['authUser']['id']);
        }

        if ($layout === 'admin') {
            $data['pendingVerificationCount'] = (new \App\Repositories\PaymentRepository($this->pdo))->pendingVerificationCount();
        }

        $this->view->render($template, $data, $layout);
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . url($path), true, 302);
        exit;
    }

    protected function redirectTo(string $url): never
    {
        header('Location: ' . $url, true, 302);
        exit;
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    protected function requireCustomer(): array
    {
        $user = $this->auth->user();

        if ($user === null) {
            $this->redirect('/login');
        }

        if ($user['role'] !== 'customer') {
            $this->redirect('/admin');
        }

        $customer = (new CustomerRepository($this->pdo))->findByUserId((int) $user['id']);

        if ($customer === null) {
            throw new HttpException(403, 'Data pelanggan tidak ditemukan untuk akun ini.');
        }

        return [$user, $customer];
    }

    /**
     * @return array<string, mixed>
     */
    protected function requireAdmin(): array
    {
        $user = $this->auth->user();

        if ($user === null) {
            $this->redirect('/admin/login');
        }

        if ($user['role'] !== 'admin') {
            $this->redirect('/portal');
        }

        return $user;
    }

    protected function input(string $key, mixed $default = null): mixed
    {
        $value = $_POST[$key] ?? $default;

        return is_string($value) ? trim($value) : $value;
    }

    /**
     * @return array<string, mixed>
     */
    protected function inputAll(): array
    {
        return $_POST;
    }

    protected function query(string $key, mixed $default = null): mixed
    {
        $value = $_GET[$key] ?? $default;

        return is_string($value) ? trim($value) : $value;
    }

    protected function page(): int
    {
        return max(1, (int) ($_GET['page'] ?? 1));
    }

    protected function ip(): ?string
    {
        return $_SERVER['REMOTE_ADDR'] ?? null;
    }

    /**
     * @param array<string, mixed> $old
     */
    protected function fail(string $redirectTo, string $message, array $old = []): never
    {
        throw new ValidationException($redirectTo, [], $old, $message);
    }

    /**
     * @param array<string, mixed> $old
     */
    protected function validate(Validator $validator, string $redirectTo, array $old = []): void
    {
        if ($validator->fails()) {
            throw new ValidationException($redirectTo, $validator->errors(), $old !== [] ? $old : $validator->safeOld());
        }
    }

    protected function logActivity(string $action, string $description, ?int $userId = null): void
    {
        (new ActivityLogRepository($this->pdo))->log($userId, $action, $description, $this->ip());
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
