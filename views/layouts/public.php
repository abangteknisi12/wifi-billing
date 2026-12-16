<?php
$companyName = (string) ($settings['company_name'] ?? config('name', 'NetBill'));
$tagline = (string) ($settings['company_tagline'] ?? '');
$phone = (string) ($settings['company_phone'] ?? '');
$email = (string) ($settings['company_email'] ?? '');
$address = (string) ($settings['company_address'] ?? '');
$supportWebsite = (string) ($settings['support_website'] ?? '');
$supportWhatsapp = (string) ($settings['support_whatsapp'] ?? '');
$supportCs = (string) ($settings['support_cs'] ?? '');
$flashes = flash_messages();
$errors = validation_errors();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> &middot; <?= e($companyName) ?></title>
    <meta name="description" content="<?= e($tagline !== '' ? $tagline : 'Layanan internet rumah dengan pendaftaran dan pembayaran tagihan online.') ?>">
    <meta name="theme-color" content="#2563eb">
    <link rel="icon" href="<?= e(asset('favicon.svg')) ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= e(asset('app.css')) ?>">
</head>
<body>
<nav class="site-nav" data-site-nav>
    <div class="container site-nav__inner">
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

        <div class="site-nav__links">
            <a href="<?= e(url('/')) ?>">Beranda</a>
            <a href="<?= e(url('/#paket')) ?>">Paket</a>
            <a href="<?= e(url('/#cara')) ?>">Cara Berlangganan</a>
            <a href="<?= e(url('/#faq')) ?>">FAQ</a>
        </div>

        <div class="site-nav__actions">
            <?php if ($authUser !== null): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url($authUser['role'] === 'admin' ? '/admin' : '/portal')) ?>">Buka Panel</a>
            <?php else: ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/login')) ?>">Masuk</a>
            <?php endif; ?>
            <a class="btn btn-primary btn-sm" href="<?= e(url('/daftar')) ?>">Daftar Sekarang</a>
            <button class="nav-toggle" type="button" data-nav-toggle aria-label="Buka menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</nav>

<?php if ($flashes !== [] || $errors !== []): ?>
    <div class="container mt-2">
        <?php $view->partial('partials/flash'); ?>
    </div>
<?php endif; ?>

<main>
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="site-footer__grid">
            <div>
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
                <p><?= e($tagline !== '' ? $tagline : 'Internet cepat, tagihan mudah. Daftar dan bayar tagihan kapan saja dari mana saja.') ?></p>
                <?php if ($address !== ''): ?>
                    <p class="small"><?= e($address) ?></p>
                <?php endif; ?>
            </div>
            <div>
                <h4>Layanan</h4>
                <ul>
                    <li><a href="<?= e(url('/#paket')) ?>">Paket internet</a></li>
                    <li><a href="<?= e(url('/daftar')) ?>">Pendaftaran online</a></li>
                    <li><a href="<?= e(url('/login')) ?>">Cek &amp; bayar tagihan</a></li>
                    <li><a href="<?= e(url('/#cara')) ?>">Cara berlangganan</a></li>
                </ul>
            </div>
            <div>
                <h4>Hubungi Kami</h4>
                <ul>
                    <?php $waNumber = $supportWhatsapp !== '' ? $supportWhatsapp : $phone; ?>
                    <?php if ($waNumber !== ''): ?>
                        <li><a href="<?= e(wa_link($waNumber)) ?>" rel="noopener">WhatsApp: <?= e($waNumber) ?></a></li>
                    <?php endif; ?>
                    <?php if ($supportCs !== ''): ?>
                        <li><a href="<?= e(wa_link($supportCs)) ?>" rel="noopener">CS: <?= e($supportCs) ?></a></li>
                    <?php endif; ?>
                    <?php if ($supportWebsite !== '' && preg_match('~^https?://~i', $supportWebsite)): ?>
                        <li><a href="<?= e($supportWebsite) ?>" target="_blank" rel="noopener"><?= e((string) preg_replace('~^https?://~i', '', rtrim($supportWebsite, '/'))) ?></a></li>
                    <?php endif; ?>
                    <?php if ($email !== ''): ?>
                        <li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
                    <?php endif; ?>
                    <li><a href="<?= e(url('/admin/login')) ?>">Login admin</a></li>
                </ul>
            </div>
        </div>
        <div class="site-footer__bottom">
            <span>&copy; <?= date('Y') ?> <?= e($companyName) ?>. Seluruh hak dilindungi.</span>
            <span>Registrasi online &middot; Pembayaran online &middot; Tagihan otomatis</span>
        </div>
    </div>
</footer>

<script src="<?= e(asset('app.js')) ?>" defer></script>
</body>
</html>
