<?php
$status = (string) $customer['status'];
?>
<div class="page-head">
    <div>
        <h1>Profil Saya</h1>
        <p>Perbarui kontak dan alamat pemasangan, serta keamanan akun portal.</p>
    </div>
    <span class="badge badge--<?= e(status_class($status)) ?>"><?= e(status_label($status)) ?></span>
</div>

<div class="detail-grid">
    <div>
        <div class="card mb-2">
            <div class="card__head">
                <h2>Data pelanggan</h2>
                <span class="tiny muted"><?= e($customer['customer_code']) ?></span>
            </div>
            <div class="card__body">
                <form method="post" action="<?= e(url('/portal/profil')) ?>">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="form-field">
                            <label for="name">Nama lengkap</label>
                            <input class="input" id="name" name="name" value="<?= e(old('name', (string) $user['name'])) ?>" required maxlength="120">
                            <?php if (error('name')): ?><span class="field-error"><?= e(error('name')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="phone">Nomor WhatsApp</label>
                            <input class="input" id="phone" name="phone" value="<?= e(old('phone', (string) ($user['phone'] ?? ''))) ?>" inputmode="tel" placeholder="081234567890" required>
                            <?php if (error('phone')): ?><span class="field-error"><?= e(error('phone')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field form-field--full">
                            <label for="email">Email (tidak dapat diubah)</label>
                            <input class="input" id="email" value="<?= e($user['email']) ?>" disabled>
                            <span class="hint">Hubungi admin jika perlu mengganti email akun.</span>
                        </div>
                        <div class="form-field form-field--full">
                            <label for="address">Alamat pemasangan</label>
                            <input class="input" id="address" name="address" value="<?= e(old('address', (string) ($customer['address'] ?? ''))) ?>" required maxlength="255">
                            <?php if (error('address')): ?><span class="field-error"><?= e(error('address')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="city">Kota / kecamatan</label>
                            <input class="input" id="city" name="city" value="<?= e(old('city', (string) ($customer['city'] ?? ''))) ?>" required maxlength="100">
                            <?php if (error('city')): ?><span class="field-error"><?= e(error('city')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label>Kode pelanggan</label>
                            <input class="input" value="<?= e($customer['customer_code']) ?>" disabled>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-primary" type="submit">Simpan Profil</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h2>Ganti password</h2></div>
            <div class="card__body">
                <p class="small muted">Gunakan password yang kuat, minimal 8 karakter dan mengandung huruf serta angka.</p>
                <form method="post" action="<?= e(url('/portal/profil/password')) ?>" data-confirm="Ganti password akun sekarang?">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="form-field form-field--full">
                            <label for="current_password">Password saat ini</label>
                            <input class="input" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                            <?php if (error('current_password')): ?><span class="field-error"><?= e(error('current_password')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="password">Password baru</label>
                            <input class="input" id="password" name="password" type="password" autocomplete="new-password" required>
                            <?php if (error('password')): ?><span class="field-error"><?= e(error('password')) ?></span><?php endif; ?>
                        </div>
                        <div class="form-field">
                            <label for="password_confirmation">Ulangi password baru</label>
                            <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                            <?php if (error('password_confirmation')): ?><span class="field-error"><?= e(error('password_confirmation')) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn-secondary" type="submit">Ganti Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <aside>
        <div class="plan-banner" style="display: block;" aria-hidden="true">
            <div class="plan-banner__label">Paket aktif</div>
            <h2><?= e($customer['package_name'] ?? '-') ?></h2>
            <p><?= (int) ($customer['speed_mbps'] ?? 0) ?> Mbps &middot; <?= money($customer['package_price'] ?? 0) ?>/bulan</p>
            <div class="plan-banner__right" style="margin-top: 1rem;">
                <div class="plan-banner__stat">
                    <span>Tanggal tagihan</span>
                    <strong>Tanggal <?= (int) $customer['billing_day'] ?></strong>
                </div>
                <div class="plan-banner__stat">
                    <span>Berikutnya</span>
                    <strong><?= e(format_date($customer['next_invoice_date'])) ?></strong>
                </div>
            </div>
        </div>

        <div class="card mb-2">
            <div class="card__head"><h2>Ringkasan akun</h2></div>
            <div class="card__body">
                <dl class="detail-list detail-list--single">
                    <div><dt>Kode pelanggan</dt><dd><?= e($customer['customer_code']) ?></dd></div>
                    <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
                    <div><dt>Telepon</dt><dd><?= e($user['phone'] ?? '-') ?></dd></div>
                    <div><dt>Bergabung</dt><dd><?= e(format_date($customer['created_at'])) ?></dd></div>
                    <div><dt>Aktivasi</dt><dd><?= e(format_date($customer['activated_at'])) ?></dd></div>
                    <div><dt>Status</dt><dd><span class="badge badge--<?= e(status_class($status)) ?>"><?= e(status_label($status)) ?></span></dd></div>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card__head"><h2>Butuh bantuan?</h2></div>
            <div class="card__body">
                <p class="small muted">Perubahan paket atau kendala teknis dapat disampaikan ke admin. Sertakan kode pelanggan Anda.</p>
                <?php if (!empty($settings['company_phone'])): ?>
                    <a class="btn btn-secondary btn-block" href="<?= e(wa_link($settings['company_phone'])) ?>" rel="noopener" target="_blank">Hubungi via WhatsApp</a>
                <?php endif; ?>
                <?php if (!empty($settings['company_email'])): ?>
                    <a class="btn btn-ghost btn-block mt-1" href="mailto:<?= e($settings['company_email']) ?>">Email Admin</a>
                <?php endif; ?>
            </div>
        </div>
    </aside>
</div>
