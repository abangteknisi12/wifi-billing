<?php
$pendingOnline = null;
$pendingManual = null;
$paidPayment = null;

foreach ($payments as $payment) {
    if ($payment['status'] === 'pending' && $payment['provider'] === 'midtrans') {
        $pendingOnline ??= $payment;
    }
    if ($payment['status'] === 'pending' && $payment['provider'] === 'manual') {
        $pendingManual ??= $payment;
    }
    if ($payment['status'] === 'paid') {
        $paidPayment ??= $payment;
    }
}

$companyName = (string) ($settings['company_name'] ?? 'NetBill');
$bankName = (string) ($settings['bank_name'] ?? '');
$bankNumber = (string) ($settings['bank_account_number'] ?? '');
$bankOwner = (string) ($settings['bank_account_name'] ?? '');
?>
<div class="breadcrumb">
    <a href="<?= e(url('/portal')) ?>">Dashboard</a>
    <span>/</span>
    <a href="<?= e(url('/portal/tagihan')) ?>">Tagihan</a>
    <span>/</span>
    <strong><?= e($invoice['invoice_number']) ?></strong>
</div>

<div class="invoice-hero">
    <div>
        <span class="badge badge--<?= e(status_class($invoice['status'])) ?>"><?= e(status_label($invoice['status'])) ?></span>
        <?php if (is_overdue($invoice)): ?><span class="badge badge--danger">Terlambat</span><?php endif; ?>
        <div class="invoice-hero__number"><?= e($invoice['invoice_number']) ?></div>
        <div class="invoice-hero__meta">
            <div>Jenis<strong><?= e(invoice_type_label($invoice['type'])) ?></strong></div>
            <?php if ($invoice['period'] !== null): ?>
                <div>Periode<strong><?= e(format_period($invoice['period'])) ?></strong></div>
            <?php endif; ?>
            <div>Dibuat<strong><?= e(format_date($invoice['created_at'])) ?></strong></div>
            <div>Jatuh tempo<strong><?= e(format_date($invoice['due_date'])) ?></strong></div>
            <?php if ($invoice['paid_at'] !== null): ?>
                <div>Dibayar<strong><?= e(format_date($invoice['paid_at'], true)) ?></strong></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="btn-group">
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/portal/tagihan/' . $invoice['id'] . '?cetak=1')) ?>" target="_blank" rel="noopener">Cetak / PDF</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/portal/tagihan')) ?>">Kembali</a>
    </div>
</div>

<div class="invoice-layout">
    <div>
        <div class="card mb-2">
            <div class="card__head">
                <h2>Rincian tagihan</h2>
                <span class="tiny muted">Total <?= money($invoice['total']) ?></span>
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
                <div class="invoice-summary__row">
                    <span>Subtotal</span>
                    <span><?= money($invoice['subtotal']) ?></span>
                </div>
                <?php if ((float) $invoice['discount'] > 0): ?>
                    <div class="invoice-summary__row">
                        <span>Diskon</span>
                        <span>-<?= money($invoice['discount']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="invoice-summary__row invoice-summary__row--total">
                    <span>Total tagihan</span>
                    <span><?= money($invoice['total']) ?></span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Riwayat pembayaran tagihan ini</h2>
            </div>
            <?php if ($payments === []): ?>
                <div class="empty-state" style="padding: 1.5rem;">
                    <p class="mb-0">Belum ada pembayaran untuk tagihan ini.</p>
                </div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table table--compact">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Metode</th>
                                <th>Dibuat</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td class="strong"><?= e($payment['payment_code']) ?></td>
                                    <td>
                                        <?= e(provider_label($payment['provider'])) ?>
                                        <div class="cell-sub"><?= e(method_label($payment['method'])) ?></div>
                                    </td>
                                    <td><?= e(format_date($payment['created_at'], true)) ?></td>
                                    <td><span class="badge badge--<?= e(status_class($payment['status'])) ?>"><?= e(status_label($payment['status'])) ?></span></td>
                                    <td class="cell-actions">
                                        <a class="btn btn-ghost btn-sm" href="<?= e(url('/portal/pembayaran/' . $payment['id'])) ?>">Lihat</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <aside>
        <?php if ($invoice['status'] === 'paid'): ?>
            <div class="pay-panel">
                <h2 class="text-success">Tagihan sudah lunas</h2>
                <p>Terima kasih. Pembayaran Anda telah tercatat pada sistem.</p>
                <?php if ($paidPayment !== null): ?>
                    <div class="bank-box">
                        <div class="bank-box__row"><span>Kode pembayaran</span><strong><?= e($paidPayment['payment_code']) ?></strong></div>
                        <div class="bank-box__row"><span>Metode</span><strong><?= e(provider_label($paidPayment['provider'])) ?> &middot; <?= e(method_label($paidPayment['method'])) ?></strong></div>
                        <div class="bank-box__row"><span>Dibayar pada</span><strong><?= e(format_date($paidPayment['paid_at'], true)) ?></strong></div>
                    </div>
                <?php endif; ?>
                <a class="btn btn-primary btn-block" href="<?= e(url('/portal/tagihan/' . $invoice['id'] . '?cetak=1')) ?>" target="_blank" rel="noopener">Cetak Kwitansi</a>
            </div>
        <?php elseif ($invoice['status'] === 'canceled'): ?>
            <div class="pay-panel">
                <h2>Tagihan dibatalkan</h2>
                <p>Tagihan ini dibatalkan oleh admin. Silakan hubungi admin jika ada pertanyaan.</p>
            </div>
        <?php else: ?>
            <div class="pay-panel">
                <h2>Pembayaran</h2>
                <p>Pilih metode pembayaran yang paling mudah untuk Anda.</p>

                <div class="amount-box">
                    <span>Total yang harus dibayar</span>
                    <strong><?= money($invoice['total']) ?></strong>
                </div>

                <?php if ($pendingProof !== null): ?>
                    <div class="alert alert--warning">
                        <span class="alert__icon">!</span>
                        <p>Bukti pembayaran sudah diunggah dan sedang menunggu verifikasi admin.</p>
                    </div>
                    <a class="btn btn-secondary btn-block" href="<?= e(url('/portal/pembayaran/' . $pendingProof['id'])) ?>">Lihat Status Pembayaran</a>
                <?php else: ?>
                    <?php if ($pendingOnline !== null): ?>
                        <div class="pay-option">
                            <div class="pay-option__head">
                                <strong>Pembayaran online sedang diproses</strong>
                                <span class="badge badge--warning">Menunggu</span>
                            </div>
                            <p>Anda sudah membuat transaksi online. Selesaikan pembayaran sebelum kedaluwarsa.</p>
                            <a class="btn btn-primary btn-block" href="<?= e($pendingOnline['redirect_url'] ?: url('/portal/pembayaran/' . $pendingOnline['id'])) ?>">Lanjutkan Pembayaran</a>
                        </div>
                    <?php elseif ($pendingManual !== null): ?>
                        <div class="pay-option">
                            <div class="pay-option__head">
                                <strong>Transfer manual</strong>
                                <span class="badge badge--warning">Menunggu</span>
                            </div>
                            <p>Instruksi transfer sudah dibuat. Unggah bukti setelah melakukan pembayaran.</p>
                            <a class="btn btn-primary btn-block" href="<?= e(url('/portal/pembayaran/' . $pendingManual['id'])) ?>">Lihat Instruksi Transfer</a>
                        </div>
                    <?php endif; ?>

                    <?php if ($pendingOnline === null && $pendingManual === null): ?>
                        <?php if ($midtransEnabled): ?>
                            <div class="pay-option" style="border-color: #bfd2f8; background: #f7faff;">
                                <div class="pay-option__head">
                                    <strong>Bayar online (instan)</strong>
                                    <span class="badge badge--info">Otomatis</span>
                                </div>
                                <p>QRIS, GoPay, ShopeePay, virtual account, dan kartu. Status lunas tercatat otomatis.</p>
                                <form method="post" action="<?= e(url('/portal/tagihan/' . $invoice['id'] . '/bayar')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="method" value="midtrans">
                                    <button class="btn btn-primary btn-block" type="submit">Pilih Metode Pembayaran Online</button>
                                </form>
                            </div>
                        <?php endif; ?>

                        <div class="pay-option">
                            <div class="pay-option__head">
                                <strong>Transfer bank manual</strong>
                                <span class="badge badge--neutral">Manual</span>
                            </div>
                            <?php if ($bankName !== '' && $bankNumber !== ''): ?>
                                <div class="bank-box">
                                    <div class="bank-box__row">
                                        <span>Bank</span>
                                        <strong><?= e($bankName) ?></strong>
                                    </div>
                                    <div class="bank-box__row">
                                        <span>Nomor rekening</span>
                                        <span>
                                            <strong><?= e($bankNumber) ?></strong>
                                            <button class="copy-btn" type="button" data-copy="<?= e($bankNumber) ?>">Salin</button>
                                        </span>
                                    </div>
                                    <div class="bank-box__row">
                                        <span>Atas nama</span>
                                        <strong><?= e($bankOwner) ?></strong>
                                    </div>
                                    <div class="bank-box__row">
                                        <span>Nominal</span>
                                        <span>
                                            <strong><?= money($invoice['total']) ?></strong>
                                            <button class="copy-btn" type="button" data-copy="<?= (int) $invoice['total'] ?>">Salin</button>
                                        </span>
                                    </div>
                                </div>
                                <p class="small muted">Cantumkan nomor tagihan <strong><?= e($invoice['invoice_number']) ?></strong> pada berita transfer, lalu unggah bukti.</p>
                            <?php else: ?>
                                <p class="small">Hubungi admin untuk informasi rekening pembayaran.</p>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('/portal/tagihan/' . $invoice['id'] . '/bayar')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="method" value="manual">
                                <button class="btn btn-secondary btn-block" type="submit">Buat Instruksi Transfer</button>
                            </form>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card__head">
                <h2>Informasi pelanggan</h2>
            </div>
            <div class="card__body">
                <dl class="info-list">
                    <div class="info-row">
                        <dt>Nama</dt>
                        <dd><?= e($customer['name'] ?? $invoice['customer_name']) ?></dd>
                    </div>
                    <div class="info-row">
                        <dt>Kode pelanggan</dt>
                        <dd><?= e($customer['customer_code']) ?></dd>
                    </div>
                    <div class="info-row">
                        <dt>Paket</dt>
                        <dd><?= e($customer['package_name'] ?? '-') ?> <?= (int) ($customer['speed_mbps'] ?? 0) > 0 ? '&middot; ' . (int) $customer['speed_mbps'] . ' Mbps' : '' ?></dd>
                    </div>
                    <div class="info-row">
                        <dt>Alamat</dt>
                        <dd><?= e($customer['address'] ?? '-') ?><?= !empty($customer['city']) ? ', ' . e($customer['city']) : '' ?></dd>
                    </div>
                </dl>
            </div>
        </div>
    </aside>
</div>
