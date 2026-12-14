<div class="auth-card__head">
    <span class="chip mb-1">Area terbatas</span>
    <h2>Panel administrator</h2>
    <p>Masuk untuk mengelola pelanggan, tagihan, dan pembayaran.</p>
</div>

<form method="post" action="<?= e(url('/admin/login')) ?>" novalidate>
    <?= csrf_field() ?>

    <div class="form-field">
        <label for="email">Email admin</label>
        <input class="input" id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="username" autofocus required>
        <?php if (error('email')): ?><span class="field-error"><?= e(error('email')) ?></span><?php endif; ?>
    </div>

    <div class="form-field">
        <label for="password">Password</label>
        <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
        <?php if (error('password')): ?><span class="field-error"><?= e(error('password')) ?></span><?php endif; ?>
    </div>

    <button class="btn btn-primary btn-lg btn-block" type="submit">Masuk ke Panel</button>
</form>

<div class="auth-card__foot">
    <a href="<?= e(url('/')) ?>">&larr; Kembali ke website</a>
    <span class="muted"> &middot; </span>
    <a href="<?= e(url('/login')) ?>">Portal pelanggan</a>
</div>
