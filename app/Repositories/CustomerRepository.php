<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CustomerRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array{user_id: int, package_id: int, customer_code: string, address: string, city: string, billing_day: int, next_invoice_date: string, notes: ?string} $data
     */
    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO customers
                (user_id, package_id, customer_code, address, city, status, billing_day, next_invoice_date, auto_suspended, notes)
             VALUES (?, ?, ?, ?, ?, "pending", ?, ?, 0, ?)'
        );
        $statement->execute([
            $data['user_id'],
            $data['package_id'],
            $data['customer_code'],
            $data['address'],
            $data['city'],
            $data['billing_day'],
            $data['next_invoice_date'],
            $data['notes'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' WHERE c.id = ? LIMIT 1');
        $statement->execute([$id]);
        $customer = $statement->fetch();

        return is_array($customer) ? $customer : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByUserId(int $userId): ?array
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' WHERE c.user_id = ? LIMIT 1');
        $statement->execute([$userId]);
        $customer = $statement->fetch();

        return is_array($customer) ? $customer : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' WHERE c.customer_code = ? LIMIT 1');
        $statement->execute([$code]);
        $customer = $statement->fetch();

        return is_array($customer) ? $customer : null;
    }

    /**
     * @param array{q?: string, status?: string, package_id?: int|string|null} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public function paginate(array $filters, int $page = 1, int $perPage = 15): array
    {
        [$where, $params] = $this->filters($filters);
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $count = $this->pdo->prepare(
            'SELECT COUNT(*) FROM customers c JOIN users u ON u.id = c.user_id' . $where
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $sql = $this->baseQuery() . $where . ' ORDER BY c.created_at DESC, c.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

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
    public function allForSelect(): array
    {
        return $this->pdo->query(
            $this->baseQuery() . ' ORDER BY u.name ASC'
        )->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 5): array
    {
        $limit = max(1, min(50, $limit));

        return $this->pdo->query(
            $this->baseQuery() . ' ORDER BY c.created_at DESC LIMIT ' . $limit
        )->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function activeForBilling(): array
    {
        return $this->pdo->query(
            $this->baseQuery() . ' WHERE c.status = "active" AND c.package_id IS NOT NULL
             ORDER BY c.next_invoice_date ASC, c.id ASC'
        )->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function autoSuspendedWithNoDebt(int $graceDays): array
    {
        $graceDays = max(0, $graceDays);

        return $this->pdo->query(
            $this->baseQuery() . ' WHERE c.status = "suspended" AND c.auto_suspended = 1
               AND NOT EXISTS (
                   SELECT 1 FROM invoices i
                   WHERE i.customer_id = c.id AND i.status = "unpaid"
                     AND i.due_date < DATE_SUB(CURDATE(), INTERVAL ' . $graceDays . ' DAY)
               )'
        )->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function overdueCustomers(int $graceDays): array
    {
        $graceDays = max(0, $graceDays);

        return $this->pdo->query(
            $this->baseQuery() . ' WHERE c.status = "active"
               AND EXISTS (
                   SELECT 1 FROM invoices i
                   WHERE i.customer_id = c.id AND i.status = "unpaid"
                     AND i.due_date < DATE_SUB(CURDATE(), INTERVAL ' . $graceDays . ' DAY)
               )'
        )->fetchAll();
    }

    public function hasOverdueInvoice(int $customerId, int $graceDays): bool
    {
        $graceDays = max(0, $graceDays);
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM invoices
             WHERE customer_id = ? AND status = "unpaid"
               AND due_date < DATE_SUB(CURDATE(), INTERVAL ' . $graceDays . ' DAY)'
        );
        $statement->execute([$customerId]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function updateBilling(int $id, int $billingDay, ?string $nextInvoiceDate, string $address, string $city, ?string $notes): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE customers SET billing_day = ?, next_invoice_date = ?, address = ?, city = ?, notes = ? WHERE id = ?'
        );
        $statement->execute([$billingDay, $nextInvoiceDate, $address, $city, $notes, $id]);
    }

    public function updatePackage(int $id, int $packageId): void
    {
        $statement = $this->pdo->prepare('UPDATE customers SET package_id = ? WHERE id = ?');
        $statement->execute([$packageId, $id]);
    }

    public function updateMikrotik(
        int $id,
        string $serviceType,
        ?string $username,
        ?string $encryptedPassword,
        ?string $profile,
    ): void {
        if ($encryptedPassword === null) {
            $statement = $this->pdo->prepare(
                'UPDATE customers SET service_type = ?, mikrotik_username = ?, mikrotik_profile = ? WHERE id = ?'
            );
            $statement->execute([$serviceType, $username, $profile, $id]);

            return;
        }

        $statement = $this->pdo->prepare(
            'UPDATE customers
             SET service_type = ?, mikrotik_username = ?, mikrotik_password = ?, mikrotik_profile = ?
             WHERE id = ?'
        );
        $statement->execute([$serviceType, $username, $encryptedPassword, $profile, $id]);
    }

    public function markMikrotikSynced(int $id, ?string $error = null): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE customers SET mikrotik_synced_at = NOW(), mikrotik_last_error = ? WHERE id = ?'
        );
        $statement->execute([$error !== null ? mb_substr($error, 0, 255) : null, $id]);
    }

    public function mikrotikUsernameExists(string $username, ?int $exceptCustomerId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM customers WHERE mikrotik_username = ?';
        $params = [$username];

        if ($exceptCustomerId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptCustomerId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn() > 0;
    }

    public function setStatus(int $id, string $status, bool $autoSuspended = false): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE customers SET status = ?, auto_suspended = ?, activated_at = CASE WHEN ? = "active" AND activated_at IS NULL THEN CURDATE() ELSE activated_at END WHERE id = ?'
        );
        $statement->execute([$status, $autoSuspended ? 1 : 0, $status, $id]);
    }

    public function updateNextInvoiceDate(int $id, string $date): void
    {
        $statement = $this->pdo->prepare('UPDATE customers SET next_invoice_date = ? WHERE id = ?');
        $statement->execute([$date, $id]);
    }

    public function countByStatus(string $status): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM customers WHERE status = ?');
        $statement->execute([$status]);

        return (int) $statement->fetchColumn();
    }

    public function countAll(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
    }

    public function monthlyRevenuePotential(): float
    {
        return (float) $this->pdo->query(
            'SELECT COALESCE(SUM(p.price), 0) FROM customers c JOIN packages p ON p.id = c.package_id WHERE c.status = "active"'
        )->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pendingList(int $limit = 5): array
    {
        $limit = max(1, min(50, $limit));

        return $this->pdo->query(
            $this->baseQuery() . ' WHERE c.status = "pending" ORDER BY c.created_at ASC LIMIT ' . $limit
        )->fetchAll();
    }

    private function baseQuery(): string
    {
        return 'SELECT c.*, u.name, u.email, u.phone,
                       p.name AS package_name, p.price AS package_price, p.speed_mbps, p.features AS package_features
                FROM customers c
                JOIN users u ON u.id = c.user_id
                LEFT JOIN packages p ON p.id = c.package_id';
    }

    /**
     * @param array{q?: string, status?: string, package_id?: int|string|null} $filters
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function filters(array $filters): array
    {
        $clauses = [];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $clauses[] = '(c.customer_code LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR c.mikrotik_username LIKE ?)';
            array_push($params, $like, $like, $like, $like, $like);
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['pending', 'active', 'suspended', 'inactive'], true)) {
            $clauses[] = 'c.status = ?';
            $params[] = $status;
        }

        $packageId = (int) ($filters['package_id'] ?? 0);
        if ($packageId > 0) {
            $clauses[] = 'c.package_id = ?';
            $params[] = $packageId;
        }

        return [$clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '', $params];
    }
}
