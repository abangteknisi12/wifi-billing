<?php
$isEdit = $package !== null;
$action = $isEdit ? url('/admin/paket/' . $package['id']) : url('/admin/paket');
$isActive = (int) old('is_active', (string) ($package['is_active'] ?? 1)) === 1;
?>
<div class="breadcrumb">
    <a href="<?= e(url('/admin')) ?>">Dashboard</a>
    <span>/</span>
    <a href="<?= e(url('/admin/paket')) ?>">Paket Internet</a>
    <span>/</span>
    <strong><?= $isEdit ? 'Edit Paket' : 'Tambah Paket' ?></strong>
</div>

<div class="page-head">
    <div>
        <h1><?= $isEdit ? 'Edit Paket' : 'Tambah Paket' ?></h1>
        <p><?= $isEdit ? 'Perbarui informasi paket yang tampil di website dan digunakan untuk penagihan.' : 'Buat paket internet baru untuk pelanggan.' ?></p>
    </div>
    <a class="btn btn-secondary" href="<?= e(url('/admin/paket')) ?>">Kembali</a>
</div>

<div class="detail-grid">
    <div class="card">
        <div class="card__head"><h2>Informasi paket</h2></div>
        <div class="card__body">
            <form method="post" action="<?= e($action) ?>">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-field">
                        <label for="name">Nama paket</label>
                        <input class="input" id="name" name="name" value="<?= e(old('name', (string) ($package['name'] ?? ''))) ?>" placeholder="Contoh: Home 20" required>
                        <?php if (error('name')): ?><span class="field-error"><?= e(error('name')) ?></span><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="speed_mbps">Kecepatan (Mbps)</label>
                        <input class="input" id="speed_mbps" name="speed_mbps" type="number" min="1" max="10000" value="<?= e(old('speed_mbps', (string) ($package['speed_mbps'] ?? ''))) ?>" required>
                        <?php if (error('speed_mbps')): ?><span class="field-error"><?= e(error('speed_mbps')) ?></span><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="price">Harga per bulan (Rp)</label>
                        <input class="input" id="price" name="price" type="number" min="0" step="1000" value="<?= e(old('price', (string) ($package['price'] ?? ''))) ?>" required>
                        <?php if (error('price')): ?><span class="field-error"><?= e(error('price')) ?></span><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="sort_order">Urutan tampil</label>
                        <input class="input" id="sort_order" name="sort_order" type="number" value="<?= e(old('sort_order', (string) ($package['sort_order'] ?? 0))) ?>">
                        <span class="hint">Angka kecil tampil lebih dahulu.</span>
                        <?php if (error('sort_order')): ?><span class="field-error"><?= e(error('sort_order')) ?></span><?php endif; ?>
                    </div>
                    <div class="form-field form-field--full">
                        <label for="description">Deskripsi singkat</label>
                        <input class="input" id="description" name="description" value="<?= e(old('description', (string) ($package['description'] ?? ''))) ?>" placeholder="Contoh: Cocok untuk streaming dan kerja dari rumah" maxlength="255">
                        <?php if (error('description')): ?><span class="field-error"><?= e(error('description')) ?></span><?php endif; ?>
                    </div>
                    <div class="form-field form-field--full">
                        <label for="features">Fitur (satu per baris)</label>
                        <textarea class="textarea" id="features" name="features" rows="6" placeholder="Unlimited tanpa FUP&#10;Gratis biaya instalasi&#10;Dukungan 24/7"><?= e(old('features', (string) ($package['features'] ?? ''))) ?></textarea>
                        <span class="hint">Ditampilkan sebagai daftar fitur pada kartu paket di halaman publik.</span>
                        <?php if (error('features')): ?><span class="field-error"><?= e(error('features')) ?></span><?php endif; ?>
                    </div>
                </div>

                <div class="form-field mt-2">
                    <label class="toggle-row" for="is_active" style="cursor: pointer;">
                        <span>
                            <strong style="display: block; font-size: 13px;">Tampilkan paket di website</strong>
                            <span class="tiny muted">Paket nonaktif tidak dapat dipilih saat pendaftaran.</span>
                        </span>
                        <span class="switch">
                            <input type="checkbox" id="is_active" name="is_active" value="1" <?= $isActive ? 'checked' : '' ?>>
                            <span></span>
                        </span>
                    </label>
                </div>

                <div class="form-actions">
                    <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Paket' ?></button>
                    <a class="btn btn-ghost" href="<?= e(url('/admin/paket')) ?>">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <aside class="card">
        <div class="card__head"><h2>Pratinjau kartu</h2></div>
        <div class="card__body">
            <article class="package-card package-card--featured" style="pointer-events: none;" data-package-preview>
                <span class="package-card__name" data-preview="name"><?= e(old('name', (string) ($package['name'] ?? 'Nama Paket'))) ?></span>
                <div class="package-card__speed"><span data-preview="speed"><?= e(old('speed_mbps', (string) ($package['speed_mbps'] ?? 20))) ?></span><span> Mbps</span></div>
                <p class="package-card__desc" data-preview="description"><?= e(old('description', (string) ($package['description'] ?? 'Deskripsi paket akan tampil di sini.'))) ?></p>
                <div class="package-card__price">
                    <strong data-preview="price"><?= money((float) old('price', (string) ($package['price'] ?? 0))) ?></strong>
                    <span>/ bulan</span>
                </div>
                <button class="btn btn-primary btn-block" type="button" disabled>Pilih Paket</button>
            </article>
            <p class="small muted mt-2 mb-0">Pratinjau diperbarui otomatis saat Anda mengisi formulir.</p>
        </div>
    </aside>
</div>

