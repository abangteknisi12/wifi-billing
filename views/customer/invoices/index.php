<?php
$statusLabels = ['' => 'Semua status', 'unpaid' => 'Belum dibayar', 'paid' => 'Lunas', 'canceled' => 'Dibatalkan'];
?>
<div class="page-head">
    <div>
        <h1>Tagihan Saya</h1>
        <p>Daftar seluruh tagihan instalasi dan bulanan Anda.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('/portal/pembayaran')) ?>">Riwayat Pembayaran</a>
</div>

<div class="card">
    <form class="filters" method="get" action="<?= e(url('/portal/tagihan')) ?>">
        <label class="tiny strong" for="status">Filter status</label>
        <select class="select" id="status" name="status" data-auto-submit>
            <?php foreach ($statusLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-secondary btn-sm" type="submit">Terapkan</button>
        <span class="pagination__info"><?= number_format($invoices['total'], 0, ',', '.') ?> tagihan</span>
    </form>

    <?php if ($invoices['items'] === []): ?>
        <div class="empty-state">
            <div class="empty-state__icon">Rp</div>
            <h3>Tidak ada tagihan</h3>
            <p>Belum ada tagihan yang sesuai filter. Tagihan bulanan akan dibuat otomatis oleh sistem.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor tagihan</th>
                        <th>Jenis / periode</th>
                        <th>Jatuh tempo</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($invoices['items'] as $invoice): ?>
                        <tr>
                            <td>
                                <a class="cell-title" href="<?= e(url('/portal/tagihan/' . $invoice['id'])) ?>"><?= e($invoice['invoice_number']) ?></a>
                                <div class="cell-sub">Dibuat <?= e(format_date($invoice['created_at'])) ?></div>
                            </td>
                            <td>
                                <?= e(invoice_type_label($invoice['type'])) ?>
                                <?php if ($invoice['period'] !== null): ?>
                                    <div class="cell-sub"><?= e(format_period($invoice['period'])) ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= e(format_date($invoice['due_date'])) ?>
                                <?php if (is_overdue($invoice)): ?>
                                    <div class="cell-sub text-danger">Terlambat</div>
                                <?php endif; ?>
                            </td>
                            <td class="strong"><?= money($invoice['total']) ?></td>
                            <td><span class="badge badge--<?= e(status_class($invoice['status'])) ?>"><?= e(status_label($invoice['status'])) ?></span></td>
                            <td class="cell-actions">
                                <a class="btn btn-secondary btn-sm" href="<?= e(url('/portal/tagihan/' . $invoice['id'])) ?>">
                                    <?= $invoice['status'] === 'unpaid' ? 'Bayar' : 'Detail' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card__foot">
            <?php $paginator = $invoices; $view->partial('partials/pagination'); ?>
        </div>
    <?php endif; ?>
</div>
