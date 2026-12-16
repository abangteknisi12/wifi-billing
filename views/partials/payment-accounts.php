<?php
$settings = is_array($settings ?? null) ? $settings : [];
$accounts = \App\Support\PaymentAccounts::fromSettings($settings);
$banks = \App\Support\PaymentAccounts::byType($accounts, 'bank');
$ewallets = \App\Support\PaymentAccounts::byType($accounts, 'ewallet');
$qrUrl = payment_qr_url($settings);
$note = trim((string) ($settings['payment_note'] ?? ''));
$supportWebsite = trim((string) ($settings['support_website'] ?? ''));
$supportWhatsapp = trim((string) ($settings['support_whatsapp'] ?? ''));
$supportCs = trim((string) ($settings['support_cs'] ?? ''));
$amount = $amount ?? null;
$reference = trim((string) ($reference ?? ''));
$referenceLabel = trim((string) ($referenceLabel ?? 'Berita transfer'));
$print = (bool) ($print ?? false);
$showContacts = (bool) ($showContacts ?? true);
$contactParts = [];

if ($supportWhatsapp !== '') {
    $contactParts[] = 'WhatsApp ' . $supportWhatsapp;
}

if ($supportCs !== '') {
    $contactParts[] = 'CS ' . $supportCs;
}

if ($supportWebsite !== '') {
    $contactParts[] = (string) preg_replace('~^https?://~i', '', rtrim($supportWebsite, '/'));
}
?>
<?php if ($print): ?>
    <div class="print-pay">
        <div class="print-pay__accounts">
            <?php if ($note !== ''): ?>
                <p class="small muted"><?= nl2br(e($note)) ?></p>
            <?php endif; ?>

            <?php if ($accounts !== []): ?>
                <table class="print-pay__table">
                    <thead>
                        <tr>
                            <th>Bank / e-wallet</th>
                            <th>Nomor</th>
                            <th>Atas nama</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($accounts as $account): ?>
                            <tr>
                                <td><?= e($account['label']) ?></td>
                                <td><?= e($account['number']) ?></td>
                                <td><?= e($account['holder'] !== '' ? $account['holder'] : '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <?php if ($showContacts && $contactParts !== []): ?>
                <p class="tiny muted">Bantuan: <?= e(implode(' · ', $contactParts)) ?></p>
            <?php endif; ?>
        </div>

        <?php if ($qrUrl !== ''): ?>
            <div class="print-pay__qr">
                <img src="<?= e($qrUrl) ?>" alt="QRIS pembayaran">
                <span>Scan QRIS</span>
            </div>
        <?php endif; ?>
    </div>
<?php else: ?>
    <?php if ($note !== ''): ?>
        <p class="payment-note"><?= e($note) ?></p>
    <?php endif; ?>

    <?php if ($qrUrl !== ''): ?>
        <div class="qr-panel">
            <img src="<?= e($qrUrl) ?>" alt="QRIS pembayaran" loading="lazy">
            <div>
                <strong>Scan QRIS</strong>
                <p>Buka aplikasi bank atau e-wallet, pilih Scan QRIS, lalu periksa nominal sebelum membayar.</p>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($amount !== null): ?>
        <div class="bank-box">
            <div class="bank-box__row">
                <span>Nominal</span>
                <span>
                    <strong><?= money($amount) ?></strong>
                    <button class="copy-btn" type="button" data-copy="<?= (int) $amount ?>">Salin</button>
                </span>
            </div>
            <?php if ($reference !== ''): ?>
                <div class="bank-box__row">
                    <span><?= e($referenceLabel !== '' ? $referenceLabel : 'Berita transfer') ?></span>
                    <strong><?= e($reference) ?></strong>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($accounts !== []): ?>
        <div class="bank-list">
            <?php foreach ([['label' => 'Bank', 'items' => $banks], ['label' => 'E-wallet', 'items' => $ewallets]] as $group): ?>
                <?php if ($group['items'] === []) continue; ?>
                <div class="bank-list__group">
                    <span class="bank-list__title"><?= e($group['label']) ?></span>
                    <?php foreach ($group['items'] as $account): ?>
                        <div class="bank-item">
                            <div class="bank-item__head">
                                <strong><?= e($account['label']) ?></strong>
                                <span><?= e($account['type'] === 'bank' ? 'Bank' : 'E-wallet') ?></span>
                            </div>
                            <div class="bank-item__number">
                                <span><?= e($account['number']) ?></span>
                                <button class="copy-btn" type="button" data-copy="<?= e($account['number']) ?>">Salin</button>
                            </div>
                            <?php if ($account['holder'] !== ''): ?>
                                <div class="bank-item__holder">a.n. <?= e($account['holder']) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="small muted">Hubungi admin untuk informasi rekening pembayaran.</p>
    <?php endif; ?>

    <?php if ($showContacts && $contactParts !== []): ?>
        <div class="contact-links">
            <?php if ($supportWhatsapp !== ''): ?>
                <a class="btn btn-secondary btn-sm" href="<?= e(wa_link($supportWhatsapp)) ?>" rel="noopener">WhatsApp <?= e($supportWhatsapp) ?></a>
            <?php endif; ?>
            <?php if ($supportCs !== ''): ?>
                <a class="btn btn-secondary btn-sm" href="<?= e(wa_link($supportCs)) ?>" rel="noopener">CS <?= e($supportCs) ?></a>
            <?php endif; ?>
            <?php if ($supportWebsite !== '' && preg_match('~^https?://~i', $supportWebsite)): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e($supportWebsite) ?>" target="_blank" rel="noopener"><?= e((string) preg_replace('~^https?://~i', '', rtrim($supportWebsite, '/'))) ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
