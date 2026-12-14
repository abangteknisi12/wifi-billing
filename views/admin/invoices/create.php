<?php
$customerId = (int) old('customer_id', '0');
?>
<div class="breadcrumb">
    <a href="<?= e(url('/admin')) ?>">Dashboard</a>
    <span>/</span>
    <a href="<?= e(url('/admin/tagihan')) ?>">Tagihan</a>
    <span>/</span>
    <strong>Buat Tagihan</strong>
</div>

<div class="page-head">
    <div>
        <h1>Buat Tagihan Manual</h1>
        <p>Gunakan untuk tagihan tambahan, denda, atau penyesuaian di luar siklus bulanan.</p>
    </div>
    <a class="btn btn-secondary" href="<?= e(url('/admin/tagihan')) ?>">Kembali</a>
</div>

<div class="detail-grid">
    <div class="card">
        <div class="card__head"><h2>Detail tagihan</h2></div>
        <div class="card__body">
            <form method="post" action="<?= e(url('/admin/tagihan')) ?>">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-field form-field--full">
                        <label for="customer_id">Pelanggan</label>
                        <select class="select" id="customer_id" name="customer_id" required>
                            <option value="">Pilih pelanggan</option>
                            <?php foreach ($customers as $customer): ?>
                                <option value="<?= (int) $customer['id'] ?>" <?= $customerId === (int) $customer['id'] ? 'selected' : '' ?>>
                                    <?= e($customer['customer_code']) ?> &middot; <?= e($customer['name']) ?><?= !empty($customer['package_name']) ? ' &middot; ' . e($customer['package_name']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (error('customer_id')): ?><span class="field-error"><?= e(error('customer_id')) ?></span><?php endif; ?>
                    </div>
                    <div class="form-field form-field--full">
                        <label for="description">Deskripsi tagihan</label>
                        <input class="input" id="description" name="description" value="<?= e(old('description')) ?>" maxlength="190" placeholder="Contoh: Biaya pemindahan perangkat" required>
                        <?php if (error('description')): ?><span class="field-error"><?= e(error('description')) ?></span><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="amount">Nominal (Rp)</label>
                        <input class="input" id="amount" name="amount" type="number" min="1" step="1000" value="<?= e(old('amount')) ?>" required>
                        <?php if (error('amount')): ?><span class="field-error"><?= e(error('amount')) ?></span><?php endif; ?>
                    </div>
                    <div class="form-field">
                        <label for="due_date">Jatuh tempo</label>
                        <input class="input" id="due_date" name="due_date" type="date" value="<?= e(old('due_date', $defaultDueDate)) ?>" required>
                        <?php if (error('due_date')): ?><span class="field-error"><?= e(error('due_date')) ?></span><?php endif; ?>
                    </div>
                    <div class="form-field form-field--full">
                        <label for="notes">Catatan (opsional)</label>
                        <textarea class="textarea" id="notes" name="notes" rows="3" maxlength="500"><?= e(old('notes')) ?></textarea>
                        <?php if (error('notes')): ?><span class="field-error"><?= e(error('notes')) ?></span><?php endif; ?>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn-primary" type="submit">Buat Tagihan</button>
                    <a class="btn btn-ghost" href="<?= e(url('/admin/tagihan')) ?>">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <aside class="card">
        <div class="card__head"><h2>Informasi</h2></div>
        <div class="card__body">
            <p class="small muted">Tagihan manual langsung dapat dibayar pelanggan melalui portal. Nomor tagihan dibuat otomatis dengan format <strong>INV-BULANTAHUN-NOMOR</strong>.</p>
            <ul class="package-card__features">
                <li>Pelanggan dapat membayar online atau transfer manual.</li>
                <li>Admin juga dapat menandai tagihan lunas secara tunai.</li>
                <li>Tagihan manual tidak memengaruhi siklus tagihan bulanan.</li>
            </ul>
        </div>
    </aside>
</div>
