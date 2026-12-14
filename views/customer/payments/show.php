<?php
$status = (string) $payment['status'];
$isPending = $status === 'pending';
$isPaid = $status === 'paid';
$isManual = $payment['provider'] === 'manual';
$hasProof = !empty($payment['proof_path']);
$bankName = (string) ($settings['bank_name'] ?? '');
$bankNumber = (string) ($settings['bank_account_number'] ?? '');
$bankOwner = (string) ($settings['bank_account_name'] ?? '');
?>
<div class="breadcrumb">
    <a href="<?= e(url('/portal')) ?>">Dashboard</a>
    <span>/</span>
    <a href="<?= e(url('/portal/pembayaran')) ?>">Pembayaran</a>
    <span>/</span>
    <strong><?= e($payment['payment_code']) ?></strong>
</div>

<div class="invoice-hero">
    <div>
        <span class="badge badge--<?= e(status_class($status)) ?>"><?= e(status_label($status)) ?></span>
        <div class="invoice-hero__number"><?= money($payment['amount']) ?></div>
        <div class="invoice-hero__meta">
            <div>Kode pembayaran<strong><?= e($payment['payment_code']) ?></strong></div>
            <div>Tagihan<strong><a href="<?= e(url('/portal/tagihan/' . $invoice['id'])) ?>"><?= e($invoice['invoice_number']) ?></a></strong></div>
            <div>Metode<strong><?= e(provider_label($payment['provider'])) ?> &middot; <?= e(method_label($payment['method'])) ?></strong></div>
            <div>Dibuat<strong><?= e(format_date($payment['created_at'], true)) ?></strong></div>
        </div>
    </div>
    <a class="btn btn-ghost btn-sm" href="<?= e(url('/portal/pembayaran')) ?>">Kembali</a>
</div>

<div class="invoice-layout">
    <div>
        <?php if ($isPaid): ?>
            <div class="card mb-2">
                <div class="card__body">
                    <div class="empty-state" style="padding: 1.5rem;">
                        <div class="empty-state__icon" style="background: var(--success-soft); color: var(--success);">✓</div>
                        <h3>Pembayaran berhasil</h3>
                        <p>Pembayaran telah dikonfirmasi<?= $payment['paid_at'] !== null ? ' pada ' . e(format_date($payment['paid_at'], true)) : '' ?>. Tagihan Anda sudah lunas.</p>
                        <div class="btn-group" style="justify-content: center; margin-top: 1rem;">
                            <a class="btn btn-primary" href="<?= e(url('/portal/tagihan/' . $invoice['id'] . '?cetak=1')) ?>" target="_blank" rel="noopener">Cetak Kwitansi</a>
                            <a class="btn btn-secondary" href="<?= e(url('/portal/tagihan/' . $invoice['id'])) ?>">Lihat Tagihan</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php elseif ($isPending && $isManual): ?>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>Instruksi transfer</h2>
                    <span class="badge badge--warning">Menunggu pembayaran</span>
                </div>
                <div class="card__body">
                    <?php if ($hasProof): ?>
                        <div class="alert alert--info">
                            <span class="alert__icon">i</span>
                            <p>Bukti pembayaran sudah diunggah. Admin akan memverifikasi dalam waktu singkat. Anda dapat mengganti berkas jika diperlukan.</p>
                        </div>
                    <?php else: ?>
                        <p class="muted small">Transfer tepat sebesar nominal di bawah ini ke rekening berikut. Setelah itu unggah bukti pembayaran agar dapat diverifikasi.</p>
                    <?php endif; ?>

                    <div class="bank-box">
                        <div class="bank-box__row">
                            <span>Bank</span>
                            <strong><?= e($bankName ?: '-') ?></strong>
                        </div>
                        <div class="bank-box__row">
                            <span>Nomor rekening</span>
                            <span>
                                <strong><?= e($bankNumber ?: '-') ?></strong>
                                <?php if ($bankNumber !== ''): ?>
                                    <button class="copy-btn" type="button" data-copy="<?= e($bankNumber) ?>">Salin</button>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="bank-box__row">
                            <span>Atas nama</span>
                            <strong><?= e($bankOwner ?: '-') ?></strong>
                        </div>
                        <div class="bank-box__row">
                            <span>Nominal transfer</span>
                            <span>
                                <strong><?= money($payment['amount']) ?></strong>
                                <button class="copy-btn" type="button" data-copy="<?= (int) $payment['amount'] ?>">Salin</button>
                            </span>
                        </div>
                        <div class="bank-box__row">
                            <span>Berita transfer</span>
                            <strong><?= e($payment['payment_code']) ?></strong>
                        </div>
                    </div>

                    <form method="post" action="<?= e(url('/portal/pembayaran/' . $payment['id'] . '/bukti')) ?>" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="form-field">
                            <label for="proof">Unggah bukti pembayaran</label>
                            <input class="input" id="proof" name="proof" type="file" accept=".jpg,.jpeg,.png,.webp,.pdf" data-file-input required>
                            <span class="hint" data-file-label>Belum ada berkas dipilih</span>
                            <span class="hint">Format JPG, PNG, WEBP, atau PDF. Maksimal 4 MB.</span>
                        </div>
                        <button class="btn btn-primary" type="submit">Kirim Bukti Pembayaran</button>
                    </form>
                </div>
            </div>
        <?php elseif ($isPending && $payment['provider'] === 'midtrans'): ?>
            <div class="card mb-2">
                <div class="card__body">
                    <div class="empty-state" style="padding: 1.5rem;">
                        <div class="empty-state__icon">i</div>
                        <h3>Menunggu pembayaran online</h3>
                        <p>Transaksi online Anda belum selesai. Lanjutkan pembayaran melalui halaman Midtrans. Status akan diperbarui otomatis setelah pembayaran berhasil.</p>
                        <?php if (!empty($payment['redirect_url'])): ?>
                            <a class="btn btn-primary mt-2" href="<?= e($payment['redirect_url']) ?>">Lanjutkan ke Pembayaran</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="card mb-2">
                <div class="card__body">
                    <div class="alert alert--danger">
                        <span class="alert__icon">!</span>
                        <p>
                            Pembayaran ini berstatus <strong><?= e(status_label($status)) ?></strong>.
                            <?php if (!empty($payment['notes'])): ?> Catatan: <?= e($payment['notes']) ?><?php endif; ?>
                        </p>
                    </div>
                    <a class="btn btn-primary" href="<?= e(url('/portal/tagihan/' . $invoice['id'])) ?>">Kembali ke Tagihan</a>
                </div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card__head"><h2>Rincian transaksi</h2></div>
            <div class="table-wrap">
                <table class="table table--compact">
                    <tbody>
                        <tr><th>Kode pembayaran</th><td><?= e($payment['payment_code']) ?></td></tr>
                        <tr><th>Nomor tagihan</th><td><a href="<?= e(url('/portal/tagihan/' . $invoice['id'])) ?>"><?= e($invoice['invoice_number']) ?></a></td></tr>
                        <tr><th>Jenis tagihan</th><td><?= e(invoice_type_label($invoice['type'])) ?><?= $invoice['period'] !== null ? ' &middot; ' . e(format_period($invoice['period'])) : '' ?></td></tr>
                        <tr><th>Nominal</th><td class="strong"><?= money($payment['amount']) ?></td></tr>
                        <tr><th>Provider</th><td><?= e(provider_label($payment['provider'])) ?></td></tr>
                        <tr><th>Metode</th><td><?= e(method_label($payment['method'])) ?></td></tr>
                        <tr><th>Dibuat</th><td><?= e(format_date($payment['created_at'], true)) ?></td></tr>
                        <?php if ($payment['paid_at'] !== null): ?><tr><th>Dibayar</th><td><?= e(format_date($payment['paid_at'], true)) ?></td></tr><?php endif; ?>
                        <?php if (!empty($payment['notes'])): ?><tr><th>Catatan</th><td><?= e($payment['notes']) ?></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <aside>
        <div class="card mb-2">
            <div class="card__head"><h2>Status pembayaran</h2></div>
            <div class="card__body">
                <ul class="timeline">
                    <li class="timeline__item is-done">
                        <strong>Transaksi dibuat</strong>
                        <span><?= e(format_date($payment['created_at'], true)) ?></span>
                    </li>
                    <li class="timeline__item <?= $isPaid ? 'is-done' : ($isPending ? 'is-active' : '') ?>">
                        <strong><?= $isManual ? 'Menunggu transfer &amp; verifikasi' : 'Menunggu pembayaran online' ?></strong>
                        <span><?= $isPending ? 'Sedang diproses' : ($isPaid ? 'Selesai' : 'Tidak dilanjutkan') ?></span>
                    </li>
                    <li class="timeline__item <?= $isPaid ? 'is-done' : '' ?>">
                        <strong>Pembayaran dikonfirmasi</strong>
                        <span><?= $payment['paid_at'] !== null ? e(format_date($payment['paid_at'], true)) : 'Belum dikonfirmasi' ?></span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h2>Butuh bantuan?</h2></div>
            <div class="card__body">
                <p class="small muted">Jika pembayaran Anda sudah dilakukan tetapi status belum berubah, hubungi admin dengan menyertakan kode pembayaran di atas.</p>
                <?php if (!empty($settings['company_phone'])): ?>
                    <a class="btn btn-secondary btn-block" href="<?= e(wa_link($settings['company_phone'])) ?>" rel="noopener">Hubungi via WhatsApp</a>
                <?php endif; ?>
            </div>
        </div>
    </aside>
</div>
