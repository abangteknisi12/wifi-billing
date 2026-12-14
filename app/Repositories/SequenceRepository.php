<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

/**
 * Generator nomor urut atomic berbasis tabel sequences.
 */
final class SequenceRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function next(string $name): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO sequences (name, value) VALUES (?, 1)
             ON DUPLICATE KEY UPDATE value = LAST_INSERT_ID(value + 1)'
        );
        $statement->execute([$name]);

        // rowCount 1 = baris baru (nilai 1), rowCount 2 = update (ambil LAST_INSERT_ID).
        if ($statement->rowCount() === 1) {
            return 1;
        }

        return (int) $this->pdo->query('SELECT LAST_INSERT_ID()')->fetchColumn();
    }

    public function current(string $name): int
    {
        $statement = $this->pdo->prepare('SELECT value FROM sequences WHERE name = ?');
        $statement->execute([$name]);

        return (int) ($statement->fetchColumn() ?: 0);
    }
}
