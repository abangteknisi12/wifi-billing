<?php
$companyName = (string) ($settings['company_name'] ?? 'NetBill');
$status = (string) $invoice['status'];
$isPaid = $status === 'paid';
$customerName = (string) ($customer['name'] ?? $invoice['customer_name'] ?? '-');
$customerCode = (string) ($customer['customer_code'] ?? $invoice['customer_code'] ?? '-');
$customerEmail = (string) ($customer['email'] ?? $invoice['customer_email'] ?? '-');
$customerPhone = (string) ($customer['phone'] ?? $invoice['customer_phone'] ?? '');
$customerAddress = (string) ($customer['address'] ?? $invoice['address'] ?? '');
$customerCity = (string) ($customer['city'] ?? $invoice['city'] ?? '');
?>
<div class="print-info">
    <div>
        <h3>Ditagihkan kepada</h3>
        <p>
            <strong><?= e($customerName) ?></strong><br>
            <?= e($customerCode) ?><br>
            <?= e($customerAddress) ?><?= $customerCity !== '' ? ', ' . e($customerCity) : '' ?><br>
            <?= e($customerEmail) ?><?= $customerPhone !== '' ? ' &middot; ' . e($customerPhone) : '' ?>
        </p>
    </div>
    <div>
        <h3>Detail tagihan</h3>
        <p>
            Jenis: <?= e(invoice_type_label($invoice['type'])) ?><br>
            <?php if ($invoice['period'] !== null): ?>Periode: <?= e(format_period($invoice['period'])) ?><br><?php endif; ?>
            Jatuh tempo: <?= e(format_date($invoice['due_date'])) ?><br>
            Status: <strong><?= e(status_label($status)) ?></strong>
            <?php if ($invoice['paid_at'] !== null): ?><br>Dibayar: <?= e(format_date($invoice['paid_at'], true)) ?><?php endif; ?>
        </p>
    </div>
</div>

<table class="print-table">
    <thead>
        <tr>
            <th>Deskripsi</th>
            <th style="text-align: center;">Qty</th>
            <th style="text-align: right;">Harga</th>
            <th style="text-align: right;">Jumlah</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= e($item['description']) ?></td>
                <td style="text-align: center;"><?= (int) $item['qty'] ?></td>
                <td style="text-align: right;"><?= money($item['unit_price']) ?></td>
                <td style="text-align: right;"><?= money($item['amount']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="print-total">
    <div class="print-total__row"><span>Subtotal</span><span><?= money($invoice['subtotal']) ?></span></div>
    <?php if ((float) $invoice['discount'] > 0): ?>
        <div class="print-total__row"><span>Diskon</span><span>-<?= money($invoice['discount']) ?></span></div>
    <?php endif; ?>
    <div class="print-total__row print-total__row--grand"><span>Total</span><span><?= money($invoice['total']) ?></span></div>
</div>

<?php if ($isPaid): ?>
    <div class="print-stamp">LUNAS</div>
<?php endif; ?>

<?php if (!empty($invoice['notes'])): ?>
    <p class="small muted mt-2">Catatan: <?= e($invoice['notes']) ?></p>
<?php endif; ?>

<?php if ($isPaid): ?>
    <div class="print-info mt-3">
        <div>
            <h3>Informasi pembayaran</h3>
            <p>Pembayaran telah diterima dan tercatat pada sistem <?= e($companyName) ?>.</p>
        </div>
        <div>
            <h3>Portal pelanggan</h3>
            <p>
                <?= e(url('/login')) ?><br>
                Masuk menggunakan email terdaftar untuk melihat tagihan dan riwayat pembayaran.
            </p>
        </div>
    </div>
<?php else: ?>
    <div class="print-payment mt-3">
        <h3>Informasi pembayaran</h3>
        <?php $this->partial('partials/payment-accounts', ['settings' => $settings, 'print' => true]); ?>
    </div>

    <div class="print-info mt-3">
        <div>
            <h3>Portal pelanggan</h3>
            <p>
                <?= e(url('/login')) ?><br>
                Masuk menggunakan email terdaftar untuk melihat tagihan dan riwayat pembayaran.
            </p>
        </div>
        <div>
            <h3>Konfirmasi pembayaran</h3>
            <p>
                Setelah transfer, unggah bukti pembayaran melalui portal pelanggan atau hubungi admin
                agar pembayaran dapat diverifikasi.
            </p>
        </div>
    </div>
<?php endif; ?>
