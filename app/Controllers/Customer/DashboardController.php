<?php

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Http\Controller;
use App\Repositories\InvoiceRepository;
use App\Repositories\PaymentRepository;
use App\Services\PaymentService;

final class DashboardController extends Controller
{
    public function index(): void
    {
        [$user, $customer] = $this->requireCustomer();
        $invoices = new InvoiceRepository($this->pdo);
        $payments = new PaymentRepository($this->pdo);

        $unpaid = $invoices->unpaidForCustomer((int) $customer['id']);
        $unpaidTotal = array_sum(array_map(static fn (array $invoice): float => (float) $invoice['total'], $unpaid));
        $recentInvoices = $invoices->paginate(['customer_id' => (int) $customer['id']], 1, 5);
        $recentPayments = $payments->paginate(['customer_id' => (int) $customer['id']], 1, 5);
        $nextInvoice = $invoices->nextUnpaidForCustomer((int) $customer['id']);
        $paymentService = new PaymentService($this->pdo, $this->settings, new \App\Repositories\ActivityLogRepository($this->pdo));

        $this->render('customer/dashboard', [
            'pageTitle' => 'Dashboard',
            'user' => $user,
            'customer' => $customer,
            'unpaid' => $unpaid,
            'unpaidTotal' => $unpaidTotal,
            'nextInvoice' => $nextInvoice,
            'recentInvoices' => $recentInvoices['items'],
            'recentPayments' => $recentPayments['items'],
            'midtransEnabled' => $paymentService->midtransEnabled(),
        ], 'customer');
    }
}
