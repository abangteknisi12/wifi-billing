<?php

declare(strict_types=1);

namespace App\Auth;

use PDO;

/**
 * Pembatasan percobaan login berbasis database (per email + IP).
 */
final class LoginThrottle
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly int $maxAttempts = 5,
        private readonly int $decayMinutes = 15,
    ) {
    }

    public function tooManyAttempts(string $email, string $ip): bool
    {
        $this->prune();

        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE success = 0
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
               AND (email = ? OR ip_address = ?)'
        );
        $statement->execute([$this->decayMinutes, mb_strtolower(trim($email)), $ip]);

        return (int) $statement->fetchColumn() >= $this->maxAttempts;
    }

    public function record(string $email, string $ip, bool $success): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)'
        );
        $statement->execute([mb_strtolower(trim($email)), $ip, $success ? 1 : 0]);
    }

    public function clear(string $email): void
    {
        $statement = $this->pdo->prepare('DELETE FROM login_attempts WHERE email = ? AND success = 0');
        $statement->execute([mb_strtolower(trim($email))]);
    }

    public function remainingSeconds(string $email, string $ip): int
    {
        $statement = $this->pdo->prepare(
            'SELECT attempted_at FROM login_attempts
             WHERE success = 0 AND (email = ? OR ip_address = ?)
             ORDER BY attempted_at DESC LIMIT 1'
        );
        $statement->execute([mb_strtolower(trim($email)), $ip]);
        $latest = $statement->fetchColumn();

        if (!is_string($latest)) {
            return 0;
        }

        $expires = strtotime($latest) + ($this->decayMinutes * 60);

        return max(0, $expires - time());
    }

    private function prune(): void
    {
        $this->pdo->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
    }
}
