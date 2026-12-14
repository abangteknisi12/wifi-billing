<?php
$statusLabels = ['' => 'Semua status', 'pending' => 'Menunggu', 'active' => 'Aktif', 'suspended' => 'Ditangguhkan', 'inactive' => 'Nonaktif'];
$hasFilter = $filters['q'] !== '' || $filters['status'] !== '' || (int) $filters['package_id'] > 0;
?>
<div class="page-head">
    <div>
        <h1>Pelanggan</h1>
        <p>Kelola data pelanggan, paket, status layanan, dan akses portal.</p>
    </div>
    <a class="btn btn-secondary" href="<?= e(url('/admin/laporan')) ?>">Laporan Pelanggan</a>
</div>

<div class="card">
    <form class="filters" method="get" action="<?= e(url('/admin/pelanggan')) ?>">
        <input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Cari kode, nama, email, atau telepon">
        <select class="select" name="status" data-auto-submit>
            <?php foreach ($statusLabels as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="select" name="package_id" data-auto-submit>
            <option value="0">Semua paket</option>
            <?php foreach ($packages as $package): ?>
                <option value="<?= (int) $package['id'] ?>" <?= (int) $filters['package_id'] === (int) $package['id'] ? 'selected' : '' ?>>
                    <?= e($package['name']) ?> (<?= (int) $package['speed_mbps'] ?> Mbps)
                </option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-secondary btn-sm" type="submit">Terapkan</button>
        <?php if ($hasFilter): ?>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/pelanggan')) ?>">Reset</a>
        <?php endif; ?>
        <span class="pagination__info"><?= number_format((int) $customers['total'], 0, ',', '.') ?> pelanggan</span>
    </form>

    <?php if ($customers['items'] === []): ?>
        <div class="empty-state">
            <div class="empty-state__icon">👥</div>
            <h3>Tidak ada pelanggan</h3>
            <p>Belum ada data pelanggan yang sesuai filter. Pelanggan baru akan muncul setelah mendaftar secara online.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>Kontak</th>
                        <th>Paket</th>
                        <th>Status</th>
                        <th>Tanggal tagihan</th>
                        <th>Bergabung</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers['items'] as $customer): ?>
                        <tr>
                            <td>
                                <a class="cell-title" href="<?= e(url('/admin/pelanggan/' . $customer['id'])) ?>"><?= e($customer['name']) ?></a>
                                <div class="cell-sub"><?= e($customer['customer_code']) ?></div>
                            </td>
                            <td>
                                <?= e($customer['phone'] ?? '-') ?>
                                <div class="cell-sub"><?= e($customer['email']) ?></div>
                            </td>
                            <td>
                                <?= e($customer['package_name'] ?? '-') ?>
                                <div class="cell-sub"><?= (int) ($customer['speed_mbps'] ?? 0) > 0 ? (int) $customer['speed_mbps'] . ' Mbps &middot; ' . money($customer['package_price']) : 'Belum memilih paket' ?></div>
                            </td>
                            <td><span class="badge badge--<?= e(status_class($customer['status'])) ?>"><?= e(status_label($customer['status'])) ?></span></td>
                            <td>
                                Tanggal <?= (int) $customer['billing_day'] ?>
                                <div class="cell-sub">Berikutnya <?= e(format_date($customer['next_invoice_date'])) ?></div>
                            </td>
                            <td><?= e(format_date($customer['created_at'])) ?></td>
                            <td class="cell-actions">
                                <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/pelanggan/' . $customer['id'])) ?>">Kelola</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card__foot">
            <?php $paginator = $customers; $view->partial('partials/pagination'); ?>
        </div>
    <?php endif; ?>
</div>
