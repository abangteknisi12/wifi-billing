<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class InvoiceRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array{invoice_number: string, customer_id: int, type: string, period: ?string, subtotal: float, discount: float, total: float, status: string, due_date: string, notes: ?string, created_by: ?int} $data
     * @param array<int, array{description: string, qty: int, unit_price: float, amount: float}> $items
     */
    public function create(array $data, array $items): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO invoices
                (invoice_number, customer_id, type, period, subtotal, discount, total, status, due_date, paid_at, notes, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?)'
        );
        $statement->execute([
            $data['invoice_number'],
            $data['customer_id'],
            $data['type'],
            $data['period'],
            $data['subtotal'],
            $data['discount'],
            $data['total'],
            $data['status'],
            $data['due_date'],
            $data['notes'],
            $data['created_by'],
        ]);

        $invoiceId = (int) $this->pdo->lastInsertId();
        $itemStatement = $this->pdo->prepare(
            'INSERT INTO invoice_items (invoice_id, description, qty, unit_price, amount) VALUES (?, ?, ?, ?, ?)'
        );

        foreach ($items as $item) {
            $itemStatement->execute([
                $invoiceId,
                $item['description'],
                $item['qty'],
                $item['unit_price'],
                $item['amount'],
            ]);
        }

        return $invoiceId;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' WHERE i.id = ? LIMIT 1');
        $statement->execute([$id]);
        $invoice = $statement->fetch();

        return is_array($invoice) ? $invoice : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByNumber(string $number): ?array
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' WHERE i.invoice_number = ? LIMIT 1');
        $statement->execute([$number]);
        $invoice = $statement->fetch();

        return is_array($invoice) ? $invoice : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForCustomer(int $id, int $customerId): ?array
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' WHERE i.id = ? AND i.customer_id = ? LIMIT 1');
        $statement->execute([$id, $customerId]);
        $invoice = $statement->fetch();

        return is_array($invoice) ? $invoice : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function items(int $invoiceId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM invoice_items WHERE invoice_id = ? ORDER BY id ASC');
        $statement->execute([$invoiceId]);

        return $statement->fetchAll();
    }

    /**
     * @param array{q?: string, status?: string, type?: string, customer_id?: int|string|null, month?: string} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public function paginate(array $filters, int $page = 1, int $perPage = 15): array
    {
        [$where, $params] = $this->filters($filters);
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $count = $this->pdo->prepare(
            'SELECT COUNT(*) FROM invoices i JOIN customers c ON c.id = i.customer_id JOIN users u ON u.id = c.user_id' . $where
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->pdo->prepare(
            $this->baseQuery() . $where . ' ORDER BY i.created_at DESC, i.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
        );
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
    public function unpaidForCustomer(int $customerId): array
    {
        $statement = $this->pdo->prepare(
            $this->baseQuery() . ' WHERE i.customer_id = ? AND i.status = "unpaid" ORDER BY i.due_date ASC, i.id ASC'
        );
        $statement->execute([$customerId]);

        return $statement->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function nextUnpaidForCustomer(int $customerId): ?array
    {
        $statement = $this->pdo->prepare(
            $this->baseQuery() . ' WHERE i.customer_id = ? AND i.status = "unpaid" ORDER BY i.due_date ASC, i.id ASC LIMIT 1'
        );
        $statement->execute([$customerId]);
        $invoice = $statement->fetch();

        return is_array($invoice) ? $invoice : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function latestForCustomer(int $customerId): ?array
    {
        $statement = $this->pdo->prepare(
            $this->baseQuery() . ' WHERE i.customer_id = ? ORDER BY i.created_at DESC, i.id DESC LIMIT 1'
        );
        $statement->execute([$customerId]);
        $invoice = $statement->fetch();

        return is_array($invoice) ? $invoice : null;
    }

    public function existsForPeriod(int $customerId, string $type, string $period): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM invoices WHERE customer_id = ? AND type = ? AND period = ?'
        );
        $statement->execute([$customerId, $type, $period]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function hasOverdueForCustomer(int $customerId, int $graceDays): bool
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

    public function markPaid(int $id): void
    {
        $statement = $this->pdo->prepare('UPDATE invoices SET status = "paid", paid_at = NOW() WHERE id = ?');
        $statement->execute([$id]);
    }

    public function cancel(int $id): void
    {
        $statement = $this->pdo->prepare('UPDATE invoices SET status = "canceled" WHERE id = ? AND status = "unpaid"');
        $statement->execute([$id]);
    }

    public function countUnpaid(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM invoices WHERE status = "unpaid"')->fetchColumn();
    }

    public function sumUnpaid(): float
    {
        return (float) $this->pdo->query('SELECT COALESCE(SUM(total), 0) FROM invoices WHERE status = "unpaid"')->fetchColumn();
    }

    public function countOverdue(): int
    {
        return (int) $this->pdo->query(
            'SELECT COUNT(*) FROM invoices WHERE status = "unpaid" AND due_date < CURDATE()'
        )->fetchColumn();
    }

    public function sumOverdue(): float
    {
        return (float) $this->pdo->query(
            'SELECT COALESCE(SUM(total), 0) FROM invoices WHERE status = "unpaid" AND due_date < CURDATE()'
        )->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 5): array
    {
        $limit = max(1, min(50, $limit));

        return $this->pdo->query(
            $this->baseQuery() . ' ORDER BY i.created_at DESC, i.id DESC LIMIT ' . $limit
        )->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function overdueList(int $limit = 10): array
    {
        $limit = max(1, min(100, $limit));

        return $this->pdo->query(
            $this->baseQuery() . ' WHERE i.status = "unpaid" AND i.due_date < CURDATE()
             ORDER BY i.due_date ASC, i.id ASC LIMIT ' . $limit
        )->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function overdueForCustomer(int $customerId): array
    {
        $statement = $this->pdo->prepare(
            $this->baseQuery() . ' WHERE i.customer_id = ? AND i.status = "unpaid" AND i.due_date < CURDATE()
             ORDER BY i.due_date ASC'
        );
        $statement->execute([$customerId]);

        return $statement->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function byCustomer(int $customerId): array
    {
        $statement = $this->pdo->prepare(
            $this->baseQuery() . ' WHERE i.customer_id = ? ORDER BY i.created_at DESC, i.id DESC'
        );
        $statement->execute([$customerId]);

        return $statement->fetchAll();
    }

    /**
     * @return array{count: int, paid: int, unpaid: int, canceled: int, total: float, paid_total: float, unpaid_total: float}
     */
    public function monthSummary(string $month): array
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) AS count,
                    COALESCE(SUM(status = "paid"), 0) AS paid,
                    COALESCE(SUM(status = "unpaid"), 0) AS unpaid,
                    COALESCE(SUM(status = "canceled"), 0) AS canceled,
                    COALESCE(SUM(total), 0) AS total,
                    COALESCE(SUM(CASE WHEN status = "paid" THEN total ELSE 0 END), 0) AS paid_total,
                    COALESCE(SUM(CASE WHEN status = "unpaid" THEN total ELSE 0 END), 0) AS unpaid_total
             FROM invoices WHERE DATE_FORMAT(due_date, "%Y-%m") = ?'
        );
        $statement->execute([$month]);
        $row = $statement->fetch() ?: [];

        return [
            'count' => (int) ($row['count'] ?? 0),
            'paid' => (int) ($row['paid'] ?? 0),
            'unpaid' => (int) ($row['unpaid'] ?? 0),
            'canceled' => (int) ($row['canceled'] ?? 0),
            'total' => (float) ($row['total'] ?? 0),
            'paid_total' => (float) ($row['paid_total'] ?? 0),
            'unpaid_total' => (float) ($row['unpaid_total'] ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allForMonth(string $month): array
    {
        $statement = $this->pdo->prepare(
            $this->baseQuery() . ' WHERE DATE_FORMAT(i.due_date, "%Y-%m") = ? ORDER BY i.due_date ASC, i.id ASC'
        );
        $statement->execute([$month]);

        return $statement->fetchAll();
    }

    private function baseQuery(): string
    {
        return 'SELECT i.*, c.customer_code, c.status AS customer_status, c.address, c.city,
                       u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                       p.name AS package_name, p.speed_mbps
                FROM invoices i
                JOIN customers c ON c.id = i.customer_id
                JOIN users u ON u.id = c.user_id
                LEFT JOIN packages p ON p.id = c.package_id';
    }

    /**
     * @param array{q?: string, status?: string, type?: string, customer_id?: int|string|null, month?: string} $filters
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function filters(array $filters): array
    {
        $clauses = [];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $clauses[] = '(i.invoice_number LIKE ? OR c.customer_code LIKE ? OR u.name LIKE ? OR u.email LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['unpaid', 'paid', 'canceled'], true)) {
            $clauses[] = 'i.status = ?';
            $params[] = $status;
        }

        $type = (string) ($filters['type'] ?? '');
        if (in_array($type, ['installation', 'monthly', 'manual'], true)) {
            $clauses[] = 'i.type = ?';
            $params[] = $type;
        }

        $customerId = (int) ($filters['customer_id'] ?? 0);
        if ($customerId > 0) {
            $clauses[] = 'i.customer_id = ?';
            $params[] = $customerId;
        }

        $month = (string) ($filters['month'] ?? '');
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            $clauses[] = 'DATE_FORMAT(i.due_date, "%Y-%m") = ?';
            $params[] = $month;
        }

        return [$clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '', $params];
    }
}
