<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ActivityLogRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function log(?int $userId, string $action, string $description, ?string $ip = null): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)'
        );
        $statement->execute([$userId, mb_substr($action, 0, 60), mb_substr($description, 0, 255), $ip]);
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public function paginate(int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;
        $total = (int) $this->pdo->query('SELECT COUNT(*) FROM activity_logs')->fetchColumn();

        $statement = $this->pdo->prepare(
            'SELECT a.*, u.name AS user_name, u.role AS user_role
             FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
        );
        $statement->execute();

        return [
            'items' => $statement->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
            'per_page' => $perPage,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));

        return $this->pdo->query(
            'SELECT a.*, u.name AS user_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC, a.id DESC LIMIT ' . $limit
        )->fetchAll();
    }
}
