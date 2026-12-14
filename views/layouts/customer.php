<?php
$companyName = (string) ($settings['company_name'] ?? config('name', 'NetBill'));
$displayName = (string) ($authUser['name'] ?? 'Pelanggan');
$customerStatus = (string) ($customer['status'] ?? 'pending');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; <?= e($companyName) ?></title>
    <meta name="theme-color" content="#0b1424">
    <link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar" data-sidebar>
        <a class="sidebar__brand" href="<?= e(url('/portal')) ?>">
            <span class="brand__mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M2.5 9a15 15 0 0 1 19 0"/>
                    <path d="M5.5 12.5a10.5 10.5 0 0 1 13 0"/>
                    <path d="M8.5 16a6 6 0 0 1 7 0"/>
                    <circle cx="12" cy="19" r="1.2" fill="currentColor" stroke="none"/>
                </svg>
            </span>
            <span><?= e($companyName) ?><small>Portal Pelanggan</small></span>
        </a>

        <div class="sidebar__label">Menu</div>
        <nav class="sidebar__nav" aria-label="Menu pelanggan">
            <a class="sidebar__link <?= is_path('/portal') && current_path() === '/portal' ? 'is-active' : '' ?>" href="<?= e(url('/portal')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'grid']); ?>
                Dashboard
            </a>
            <a class="sidebar__link <?= is_path('/portal/tagihan') ? 'is-active' : '' ?>" href="<?= e(url('/portal/tagihan')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'file']); ?>
                Tagihan
            </a>
            <a class="sidebar__link <?= is_path('/portal/pembayaran') || is_path('/pembayaran') ? 'is-active' : '' ?>" href="<?= e(url('/portal/pembayaran')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'card']); ?>
                Pembayaran
            </a>
            <a class="sidebar__link <?= is_path('/portal/profil') ? 'is-active' : '' ?>" href="<?= e(url('/portal/profil')) ?>">
                <?php $view->partial('partials/icon', ['name' => 'user']); ?>
                Profil Saya
            </a>
        </nav>

        <div class="sidebar__footer">
            <div class="sidebar__user">
                <span class="avatar"><?= e(initials($displayName)) ?></span>
                <div>
                    <strong><?= e($displayName) ?></strong>
                    <span><?= e($customer['customer_code'] ?? '') ?></span>
                </div>
            </div>
            <form method="post" action="<?= e(url('/logout')) ?>">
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
                <span class="badge badge--<?= e(status_class($customerStatus)) ?>"><?= e(status_label($customerStatus)) ?></span>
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
