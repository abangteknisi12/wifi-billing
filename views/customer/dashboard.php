<?php
$status = (string) $customer['status'];
$packageName = (string) ($customer['package_name'] ?? '-');
$speed = (int) ($customer['speed_mbps'] ?? 0);
$hasUnpaid = $unpaid !== [];
?>
<div class="page-head">
    <div>
        <h1>Halo, <?= e(explode(' ', (string) $user['name'])[0]) ?> 👋</h1>
        <p>Berikut ringkasan layanan dan tagihan WiFi Anda.</p>
    </div>
    <a class="btn btn-secondary" href="<?= e(url('/portal/tagihan')) ?>">Lihat Semua Tagihan</a>
</div>

<?php if ($status === 'pending'): ?>
    <div class="alert alert--warning">
        <span class="alert__icon">!</span>
        <p>
            Pendaftaran Anda sedang menunggu pembayaran/aktivasi.
            <?php if ($nextInvoice !== null): ?>
                Selesaikan pembayaran tagihan instalasi untuk mengaktifkan layanan.
            <?php else: ?>
                Admin akan segera memproses pendaftaran Anda.
            <?php endif; ?>
        </p>
    </div>
<?php elseif ($status === 'suspended'): ?>
    <div class="alert alert--danger">
        <span class="alert__icon">!</span>
        <p>Layanan Anda ditangguhkan sementara karena tagihan melewati jatuh tempo. Bayar tagihan untuk mengaktifkan kembali layanan.</p>
    </div>
<?php elseif ($status === 'inactive'): ?>
    <div class="alert alert--info">
        <span class="alert__icon">i</span>
        <p>Layanan Anda sedang nonaktif. Hubungi admin untuk informasi lebih lanjut.</p>
    </div>
<?php endif; ?>

<div class="plan-banner">
    <div>
        <div class="plan-banner__label">Paket aktif</div>
        <h2><?= e($packageName) ?> <?= $speed > 0 ? '&middot; ' . $speed . ' Mbps' : '' ?></h2>
        <p>Kode pelanggan <strong><?= e($customer['customer_code']) ?></strong> &middot; Status <strong><?= e(status_label($status)) ?></strong></p>
    </div>
    <div class="plan-banner__right">
        <div class="plan-banner__stat">
            <span>Tanggal tagihan</span>
            <strong>Setiap tanggal <?= (int) $customer['billing_day'] ?></strong>
        </div>
        <div class="plan-banner__stat">
            <span>Tagihan berikutnya</span>
            <strong><?= e(format_date($customer['next_invoice_date'] ?? null)) ?></strong>
        </div>
    </div>
</div>

<?php if ($nextInvoice !== null): ?>
    <div class="due-card">
        <div>
            <div class="due-card__label">Tagihan perlu dibayar</div>
            <h2><?= money($nextInvoice['total']) ?></h2>
            <p>
                <?= e($nextInvoice['invoice_number']) ?> &middot;
                jatuh tempo <?= e(format_date($nextInvoice['due_date'])) ?>
                <?php if (is_overdue($nextInvoice)): ?>
                    &middot; <span class="text-danger strong">terlambat</span>
                <?php endif; ?>
                <?php if (count($unpaid) > 1): ?>
                    &middot; <?= count($unpaid) ?> tagihan belum dibayar (total <?= money($unpaidTotal) ?>)
                <?php endif; ?>
            </p>
        </div>
        <div class="due-card__actions">
            <a class="btn btn-primary" href="<?= e(url('/portal/tagihan/' . $nextInvoice['id'])) ?>">Bayar Sekarang</a>
            <a class="btn btn-secondary" href="<?= e(url('/portal/tagihan')) ?>">Rincian</a>
        </div>
    </div>
<?php else: ?>
    <div class="due-card due-card--clear">
        <div>
            <div class="due-card__label">Semua tagihan lunas</div>
            <h2>Tidak ada tagihan tertunggak</h2>
            <p>Terima kasih! Layanan Anda dalam kondisi baik.</p>
        </div>
        <div class="due-card__actions">
            <a class="btn btn-secondary" href="<?= e(url('/portal/pembayaran')) ?>">Riwayat Pembayaran</a>
        </div>
    </div>
<?php endif; ?>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-card__icon">Rp</div>
        <div class="stat-card__label">Total belum dibayar</div>
        <div class="stat-card__value"><?= money($unpaidTotal) ?></div>
        <div class="stat-card__meta"><?= count($unpaid) ?> tagihan terbuka</div>
    </div>
    <div class="stat-card stat-card--success">
        <div class="stat-card__icon">✓</div>
        <div class="stat-card__label">Status layanan</div>
        <div class="stat-card__value" style="font-size: 1.25rem;"><?= e(status_label($status)) ?></div>
        <div class="stat-card__meta"><?= e($packageName) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-card__icon">%</div>
        <div class="stat-card__label">Kecepatan paket</div>
        <div class="stat-card__value"><?= $speed > 0 ? $speed : '-' ?> <small>Mbps</small></div>
        <div class="stat-card__meta">Sesuai paket terpasang</div>
    </div>
    <div class="stat-card stat-card--warning">
        <div class="stat-card__icon">!</div>
        <div class="stat-card__label">Jatuh tempo berikutnya</div>
        <div class="stat-card__value" style="font-size: 1.1rem;"><?= e(format_date($customer['next_invoice_date'] ?? null)) ?></div>
        <div class="stat-card__meta">Tanggal <?= (int) $customer['billing_day'] ?> setiap bulan</div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="card">
        <div class="card__head">
            <h2>Tagihan terbaru</h2>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/portal/tagihan')) ?>">Lihat semua</a>
        </div>
        <?php if ($recentInvoices === []): ?>
            <div class="empty-state">
                <div class="empty-state__icon">Rp</div>
                <h3>Belum ada tagihan</h3>
                <p>Tagihan akan muncul di sini setelah layanan aktif.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table table--compact">
                    <thead>
                        <tr>
                            <th>Tagihan</th>
                            <th>Jatuh tempo</th>
                            <th>Nominal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentInvoices as $invoice): ?>
                            <tr>
                                <td>
                                    <a class="cell-title" href="<?= e(url('/portal/tagihan/' . $invoice['id'])) ?>"><?= e($invoice['invoice_number']) ?></a>
                                    <div class="cell-sub"><?= e(invoice_type_label($invoice['type'])) ?><?= $invoice['period'] !== null ? ' &middot; ' . e(format_period($invoice['period'])) : '' ?></div>
                                </td>
                                <td><?= e(format_date($invoice['due_date'])) ?></td>
                                <td class="strong"><?= money($invoice['total']) ?></td>
                                <td>
                                    <span class="badge badge--<?= e(status_class($invoice['status'])) ?>"><?= e(status_label($invoice['status'])) ?></span>
                                    <?php if (is_overdue($invoice)): ?>
                                        <div class="cell-sub text-danger">Terlambat</div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card__head">
            <h2>Pembayaran terakhir</h2>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/portal/pembayaran')) ?>">Lihat semua</a>
        </div>
        <div class="card__body">
            <?php if ($recentPayments === []): ?>
                <div class="empty-state" style="padding: 1rem;">
                    <div class="empty-state__icon">✓</div>
                    <h3>Belum ada pembayaran</h3>
                    <p>Riwayat pembayaran Anda akan tampil di sini.</p>
                </div>
            <?php else: ?>
                <div class="list">
                    <?php foreach ($recentPayments as $payment): ?>
                        <div class="list-item">
                            <div class="list-item__main">
                                <strong><a href="<?= e(url('/portal/pembayaran/' . $payment['id'])) ?>"><?= e($payment['payment_code']) ?></a></strong>
                                <span><?= e(format_date($payment['created_at'], true)) ?> &middot; <?= e(provider_label($payment['provider'])) ?></span>
                            </div>
                            <div class="list-item__side">
                                <?= money($payment['amount']) ?>
                                <span class="badge badge--<?= e(status_class($payment['status'])) ?>"><?= e(status_label($payment['status'])) ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="card__foot">
            <div class="quick-actions">
                <a class="quick-action" href="<?= e(url('/portal/tagihan')) ?>">Bayar tagihan <span>Cek tagihan terbuka</span></a>
                <a class="quick-action" href="<?= e(url('/portal/profil')) ?>">Perbarui profil <span>Alamat &amp; kontak</span></a>
            </div>
        </div>
    </div>
</div>
