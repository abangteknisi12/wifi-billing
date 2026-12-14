<?php
$maxRevenue = max(1, (float) $maxRevenue);
$monthlyLabel = date('F Y');
$chartTotal = array_sum(array_map(static fn (array $item): float => (float) $item['amount'], $chart));
?>
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p>Ringkasan operasional layanan dan keuangan <?= e((string) ($settings['company_name'] ?? 'NetBill')) ?>.</p>
    </div>
    <div class="btn-group">
        <a class="btn btn-secondary" href="<?= e(url('/admin/laporan')) ?>">Lihat Laporan</a>
        <a class="btn btn-primary" href="<?= e(url('/admin/tagihan/baru')) ?>">Buat Tagihan</a>
    </div>
</div>

<?php if ((int) $stats['pending'] > 0 || (int) $stats['pending_verification'] > 0): ?>
    <div class="notice-strip notice-strip--warning">
        <span>Perlu perhatian:</span>
        <?php if ((int) $stats['pending'] > 0): ?>
            <strong><?= (int) $stats['pending'] ?> pelanggan baru</strong> menunggu aktivasi.
        <?php endif; ?>
        <?php if ((int) $stats['pending_verification'] > 0): ?>
            <strong><?= (int) $stats['pending_verification'] ?> bukti pembayaran</strong> menunggu verifikasi.
            <form method="get" action="<?= e(url('/admin/pembayaran')) ?>">
                <input type="hidden" name="status" value="pending">
                <button class="btn btn-secondary btn-sm" type="submit">Verifikasi</button>
            </form>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-card__icon">👥</div>
        <div class="stat-card__label">Pelanggan aktif</div>
        <div class="stat-card__value"><?= number_format((int) $stats['active'], 0, ',', '.') ?></div>
        <div class="stat-card__meta"><?= (int) $stats['packages'] ?> paket aktif tersedia</div>
    </div>
    <div class="stat-card stat-card--success">
        <div class="stat-card__icon">Rp</div>
        <div class="stat-card__label">Pendapatan bulan ini</div>
        <div class="stat-card__value"><?= money($stats['revenue_month']) ?></div>
        <div class="stat-card__meta">Potensi <?= money($stats['potential']) ?> / bulan</div>
    </div>
    <div class="stat-card stat-card--warning">
        <div class="stat-card__icon">!</div>
        <div class="stat-card__label">Tagihan belum dibayar</div>
        <div class="stat-card__value"><?= money($stats['unpaid_total']) ?></div>
        <div class="stat-card__meta"><?= (int) $stats['unpaid_count'] ?> tagihan terbuka</div>
    </div>
    <div class="stat-card stat-card--danger">
        <div class="stat-card__icon">⏻</div>
        <div class="stat-card__label">Pelanggan ditangguhkan</div>
        <div class="stat-card__value"><?= (int) $stats['suspended'] ?></div>
        <div class="stat-card__meta"><?= (int) $stats['pending'] ?> pendaftaran menunggu</div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="card">
        <div class="card__head">
            <div>
                <h2>Pendapatan 6 bulan terakhir</h2>
                <span class="tiny muted">Total <?= money($chartTotal) ?></span>
            </div>
            <span class="chip"><?= e($monthlyLabel) ?></span>
        </div>
        <div class="card__body">
            <div class="chart" role="img" aria-label="Grafik pendapatan bulanan">
                <?php foreach ($chart as $item): ?>
                    <?php $height = (float) $item['amount'] > 0 ? max(4, ((float) $item['amount'] / $maxRevenue) * 100) : 4; ?>
                    <div class="chart__col">
                        <span class="chart__value"><?= (float) $item['amount'] > 0 ? money($item['amount']) : '-' ?></span>
                        <div class="chart__bar-wrap">
                            <div class="chart__bar" data-value="<?= (float) $item['amount'] ?>" style="height: <?= number_format($height, 1, '.', '') ?>%;"></div>
                        </div>
                        <span class="chart__label"><?= e($item['label']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <h2>Aksi cepat</h2>
        </div>
        <div class="card__body">
            <div class="quick-actions">
                <a class="quick-action" href="<?= e(url('/admin/pelanggan')) ?>">Kelola pelanggan <span>Data &amp; status layanan</span></a>
                <a class="quick-action" href="<?= e(url('/admin/tagihan')) ?>">Tagihan <span>Cari &amp; tindak lanjuti</span></a>
                <a class="quick-action" href="<?= e(url('/admin/pembayaran')) ?>">Pembayaran <span>Verifikasi bukti transfer</span></a>
                <a class="quick-action" href="<?= e(url('/admin/paket')) ?>">Paket internet <span>Harga &amp; kecepatan</span></a>
            </div>
        </div>
        <div class="card__head"><h2>Log aktivitas terakhir</h2></div>
        <div class="card__body">
            <?php if ($activities === []): ?>
                <p class="muted small mb-0">Belum ada aktivitas.</p>
            <?php else: ?>
                <div class="list">
                    <?php foreach ($activities as $activity): ?>
                        <div class="list-item">
                            <div class="list-item__main">
                                <strong><?= e($activity['description']) ?></strong>
                                <span><?= e($activity['user_name'] ?? 'Sistem') ?> &middot; <?= e(format_date($activity['created_at'], true)) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="admin-grid">
    <div class="card">
        <div class="card__head">
            <h2>Tagihan terbaru</h2>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/tagihan')) ?>">Semua tagihan</a>
        </div>
        <?php if ($recentInvoices === []): ?>
            <div class="empty-state" style="padding: 1.5rem;">
                <p class="mb-0">Belum ada tagihan.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table--compact">
                    <thead>
                        <tr>
                            <th>Tagihan</th>
                            <th>Pelanggan</th>
                            <th>Jatuh tempo</th>
                            <th>Total</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentInvoices as $invoice): ?>
                            <tr>
                                <td>
                                    <a class="cell-title" href="<?= e(url('/admin/tagihan/' . $invoice['id'])) ?>"><?= e($invoice['invoice_number']) ?></a>
                                    <div class="cell-sub"><?= e(invoice_type_label($invoice['type'])) ?></div>
                                </td>
                                <td>
                                    <?= e($invoice['customer_name']) ?>
                                    <div class="cell-sub"><?= e($invoice['customer_code']) ?></div>
                                </td>
                                <td><?= e(format_date($invoice['due_date'])) ?></td>
                                <td class="strong"><?= money($invoice['total']) ?></td>
                                <td><span class="badge badge--<?= e(status_class($invoice['status'])) ?>"><?= e(status_label($invoice['status'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card__head">
            <h2>Bukti menunggu verifikasi</h2>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/pembayaran?status=pending')) ?>">Lihat</a>
        </div>
        <div class="card__body">
            <?php if ($pendingProofs === []): ?>
                <div class="empty-state" style="padding: 1rem;">
                    <div class="empty-state__icon" style="background: var(--success-soft); color: var(--success);">✓</div>
                    <h3>Tidak ada antrean</h3>
                    <p>Semua bukti pembayaran sudah diverifikasi.</p>
                </div>
            <?php else: ?>
                <div class="list">
                    <?php foreach ($pendingProofs as $payment): ?>
                        <div class="list-item">
                            <div class="list-item__main">
                                <strong><a href="<?= e(url('/admin/pembayaran/' . $payment['id'])) ?>"><?= e($payment['payment_code']) ?></a></strong>
                                <span><?= e($payment['customer_name']) ?> &middot; <?= e($payment['invoice_number']) ?></span>
                            </div>
                            <div class="list-item__side">
                                <?= money($payment['amount']) ?>
                                <span><?= e(format_date($payment['created_at'], true)) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="admin-grid">
    <div class="card">
        <div class="card__head">
            <h2>Pelanggan terbaru</h2>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/pelanggan')) ?>">Semua pelanggan</a>
        </div>
        <?php if ($recentCustomers === []): ?>
            <div class="empty-state" style="padding: 1.5rem;"><p class="mb-0">Belum ada pelanggan.</p></div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table--compact">
                    <thead>
                        <tr>
                            <th>Pelanggan</th>
                            <th>Paket</th>
                            <th>Status</th>
                            <th>Bergabung</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentCustomers as $customer): ?>
                            <tr>
                                <td>
                                    <a class="cell-title" href="<?= e(url('/admin/pelanggan/' . $customer['id'])) ?>"><?= e($customer['name']) ?></a>
                                    <div class="cell-sub"><?= e($customer['customer_code']) ?></div>
                                </td>
                                <td><?= e($customer['package_name'] ?? '-') ?></td>
                                <td><span class="badge badge--<?= e(status_class($customer['status'])) ?>"><?= e(status_label($customer['status'])) ?></span></td>
                                <td><?= e(format_date($customer['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card__head">
            <h2>Tagihan terlambat</h2>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/tagihan?status=unpaid')) ?>">Lihat</a>
        </div>
        <div class="card__body">
            <?php if ($overdue === []): ?>
                <div class="empty-state" style="padding: 1rem;">
                    <div class="empty-state__icon" style="background: var(--success-soft); color: var(--success);">✓</div>
                    <h3>Tidak ada tunggakan</h3>
                    <p>Semua tagihan jatuh tempo sudah dibayar.</p>
                </div>
            <?php else: ?>
                <div class="list">
                    <?php foreach ($overdue as $invoice): ?>
                        <div class="list-item">
                            <div class="list-item__main">
                                <strong><a href="<?= e(url('/admin/tagihan/' . $invoice['id'])) ?>"><?= e($invoice['invoice_number']) ?></a></strong>
                                <span><?= e($invoice['customer_name']) ?> &middot; jatuh tempo <?= e(format_date($invoice['due_date'])) ?></span>
                            </div>
                            <div class="list-item__side text-danger">
                                <?= money($invoice['total']) ?>
                                <span><?= e($invoice['customer_code']) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
