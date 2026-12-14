<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Controller;
use App\Repositories\ActivityLogRepository;
use App\Repositories\CustomerRepository;
use App\Repositories\InvoiceRepository;
use App\Repositories\PackageRepository;
use App\Repositories\PaymentRepository;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $customers = new CustomerRepository($this->pdo);
        $invoices = new InvoiceRepository($this->pdo);
        $payments = new PaymentRepository($this->pdo);
        $packages = new PackageRepository($this->pdo);

        $revenue = $payments->revenueByMonth(6);
        $chart = [];
        $maxRevenue = 0;
        $months = ['01' => 'Jan', '02' => 'Feb', '03' => 'Mar', '04' => 'Apr', '05' => 'Mei', '06' => 'Jun', '07' => 'Jul', '08' => 'Agu', '09' => 'Sep', '10' => 'Okt', '11' => 'Nov', '12' => 'Des'];

        for ($i = 5; $i >= 0; $i--) {
            $date = (new \DateTimeImmutable('first day of this month'))->modify('-' . $i . ' months');
            $key = $date->format('Y-m');
            $amount = $revenue[$key] ?? 0;
            $maxRevenue = max($maxRevenue, $amount);
            $chart[] = [
                'label' => $months[$date->format('m')] ?? $date->format('m'),
                'period' => $key,
                'amount' => $amount,
            ];
        }

        $this->render('admin/dashboard', [
            'pageTitle' => 'Dashboard Admin',
            'stats' => [
                'active' => $customers->countByStatus('active'),
                'pending' => $customers->countByStatus('pending'),
                'suspended' => $customers->countByStatus('suspended'),
                'unpaid_total' => $invoices->sumUnpaid(),
                'unpaid_count' => $invoices->countUnpaid(),
                'revenue_month' => $payments->revenueThisMonth(),
                'potential' => $customers->monthlyRevenuePotential(),
                'pending_verification' => $payments->pendingVerificationCount(),
                'packages' => $packages->countActive(),
            ],
            'chart' => $chart,
            'maxRevenue' => $maxRevenue,
            'recentCustomers' => $customers->recent(5),
            'recentInvoices' => $invoices->recent(5),
            'pendingProofs' => $payments->pendingVerificationList(5),
            'overdue' => $invoices->overdueList(5),
            'activities' => (new ActivityLogRepository($this->pdo))->recent(6),
        ], 'admin');
    }
}
