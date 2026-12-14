<?php
$currentPage = (int) ($paginator['page'] ?? 1);
$totalPages = (int) ($paginator['pages'] ?? 1);
$totalItems = (int) ($paginator['total'] ?? 0);

if ($totalPages <= 1) {
    return;
}

$start = max(1, $currentPage - 2);
$end = min($totalPages, $currentPage + 2);
?>
<nav class="pagination" aria-label="Navigasi halaman">
    <a class="<?= $currentPage <= 1 ? 'is-disabled' : '' ?>" href="<?= e(query_url(['page' => max(1, $currentPage - 1)])) ?>" aria-label="Halaman sebelumnya">&lsaquo;</a>

    <?php if ($start > 1): ?>
        <a href="<?= e(query_url(['page' => 1])) ?>">1</a>
        <?php if ($start > 2): ?><span class="is-disabled">...</span><?php endif; ?>
    <?php endif; ?>

    <?php for ($page = $start; $page <= $end; $page++): ?>
        <?php if ($page === $currentPage): ?>
            <span class="is-active" aria-current="page"><?= $page ?></span>
        <?php else: ?>
            <a href="<?= e(query_url(['page' => $page])) ?>"><?= $page ?></a>
        <?php endif; ?>
    <?php endfor; ?>

    <?php if ($end < $totalPages): ?>
        <?php if ($end < $totalPages - 1): ?><span class="is-disabled">...</span><?php endif; ?>
        <a href="<?= e(query_url(['page' => $totalPages])) ?>"><?= $totalPages ?></a>
    <?php endif; ?>

    <a class="<?= $currentPage >= $totalPages ? 'is-disabled' : '' ?>" href="<?= e(query_url(['page' => min($totalPages, $currentPage + 1)])) ?>" aria-label="Halaman berikutnya">&rsaquo;</a>

    <span class="pagination__info"><?= number_format($totalItems, 0, ',', '.') ?> data &middot; halaman <?= $currentPage ?> dari <?= $totalPages ?></span>
</nav>
