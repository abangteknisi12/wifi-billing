<?php
$isPendingManual = $payment['provider'] === 'manual' && $payment['status'] === 'pending';
$proofPath = (string) ($payment['proof_path'] ?? '');
$proofIsPdf = strtolower(pathinfo($proofPath, PATHINFO_EXTENSION)) === 'pdf';
?>
<div class="breadcrumb">
    <a href="<?= e(url('/admin')) ?>">Dashboard</a>
    <span>/</span>
    <a href="<?= e(url('/admin/pembayaran')) ?>">Pembayaran</a>
    <span>/</span>
    <strong><?= e($payment['payment_code']) ?></strong>
</div>

<div class="page-head">
    <div>
        <h1><?= e($payment['payment_code']) ?></h1>
        <p><?= e($payment['customer_name']) ?> &middot; <?= e($payment['invoice_number']) ?> &middot; <?= money($payment['amount']) ?></p>
    </div>
    <div class="btn-group">
        <span class="badge badge--<?= e(status_class($payment['status'])) ?>"><?= e(status_label($payment['status'])) ?></span>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/tagihan/' . $invoice['id'])) ?>">Lihat Tagihan</a>
    </div>
</div>

<div class="detail-grid">
    <div>
        <?php if ($isPendingManual): ?>
            <div class="card mb-2">
                <div class="card__head">
                    <h2>Verifikasi pembayaran manual</h2>
                    <span class="badge badge--warning">Menunggu</span>
                </div>
                <div class="card__body">
                    <?php if ($proofPath === ''): ?>
                        <div class="alert alert--warning">
                            <span class="alert__icon">!</span>
                            <p>Pelanggan belum mengunggah bukti transfer. Pastikan dana sudah diterima sebelum memverifikasi.</p>
                        </div>
                    <?php endif; ?>
                    <p class="small muted">Periksa kecocokan nominal, rekening tujuan, dan bukti transfer. Verifikasi akan menandai tagihan lunas dan mengaktifkan layanan pelanggan bila memenuhi syarat.</p>
                    <div class="action-row">
                        <form method="post" action="<?= e(url('/admin/pembayaran/' . $payment['id'] . '/verifikasi')) ?>" data-confirm="Verifikasi pembayaran ini dan tandai tagihan lunas?">
                            <?= csrf_field() ?>
                            <div class="form-field" style="margin-bottom: .5rem;">
                                <label for="note">Catatan verifikasi (opsional)</label>
                                <input class="input" id="note" name="note" maxlength="500" placeholder="Contoh: dana diterima di rekening BCA">
                            </div>
                            <button class="btn btn-success" type="submit">Verifikasi &amp; Lunas</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="card danger-zone mb-2">
                <div class="card__head"><h2>Tolak pembayaran</h2></div>
                <div class="card__body">
                    <p class="small muted">Pembayaran ditolak jika bukti tidak valid atau dana tidak diterima. Pelanggan dapat mengunggah bukti baru setelahnya.</p>
                    <form method="post" action="<?= e(url('/admin/pembayaran/' . $payment['id'] . '/tolak')) ?>" data-confirm="Tolak pembayaran ini?">
                        <?= csrf_field() ?>
                        <div class="form-field">
                            <label for="reason">Alasan penolakan</label>
                            <input class="input" id="reason" name="reason" maxlength="300" required placeholder="Contoh: nominal tidak sesuai dengan tagihan">
                        </div>
                        <button class="btn btn-danger" type="submit">Tolak Pembayaran</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card mb-2">
            <div class="card__head"><h2>Rincian transaksi</h2></div>
            <div class="card__body">
                <dl class="detail-list">
                    <div><dt>Kode pembayaran</dt><dd><?= e($payment['payment_code']) ?></dd></div>
                    <div><dt>Nomor tagihan</dt><dd><a href="<?= e(url('/admin/tagihan/' . $invoice['id'])) ?>"><?= e($invoice['invoice_number']) ?></a></dd></div>
                    <div><dt>Pelanggan</dt><dd><a href="<?= e(url('/admin/pelanggan/' . $payment['customer_id'])) ?>"><?= e($payment['customer_name']) ?></a></dd></div>
                    <div><dt>Kode pelanggan</dt><dd><?= e($payment['customer_code']) ?></dd></div>
                    <div><dt>Provider</dt><dd><?= e(provider_label($payment['provider'])) ?></dd></div>
                    <div><dt>Metode</dt><dd><?= e(method_label($payment['method'])) ?></dd></div>
                    <div><dt>Nominal</dt><dd class="strong"><?= money($payment['amount']) ?></dd></div>
                    <div><dt>Status</dt><dd><span class="badge badge--<?= e(status_class($payment['status'])) ?>"><?= e(status_label($payment['status'])) ?></span></dd></div>
                    <div><dt>Dibuat</dt><dd><?= e(format_date($payment['created_at'], true)) ?></dd></div>
                    <div><dt>Dibayar</dt><dd><?= e(format_date($payment['paid_at'], true)) ?></dd></div>
                    <div><dt>External ID</dt><dd><?= e($payment['external_id'] ?: '-') ?></dd></div>
                    <div><dt>Catatan</dt><dd><?= e($payment['notes'] ?: '-') ?></dd></div>
                </dl>
                <?php if (!empty($payment['redirect_url'])): ?>
                    <p class="small muted mt-2 mb-0">URL pembayaran: <a href="<?= e($payment['redirect_url']) ?>" target="_blank" rel="noopener noreferrer">buka halaman Midtrans</a></p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Riwayat notifikasi</h2>
                <span class="tiny muted"><?= count($events) ?> event</span>
            </div>
            <?php if ($events === []): ?>
                <div class="empty-state" style="padding: 1.5rem;"><p class="mb-0">Belum ada event pembayaran.</p></div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table table--compact">
                        <thead>
                            <tr><th>Waktu</th><th>Order ID</th><th>Status</th><th>Payload</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($events as $event): ?>
                                <tr>
                                    <td class="nowrap"><?= e(format_date($event['created_at'], true)) ?></td>
                                    <td><?= e($event['order_id']) ?></td>
                                    <td><span class="badge badge--neutral"><?= e($event['status']) ?></span></td>
                                    <td>
                                        <?php if (!empty($event['payload'])): ?>
                                            <details>
                                                <summary class="tiny strong">Lihat payload</summary>
                                                <pre class="tiny" style="white-space: pre-wrap; word-break: break-all; max-width: 460px; margin: .5rem 0 0;"><?= e((string) $event['payload']) ?></pre>
                                            </details>
                                        <?php else: ?>
                                            <span class="muted">-</span>
                                        <?php endif; ?>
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
        <div class="card mb-2">
            <div class="card__head"><h2>Bukti pembayaran</h2></div>
            <div class="card__body">
                <?php if ($proofPath === ''): ?>
                    <div class="empty-state" style="padding: 1.2rem;">
                        <div class="empty-state__icon">📎</div>
                        <h3>Belum ada bukti</h3>
                        <p>Pelanggan belum mengunggah berkas bukti transfer.</p>
                    </div>
                <?php else: ?>
                    <div class="proof-preview">
                        <?php if ($proofIsPdf): ?>
                            <iframe src="<?= e(url('/admin/pembayaran/' . $payment['id'] . '/bukti')) ?>" title="Bukti pembayaran PDF"></iframe>
                        <?php else: ?>
                            <img src="<?= e(url('/admin/pembayaran/' . $payment['id'] . '/bukti')) ?>" alt="Bukti pembayaran <?= e($payment['payment_code']) ?>">
                        <?php endif; ?>
                    </div>
                    <a class="btn btn-secondary btn-block mt-2" href="<?= e(url('/admin/pembayaran/' . $payment['id'] . '/bukti')) ?>" target="_blank" rel="noopener">Buka Berkas</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h2>Informasi tagihan</h2></div>
            <div class="card__body">
                <dl class="detail-list detail-list--single">
                    <div><dt>Nomor</dt><dd><?= e($invoice['invoice_number']) ?></dd></div>
                    <div><dt>Total tagihan</dt><dd><?= money($invoice['total']) ?></dd></div>
                    <div><dt>Status tagihan</dt><dd><span class="badge badge--<?= e(status_class($invoice['status'])) ?>"><?= e(status_label($invoice['status'])) ?></span></dd></div>
                    <div><dt>Jatuh tempo</dt><dd><?= e(format_date($invoice['due_date'])) ?></dd></div>
                    <div><dt>Dibayar pada</dt><dd><?= e(format_date($invoice['paid_at'], true)) ?></dd></div>
                </dl>
            </div>
        </div>
    </aside>
</div>
