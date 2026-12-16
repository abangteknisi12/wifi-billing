<?php
$midtransEnabled = (string) old('midtrans_enabled', $values['midtrans_enabled'] ?? '0') === '1';
$whatsappEnabled = (string) old('whatsapp_notify_enabled', $values['whatsapp_notify_enabled'] ?? '0') === '1';
$whatsappConfigured = (bool) ($whatsappConfigured ?? false);
$whatsappUrl = (string) ($whatsappUrl ?? '');
$mikrotikEnabled = (string) old('mikrotik_enabled', $values['mikrotik_enabled'] ?? '0') === '1';
$mikrotikSuspendMode = (string) old('mikrotik_suspend_mode', $values['mikrotik_suspend_mode'] ?? 'disable');
$mikrotikKickActive = (string) old('mikrotik_kick_active', $values['mikrotik_kick_active'] ?? '1') === '1';
$field = static fn (string $key, string $default = ''): string => (string) old($key, $values[$key] ?? $default);
$accountRows = old('accounts', $accounts ?? []);
$accountRows = is_array($accountRows) ? array_values(array_filter($accountRows, 'is_array')) : [];
$normalizedAccounts = [];

foreach ($accountRows as $account) {
    $normalizedAccounts[] = [
        'label' => (string) ($account['label'] ?? ''),
        'number' => (string) ($account['number'] ?? ''),
        'holder' => (string) ($account['holder'] ?? ''),
        'type' => (($account['type'] ?? 'bank') === 'ewallet') ? 'ewallet' : 'bank',
    ];
}

$accountRows = $normalizedAccounts !== [] ? $normalizedAccounts : [
    ['label' => '', 'number' => '', 'holder' => '', 'type' => 'bank'],
];
$paymentNote = (string) old('payment_note', $values['payment_note'] ?? '');
$supportWebsite = (string) old('support_website', $values['support_website'] ?? '');
$supportWhatsapp = (string) old('support_whatsapp', $values['support_whatsapp'] ?? '');
$supportCs = (string) old('support_cs', $values['support_cs'] ?? '');
$qrUrl = (string) ($qrUrl ?? '');
?>
<div class="page-head">
    <div>
        <h1>Pengaturan</h1>
        <p>Identitas perusahaan, rekening pembayaran, dan parameter penagihan.</p>
    </div>
    <a class="btn btn-secondary" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Lihat Website</a>
</div>

<form method="post" action="<?= e(url('/admin/pengaturan')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="admin-grid">
        <div>
            <div class="card mb-2">
                <div class="card__head"><h2>Identitas perusahaan</h2></div>
                <div class="card__body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="company_name">Nama perusahaan</label>
                            <input class="input" id="company_name" name="company_name" value="<?= e($field('company_name')) ?>" required maxlength="120">
                            <?php if (error('company_name')): ?><span class="field-error"><?= e(error('company_name')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="company_tagline">Tagline</label>
                            <input class="input" id="company_tagline" name="company_tagline" value="<?= e($field('company_tagline')) ?>" maxlength="190">
                            <?php if (error('company_tagline')): ?><span class="field-error"><?= e(error('company_tagline')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="company_phone">Telepon / WhatsApp</label>
                            <input class="input" id="company_phone" name="company_phone" value="<?= e($field('company_phone')) ?>" required maxlength="32">
                            <?php if (error('company_phone')): ?><span class="field-error"><?= e(error('company_phone')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="company_email">Email perusahaan</label>
                            <input class="input" id="company_email" name="company_email" type="email" value="<?= e($field('company_email')) ?>" required maxlength="190">
                            <?php if (error('company_email')): ?><span class="field-error"><?= e(error('company_email')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field form-field--full">
                            <label for="company_address">Alamat</label>
                            <input class="input" id="company_address" name="company_address" value="<?= e($field('company_address')) ?>" required maxlength="255">
                            <?php if (error('company_address')): ?><span class="field-error"><?= e(error('company_address')) ?></span><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head">
                    <h2>Rekening &amp; QRIS</h2>
                    <span class="tiny muted">Tampil di halaman pembayaran pelanggan</span>
                </div>
                <div class="card__body">
                    <p class="small muted">Tambahkan rekening bank dan e-wallet. Nomor rekening dapat disalin pelanggan langsung dari portal.</p>
                    <div class="account-list-editor" data-account-rows>
                        <?php foreach ($accountRows as $index => $account): ?>
                            <div class="account-row" data-account-row>
                                <div class="form-field">
                                    <label>Nama bank / e-wallet
                                        <input class="input" name="accounts[<?= (int) $index ?>][label]" value="<?= e($account['label']) ?>" maxlength="40" placeholder="BRI" required>
                                    </label>
                                </div>
                                <div class="form-field">
                                    <label>Nomor rekening
                                        <input class="input" name="accounts[<?= (int) $index ?>][number]" value="<?= e($account['number']) ?>" maxlength="40" placeholder="0123456789" inputmode="numeric" required>
                                    </label>
                                </div>
                                <div class="form-field">
                                    <label>Atas nama
                                        <input class="input" name="accounts[<?= (int) $index ?>][holder]" value="<?= e($account['holder']) ?>" maxlength="120" placeholder="Nama pemilik rekening">
                                    </label>
                                </div>
                                <div class="form-field">
                                    <label>Jenis
                                        <select class="select" name="accounts[<?= (int) $index ?>][type]">
                                            <option value="bank" <?= $account['type'] === 'bank' ? 'selected' : '' ?>>Bank</option>
                                            <option value="ewallet" <?= $account['type'] === 'ewallet' ? 'selected' : '' ?>>E-wallet</option>
                                        </select>
                                    </label>
                                </div>
                                <button class="btn btn-ghost btn-sm account-row__remove" type="button" data-remove-account>Hapus</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="btn btn-secondary btn-sm" type="button" data-add-account>+ Tambah rekening</button>

                    <div class="form-grid mt-2">
                        <div class="form-field form-field--full">
                            <label for="payment_note">Catatan pembayaran</label>
                            <textarea class="input" id="payment_note" name="payment_note" rows="3" maxlength="1000"><?= e($paymentNote) ?></textarea>
                            <span class="hint">Tampil di atas daftar rekening pada portal pelanggan.</span>
                            <?php if (error('payment_note')): ?><span class="field-error"><?= e(error('payment_note')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field form-field--full">
                            <label for="payment_qr">Gambar QRIS</label>
                            <?php if ($qrUrl !== ''): ?>
                                <div class="qr-preview">
                                    <img src="<?= e($qrUrl) ?>" alt="Pratinjau QRIS">
                                    <span class="hint">QRIS aktif. Unggah gambar baru untuk mengganti.</span>
                                </div>
                            <?php endif; ?>
                            <input class="input" id="payment_qr" name="payment_qr" type="file" accept=".jpg,.jpeg,.png,.webp" data-file-input>
                            <span class="hint" data-file-label>Belum ada berkas dipilih</span>
                            <span class="hint">JPG, PNG, atau WEBP. Maksimal 4 MB.</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head"><h2>Kontak bantuan</h2></div>
                <div class="card__body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="support_whatsapp">WhatsApp bantuan</label>
                            <input class="input" id="support_whatsapp" name="support_whatsapp" value="<?= e($supportWhatsapp) ?>" maxlength="32" placeholder="082284665609">
                            <span class="hint">Tampil di footer dan halaman pembayaran.</span>
                            <?php if (error('support_whatsapp')): ?><span class="field-error"><?= e(error('support_whatsapp')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="support_cs">Nomor CS</label>
                            <input class="input" id="support_cs" name="support_cs" value="<?= e($supportCs) ?>" maxlength="32" placeholder="085173355609">
                            <?php if (error('support_cs')): ?><span class="field-error"><?= e(error('support_cs')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field form-field--full">
                            <label for="support_website">Website pendukung</label>
                            <input class="input" id="support_website" name="support_website" type="url" value="<?= e($supportWebsite) ?>" maxlength="190" placeholder="https://hfmedia.my.id">
                            <?php if (error('support_website')): ?><span class="field-error"><?= e(error('support_website')) ?></span><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head"><h2>Penagihan</h2></div>
                <div class="card__body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="installation_fee">Biaya instalasi (Rp)</label>
                            <input class="input" id="installation_fee" name="installation_fee" type="number" min="0" step="1000" value="<?= e($field('installation_fee')) ?>" required>
                            <span class="hint">Masukkan 0 untuk gratis instalasi.</span>
                            <?php if (error('installation_fee')): ?><span class="field-error"><?= e(error('installation_fee')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="installation_due_days">Jatuh tempo instalasi (hari)</label>
                            <input class="input" id="installation_due_days" name="installation_due_days" type="number" min="0" max="30" value="<?= e($field('installation_due_days')) ?>" required>
                            <?php if (error('installation_due_days')): ?><span class="field-error"><?= e(error('installation_due_days')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="invoice_lead_days">Tagihan dibuat sebelum jatuh tempo (hari)</label>
                            <input class="input" id="invoice_lead_days" name="invoice_lead_days" type="number" min="0" max="30" value="<?= e($field('invoice_lead_days')) ?>" required>
                            <span class="hint">Cron harian membuat tagihan paling lambat sekian hari sebelum jatuh tempo.</span>
                            <?php if (error('invoice_lead_days')): ?><span class="field-error"><?= e(error('invoice_lead_days')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="grace_days">Masa tenggang penangguhan (hari)</label>
                            <input class="input" id="grace_days" name="grace_days" type="number" min="0" max="30" value="<?= e($field('grace_days')) ?>" required>
                            <span class="hint">Setelah lewat jatuh tempo + masa tenggang, layanan ditangguhkan otomatis.</span>
                            <?php if (error('grace_days')): ?><span class="field-error"><?= e(error('grace_days')) ?></span><?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <aside>
            <div class="card mb-2">
                <div class="card__head"><h2>Pembayaran online</h2></div>
                <div class="card__body">
                    <div class="notice-strip <?= $midtransConfigured ? '' : 'notice-strip--warning' ?>">
                        <?= $midtransConfigured ? 'Kredensial Midtrans terdeteksi.' : 'Kredensial Midtrans belum diisi di .env.' ?>
                    </div>
                    <p class="small muted">
                        Kunci API disimpan sebagai environment variable (<code>MIDTRANS_SERVER_KEY</code>, <code>MIDTRANS_CLIENT_KEY</code>)
                        agar tidak tersimpan di database. Mode saat ini:
                        <strong><?= $midtransProduction ? 'Production' : 'Sandbox' ?></strong>.
                    </p>
                    <label class="toggle-row" for="midtrans_enabled" style="cursor: pointer;">
                        <span>
                            <strong style="display: block; font-size: 13px;">Aktifkan pembayaran Midtrans</strong>
                            <span class="tiny muted">Menampilkan opsi QRIS, e-wallet, VA, dan kartu pada portal pelanggan.</span>
                        </span>
                        <span class="switch">
                            <input type="checkbox" id="midtrans_enabled" name="midtrans_enabled" value="1" <?= $midtransEnabled ? 'checked' : '' ?> <?= $midtransConfigured ? '' : 'disabled' ?>>
                            <span></span>
                        </span>
                    </label>
                    <?php if (!$midtransConfigured): ?>
                        <p class="tiny muted mt-1 mb-0">Isi kredensial Midtrans di file <code>.env</code> lalu muat ulang halaman ini untuk mengaktifkan opsi.</p>
                    <?php endif; ?>
                    <p class="tiny muted mt-2 mb-0">URL notifikasi: <code><?= e(url('/payments/midtrans/notification')) ?></code></p>
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head"><h2>Notifikasi WhatsApp</h2></div>
                <div class="card__body">
                    <div class="notice-strip <?= $whatsappConfigured ? '' : 'notice-strip--warning' ?>">
                        <?php if ($whatsappConfigured): ?>
                            Gateway terdeteksi: <?= e($whatsappUrl) ?>
                        <?php else: ?>
                            Gateway WhatsApp belum dikonfigurasi di .env.
                        <?php endif; ?>
                    </div>
                    <p class="small muted">
                        Kredensial gateway disimpan di <code>.env</code> (<code>WA_API_URL</code>, <code>WA_API_KEY</code>).
                        Notifikasi otomatis dikirim saat tagihan terbit, pembayaran lunas, dan bukti pembayaran ditolak.
                    </p>
                    <label class="toggle-row" for="whatsapp_notify_enabled" style="cursor: pointer;">
                        <span>
                            <strong style="display: block; font-size: 13px;">Aktifkan notifikasi WhatsApp</strong>
                            <span class="tiny muted">Kirim pesan otomatis ke nomor WhatsApp pelanggan.</span>
                        </span>
                        <span class="switch">
                            <input type="checkbox" id="whatsapp_notify_enabled" name="whatsapp_notify_enabled" value="1" <?= $whatsappEnabled ? 'checked' : '' ?> <?= $whatsappConfigured ? '' : 'disabled' ?>>
                            <span></span>
                        </span>
                    </label>
                    <?php if (!$whatsappConfigured): ?>
                        <p class="tiny muted mt-1 mb-0">Isi <code>WA_API_URL</code> dan <code>WA_API_KEY</code> di file <code>.env</code> lalu muat ulang halaman ini untuk mengaktifkan opsi.</p>
                    <?php endif; ?>
                    <div class="form-grid mt-2">
                        <div class="form-field form-field--full">
                            <label for="test_phone">Nomor WhatsApp untuk tes</label>
                            <input class="input" id="test_phone" name="test_phone" value="<?= e((string) old('test_phone', '')) ?>" maxlength="32" placeholder="081234567890" inputmode="tel">
                            <span class="hint">Isi nomor untuk mencoba pengiriman pesan; kosongkan bila hanya ingin mengecek koneksi.</span>
                        </div>
                        <div class="form-field form-field--full">
                            <label for="test_message">Pesan tes (opsional)</label>
                            <textarea class="input" id="test_message" name="test_message" rows="2" maxlength="500" placeholder="Kosongkan untuk memakai pesan tes bawaan."><?= e((string) old('test_message', '')) ?></textarea>
                        </div>
                    </div>
                    <p class="tiny muted mt-2 mb-0">Log pengiriman: <code>storage/logs/whatsapp.log</code></p>
                    <button class="btn btn-secondary btn-block mt-1" type="submit" name="action" value="status" formaction="<?= e(url('/admin/pengaturan/whatsapp/test')) ?>" formnovalidate>
                        Tes Koneksi Gateway
                    </button>
                    <button class="btn btn-primary btn-block mt-1" type="submit" name="action" value="send" formaction="<?= e(url('/admin/pengaturan/whatsapp/test')) ?>" formnovalidate>
                        Kirim Pesan Tes
                    </button>
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head"><h2>Integrasi MikroTik</h2></div>
                <div class="card__body">
                    <div class="notice-strip <?= $mikrotikConfigured ? '' : 'notice-strip--warning' ?>">
                        <?php if ($mikrotikConfigured): ?>
                            <?= e(strtoupper($mikrotikSummary['mode'])) ?> &middot; <?= e($mikrotikSummary['host']) ?>:<?= (int) $mikrotikSummary['port'] ?>
                        <?php else: ?>
                            Kredensial MikroTik belum diisi di .env.
                        <?php endif; ?>
                    </div>
                    <label class="toggle-row" for="mikrotik_enabled" style="cursor: pointer;">
                        <span>
                            <strong style="display: block; font-size: 13px;">Aktifkan integrasi MikroTik</strong>
                            <span class="tiny muted">Sinkronkan akun PPPoE/hotspot dan isolir otomatis saat menunggak.</span>
                        </span>
                        <span class="switch">
                            <input type="checkbox" id="mikrotik_enabled" name="mikrotik_enabled" value="1" <?= $mikrotikEnabled ? 'checked' : '' ?> <?= $mikrotikConfigured ? '' : 'disabled' ?>>
                            <span></span>
                        </span>
                    </label>

                    <div class="form-field mt-2">
                        <label for="mikrotik_default_profile">Profil default</label>
                        <input class="input" id="mikrotik_default_profile" name="mikrotik_default_profile" value="<?= e($field('mikrotik_default_profile', 'default')) ?>" maxlength="64">
                        <span class="hint">Profil PPPoE/hotspot untuk pelanggan aktif.</span>
                    </div>
                    <div class="form-field">
                        <label for="mikrotik_isolir_profile">Profil isolir</label>
                        <input class="input" id="mikrotik_isolir_profile" name="mikrotik_isolir_profile" value="<?= e($field('mikrotik_isolir_profile', 'isolir')) ?>" maxlength="64">
                        <span class="hint">Dipakai bila mode penangguhan = pindah profil.</span>
                    </div>
                    <div class="form-field">
                        <label for="mikrotik_suspend_mode">Mode penangguhan</label>
                        <select class="select" id="mikrotik_suspend_mode" name="mikrotik_suspend_mode">
                            <option value="disable" <?= $mikrotikSuspendMode === 'disable' ? 'selected' : '' ?>>Nonaktifkan akun (disable)</option>
                            <option value="profile" <?= $mikrotikSuspendMode === 'profile' ? 'selected' : '' ?>>Pindahkan ke profil isolir</option>
                        </select>
                    </div>
                    <label class="toggle-row" for="mikrotik_kick_active" style="cursor: pointer;">
                        <span>
                            <strong style="display: block; font-size: 13px;">Putuskan sesi aktif saat perubahan</strong>
                            <span class="tiny muted">Agar perubahan profil/status langsung berlaku.</span>
                        </span>
                        <span class="switch">
                            <input type="checkbox" id="mikrotik_kick_active" name="mikrotik_kick_active" value="1" <?= $mikrotikKickActive ? 'checked' : '' ?>>
                            <span></span>
                        </span>
                    </label>

                    <p class="tiny muted mt-2 mb-0">
                        Kredensial router disimpan di <code>.env</code> (<code>MIKROTIK_*</code>).
                        Mode <?= e(strtoupper($mikrotikSummary['mode'])) ?> memakai port <?= (int) $mikrotikSummary['port'] ?>.
                    </p>
                    <button class="btn btn-secondary btn-block mt-1" type="submit" formaction="<?= e(url('/admin/pengaturan/mikrotik/test')) ?>" formnovalidate>
                        Tes Koneksi Router
                    </button>
                </div>
            </div>

            <div class="card mb-2">
                <div class="card__head"><h2>Simpan perubahan</h2></div>
                <div class="card__body">
                    <p class="small muted">Pastikan data sudah benar. Perubahan berlaku untuk halaman publik, tagihan baru, dan instruksi pembayaran.</p>
                    <button class="btn btn-primary btn-block" type="submit">Simpan Pengaturan</button>
                    <a class="btn btn-ghost btn-block mt-1" href="<?= e(url('/admin')) ?>">Batal</a>
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Informasi sistem</h2></div>
                <div class="card__body">
                    <dl class="detail-list detail-list--single">
                        <div><dt>URL aplikasi</dt><dd style="word-break: break-all;"><?= e(url('/')) ?></dd></div>
                        <div><dt>Zona waktu</dt><dd><?= e((string) config('timezone', 'Asia/Jakarta')) ?></dd></div>
                        <div><dt>Cron penagihan</dt><dd><code>php bin/console billing:run</code></dd></div>
                    </dl>
                </div>
            </div>
        </aside>
    </div>
</form>

<template id="account-row-template">
    <div class="account-row" data-account-row>
        <div class="form-field">
            <label>Nama bank / e-wallet
                <input class="input" name="accounts[__INDEX__][label]" value="" maxlength="40" placeholder="BRI" required>
            </label>
        </div>
        <div class="form-field">
            <label>Nomor rekening
                <input class="input" name="accounts[__INDEX__][number]" value="" maxlength="40" placeholder="0123456789" inputmode="numeric" required>
            </label>
        </div>
        <div class="form-field">
            <label>Atas nama
                <input class="input" name="accounts[__INDEX__][holder]" value="" maxlength="120" placeholder="Nama pemilik rekening">
            </label>
        </div>
        <div class="form-field">
            <label>Jenis
                <select class="select" name="accounts[__INDEX__][type]">
                    <option value="bank">Bank</option>
                    <option value="ewallet">E-wallet</option>
                </select>
            </label>
        </div>
        <button class="btn btn-ghost btn-sm account-row__remove" type="button" data-remove-account>Hapus</button>
    </div>
</template>

<script>
(function () {
    'use strict';

    const list = document.querySelector('[data-account-rows]');
    const template = document.getElementById('account-row-template');
    const addButton = document.querySelector('[data-add-account]');

    addButton?.addEventListener('click', function () {
        if (!list || !template) return;

        const indexes = Array.from(list.querySelectorAll('[name^="accounts["]')).map(function (element) {
            const match = element.name.match(/^accounts\[(\d+)\]/);
            return match ? Number(match[1]) : 0;
        });
        const nextIndex = indexes.length > 0 ? Math.max.apply(null, indexes) + 1 : 0;
        const fragment = template.content.cloneNode(true);

        fragment.querySelectorAll('[name*="__INDEX__"]').forEach(function (input) {
            input.name = input.name.replace('__INDEX__', String(nextIndex));
        });

        list.appendChild(fragment);
        list.lastElementChild?.querySelector('input')?.focus();
    });

    list?.addEventListener('click', function (event) {
        const button = event.target.closest('[data-remove-account]');
        if (!button) return;

        if (list.querySelectorAll('[data-account-row]').length <= 1) {
            window.alert('Minimal satu rekening harus tetap ada.');
            return;
        }

        button.closest('[data-account-row]')?.remove();
    });
})();
</script>
