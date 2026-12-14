<?php
$next = (string) ($_GET['next'] ?? '');
?>
<div class="auth-card__head">
    <h2>Masuk ke portal</h2>
    <p>Kelola tagihan dan pembayaran WiFi Anda.</p>
</div>

<form method="post" action="<?= e(url('/login')) ?>" novalidate>
    <?= csrf_field() ?>
    <?php if ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')): ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
    <?php endif; ?>

    <div class="form-field">
        <label for="email">Email</label>
        <input class="input" id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="email" autofocus required>
        <?php if (error('email')): ?><span class="field-error"><?= e(error('email')) ?></span><?php endif; ?>
    </div>

    <div class="form-field">
        <label for="password">Password</label>
        <input class="input" id="password" name="password" type="password" autocomplete="current-password" required>
        <?php if (error('password')): ?><span class="field-error"><?= e(error('password')) ?></span><?php endif; ?>
    </div>

    <button class="btn btn-primary btn-lg btn-block" type="submit">Masuk</button>

    <div class="auth-card__links">
        <span class="muted">Belum punya akun?</span>
        <a href="<?= e(url('/daftar')) ?>">Daftar sekarang</a>
    </div>
</form>

<div class="auth-card__foot">
    <a href="<?= e(url('/')) ?>">&larr; Kembali ke website</a>
    <span class="muted"> &middot; </span>
    <a href="<?= e(url('/admin/login')) ?>">Login admin</a>
</div>
