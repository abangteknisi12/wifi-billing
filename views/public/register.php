<?php
$firstPackage = $packages[0];
$selected = $firstPackage;
$oldPackageId = (int) old('package_id', $selectedId ?: $firstPackage['id']);

foreach ($packages as $package) {
    if ((int) $package['id'] === $oldPackageId) {
        $selected = $package;
        break;
    }
}
$initialTotal = (float) $selected['price'] + $installationFee;
?>
<section class="section" style="padding-top: 2.5rem;">
    <div class="container">
        <div class="breadcrumb">
            <a href="<?= e(url('/')) ?>">Beranda</a>
            <span>/</span>
            <strong>Pendaftaran</strong>
        </div>
        <div class="page-head">
            <div>
                <h1>Daftar Layanan WiFi</h1>
                <p>Lengkapi data di bawah. Akun portal dan tagihan instalasi akan dibuat otomatis.</p>
            </div>
            <a class="btn btn-secondary" href="<?= e(url('/login')) ?>">Sudah punya akun? Masuk</a>
        </div>

        <div class="register-steps" aria-label="Langkah pendaftaran">
            <span><span class="num">1</span> Pilih paket</span>
            <span><span class="num">2</span> Isi data</span>
            <span><span class="num">3</span> Bayar tagihan</span>
            <span class="is-active"><span class="num">4</span> Aktivasi</span>
        </div>

        <div class="register-layout">
            <div class="card">
                <div class="card__head">
                    <h2>Formulir pendaftaran</h2>
                    <span class="chip">Data aman &amp; terenkripsi</span>
                </div>
                <div class="card__body">
                    <form method="post" action="<?= e(url('/daftar')) ?>" novalidate>
                        <?= csrf_field() ?>
                        <div class="honeypot" aria-hidden="true">
                            <label for="website">Website</label>
                            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                        </div>

                        <fieldset class="form-section">
                            <legend>1. Pilih paket</legend>
                            <div class="package-picker">
                                <?php foreach ($packages as $package): ?>
                                    <label class="package-choice">
                                        <input
                                            type="radio"
                                            name="package_id"
                                            value="<?= (int) $package['id'] ?>"
                                            data-package-input
                                            data-price="<?= (float) $package['price'] ?>"
                                            data-installation="<?= $installationFee ?>"
                                            data-name="<?= e($package['name']) ?>"
                                            data-speed="<?= (int) $package['speed_mbps'] ?>"
                                            <?= (int) $package['id'] === (int) $selected['id'] ? 'checked' : '' ?>
                                        >
                                        <span class="package-choice__box">
                                            <span class="package-choice__radio"></span>
                                            <span class="package-choice__main">
                                                <strong><?= e($package['name']) ?> &middot; <?= (int) $package['speed_mbps'] ?> Mbps</strong>
                                                <span><?= e($package['description'] ?: 'Internet rumah unlimited') ?></span>
                                            </span>
                                            <span class="package-choice__price"><?= money($package['price']) ?>/bln</span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                            <?php if (error('package_id')): ?>
                                <span class="field-error"><?= e(error('package_id')) ?></span>
                            <?php endif; ?>
                        </fieldset>

                        <fieldset class="form-section">
                            <legend>2. Data pelanggan</legend>
                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="name">Nama lengkap</label>
                                    <input class="input" id="name" name="name" value="<?= e(old('name')) ?>" autocomplete="name" required>
                                    <?php if (error('name')): ?><span class="field-error"><?= e(error('name')) ?></span><?php endif; ?>
                                </div>
                                <div class="form-field">
                                    <label for="phone">Nomor WhatsApp</label>
                                    <input class="input" id="phone" name="phone" value="<?= e(old('phone')) ?>" inputmode="tel" placeholder="081234567890" autocomplete="tel" required>
                                    <?php if (error('phone')): ?><span class="field-error"><?= e(error('phone')) ?></span><?php endif; ?>
                                </div>
                                <div class="form-field form-field--full">
                                    <label for="email">Email</label>
                                    <input class="input" id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="email" required>
                                    <span class="hint">Email dipakai untuk login ke portal pelanggan.</span>
                                    <?php if (error('email')): ?><span class="field-error"><?= e(error('email')) ?></span><?php endif; ?>
                                </div>
                                <div class="form-field form-field--full">
                                    <label for="address">Alamat pemasangan</label>
                                    <textarea class="textarea" id="address" name="address" rows="2" autocomplete="street-address" required><?= e(old('address')) ?></textarea>
                                    <?php if (error('address')): ?><span class="field-error"><?= e(error('address')) ?></span><?php endif; ?>
                                </div>
                                <div class="form-field">
                                    <label for="city">Kota / kecamatan</label>
                                    <input class="input" id="city" name="city" value="<?= e(old('city')) ?>" autocomplete="address-level2" required>
                                    <?php if (error('city')): ?><span class="field-error"><?= e(error('city')) ?></span><?php endif; ?>
                                </div>
                                <div class="form-field">
                                    <label for="notes">Catatan (opsional)</label>
                                    <input class="input" id="notes" name="notes" value="<?= e(old('notes')) ?>" placeholder="Patokan alamat, lantai, dll.">
                                    <?php if (error('notes')): ?><span class="field-error"><?= e(error('notes')) ?></span><?php endif; ?>
                                </div>
                            </div>
                        </fieldset>

                        <fieldset class="form-section">
                            <legend>3. Akun portal</legend>
                            <div class="form-grid">
                                <div class="form-field">
                                    <label for="password">Password</label>
                                    <input class="input" id="password" name="password" type="password" autocomplete="new-password" required>
                                    <span class="hint">Minimal 8 karakter, kombinasi huruf dan angka.</span>
                                    <?php if (error('password')): ?><span class="field-error"><?= e(error('password')) ?></span><?php endif; ?>
                                </div>
                                <div class="form-field">
                                    <label for="password_confirmation">Ulangi password</label>
                                    <input class="input" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                                    <?php if (error('password_confirmation')): ?><span class="field-error"><?= e(error('password_confirmation')) ?></span><?php endif; ?>
                                </div>
                            </div>

                            <label class="checkbox">
                                <input type="checkbox" name="terms" value="1" <?= old('terms') ? 'checked' : '' ?>>
                                <span>Saya menyetujui syarat layanan dan data yang saya isi akan digunakan untuk proses pemasangan serta penagihan.</span>
                            </label>
                            <?php if (error('terms')): ?><span class="field-error"><?= e(error('terms')) ?></span><?php endif; ?>
                        </fieldset>

                        <div class="form-actions">
                            <button class="btn btn-primary btn-lg" type="submit">Daftar &amp; Buat Tagihan</button>
                            <a class="btn btn-ghost" href="<?= e(url('/')) ?>">Batal</a>
                        </div>
                    </form>
                </div>
            </div>

            <aside class="summary-card">
                <div class="summary-card__head">
                    <span>Ringkasan pendaftaran</span>
                    <strong data-summary-package><?= e($selected['name']) ?></strong>
                </div>
                <div class="summary-card__body">
                    <div class="summary-row">
                        <span>Kecepatan</span>
                        <strong data-summary-speed><?= (int) $selected['speed_mbps'] ?> Mbps</strong>
                    </div>
                    <div class="summary-row">
                        <span>Langganan pertama</span>
                        <strong data-summary-monthly><?= money($selected['price']) ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Biaya instalasi</span>
                        <strong data-summary-installation><?= money($installationFee) ?></strong>
                    </div>
                    <div class="summary-row summary-row--total">
                        <span>Total tagihan awal</span>
                        <strong data-summary-total><?= money($initialTotal) ?></strong>
                    </div>
                    <p class="small muted mt-2 mb-0">
                        Tagihan dibuat otomatis setelah pendaftaran. Anda dapat memilih pembayaran online
                        atau transfer bank manual.
                    </p>
                </div>
                <div class="summary-note">
                    Tagihan berikutnya akan mengikuti tanggal pendaftaran Anda dan dibuat otomatis setiap bulan.
                </div>
            </aside>
        </div>
    </div>
</section>
