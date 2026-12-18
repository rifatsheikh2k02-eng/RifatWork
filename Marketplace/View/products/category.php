<?php
$basePage = 'category';
$baseParams = ['slug' => $category['slug'], 'sort' => $sort];
?>
<section class="page-banner category-banner">
    <div class="container">
        <nav class="breadcrumb"><a href="<?= url() ?>">Home</a> / <a href="<?= url('categories') ?>">Categories</a> / <span><?= e($category['name']) ?></span></nav>
        <div class="category-banner-row">
            <span class="category-icon category-icon-lg"><?= e($category['icon'] ?: '🛍️') ?></span>
            <div>
                <h1><?= e($category['name']) ?></h1>
                <p class="muted"><?= e($category['description']) ?></p>
            </div>
        </div>
    </div>
</section>

<section class="container section-tight">
    <div class="chip-row">
        <?php foreach ($others as $o): ?>
            <a href="<?= url('category', ['slug' => $o['slug']]) ?>" class="chip <?= (int)$o['id'] === (int)$category['id'] ? 'chip-active' : '' ?>"><?= e($o['icon']) ?> <?= e($o['name']) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="listing-toolbar">
        <p class="results-count"><strong><?= (int)$result['total'] ?></strong> product<?= $result['total'] === 1 ? '' : 's' ?> in this category</p>
        <form method="get" action="<?= url('category') ?>" class="sort-select">
            <input type="hidden" name="page" value="category">
            <input type="hidden" name="slug" value="<?= e($category['slug']) ?>">
            <span>Sort by</span>
            <select name="sort" data-autosubmit>
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
                <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most viewed</option>
            </select>
        </form>
        <a href="<?= url('products', ['category' => $category['id']]) ?>" class="btn btn-ghost btn-sm"><?= icon('filter', 16) ?> More filters</a>
    </div>

    <?php if ($result['items']): ?>
        <div class="product-grid product-grid-4">
            <?php foreach ($result['items'] as $p) { require APP_ROOT . '/View/layouts/product_card.php'; } ?>
        </div>
        <?php require APP_ROOT . '/View/layouts/pagination.php'; ?>
    <?php else: ?>
        <div class="empty-state"><?= icon('box', 40) ?><h3>Nothing here yet</h3><p class="muted">No products are listed in this category right now.</p>
            <a href="<?= has_role('seller') ? url('seller-product-new') : url('register', ['role' => 'seller']) ?>" class="btn btn-primary">Sell something here</a></div>
    <?php endif; ?>
</section>
