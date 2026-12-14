<?php
$companyName = (string) ($settings['company_name'] ?? config('name', 'NetBill'));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; <?= e($companyName) ?></title>
    <meta name="theme-color" content="#2563eb">
    <link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
</head>
<body>
<div class="auth-page">
    <aside class="auth-side">
        <a class="brand" href="<?= e(url('/')) ?>">
            <span class="brand__mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M2.5 9a15 15 0 0 1 19 0"/>
                    <path d="M5.5 12.5a10.5 10.5 0 0 1 13 0"/>
                    <path d="M8.5 16a6 6 0 0 1 7 0"/>
                    <circle cx="12" cy="19" r="1.2" fill="currentColor" stroke="none"/>
                </svg>
            </span>
            <?= e($companyName) ?>
        </a>

        <div class="auth-side__content">
            <h1>Internet cepat.<br>Tagihan tanpa ribet.</h1>
            <p>Kelola langganan WiFi, pantau tagihan, dan bayar online dalam satu portal yang aman.</p>
            <ul class="auth-side__list">
                <li>Registrasi pelanggan baru secara online</li>
                <li>Tagihan bulanan otomatis dan transparan</li>
                <li>Pembayaran QRIS, e-wallet, virtual account, atau transfer bank</li>
                <li>Riwayat pembayaran tersimpan rapi</li>
            </ul>
        </div>

        <div class="auth-side__foot">
            &copy; <?= date('Y') ?> <?= e($companyName) ?>. Portal pelanggan aman.
        </div>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            <a class="auth-mobile-brand brand" href="<?= e(url('/')) ?>">
                <span class="brand__mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M2.5 9a15 15 0 0 1 19 0"/>
                        <path d="M5.5 12.5a10.5 10.5 0 0 1 13 0"/>
                        <path d="M8.5 16a6 6 0 0 1 7 0"/>
                        <circle cx="12" cy="19" r="1.2" fill="currentColor" stroke="none"/>
                    </svg>
                </span>
                <?= e($companyName) ?>
            </a>

            <?php $view->partial('partials/flash'); ?>

            <?= $content ?>
        </div>
    </main>
</div>

<script src="<?= e(asset('app.js')) ?>" defer></script>
</body>
</html>
