<?php
$activeCount = count(array_filter($packages, static fn (array $package): bool => (int) $package['is_active'] === 1));
?>
<div class="page-head">
    <div>
        <h1>Paket Internet</h1>
        <p>Atur paket, harga, kecepatan, dan fitur yang tampil di website.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('/admin/paket/baru')) ?>">Tambah Paket</a>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-card__icon">📦</div>
        <div class="stat-card__label">Total paket</div>
        <div class="stat-card__value"><?= count($packages) ?></div>
        <div class="stat-card__meta">Semua paket di database</div>
    </div>
    <div class="stat-card stat-card--success">
        <div class="stat-card__icon">✓</div>
        <div class="stat-card__label">Paket aktif</div>
        <div class="stat-card__value"><?= $activeCount ?></div>
        <div class="stat-card__meta">Tampil di halaman pendaftaran</div>
    </div>
    <div class="stat-card">
        <div class="stat-card__icon">Rp</div>
        <div class="stat-card__label">Harga terendah</div>
        <div class="stat-card__value" style="font-size: 1.2rem;">
            <?= $packages !== [] ? money(min(array_map(static fn (array $p): float => (float) $p['price'], $packages))) : '-' ?>
        </div>
        <div class="stat-card__meta">Per bulan</div>
    </div>
    <div class="stat-card stat-card--warning">
        <div class="stat-card__icon">⚡</div>
        <div class="stat-card__label">Kecepatan tertinggi</div>
        <div class="stat-card__value"><?= $packages !== [] ? max(array_map(static fn (array $p): int => (int) $p['speed_mbps'], $packages)) : '-' ?> <small>Mbps</small></div>
        <div class="stat-card__meta">Dari seluruh paket</div>
    </div>
</div>

<div class="card">
    <div class="card__head">
        <h2>Daftar paket</h2>
        <span class="chip"><?= count($packages) ?> paket</span>
    </div>
    <?php if ($packages === []): ?>
        <div class="empty-state">
            <div class="empty-state__icon">📦</div>
            <h3>Belum ada paket</h3>
            <p>Tambahkan paket pertama agar pelanggan dapat mendaftar secara online.</p>
            <a class="btn btn-primary mt-2" href="<?= e(url('/admin/paket/baru')) ?>">Tambah Paket</a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Paket</th>
                        <th>Kecepatan</th>
                        <th>Harga</th>
                        <th>Fitur</th>
                        <th>Urutan</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($packages as $package): ?>
                        <?php $features = feature_list($package['features'] ?? null); ?>
                        <tr>
                            <td>
                                <span class="cell-title"><?= e($package['name']) ?></span>
                                <div class="cell-sub"><?= e($package['description'] ?: 'Tanpa deskripsi') ?></div>
                            </td>
                            <td><?= (int) $package['speed_mbps'] ?> Mbps</td>
                            <td class="strong"><?= money($package['price']) ?><div class="cell-sub">/ bulan</div></td>
                            <td>
                                <?php if ($features === []): ?>
                                    <span class="muted">-</span>
                                <?php else: ?>
                                    <span class="cell-sub"><?= count($features) ?> fitur</span>
                                <?php endif; ?>
                            </td>
                            <td><?= (int) $package['sort_order'] ?></td>
                            <td>
                                <span class="badge badge--<?= (int) $package['is_active'] === 1 ? 'success' : 'neutral' ?>">
                                    <?= (int) $package['is_active'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                                </span>
                            </td>
                            <td class="cell-actions">
                                <div class="action-row" style="justify-content: flex-end;">
                                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/paket/' . $package['id'] . '/edit')) ?>">Edit</a>
                                    <form method="post" action="<?= e(url('/admin/paket/' . $package['id'] . '/toggle')) ?>" data-confirm="<?= (int) $package['is_active'] === 1 ? 'Nonaktifkan paket ini?' : 'Aktifkan paket ini?' ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-ghost btn-sm" type="submit"><?= (int) $package['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
