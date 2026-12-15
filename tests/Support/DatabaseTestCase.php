<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Database;
use App\Repositories\CustomerRepository;
use App\Repositories\PackageRepository;
use App\Repositories\UserRepository;
use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Basis tes integrasi: koneksi database uji, skema, dan data bersih per tes.
 */
abstract class DatabaseTestCase extends TestCase
{
    protected PDO $pdo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pdo = Database::connect((array) config('database'));
        $this->applySchema();
        $this->truncateTables();
    }

    protected function tearDown(): void
    {
        Database::disconnect();
        parent::tearDown();
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    protected function createPackage(array $overrides = []): array
    {
        $packages = new PackageRepository($this->pdo);
        $id = $packages->create([
            'name' => (string) ($overrides['name'] ?? 'Home 20'),
            'speed_mbps' => (int) ($overrides['speed_mbps'] ?? 20),
            'price' => (float) ($overrides['price'] ?? 175000),
            'description' => 'Paket pengujian',
            'features' => "Unlimited\nDukungan pelanggan",
            'is_active' => (int) ($overrides['is_active'] ?? 1),
            'sort_order' => (int) ($overrides['sort_order'] ?? 1),
        ]);

        return $packages->find($id) ?? throw new RuntimeException('Paket uji gagal dibuat.');
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array<string, mixed>
     */
    protected function createCustomer(array $overrides = []): array
    {
        $package = $overrides['package'] ?? $this->createPackage();
        $users = new UserRepository($this->pdo);
        $customers = new CustomerRepository($this->pdo);

        static $counter = 0;
        $counter++;

        $userId = $users->create(
            (string) ($overrides['name'] ?? 'Budi Santoso'),
            (string) ($overrides['email'] ?? sprintf('budi%d@example.test', $counter)),
            (string) ($overrides['phone'] ?? '081234567890'),
            password_hash('rahasia123', PASSWORD_DEFAULT),
            (string) ($overrides['role'] ?? 'customer'),
        );

        $customerId = $customers->create([
            'user_id' => $userId,
            'package_id' => (int) $package['id'],
            'customer_code' => (string) ($overrides['customer_code'] ?? sprintf('WB-%05d', $counter)),
            'address' => 'Jl. Pengujian No. 1',
            'city' => 'Bandung',
            'billing_day' => (int) ($overrides['billing_day'] ?? 1),
            'next_invoice_date' => (string) ($overrides['next_invoice_date'] ?? date('Y-m-d')),
            'notes' => null,
        ]);

        if (isset($overrides['status'])) {
            $customers->setStatus($customerId, (string) $overrides['status']);
        }

        if (isset($overrides['service_type'])) {
            $customers->updateMikrotik(
                $customerId,
                (string) $overrides['service_type'],
                isset($overrides['mikrotik_username']) ? (string) $overrides['mikrotik_username'] : null,
                isset($overrides['mikrotik_password']) ? (string) $overrides['mikrotik_password'] : null,
                isset($overrides['mikrotik_profile']) ? (string) $overrides['mikrotik_profile'] : null,
            );
        }

        return $customers->findById($customerId) ?? throw new RuntimeException('Pelanggan uji gagal dibuat.');
    }

    protected function countRows(string $table): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
    }

    private function applySchema(): void
    {
        static $applied = false;

        if ($applied) {
            return;
        }

        $schema = (string) file_get_contents(dirname(__DIR__, 2) . '/database/schema.sql');
        $schema = preg_replace('/^\s*--.*$/m', '', $schema) ?? $schema;

        $statements = preg_split('/;\s*(?:\r?\n|$)/', $schema) ?: [];

        foreach ($statements as $statement) {
            $statement = trim($statement);

            if ($statement !== '') {
                $this->pdo->exec($statement);
            }
        }

        $migrations = glob(dirname(__DIR__, 2) . '/database/migrations/*.sql') ?: [];
        sort($migrations, SORT_STRING);

        foreach ($migrations as $migration) {
            $sql = (string) file_get_contents($migration);
            $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;

            foreach (preg_split('/;\s*(?:\r?\n|$)/', $sql) ?: [] as $statement) {
                $statement = trim($statement);

                if ($statement !== '') {
                    $this->pdo->exec($statement);
                }
            }
        }

        $applied = true;
    }

    private function truncateTables(): void
    {
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');

        foreach ([
            'activity_logs',
            'payment_events',
            'payments',
            'invoice_items',
            'invoices',
            'customers',
            'packages',
            'users',
            'settings',
            'sequences',
            'login_attempts',
        ] as $table) {
            $this->pdo->exec('TRUNCATE TABLE `' . $table . '`');
        }

        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
