<?php

declare(strict_types=1);

namespace App\Auth;

use PDO;

/**
 * Autentikasi berbasis session untuk admin dan pelanggan.
 */
final class Auth
{
    /** @var array<string, mixed>|null|false */
    private array|false|null $user = null;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function user(): ?array
    {
        if ($this->user !== null) {
            return $this->user === false ? null : $this->user;
        }

        $id = $_SESSION['user_id'] ?? null;

        if (!is_int($id) && !ctype_digit((string) $id)) {
            $this->user = false;

            return null;
        }

        $statement = $this->pdo->prepare(
            'SELECT id, name, email, phone, role, status, last_login_at
             FROM users WHERE id = ? AND status = "active" LIMIT 1'
        );
        $statement->execute([(int) $id]);
        $user = $statement->fetch();

        if (!is_array($user)) {
            unset($_SESSION['user_id'], $_SESSION['user_role']);
            $this->user = false;

            return null;
        }

        $this->user = $user;

        return $user;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function attempt(string $email, string $password, string $role): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, email, phone, role, status, password_hash, last_login_at
             FROM users WHERE email = ? LIMIT 1'
        );
        $statement->execute([mb_strtolower(trim($email))]);
        $user = $statement->fetch();

        if (!is_array($user) || $user['role'] !== $role || $user['status'] !== 'active') {
            return null;
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            return null;
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $rehash = $this->pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $rehash->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        }

        unset($user['password_hash']);

        return $user;
    }

    /**
     * @param array<string, mixed> $user
     */
    public function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_role'] = (string) $user['role'];

        \App\Support\Csrf::rotate();

        $statement = $this->pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
        $statement->execute([(int) $user['id']]);

        $this->user = $user;
    }

    public function logout(): void
    {
        $this->user = false;
        unset($_SESSION['user_id'], $_SESSION['user_role']);
        session_regenerate_id(true);
        \App\Support\Csrf::rotate();
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function role(): ?string
    {
        return $this->user()['role'] ?? null;
    }

    public function id(): ?int
    {
        $user = $this->user();

        return $user !== null ? (int) $user['id'] : null;
    }
}
