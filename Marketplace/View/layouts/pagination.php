<?php
/** Pagination partial. Expects $result (with page, pages) and $baseParams (query params). */
if (($result['pages'] ?? 1) > 1): ?>
<nav class="pagination" aria-label="Pages">
    <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
        <a href="<?= e(url($basePage, array_merge($baseParams, ['p' => $i]))) ?>" class="<?= $i === $result['page'] ? 'active' : '' ?>" data-page-link="<?= $i ?>"><?= $i ?></a>
    <?php endfor; ?>
</nav>
<?php endif; ?>
