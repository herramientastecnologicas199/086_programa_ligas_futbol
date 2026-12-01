<?php
if (empty($pager) || (int) ($pager['pages'] ?? 1) <= 1) {
    return;
}
$current = (int) $pager['page'];
$pages = (int) $pager['pages'];
$start = max(1, $current - 2);
$end = min($pages, $start + 4);
$start = max(1, $end - 4);
?>
<nav class="pager" aria-label="Paginación">
    <span>Mostrando <?= (int) $pager['from'] ?>–<?= (int) $pager['to'] ?> de <?= (int) $pager['total'] ?></span>
    <div class="pager-links">
        <?php if ($current > 1): ?>
            <a href="<?= e(pager_href($current - 1)) ?>">Anterior</a>
        <?php endif; ?>
        <?php if ($start > 1): ?>
            <a href="<?= e(pager_href(1)) ?>">1</a>
            <?php if ($start > 2): ?><span class="gap">…</span><?php endif; ?>
        <?php endif; ?>
        <?php for ($i = $start; $i <= $end; $i++): ?>
            <?php if ($i === $current): ?>
                <span class="on" aria-current="page"><?= $i ?></span>
            <?php else: ?>
                <a href="<?= e(pager_href($i)) ?>"><?= $i ?></a>
            <?php endif; ?>
        <?php endfor; ?>
        <?php if ($end < $pages): ?>
            <?php if ($end < $pages - 1): ?><span class="gap">…</span><?php endif; ?>
            <a href="<?= e(pager_href($pages)) ?>"><?= $pages ?></a>
        <?php endif; ?>
        <?php if ($current < $pages): ?>
            <a href="<?= e(pager_href($current + 1)) ?>">Siguiente</a>
        <?php endif; ?>
    </div>
</nav>
