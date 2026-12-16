<?php
$paidPayment = null;
foreach ($payments as $payment) {
    if ($payment['status'] === 'paid') {
        $paidPayment = $payment;
        break;
    }
}
$isUnpaid = $invoice['status'] === 'unpaid';
$customerPhone = trim((string) ($invoice['customer_phone'] ?? ''));
$whatsappConfigured = (bool) ($whatsappConfigured ?? false);
?>
<div class="breadcrumb">
    <a href="<?= e(url('/admin')) ?>">Dashboard</a>
    <span>/</span>
    <a href="<?= e(url('/admin/tagihan')) ?>">Tagihan</a>
    <span>/</span>
    <strong><?= e($invoice['invoice_number']) ?></strong>
</div>

<div class="page-head">
    <div>
        <h1><?= e($invoice['invoice_number']) ?></h1>
        <p>
            <?= e($invoice['customer_name']) ?> &middot; <?= e($invoice['customer_code']) ?> &middot;
            <?= e(invoice_type_label($invoice['type'])) ?><?= $invoice['period'] !== null ? ' ' . e(format_period($invoice['period'])) : '' ?>
        </p>
    </div>
    <div class="btn-group">
        <span class="badge badge--<?= e(status_class($invoice['status'])) ?>"><?= e(status_label($invoice['status'])) ?></span>
        <?php if (is_overdue($invoice)): ?><span class="badge badge--danger">Terlambat</span><?php endif; ?>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/tagihan/' . $invoice['id'] . '/cetak')) ?>" target="_blank" rel="noopener">Cetak / PDF</a>
    </div>
</div>

<div class="detail-grid">
    <div>
        <div class="card mb-2">
            <div class="card__head">
                <h2>Rincian tagihan</h2>
                <span class="tiny muted">Dibuat <?= e(format_date($invoice['created_at'], true)) ?></span>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Deskripsi</th>
                            <th class="text-center">Qty</th>
                            <th class="text-right">Harga</th>
                            <th class="text-right">Jumlah</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= e($item['description']) ?></td>
                                <td class="text-center"><?= (int) $item['qty'] ?></td>
                                <td class="text-right"><?= money($item['unit_price']) ?></td>
                                <td class="text-right strong"><?= money($item['amount']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="invoice-summary">
                <div class="invoice-summary__row"><span>Subtotal</span><span><?= money($invoice['subtotal']) ?></span></div>
                <?php if ((float) $invoice['discount'] > 0): ?>
                    <div class="invoice-summary__row"><span>Diskon</span><span>-<?= money($invoice['discount']) ?></span></div>
                <?php endif; ?>
                <div class="invoice-summary__row invoice-summary__row--total"><span>Total tagihan</span><span><?= money($invoice['total']) ?></span></div>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Pembayaran tagihan ini</h2>
                <span class="tiny muted"><?= count($payments) ?> transaksi</span>
            </div>
            <?php if ($payments === []): ?>
                <div class="empty-state" style="padding: 1.5rem;">
                    <p class="mb-0">Belum ada pembayaran. Pelanggan dapat membayar melalui portal.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table table--compact">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Provider / metode</th>
                                <th>Nominal</th>
                                <th>Dibuat</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td class="cell-title"><?= e($payment['payment_code']) ?></td>
                                    <td><?= e(provider_label($payment['provider'])) ?><div class="cell-sub"><?= e(method_label($payment['method'])) ?></div></td>
                                    <td class="strong"><?= money($payment['amount']) ?></td>
                                    <td><?= e(format_date($payment['created_at'], true)) ?></td>
                                    <td><span class="badge badge--<?= e(status_class($payment['status'])) ?>"><?= e(status_label($payment['status'])) ?></span></td>
                                    <td class="cell-actions"><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/pembayaran/' . $payment['id'])) ?>">Detail</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <aside>
        <div class="card mb-2">
            <div class="card__head"><h2>Informasi tagihan</h2></div>
            <div class="card__body">
                <dl class="detail-list detail-list--single">
                    <div><dt>Pelanggan</dt><dd><a href="<?= e(url('/admin/pelanggan/' . $invoice['customer_id'])) ?>"><?= e($invoice['customer_name']) ?></a></dd></div>
                    <div><dt>Email</dt><dd><?= e($invoice['customer_email']) ?></dd></div>
                    <div><dt>Telepon</dt><dd><?= e($invoice['customer_phone'] ?? '-') ?></dd></div>
                    <div><dt>Paket</dt><dd><?= e($invoice['package_name'] ?? '-') ?> <?= (int) ($invoice['speed_mbps'] ?? 0) > 0 ? '(' . (int) $invoice['speed_mbps'] . ' Mbps)' : '' ?></dd></div>
                    <div><dt>Jatuh tempo</dt><dd class="<?= is_overdue($invoice) ? 'text-danger' : '' ?>"><?= e(format_date($invoice['due_date'])) ?></dd></div>
                    <div><dt>Dibayar pada</dt><dd><?= e(format_date($invoice['paid_at'], true)) ?></dd></div>
                    <div><dt>Catatan</dt><dd><?= e($invoice['notes'] ?: '-') ?></dd></div>
                </dl>
                <?php if ($paidPayment !== null): ?>
                    <div class="notice-strip mt-2" style="margin-bottom: 0;">
                        Lunas via <?= e(provider_label($paidPayment['provider'])) ?> &middot; <?= e($paidPayment['payment_code']) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card mb-2">
            <div class="card__head"><h2>Notifikasi WhatsApp</h2></div>
            <div class="card__body">
                <?php if (!$whatsappConfigured): ?>
                    <div class="notice-strip notice-strip--warning" style="margin-bottom: 0;">
                        Gateway WhatsApp belum dikonfigurasi. Isi <code>WA_API_URL</code> dan <code>WA_API_KEY</code> di <code>.env</code>.
                    </div>
                <?php elseif ($customerPhone === ''): ?>
                    <div class="notice-strip notice-strip--warning" style="margin-bottom: 0;">
                        Pelanggan belum memiliki nomor WhatsApp.
                    </div>
                <?php else: ?>
                    <p class="small muted">Kirim rincian tagihan ke nomor <strong><?= e($customerPhone) ?></strong> melalui gateway WhatsApp.</p>
                    <form method="post" action="<?= e(url('/admin/tagihan/' . $invoice['id'] . '/whatsapp')) ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-success btn-block" type="submit" <?= $invoice['status'] === 'canceled' ? 'disabled' : '' ?>>Kirim Info Tagihan</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isUnpaid): ?>
            <div class="card mb-2">
                <div class="card__head"><h2>Tandai lunas (tunai)</h2></div>
                <div class="card__body">
                    <p class="small muted">Gunakan jika pelanggan membayar tunai langsung ke admin. Sistem akan membuat catatan pembayaran tunai dan mengaktifkan layanan bila perlu.</p>
                    <form method="post" action="<?= e(url('/admin/tagihan/' . $invoice['id'] . '/tunai')) ?>" data-confirm="Tandai tagihan ini lunas dengan pembayaran tunai?">
                        <?= csrf_field() ?>
                        <div class="form-field">
                            <label for="note">Catatan (opsional)</label>
                            <input class="input" id="note" name="note" maxlength="500" placeholder="Contoh: diterima oleh admin">
                        </div>
                        <button class="btn btn-success btn-block" type="submit">Tandai Lunas</button>
                    </form>
                </div>
            </div>

            <div class="card danger-zone">
                <div class="card__head"><h2>Batalkan tagihan</h2></div>
                <div class="card__body">
                    <p class="small muted">Pembatalan hanya untuk tagihan yang belum dibayar. Transaksi pembayaran yang masih menunggu akan dihentikan.</p>
                    <form method="post" action="<?= e(url('/admin/tagihan/' . $invoice['id'] . '/batal')) ?>" data-confirm="Batalkan tagihan ini? Tindakan ini tidak dapat dibatalkan.">
                        <?= csrf_field() ?>
                        <button class="btn btn-danger btn-block" type="submit">Batalkan Tagihan</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </aside>
</div>
