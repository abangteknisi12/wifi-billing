<?php
$statusLabels = ['' => 'Semua status', 'unpaid' => 'Belum dibayar', 'paid' => 'Lunas', 'canceled' => 'Dibatalkan'];
$typeLabels = ['' => 'Semua jenis', 'installation' => 'Instalasi', 'monthly' => 'Bulanan', 'manual' => 'Manual'];
$hasFilter = $filters['q'] !== '' || $filters['status'] !== '' || $filters['type'] !== '' || $filters['month'] !== '';
?>
<div class="page-head">
    <div>
        <h1>Tagihan</h1>
        <p>Pantau tagihan instalasi, bulanan, dan manual seluruh pelanggan.</p>
    </div>
    <div class="btn-group">
        <a class="btn btn-secondary" href="<?= e(url('/admin/laporan')) ?>">Laporan</a>
        <a class="btn btn-primary" href="<?= e(url('/admin/tagihan/baru')) ?>">Buat Tagihan</a>
    </div>
</div>

<div class="card">
    <form class="filters" method="get" action="<?= e(url('/admin/tagihan')) ?>">
        <input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari nomor tagihan, pelanggan, email">
        <select class="select" name="status" data-auto-submit>
            <?php foreach ($statusLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="select" name="type" data-auto-submit>
            <?php foreach ($typeLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <input class="input" type="month" name="month" value="<?= e($filters['month']) ?>" aria-label="Filter bulan">
        <button class="btn btn-secondary btn-sm" type="submit">Terapkan</button>
        <?php if ($hasFilter): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/tagihan')) ?>">Reset</a><?php endif; ?>
        <span class="pagination__info"><?= number_format((int) $invoices['total'], 0, ',', '.') ?> tagihan</span>
    </form>

    <?php if ($invoices['items'] === []): ?>
        <div class="empty-state">
            <div class="empty-state__icon">Rp</div>
            <h3>Tidak ada tagihan</h3>
            <p>Belum ada tagihan yang sesuai filter. Tagihan bulanan dibuat otomatis oleh cron, atau buat manual.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Nomor tagihan</th>
                        <th>Pelanggan</th>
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
                                <a class="cell-title" href="<?= e(url('/admin/tagihan/' . $invoice['id'])) ?>"><?= e($invoice['invoice_number']) ?></a>
                                <div class="cell-sub">Dibuat <?= e(format_date($invoice['created_at'])) ?></div>
                            </td>
                            <td>
                                <?= e($invoice['customer_name']) ?>
                                <div class="cell-sub"><?= e($invoice['customer_code']) ?></div>
                            </td>
                            <td>
                                <?= e(invoice_type_label($invoice['type'])) ?>
                                <?php if ($invoice['period'] !== null): ?><div class="cell-sub"><?= e(format_period($invoice['period'])) ?></div><?php endif; ?>
                            </td>
                            <td>
                                <?= e(format_date($invoice['due_date'])) ?>
                                <?php if (is_overdue($invoice)): ?><div class="cell-sub text-danger">Terlambat</div><?php endif; ?>
                            </td>
                            <td class="strong"><?= money($invoice['total']) ?></td>
                            <td><span class="badge badge--<?= e(status_class($invoice['status'])) ?>"><?= e(status_label($invoice['status'])) ?></span></td>
                            <td class="cell-actions">
                                <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/tagihan/' . $invoice['id'])) ?>">Detail</a>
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
