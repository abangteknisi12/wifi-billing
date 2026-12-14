<?php
$companyName = (string) ($settings['company_name'] ?? config('name', 'NetBill'));
$address = (string) ($settings['company_address'] ?? '');
$phone = (string) ($settings['company_phone'] ?? '');
$email = (string) ($settings['company_email'] ?? '');
$backUrl = (string) ($backUrl ?? '/portal/tagihan');
$backLabel = (string) ($backLabel ?? 'Kembali');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; <?= e($companyName) ?></title>
    <link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
</head>
<body class="print-page">
<div class="print-toolbar">
    <a class="btn btn-secondary btn-sm" href="<?= e(url($backUrl)) ?>">&larr; <?= e($backLabel) ?></a>
    <button class="btn btn-primary btn-sm" type="button" data-print>Cetak / Simpan PDF</button>
</div>

<div class="print-sheet">
    <div class="print-head">
        <div class="print-brand">
            <span class="print-brand__mark"><?= e(initials($companyName)) ?></span>
            <div>
                <h1><?= e($companyName) ?></h1>
                <p><?= e($address) ?><?= $phone !== '' ? ' &middot; ' . e($phone) : '' ?><?= $email !== '' ? ' &middot; ' . e($email) : '' ?></p>
            </div>
        </div>
        <div class="print-title">
            <h2><?= ($invoice['status'] ?? '') === 'paid' ? 'Kwitansi' : 'Tagihan' ?></h2>
            <p><?= e($invoice['invoice_number'] ?? '') ?></p>
            <p>Tanggal: <?= e(format_date($invoice['created_at'] ?? null)) ?></p>
        </div>
    </div>

    <?= $content ?>

    <div class="print-note">
        Dokumen ini dibuat secara otomatis oleh sistem billing <?= e($companyName) ?>.
        Pembayaran sah apabila tercatat pada sistem. Simpan dokumen ini sebagai bukti transaksi.
    </div>
</div>

<script src="<?= e(asset('app.js')) ?>" defer></script>
</body>
</html>
