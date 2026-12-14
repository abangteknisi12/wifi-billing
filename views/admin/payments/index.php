<?php
$statusLabels = ['' => 'Semua status', 'pending' => 'Menunggu', 'paid' => 'Berhasil', 'rejected' => 'Ditolak', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa'];
$providerLabels = ['' => 'Semua provider', 'manual' => 'Transfer Manual', 'midtrans' => 'Midtrans', 'cash' => 'Tunai'];
$hasFilter = $filters['q'] !== '' || $filters['status'] !== '' || $filters['provider'] !== '' || $filters['month'] !== '';
?>
<div class="page-head">
    <div>
        <h1>Pembayaran</h1>
        <p>Verifikasi bukti transfer manual dan pantau transaksi pembayaran online.</p>
    </div>
    <a class="btn btn-secondary" href="<?= e(url('/admin/laporan?type=payments')) ?>">Ekspor Laporan</a>
</div>

<div class="card">
    <form class="filters" method="get" action="<?= e(url('/admin/pembayaran')) ?>">
        <input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari kode pembayaran, tagihan, pelanggan">
        <select class="select" name="status" data-auto-submit>
            <?php foreach ($statusLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="select" name="provider" data-auto-submit>
            <?php foreach ($providerLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['provider'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <input class="input" type="month" name="month" value="<?= e($filters['month']) ?>" aria-label="Filter bulan">
        <button class="btn btn-secondary btn-sm" type="submit">Terapkan</button>
        <?php if ($hasFilter): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/pembayaran')) ?>">Reset</a><?php endif; ?>
        <span class="pagination__info"><?= number_format((int) $payments['total'], 0, ',', '.') ?> transaksi</span>
    </form>

    <?php if ($payments['items'] === []): ?>
        <div class="empty-state">
            <div class="empty-state__icon">💳</div>
            <h3>Tidak ada pembayaran</h3>
            <p>Belum ada transaksi yang sesuai filter. Pembayaran pelanggan akan tampil di sini.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode pembayaran</th>
                        <th>Pelanggan</th>
                        <th>Tagihan</th>
                        <th>Provider / metode</th>
                        <th>Nominal</th>
                        <th>Tanggal</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments['items'] as $payment): ?>
                        <tr>
                            <td>
                                <a class="cell-title" href="<?= e(url('/admin/pembayaran/' . $payment['id'])) ?>"><?= e($payment['payment_code']) ?></a>
                                <?php if (!empty($payment['proof_path'])): ?>
                                    <div class="cell-sub">Bukti terlampir</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= e($payment['customer_name']) ?>
                                <div class="cell-sub"><?= e($payment['customer_code']) ?></div>
                            </td>
                            <td>
                                <a href="<?= e(url('/admin/tagihan/' . $payment['invoice_id'])) ?>"><?= e($payment['invoice_number']) ?></a>
                                <div class="cell-sub"><?= money($payment['invoice_total']) ?></div>
                            </td>
                            <td><?= e(provider_label($payment['provider'])) ?><div class="cell-sub"><?= e(method_label($payment['method'])) ?></div></td>
                            <td class="strong"><?= money($payment['amount']) ?></td>
                            <td><?= e(format_date($payment['created_at'], true)) ?></td>
                            <td><span class="badge badge--<?= e(status_class($payment['status'])) ?>"><?= e(status_label($payment['status'])) ?></span></td>
                            <td class="cell-actions"><a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/pembayaran/' . $payment['id'])) ?>">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card__foot">
            <?php $paginator = $payments; $view->partial('partials/pagination'); ?>
        </div>
    <?php endif; ?>
</div>
