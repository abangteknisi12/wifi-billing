<?php
$status = (int) ($status ?? 500);
$details = $details ?? null;
?>
<section class="section">
    <div class="container">
        <div class="card" style="max-width: 640px; margin: 0 auto; text-align: center;">
            <div class="card__body" style="padding: 3rem 1.5rem;">
                <div class="empty-state__icon" style="width: 68px; height: 68px; font-size: 24px;"><?= e((string) $status) ?></div>
                <h1 style="font-size: 1.6rem; margin-bottom: .5rem;"><?= $status === 404 ? 'Halaman tidak ditemukan' : ($status === 403 ? 'Akses ditolak' : ($status === 419 ? 'Sesi kedaluwarsa' : 'Terjadi kesalahan')) ?></h1>
                <p class="muted" style="max-width: 480px; margin: 0 auto 1.5rem;"><?= e($message) ?></p>

                <?php if ($details !== null): ?>
                    <div class="alert alert--danger" style="text-align: left; overflow-wrap: anywhere;">
                        <p><?= e($details) ?></p>
                    </div>
                <?php endif; ?>

                <div class="btn-group" style="justify-content: center;">
                    <a class="btn btn-primary" href="<?= e(url('/')) ?>">Kembali ke Beranda</a>
                    <a class="btn btn-secondary" href="<?= e(url('/login')) ?>">Masuk Portal</a>
                </div>
            </div>
        </div>
    </div>
</section>
