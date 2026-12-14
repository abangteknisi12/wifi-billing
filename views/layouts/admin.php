<?php
$companyName = (string) ($settings['company_name'] ?? config('name', 'NetBill'));
$displayName = (string) ($authUser['name'] ?? 'Administrator');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; <?= e($companyName) ?> Admin</title>
    <meta name="theme-color" content="#0b1424">
    <link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" data-sidebar>
        <a class="sidebar__brand" href="<?= e(url('/admin')) ?>">
            <span class="brand__mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M2.5 9a15 15 0 0 1 19 0"/>
                    <path d="M5.5 12.5a10.5 10.5 0 0 1 13 0"/>
                    <path d="M8.5 16a6 6 0 0 1 7 0"/>
                    <circle cx="12" cy="19" r="1.2" fill="currentColor" stroke="none"/>
                </svg>
            </span>
            <span><?= e($companyName) ?><small>Panel Admin</small></span>
        </a>

        <div class="sidebar__label">Utama</div>
        <nav class="sidebar__nav" aria-label="Menu admin">
            <a class="sidebar__link <?= current_path() === '/admin' ? 'is-active' : '' ?>" href="<?= e(url('/admin')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'grid']); ?>
                Dashboard
            </a>
            <a class="sidebar__link <?= is_path('/admin/pelanggan') ? 'is-active' : '' ?>" href="<?= e(url('/admin/pelanggan')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'users']); ?>
                Pelanggan
            </a>
            <a class="sidebar__link <?= is_path('/admin/paket') ? 'is-active' : '' ?>" href="<?= e(url('/admin/paket')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'box']); ?>
                Paket Internet
            </a>
        </nav>

        <div class="sidebar__label">Keuangan</div>
        <nav class="sidebar__nav" aria-label="Menu keuangan">
            <a class="sidebar__link <?= is_path('/admin/tagihan') ? 'is-active' : '' ?>" href="<?= e(url('/admin/tagihan')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'file']); ?>
                Tagihan
            </a>
            <a class="sidebar__link <?= is_path('/admin/pembayaran') ? 'is-active' : '' ?>" href="<?= e(url('/admin/pembayaran')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'card']); ?>
                Pembayaran
                <?php if (($pendingVerificationCount ?? 0) > 0): ?>
                    <span class="count"><?= (int) $pendingVerificationCount ?></span>
                <?php endif; ?>
            </a>
            <a class="sidebar__link <?= is_path('/admin/laporan') ? 'is-active' : '' ?>" href="<?= e(url('/admin/laporan')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'chart']); ?>
                Laporan
            </a>
        </nav>

        <div class="sidebar__label">Sistem</div>
        <nav class="sidebar__nav" aria-label="Menu sistem">
            <a class="sidebar__link <?= is_path('/admin/pengaturan') ? 'is-active' : '' ?>" href="<?= e(url('/admin/pengaturan')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'settings']); ?>
                Pengaturan
            </a>
            <a class="sidebar__link <?= is_path('/admin/aktivitas') ? 'is-active' : '' ?>" href="<?= e(url('/admin/aktivitas')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'activity']); ?>
                Log Aktivitas
            </a>
        </nav>

        <div class="sidebar__footer">
            <div class="sidebar__user">
                <span class="avatar"><?= e(initials($displayName)) ?></span>
                <div>
                    <strong><?= e($displayName) ?></strong>
                    <span>Administrator</span>
                </div>
            </div>
            <form method="post" action="<?= e(url('/admin/logout')) ?>">
                <?= csrf_field() ?>
                <button class="sidebar__logout" type="submit">
                    <?php $view->partial('partials/icon', ['name' => 'logout']); ?>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="sidebar-overlay" data-sidebar-overlay></div>

    <div class="app-main">
        <header class="topbar">
            <button class="topbar__toggle" type="button" data-sidebar-toggle aria-label="Buka menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            <h1 class="topbar__title"><?= e($pageTitle) ?></h1>
            <div class="topbar__right">
                <a class="btn btn-secondary btn-sm" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Lihat Website</a>
                <span class="topbar__user">
                    <span class="avatar avatar--sm"><?= e(initials($displayName)) ?></span>
                    <span><?= e($displayName) ?></span>
                </span>
            </div>
        </header>

        <main class="content">
            <?php $view->partial('partials/flash'); ?>
            <?= $content ?>
        </main>
    </div>
</div>

<script src="<?= e(asset('app.js')) ?>" defer></script>
</body>
</html>
