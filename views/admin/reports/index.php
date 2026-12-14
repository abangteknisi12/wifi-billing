<?php
$type = (string) ($_GET['type'] ?? 'payments');
?>
<div class="page-head">
    <div>
        <h1>Laporan</h1>
        <p>Rekap tagihan dan pembayaran <?= e(format_period($month)) ?>.</p>
    </div>
    <div class="btn-group">
        <a class="btn btn-secondary" href="<?= e(url('/admin/laporan/export?type=invoices&month=' . $month)) ?>">Ekspor Tagihan CSV</a>
        <a class="btn btn-primary" href="<?= e(url('/admin/laporan/export?type=payments&month=' . $month)) ?>">Ekspor Pembayaran CSV</a>
    </div>
</div>

<div class="card mb-2">
    <form class="filters" method="get" action="<?= e(url('/admin/laporan')) ?>">
        <label class="tiny strong" for="month">Bulan laporan</label>
        <input class="input" id="month" name="month" type="month" value="<?= e($month) ?>" data-auto-submit>
        <button class="btn btn-secondary btn-sm" type="submit">Tampilkan</button>
        <span class="pagination__info">Data berdasarkan jatuh tempo tagihan &amp; tanggal pembayaran</span>
    </form>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-card__icon">📄</div>
        <div class="stat-card__label">Tagihan bulan ini</div>
        <div class="stat-card__value"><?= number_format((int) $invoiceSummary['count'], 0, ',', '.') ?></div>
        <div class="stat-card__meta">Nilai <?= money($invoiceSummary['total']) ?></div>
    </div>
    <div class="stat-card stat-card--success">
        <div class="stat-card__icon">✓</div>
        <div class="stat-card__label">Tagihan lunas</div>
        <div class="stat-card__value"><?= number_format((int) $invoiceSummary['paid'], 0, ',', '.') ?></div>
        <div class="stat-card__meta"><?= money($invoiceSummary['paid_total']) ?></div>
    </div>
    <div class="stat-card stat-card--warning">
        <div class="stat-card__icon">!</div>
        <div class="stat-card__label">Belum dibayar</div>
        <div class="stat-card__value"><?= number_format((int) $invoiceSummary['unpaid'], 0, ',', '.') ?></div>
        <div class="stat-card__meta"><?= money($invoiceSummary['unpaid_total']) ?></div>
    </div>
    <div class="stat-card stat-card--success">
        <div class="stat-card__icon">Rp</div>
        <div class="stat-card__label">Penerimaan terverifikasi</div>
        <div class="stat-card__value"><?= money($paymentSummary['total_paid']) ?></div>
        <div class="stat-card__meta"><?= (int) $paymentSummary['paid'] ?> dari <?= (int) $paymentSummary['count'] ?> transaksi</div>
    </div>
</div>

<div class="admin-grid">
    <div class="card">
        <div class="card__head">
            <h2>Rekap 12 bulan terakhir</h2>
            <span class="chip">Tagihan vs pembayaran</span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th class="text-right">Tagihan</th>
                        <th class="text-right">Lunas</th>
                        <th class="text-right">Tertunggak</th>
                        <th class="text-right">Penerimaan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_reverse($history) as $row): ?>
                        <tr>
                            <td>
                                <a class="cell-title" href="<?= e(url('/admin/laporan?month=' . $row['month'])) ?>"><?= e($row['label']) ?></a>
                                <?php if ($row['month'] === $month): ?><div class="cell-sub">Bulan terpilih</div><?php endif; ?>
                            </td>
                            <td class="text-right">
                                <?= money($row['invoice']['total']) ?>
                                <div class="cell-sub"><?= (int) $row['invoice']['count'] ?> tagihan</div>
                            </td>
                            <td class="text-right text-success"><?= money($row['invoice']['paid_total']) ?><div class="cell-sub"><?= (int) $row['invoice']['paid'] ?> tagihan</div></td>
                            <td class="text-right <?= $row['invoice']['unpaid_total'] > 0 ? 'text-warning' : '' ?>"><?= money($row['invoice']['unpaid_total']) ?><div class="cell-sub"><?= (int) $row['invoice']['unpaid'] ?> tagihan</div></td>
                            <td class="text-right">
                                <strong><?= money($row['payment']['total_paid']) ?></strong>
                                <div class="cell-sub"><?= (int) $row['payment']['paid'] ?> transaksi</div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="card">
        <div class="card__head"><h2>Ringkasan pembayaran <?= e(format_period($month)) ?></h2></div>
        <div class="card__body">
            <dl class="detail-list detail-list--single">
                <div><dt>Total transaksi</dt><dd><?= number_format((int) $paymentSummary['count'], 0, ',', '.') ?></dd></div>
                <div><dt>Berhasil</dt><dd><?= number_format((int) $paymentSummary['paid'], 0, ',', '.') ?> &middot; <?= money($paymentSummary['total_paid']) ?></dd></div>
                <div><dt>Menunggu</dt><dd><?= number_format((int) $paymentSummary['pending'], 0, ',', '.') ?></dd></div>
                <div><dt>Gagal / ditolak</dt><dd><?= number_format((int) $paymentSummary['failed'], 0, ',', '.') ?></dd></div>
                <div><dt>Nilai seluruh transaksi</dt><dd><?= money($paymentSummary['total_all']) ?></dd></div>
            </dl>
            <p class="tiny muted mt-2 mb-0">Ekspor CSV menggunakan pemisah titik koma dan kompatibel dengan Excel. Unduh laporan bulanan untuk arsip.</p>
        </div>
    </aside>
</div>

<div class="card mt-2">
    <div class="card__head">
        <h2>Pembayaran diterima</h2>
        <span class="tiny muted">Halaman <?= (int) $payments['page'] ?> dari <?= (int) $payments['pages'] ?></span>
    </div>
    <?php if ($payments['items'] === []): ?>
        <div class="empty-state" style="padding: 1.5rem;"><p class="mb-0">Belum ada pembayaran berhasil pada bulan ini.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table--compact">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Tagihan</th>
                        <th>Metode</th>
                        <th>Nominal</th>
                        <th>Dibayar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments['items'] as $payment): ?>
                        <tr>
                            <td><a class="cell-title" href="<?= e(url('/admin/pembayaran/' . $payment['id'])) ?>"><?= e($payment['payment_code']) ?></a></td>
                            <td><?= e($payment['customer_name']) ?><div class="cell-sub"><?= e($payment['customer_code']) ?></div></td>
                            <td><?= e($payment['invoice_number']) ?></td>
                            <td><?= e(provider_label($payment['provider'])) ?><div class="cell-sub"><?= e(method_label($payment['method'])) ?></div></td>
                            <td class="strong"><?= money($payment['amount']) ?></td>
                            <td><?= e(format_date($payment['paid_at'], true)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card__foot"><?php $paginator = $payments; $view->partial('partials/pagination'); ?></div>
    <?php endif; ?>
</div>
