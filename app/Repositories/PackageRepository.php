<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PackageRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function active(): array
    {
        return $this->pdo->query(
            'SELECT * FROM packages WHERE is_active = 1 ORDER BY sort_order ASC, price ASC, id ASC'
        )->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->pdo->query(
            'SELECT * FROM packages ORDER BY is_active DESC, sort_order ASC, price ASC, id ASC'
        )->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT * FROM packages WHERE id = ? LIMIT 1');
        $statement->execute([$id]);
        $package = $statement->fetch();

        return is_array($package) ? $package : null;
    }

    /**
     * @param array{name: string, speed_mbps: int, price: float, description: ?string, features: ?string, is_active: int, sort_order: int} $data
     */
    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO packages (name, speed_mbps, price, description, features, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $data['name'],
            $data['speed_mbps'],
            $data['price'],
            $data['description'],
            $data['features'],
            $data['is_active'],
            $data['sort_order'],
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @param array{name: string, speed_mbps: int, price: float, description: ?string, features: ?string, is_active: int, sort_order: int} $data
     */
    public function update(int $id, array $data): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE packages
             SET name = ?, speed_mbps = ?, price = ?, description = ?, features = ?, is_active = ?, sort_order = ?
             WHERE id = ?'
        );
        $statement->execute([
            $data['name'],
            $data['speed_mbps'],
            $data['price'],
            $data['description'],
            $data['features'],
            $data['is_active'],
            $data['sort_order'],
            $id,
        ]);
    }

    public function setActive(int $id, bool $active): void
    {
        $statement = $this->pdo->prepare('UPDATE packages SET is_active = ? WHERE id = ?');
        $statement->execute([$active ? 1 : 0, $id]);
    }

    public function countActive(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM packages WHERE is_active = 1')->fetchColumn();
    }

    public function hasCustomers(int $id): bool
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM customers WHERE package_id = ?');
        $statement->execute([$id]);

        return (int) $statement->fetchColumn() > 0;
    }
}
