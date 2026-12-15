<?php
$statusActions = [
    'active' => ['label' => 'Aktifkan layanan', 'class' => 'btn-success', 'confirm' => 'Aktifkan layanan pelanggan ini?'],
    'suspended' => ['label' => 'Tangguhkan', 'class' => 'btn-danger', 'confirm' => 'Tangguhkan layanan pelanggan ini?'],
    'inactive' => ['label' => 'Nonaktifkan', 'class' => 'btn-secondary', 'confirm' => 'Nonaktifkan layanan pelanggan ini?'],
];
$statusLabels = ['pending' => 'Menunggu aktivasi', 'active' => 'Aktif', 'suspended' => 'Ditangguhkan', 'inactive' => 'Nonaktif'];
$serviceOptions = ['none' => 'Tanpa layanan MikroTik', 'pppoe' => 'PPPoE', 'hotspot' => 'Hotspot'];
$serviceType = (string) old('service_type', $customer['service_type'] ?? 'none');
$hasMikrotikPassword = trim((string) ($customer['mikrotik_password'] ?? '')) !== '';
?>
<div class="breadcrumb">
    <a href="<?= e(url('/admin')) ?>">Dashboard</a>
    <span>/</span>
    <a href="<?= e(url('/admin/pelanggan')) ?>">Pelanggan</a>
    <span>/</span>
    <strong><?= e($customer['customer_code']) ?></strong>
</div>

<div class="page-head">
    <div>
        <h1><?= e($customer['name']) ?></h1>
        <p><?= e($customer['customer_code']) ?> &middot; <?= e($customer['email']) ?> &middot; <?= e($customer['phone'] ?? '-') ?></p>
    </div>
    <div class="btn-group">
        <span class="badge badge--<?= e(status_class($customer['status'])) ?>"><?= e($statusLabels[$customer['status']] ?? status_label($customer['status'])) ?></span>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/tagihan?q=' . urlencode((string) $customer['customer_code']))) ?>">Cari Tagihan</a>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/pembayaran?q=' . urlencode((string) $customer['customer_code']))) ?>">Cari Pembayaran</a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-card__icon">Rp</div>
        <div class="stat-card__label">Total belum dibayar</div>
        <div class="stat-card__value"><?= money($unpaidTotal) ?></div>
        <div class="stat-card__meta"><?= count(array_filter($invoices, static fn (array $invoice): bool => $invoice['status'] === 'unpaid')) ?> tagihan terbuka</div>
    </div>
    <div class="stat-card stat-card--success">
        <div class="stat-card__icon">✓</div>
        <div class="stat-card__label">Tagihan lunas</div>
        <div class="stat-card__value"><?= count(array_filter($invoices, static fn (array $invoice): bool => $invoice['status'] === 'paid')) ?></div>
        <div class="stat-card__meta">Sejak bergabung <?= e(format_date($customer['created_at'])) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-card__icon">%</div>
        <div class="stat-card__label">Paket aktif</div>
        <div class="stat-card__value" style="font-size: 1.15rem;"><?= e($customer['package_name'] ?? '-') ?></div>
        <div class="stat-card__meta"><?= (int) ($customer['speed_mbps'] ?? 0) ?> Mbps &middot; <?= money($customer['package_price'] ?? 0) ?>/bulan</div>
    </div>
    <div class="stat-card stat-card--warning">
        <div class="stat-card__icon">📅</div>
        <div class="stat-card__label">Jadwal tagihan</div>
        <div class="stat-card__value" style="font-size: 1.1rem;">Tanggal <?= (int) $customer['billing_day'] ?></div>
        <div class="stat-card__meta">Tagihan berikutnya <?= e(format_date($customer['next_invoice_date'])) ?></div>
    </div>
</div>

<div class="detail-grid">
    <div>
        <div class="card mb-2">
            <div class="card__head">
                <h2>Data pelanggan &amp; layanan</h2>
                <span class="tiny muted">Diperbarui <?= e(format_date($customer['updated_at'], true)) ?></span>
            </div>
            <div class="card__body">
                <form method="post" action="<?= e(url('/admin/pelanggan/' . $customer['id'])) ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="package_id">Paket internet</label>
                            <select class="select" id="package_id" name="package_id" required>
                                <?php foreach ($packages as $package): ?>
                                    <option value="<?= (int) $package['id'] ?>" <?= (int) $customer['package_id'] === (int) $package['id'] ? 'selected' : '' ?>>
                                        <?= e($package['name']) ?> &middot; <?= (int) $package['speed_mbps'] ?> Mbps &middot; <?= money($package['price']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (error('package_id')): ?><span class="field-error"><?= e(error('package_id')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="billing_day">Tanggal tagihan</label>
                            <input class="input" id="billing_day" name="billing_day" type="number" min="1" max="28" value="<?= e(old('billing_day', (string) $customer['billing_day'])) ?>" required>
                            <span class="hint">Antara tanggal 1 sampai 28.</span>
                            <?php if (error('billing_day')): ?><span class="field-error"><?= e(error('billing_day')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="next_invoice_date">Tagihan berikutnya</label>
                            <input class="input" id="next_invoice_date" name="next_invoice_date" type="date" value="<?= e(old('next_invoice_date', (string) ($customer['next_invoice_date'] ?? ''))) ?>">
                            <?php if (error('next_invoice_date')): ?><span class="field-error"><?= e(error('next_invoice_date')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="city">Kota / kecamatan</label>
                            <input class="input" id="city" name="city" value="<?= e(old('city', (string) ($customer['city'] ?? ''))) ?>" required>
                            <?php if (error('city')): ?><span class="field-error"><?= e(error('city')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field form-field--full">
                            <label for="address">Alamat pemasangan</label>
                            <input class="input" id="address" name="address" value="<?= e(old('address', (string) ($customer['address'] ?? ''))) ?>" required>
                            <?php if (error('address')): ?><span class="field-error"><?= e(error('address')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field form-field--full">
                            <label for="notes">Catatan internal</label>
                            <textarea class="textarea" id="notes" name="notes" rows="3"><?= e(old('notes', (string) ($customer['notes'] ?? ''))) ?></textarea>
                            <?php if (error('notes')): ?><span class="field-error"><?= e(error('notes')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="service_type">Layanan MikroTik</label>
                            <select class="select" id="service_type" name="service_type">
                                <?php foreach ($serviceOptions as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $serviceType === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="mikrotik_username">Username PPPoE / hotspot</label>
                            <input class="input" id="mikrotik_username" name="mikrotik_username" value="<?= e(old('mikrotik_username', (string) ($customer['mikrotik_username'] ?? ''))) ?>" maxlength="64" autocomplete="off">
                            <?php if (error('mikrotik_username')): ?><span class="field-error"><?= e(error('mikrotik_username')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="mikrotik_password">Password layanan</label>
                            <input class="input" id="mikrotik_password" name="mikrotik_password" type="password" autocomplete="new-password" maxlength="128">
                            <span class="hint">Kosongkan jika tidak diubah.<?= $hasMikrotikPassword ? ' Password sudah tersimpan (terenkripsi).' : '' ?></span>
                        </div>
                        <div class="form-field">
                            <label for="mikrotik_profile">Profil MikroTik (opsional)</label>
                            <input class="input" id="mikrotik_profile" name="mikrotik_profile" value="<?= e(old('mikrotik_profile', (string) ($customer['mikrotik_profile'] ?? ''))) ?>" maxlength="64" placeholder="Ikuti profil default">
                            <?php if (error('mikrotik_profile')): ?><span class="field-error"><?= e(error('mikrotik_profile')) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
                        <span class="tiny muted">Perubahan paket tidak mengubah tagihan yang sudah terbit.</span>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-2">
            <div class="card__head">
                <h2>Riwayat tagihan</h2>
                <span class="tiny muted"><?= count($invoices) ?> tagihan</span>
            </div>
            <?php if ($invoices === []): ?>
                <div class="empty-state" style="padding: 1.5rem;"><p class="mb-0">Belum ada tagihan untuk pelanggan ini.</p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table table--compact">
                        <thead>
                            <tr>
                                <th>Nomor</th>
                                <th>Jenis / periode</th>
                                <th>Jatuh tempo</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoices as $invoice): ?>
                                <tr>
                                    <td>
                                        <a class="cell-title" href="<?= e(url('/admin/tagihan/' . $invoice['id'])) ?>"><?= e($invoice['invoice_number']) ?></a>
                                        <div class="cell-sub"><?= e(format_date($invoice['created_at'])) ?></div>
                                    </td>
                                    <td>
                                        <?= e(invoice_type_label($invoice['type'])) ?>
                                        <?php if ($invoice['period'] !== null): ?>
                                            <div class="cell-sub"><?= e(format_period($invoice['period'])) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= e(format_date($invoice['due_date'])) ?>
                                        <?php if (is_overdue($invoice)): ?><div class="cell-sub text-danger">Terlambat</div><?php endif; ?>
                                    </td>
                                    <td class="strong"><?= money($invoice['total']) ?></td>
                                    <td><span class="badge badge--<?= e(status_class($invoice['status'])) ?>"><?= e(status_label($invoice['status'])) ?></span></td>
                                    <td class="cell-actions"><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/tagihan/' . $invoice['id'])) ?>">Detail</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Riwayat pembayaran</h2>
                <span class="tiny muted"><?= number_format((int) $payments['total'], 0, ',', '.') ?> transaksi</span>
            </div>
            <?php if ($payments['items'] === []): ?>
                <div class="empty-state" style="padding: 1.5rem;"><p class="mb-0">Belum ada pembayaran.</p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table table--compact">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Tagihan</th>
                                <th>Metode</th>
                                <th>Nominal</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments['items'] as $payment): ?>
                                <tr>
                                    <td>
                                        <a class="cell-title" href="<?= e(url('/admin/pembayaran/' . $payment['id'])) ?>"><?= e($payment['payment_code']) ?></a>
                                        <div class="cell-sub"><?= e(format_date($payment['created_at'], true)) ?></div>
                                    </td>
                                    <td><?= e($payment['invoice_number']) ?></td>
                                    <td><?= e(provider_label($payment['provider'])) ?><div class="cell-sub"><?= e(method_label($payment['method'])) ?></div></td>
                                    <td class="strong"><?= money($payment['amount']) ?></td>
                                    <td><span class="badge badge--<?= e(status_class($payment['status'])) ?>"><?= e(status_label($payment['status'])) ?></span></td>
                                    <td class="cell-actions"><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/pembayaran/' . $payment['id'])) ?>">Detail</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="card__foot"><?php $paginator = $payments; $view->partial('partials/pagination'); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <aside>
        <div class="card mb-2">
            <div class="card__head"><h2>Status layanan</h2></div>
            <div class="card__body">
                <p class="small muted">Status saat ini: <strong><?= e($statusLabels[$customer['status']] ?? status_label($customer['status'])) ?></strong>. Penangguhan otomatis oleh sistem ditandai terpisah.</p>
                <div class="action-row">
                    <?php foreach ($statusActions as $status => $action): ?>
                        <?php if ($status === $customer['status']) continue; ?>
                        <form method="post" action="<?= e(url('/admin/pelanggan/' . $customer['id'] . '/status')) ?>" data-confirm="<?= e($action['confirm']) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="status" value="<?= e($status) ?>">
                            <button class="btn <?= e($action['class']) ?> btn-sm" type="submit"><?= e($action['label']) ?></button>
                        </form>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="card mb-2">
            <div class="card__head"><h2>Sinkronisasi MikroTik</h2></div>
            <div class="card__body">
                <?php if (!$mikrotikConfigured): ?>
                    <div class="notice-strip notice-strip--warning">Kredensial MikroTik belum diisi di <code>.env</code>.</div>
                <?php elseif (!$mikrotikEnabled): ?>
                    <div class="notice-strip notice-strip--warning">Integrasi MikroTik belum diaktifkan di pengaturan.</div>
                <?php endif; ?>
                <dl class="detail-list detail-list--single">
                    <div><dt>Layanan</dt><dd><?= e($serviceOptions[$customer['service_type'] ?? 'none'] ?? '-') ?></dd></div>
                    <div><dt>Username</dt><dd><?= e($customer['mikrotik_username'] ?? '-') ?></dd></div>
                    <div><dt>Profil</dt><dd><?= e($customer['mikrotik_profile'] ?: 'Default') ?></dd></div>
                    <div><dt>Terakhir sinkron</dt><dd><?= e(format_date($customer['mikrotik_synced_at'] ?? null, true)) ?></dd></div>
                </dl>
                <?php if (!empty($customer['mikrotik_last_error'])): ?>
                    <p class="small text-danger mt-1"><strong>Error terakhir:</strong> <?= e($customer['mikrotik_last_error']) ?></p>
                <?php endif; ?>
                <div class="action-row">
                    <form method="post" action="<?= e(url('/admin/pelanggan/' . $customer['id'] . '/mikrotik')) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary btn-sm" type="submit">Sinkronkan Sekarang</button>
                    </form>
                    <?php if (in_array($customer['service_type'] ?? 'none', ['pppoe', 'hotspot'], true) && !empty($customer['mikrotik_username'])): ?>
                        <form method="post" action="<?= e(url('/admin/pelanggan/' . $customer['id'] . '/mikrotik/hapus')) ?>" data-confirm="Hapus akun ini dari router MikroTik?">
                            <?= csrf_field() ?>
                            <button class="btn btn-danger btn-sm" type="submit">Hapus dari Router</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card mb-2">
            <div class="card__head"><h2>Informasi akun</h2></div>
            <div class="card__body">
                <dl class="detail-list detail-list--single">
                    <div><dt>Nama</dt><dd><?= e($customer['name']) ?></dd></div>
                    <div><dt>Email</dt><dd><?= e($customer['email']) ?></dd></div>
                    <div><dt>Telepon</dt><dd><?= e($customer['phone'] ?? '-') ?></dd></div>
                    <div><dt>Alamat</dt><dd><?= e($customer['address'] ?? '-') ?><?= !empty($customer['city']) ? ', ' . e($customer['city']) : '' ?></dd></div>
                    <div><dt>Aktivasi</dt><dd><?= e(format_date($customer['activated_at'])) ?></dd></div>
                    <div><dt>Catatan</dt><dd><?= e($customer['notes'] ?: '-') ?></dd></div>
                </dl>
                <?php if (!empty($customer['phone'])): ?>
                    <a class="btn btn-secondary btn-block mt-2" href="<?= e(wa_link($customer['phone'])) ?>" rel="noopener" target="_blank">Hubungi via WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card danger-zone">
            <div class="card__head"><h2>Reset password</h2></div>
            <div class="card__body">
                <p class="small muted">Buat password baru untuk akses portal pelanggan. Sampaikan password ke pelanggan melalui kanal aman.</p>
                <form method="post" action="<?= e(url('/admin/pelanggan/' . $customer['id'] . '/password')) ?>" data-confirm="Reset password pelanggan ini?">
                    <?= csrf_field() ?>
                    <div class="form-field">
                        <label for="password">Password baru</label>
                        <input class="input" id="password" name="password" type="password" autocomplete="new-password" required>
                        <?php if (error('password')): ?><span class="field-error"><?= e(error('password')) ?></span><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="password_confirmation">Ulangi password</label>
                        <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn-danger btn-block" type="submit">Reset Password</button>
                </form>
            </div>
        </div>
    </aside>
</div>
