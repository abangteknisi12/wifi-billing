<?php
$roleLabels = ['admin' => 'Admin', 'customer' => 'Pelanggan'];
?>
<div class="page-head">
    <div>
        <h1>Log Aktivitas</h1>
        <p>Jejak audit aktivitas admin, pelanggan, dan proses otomatis sistem.</p>
    </div>
    <span class="chip"><?= number_format((int) $activities['total'], 0, ',', '.') ?> entri</span>
</div>

<div class="card">
    <div class="card__head">
        <h2>Riwayat terbaru</h2>
        <span class="tiny muted">Diurutkan dari yang paling baru</span>
    </div>
    <?php if ($activities['items'] === []): ?>
        <div class="empty-state">
            <div class="empty-state__icon">📋</div>
            <h3>Belum ada aktivitas</h3>
            <p>Log akan terisi otomatis saat ada aktivitas login, pendaftaran, tagihan, atau pembayaran.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aktor</th>
                        <th>Aksi</th>
                        <th>Deskripsi</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($activities['items'] as $activity): ?>
                        <tr>
                            <td class="nowrap"><?= e(format_date($activity['created_at'], true)) ?></td>
                            <td>
                                <?= e($activity['user_name'] ?? 'Sistem') ?>
                                <div class="cell-sub"><?= e($roleLabels[$activity['user_role'] ?? ''] ?? 'Otomatis') ?></div>
                            </td>
                            <td><span class="badge badge--neutral"><?= e(str_replace('_', ' ', (string) $activity['action'])) ?></span></td>
                            <td><?= e($activity['description']) ?></td>
                            <td class="tiny muted"><?= e($activity['ip_address'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card__foot"><?php $paginator = $activities; $view->partial('partials/pagination'); ?></div>
    <?php endif; ?>
</div>
