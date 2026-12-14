<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PaymentRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @param array{payment_code: string, invoice_id: int, customer_id: int, provider: string, method: ?string, amount: float, status: string, notes: ?string} $data
     */
    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO payments (payment_code, invoice_id, customer_id, provider, method, amount, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            $data['payment_code'],
            $data['invoice_id'],
            $data['customer_id'],
            $data['provider'],
            $data['method'],
            $data['amount'],
            $data['status'],
            $data['notes'] ?? null,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' WHERE p.id = ? LIMIT 1');
        $statement->execute([$id]);
        $payment = $statement->fetch();

        return is_array($payment) ? $payment : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForCustomer(int $id, int $customerId): ?array
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' WHERE p.id = ? AND p.customer_id = ? LIMIT 1');
        $statement->execute([$id, $customerId]);
        $payment = $statement->fetch();

        return is_array($payment) ? $payment : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByCode(string $code): ?array
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' WHERE p.payment_code = ? LIMIT 1');
        $statement->execute([$code]);
        $payment = $statement->fetch();

        return is_array($payment) ? $payment : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findForCustomerAndCode(int $customerId, string $code): ?array
    {
        $statement = $this->pdo->prepare($this->baseQuery() . ' WHERE p.payment_code = ? AND p.customer_id = ? LIMIT 1');
        $statement->execute([$code, $customerId]);
        $payment = $statement->fetch();

        return is_array($payment) ? $payment : null;
    }

    public function updateProof(int $id, string $path): void
    {
        $statement = $this->pdo->prepare('UPDATE payments SET proof_path = ? WHERE id = ?');
        $statement->execute([$path, $id]);
    }

    public function updateGateway(int $id, string $snapToken, string $redirectUrl, ?string $method = null): void
    {
        $statement = $this->pdo->prepare('UPDATE payments SET snap_token = ?, redirect_url = ?, method = COALESCE(?, method) WHERE id = ?');
        $statement->execute([$snapToken, $redirectUrl, $method, $id]);
    }

    public function markPaid(int $id, ?string $externalId = null, ?string $method = null, ?string $notes = null): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE payments
             SET status = "paid", paid_at = NOW(),
                 external_id = COALESCE(?, external_id),
                 method = COALESCE(?, method),
                 notes = COALESCE(?, notes)
             WHERE id = ?'
        );
        $statement->execute([$externalId, $method, $notes, $id]);
    }

    public function markStatus(int $id, string $status, ?string $notes = null): void
    {
        $statement = $this->pdo->prepare('UPDATE payments SET status = ?, notes = COALESCE(?, notes) WHERE id = ?');
        $statement->execute([$status, $notes, $id]);
    }

    public function expirePendingForInvoice(int $invoiceId, ?int $exceptId = null): void
    {
        $sql = 'UPDATE payments SET status = "expired" WHERE invoice_id = ? AND status = "pending"';
        $params = [$invoiceId];

        if ($exceptId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }

        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
    }

    /**
     * @param array{q?: string, status?: string, provider?: string, month?: string, invoice_id?: int|string|null, customer_id?: int|string|null} $filters
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int, per_page: int}
     */
    public function paginate(array $filters, int $page = 1, int $perPage = 15): array
    {
        [$where, $params] = $this->filters($filters);
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $count = $this->pdo->prepare(
            'SELECT COUNT(*) FROM payments p JOIN invoices i ON i.id = p.invoice_id JOIN customers c ON c.id = p.customer_id JOIN users u ON u.id = c.user_id' . $where
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $statement = $this->pdo->prepare(
            $this->baseQuery() . $where . ' ORDER BY p.created_at DESC, p.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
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
    public function forInvoice(int $invoiceId): array
    {
        $statement = $this->pdo->prepare(
            $this->baseQuery() . ' WHERE p.invoice_id = ? ORDER BY p.created_at DESC, p.id DESC'
        );
        $statement->execute([$invoiceId]);

        return $statement->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pendingForInvoice(int $invoiceId): array
    {
        $statement = $this->pdo->prepare(
            $this->baseQuery() . ' WHERE p.invoice_id = ? AND p.status = "pending" ORDER BY p.id DESC'
        );
        $statement->execute([$invoiceId]);

        return $statement->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 5): array
    {
        $limit = max(1, min(50, $limit));

        return $this->pdo->query(
            $this->baseQuery() . ' ORDER BY p.created_at DESC, p.id DESC LIMIT ' . $limit
        )->fetchAll();
    }

    public function pendingVerificationCount(): int
    {
        return (int) $this->pdo->query(
            'SELECT COUNT(*) FROM payments WHERE provider = "manual" AND status = "pending" AND proof_path IS NOT NULL'
        )->fetchColumn();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function pendingVerificationList(int $limit = 5): array
    {
        $limit = max(1, min(50, $limit));

        return $this->pdo->query(
            $this->baseQuery() . ' WHERE p.provider = "manual" AND p.status = "pending" AND p.proof_path IS NOT NULL
             ORDER BY p.created_at ASC LIMIT ' . $limit
        )->fetchAll();
    }

    public function revenueThisMonth(): float
    {
        return (float) $this->pdo->query(
            'SELECT COALESCE(SUM(amount), 0) FROM payments
             WHERE status = "paid" AND DATE_FORMAT(paid_at, "%Y-%m") = DATE_FORMAT(CURDATE(), "%Y-%m")'
        )->fetchColumn();
    }

    public function revenueTotal(): float
    {
        return (float) $this->pdo->query('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = "paid"')->fetchColumn();
    }

    /**
     * @return array<string, float>
     */
    public function revenueByMonth(int $months = 6): array
    {
        $months = max(1, min(24, $months));
        $statement = $this->pdo->prepare(
            'SELECT DATE_FORMAT(paid_at, "%Y-%m") AS period, SUM(amount) AS total
             FROM payments
             WHERE status = "paid" AND paid_at >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL ? MONTH), "%Y-%m-01")
             GROUP BY period'
        );
        $statement->execute([$months - 1]);

        $result = [];
        foreach ($statement->fetchAll() as $row) {
            $result[(string) $row['period']] = (float) $row['total'];
        }

        return $result;
    }

    public function countByStatus(string $status): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM payments WHERE status = ?');
        $statement->execute([$status]);

        return (int) $statement->fetchColumn();
    }

    /**
     * @return array{count: int, paid: int, pending: int, failed: int, total_paid: float, total_all: float}
     */
    public function monthSummary(string $month): array
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) AS count,
                    COALESCE(SUM(status = "paid"), 0) AS paid,
                    COALESCE(SUM(status = "pending"), 0) AS pending,
                    COALESCE(SUM(status IN ("failed", "rejected", "expired")), 0) AS failed,
                    COALESCE(SUM(CASE WHEN status = "paid" THEN amount ELSE 0 END), 0) AS total_paid,
                    COALESCE(SUM(amount), 0) AS total_all
             FROM payments WHERE DATE_FORMAT(created_at, "%Y-%m") = ?'
        );
        $statement->execute([$month]);
        $row = $statement->fetch() ?: [];

        return [
            'count' => (int) ($row['count'] ?? 0),
            'paid' => (int) ($row['paid'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
            'failed' => (int) ($row['failed'] ?? 0),
            'total_paid' => (float) ($row['total_paid'] ?? 0),
            'total_all' => (float) ($row['total_all'] ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allForMonth(string $month): array
    {
        $statement = $this->pdo->prepare(
            $this->baseQuery() . ' WHERE DATE_FORMAT(p.created_at, "%Y-%m") = ? ORDER BY p.created_at ASC, p.id ASC'
        );
        $statement->execute([$month]);

        return $statement->fetchAll();
    }

    /**
     * @param array<string, mixed>|null $payload
     */
    public function addEvent(?int $paymentId, string $orderId, string $status, ?array $payload, ?string $raw = null): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO payment_events (payment_id, order_id, status, payload) VALUES (?, ?, ?, ?)'
        );
        $statement->execute([
            $paymentId,
            $orderId,
            $status,
            $payload !== null ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ($raw !== null ? json_encode(['raw' => $raw]) : null),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function events(int $paymentId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM payment_events WHERE payment_id = ? ORDER BY id ASC');
        $statement->execute([$paymentId]);

        return $statement->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentEvents(int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));

        return $this->pdo->query('SELECT * FROM payment_events ORDER BY id DESC LIMIT ' . $limit)->fetchAll();
    }

    private function baseQuery(): string
    {
        return 'SELECT p.*, i.invoice_number, i.total AS invoice_total, i.status AS invoice_status, i.due_date,
                       c.customer_code, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
                FROM payments p
                JOIN invoices i ON i.id = p.invoice_id
                JOIN customers c ON c.id = p.customer_id
                JOIN users u ON u.id = c.user_id';
    }

    /**
     * @param array{q?: string, status?: string, provider?: string, month?: string, invoice_id?: int|string|null, customer_id?: int|string|null} $filters
     * @return array{0: string, 1: array<int, mixed>}
     */
    private function filters(array $filters): array
    {
        $clauses = [];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = '%' . $search . '%';
            $clauses[] = '(p.payment_code LIKE ? OR i.invoice_number LIKE ? OR c.customer_code LIKE ? OR u.name LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $status = (string) ($filters['status'] ?? '');
        if (in_array($status, ['pending', 'paid', 'rejected', 'failed', 'expired'], true)) {
            $clauses[] = 'p.status = ?';
            $params[] = $status;
        }

        $provider = (string) ($filters['provider'] ?? '');
        if (in_array($provider, ['manual', 'midtrans', 'cash'], true)) {
            $clauses[] = 'p.provider = ?';
            $params[] = $provider;
        }

        $month = (string) ($filters['month'] ?? '');
        if (preg_match('/^\d{4}-\d{2}$/', $month)) {
            $clauses[] = 'DATE_FORMAT(p.created_at, "%Y-%m") = ?';
            $params[] = $month;
        }

        $invoiceId = (int) ($filters['invoice_id'] ?? 0);
        if ($invoiceId > 0) {
            $clauses[] = 'p.invoice_id = ?';
            $params[] = $invoiceId;
        }

        $customerId = (int) ($filters['customer_id'] ?? 0);
        if ($customerId > 0) {
            $clauses[] = 'p.customer_id = ?';
            $params[] = $customerId;
        }

        return [$clauses !== [] ? ' WHERE ' . implode(' AND ', $clauses) : '', $params];
    }
}
