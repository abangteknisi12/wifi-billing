<?php

declare(strict_types=1);

use App\Controllers\Admin\ActivityController;
use App\Controllers\Admin\AdminAuthController;
use App\Controllers\Admin\CustomerController;
use App\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Controllers\Admin\PackageController;
use App\Controllers\Admin\PaymentController as AdminPaymentController;
use App\Controllers\Admin\ReportController;
use App\Controllers\Admin\SettingController;
use App\Controllers\AuthController;
use App\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Controllers\Customer\InvoiceController as CustomerInvoiceController;
use App\Controllers\Customer\PaymentController as CustomerPaymentController;
use App\Controllers\Customer\ProfileController;
use App\Controllers\HomeController;
use App\Controllers\MidtransNotificationController;
use App\Http\Router;

/** @var Router $router */

// Publik
$router->get('/', [HomeController::class, 'index']);
$router->get('/paket', static function (): void {
    header('Location: ' . url('/#paket'), true, 302);
    exit;
});
$router->get('/daftar', [HomeController::class, 'registerForm']);
$router->post('/daftar', [HomeController::class, 'register']);
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);

// Webhook pembayaran (tanpa CSRF, diverifikasi signature)
$router->post('/payments/midtrans/notification', [MidtransNotificationController::class, 'handle']);

// Portal pelanggan
$router->get('/portal', [CustomerDashboardController::class, 'index']);
$router->get('/portal/tagihan', [CustomerInvoiceController::class, 'index']);
$router->get('/portal/tagihan/{id}', [CustomerInvoiceController::class, 'show']);
$router->post('/portal/tagihan/{id}/bayar', [CustomerPaymentController::class, 'start']);
$router->get('/portal/pembayaran', [CustomerPaymentController::class, 'index']);
$router->get('/portal/pembayaran/{id}', [CustomerPaymentController::class, 'show']);
$router->post('/portal/pembayaran/{id}/bukti', [CustomerPaymentController::class, 'uploadProof']);
$router->get('/pembayaran/selesai', [CustomerPaymentController::class, 'finish']);
$router->get('/pembayaran/qr', [HomeController::class, 'paymentQr']);
$router->get('/portal/profil', [ProfileController::class, 'show']);
$router->post('/portal/profil', [ProfileController::class, 'update']);
$router->post('/portal/profil/password', [ProfileController::class, 'updatePassword']);

// Autentikasi admin
$router->get('/admin/login', [AdminAuthController::class, 'showLogin']);
$router->post('/admin/login', [AdminAuthController::class, 'login']);
$router->post('/admin/logout', [AdminAuthController::class, 'logout']);

// Panel admin
$router->get('/admin', [AdminDashboardController::class, 'index']);
$router->get('/admin/pelanggan', [CustomerController::class, 'index']);
$router->get('/admin/pelanggan/{id}', [CustomerController::class, 'show']);
$router->post('/admin/pelanggan/{id}', [CustomerController::class, 'update']);
$router->post('/admin/pelanggan/{id}/status', [CustomerController::class, 'updateStatus']);
$router->post('/admin/pelanggan/{id}/mikrotik', [CustomerController::class, 'syncMikrotik']);
$router->post('/admin/pelanggan/{id}/mikrotik/hapus', [CustomerController::class, 'removeMikrotik']);
$router->post('/admin/pelanggan/{id}/password', [CustomerController::class, 'resetPassword']);

$router->get('/admin/paket', [PackageController::class, 'index']);
$router->get('/admin/paket/baru', [PackageController::class, 'create']);
$router->post('/admin/paket', [PackageController::class, 'store']);
$router->get('/admin/paket/{id}/edit', [PackageController::class, 'edit']);
$router->post('/admin/paket/{id}', [PackageController::class, 'update']);
$router->post('/admin/paket/{id}/toggle', [PackageController::class, 'toggle']);

$router->get('/admin/tagihan', [AdminInvoiceController::class, 'index']);
$router->get('/admin/tagihan/baru', [AdminInvoiceController::class, 'create']);
$router->post('/admin/tagihan', [AdminInvoiceController::class, 'store']);
$router->get('/admin/tagihan/{id}', [AdminInvoiceController::class, 'show']);
$router->get('/admin/tagihan/{id}/cetak', [AdminInvoiceController::class, 'printInvoice']);
$router->post('/admin/tagihan/{id}/tunai', [AdminInvoiceController::class, 'markCashPaid']);
$router->post('/admin/tagihan/{id}/whatsapp', [AdminInvoiceController::class, 'sendWhatsapp']);
$router->post('/admin/tagihan/{id}/batal', [AdminInvoiceController::class, 'cancel']);

$router->get('/admin/pembayaran', [AdminPaymentController::class, 'index']);
$router->get('/admin/pembayaran/{id}', [AdminPaymentController::class, 'show']);
$router->get('/admin/pembayaran/{id}/bukti', [AdminPaymentController::class, 'proof']);
$router->post('/admin/pembayaran/{id}/verifikasi', [AdminPaymentController::class, 'verify']);
$router->post('/admin/pembayaran/{id}/tolak', [AdminPaymentController::class, 'reject']);

$router->get('/admin/pengaturan', [SettingController::class, 'index']);
$router->post('/admin/pengaturan', [SettingController::class, 'update']);
$router->post('/admin/pengaturan/mikrotik/test', [SettingController::class, 'testMikrotik']);
$router->post('/admin/pengaturan/whatsapp/test', [SettingController::class, 'testWhatsapp']);
$router->get('/admin/laporan', [ReportController::class, 'index']);
$router->get('/admin/laporan/export', [ReportController::class, 'export']);
$router->get('/admin/aktivitas', [ActivityController::class, 'index']);
