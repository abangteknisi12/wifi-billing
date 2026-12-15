<?php
$midtransEnabled = (string) old('midtrans_enabled', $values['midtrans_enabled'] ?? '0') === '1';
$mikrotikEnabled = (string) old('mikrotik_enabled', $values['mikrotik_enabled'] ?? '0') === '1';
$mikrotikSuspendMode = (string) old('mikrotik_suspend_mode', $values['mikrotik_suspend_mode'] ?? 'disable');
$mikrotikKickActive = (string) old('mikrotik_kick_active', $values['mikrotik_kick_active'] ?? '1') === '1';
$field = static fn (string $key, string $default = ''): string => (string) old($key, $values[$key] ?? $default);
?>
<div class="page-head">
    <div>
        <h1>Pengaturan</h1>
        <p>Identitas perusahaan, rekening pembayaran, dan parameter penagihan.</p>
    </div>
    <a class="btn btn-secondary" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">Lihat Website</a>
</div>

<form method="post" action="<?= e(url('/admin/pengaturan')) ?>">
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
                <div class="card__head"><h2>Rekening pembayaran manual</h2></div>
                <div class="card__body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="bank_name">Nama bank</label>
                            <input class="input" id="bank_name" name="bank_name" value="<?= e($field('bank_name')) ?>" required maxlength="60">
                            <?php if (error('bank_name')): ?><span class="field-error"><?= e(error('bank_name')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="bank_account_number">Nomor rekening</label>
                            <input class="input" id="bank_account_number" name="bank_account_number" value="<?= e($field('bank_account_number')) ?>" required maxlength="60">
                            <?php if (error('bank_account_number')): ?><span class="field-error"><?= e(error('bank_account_number')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field form-field--full">
                            <label for="bank_account_name">Nama pemilik rekening</label>
                            <input class="input" id="bank_account_name" name="bank_account_name" value="<?= e($field('bank_account_name')) ?>" required maxlength="120">
                            <?php if (error('bank_account_name')): ?><span class="field-error"><?= e(error('bank_account_name')) ?></span><?php endif; ?>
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
