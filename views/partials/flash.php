<?php
$messages = flash_messages();
$errors = validation_errors();

if ($messages === [] && $errors === []) {
    return;
}
?>
<div class="flash-stack">
    <?php foreach ($messages as $message): ?>
        <?php $type = in_array($message['type'], ['success', 'danger', 'warning', 'info'], true) ? $message['type'] : 'info'; ?>
        <div class="alert alert--<?= e($type) ?>" role="status">
            <span class="alert__icon" aria-hidden="true"><?= $type === 'success' ? '✓' : ($type === 'danger' ? '!' : 'i') ?></span>
            <p><?= e($message['message']) ?></p>
            <button class="alert__close" type="button" data-dismiss aria-label="Tutup">&times;</button>
        </div>
    <?php endforeach; ?>

    <?php if ($errors !== []): ?>
        <div class="alert alert--danger" role="alert">
            <span class="alert__icon" aria-hidden="true">!</span>
            <p>Periksa kembali isian formulir. <?= count($errors) ?> kolom perlu diperbaiki.</p>
            <button class="alert__close" type="button" data-dismiss aria-label="Tutup">&times;</button>
        </div>
    <?php endif; ?>
</div>
