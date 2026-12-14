<?php
$statusLabels = ['' => 'Semua status', 'pending' => 'Menunggu', 'paid' => 'Berhasil', 'rejected' => 'Ditolak', 'failed' => 'Gagal', 'expired' => 'Kedaluwarsa'];
?>
<div class="page-head">
    <div>
        <h1>Riwayat Pembayaran</h1>
        <p>Semua transaksi pembayaran tagihan Anda.</p>
    </div>
    <a class="btn btn-secondary" href="<?= e(url('/portal/tagihan')) ?>">Lihat Tagihan</a>
</div>

<div class="card">
    <form class="filters" method="get" action="<?= e(url('/portal/pembayaran')) ?>">
        <label class="tiny strong" for="status">Filter status</label>
        <select class="select" id="status" name="status" data-auto-submit>
            <?php foreach ($statusLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-secondary btn-sm" type="submit">Terapkan</button>
        <span class="pagination__info"><?= number_format($payments['total'], 0, ',', '.') ?> transaksi</span>
    </form>

    <?php if ($payments['items'] === []): ?>
        <div class="empty-state">
            <div class="empty-state__icon">✓</div>
            <h3>Belum ada pembayaran</h3>
            <p>Transaksi pembayaran akan tampil di sini setelah Anda membayar tagihan.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode pembayaran</th>
                        <th>Tagihan</th>
                        <th>Metode</th>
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
                                <a class="cell-title" href="<?= e(url('/portal/pembayaran/' . $payment['id'])) ?>"><?= e($payment['payment_code']) ?></a>
                                <div class="cell-sub"><?= e($payment['invoice_number']) ?></div>
                            </td>
                            <td><?= e(invoice_type_label($payment['type'] ?? 'monthly')) ?><div class="cell-sub"><?= e(format_date($payment['created_at'], true)) ?></div></td>
                            <td><?= e(provider_label($payment['provider'])) ?><div class="cell-sub"><?= e(method_label($payment['method'])) ?></div></td>
                            <td class="strong"><?= money($payment['amount']) ?></td>
                            <td><?= e(format_date($payment['created_at'])) ?></td>
                            <td><span class="badge badge--<?= e(status_class($payment['status'])) ?>"><?= e(status_label($payment['status'])) ?></span></td>
                            <td class="cell-actions">
                                <a class="btn btn-secondary btn-sm" href="<?= e(url('/portal/pembayaran/' . $payment['id'])) ?>">Detail</a>
                            </td>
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
