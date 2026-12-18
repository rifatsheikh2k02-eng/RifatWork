<?php
$baseParams = array_filter([
    'q' => $filters['q'], 'category' => $filters['category'] ?: null, 'min' => $filters['min'], 'max' => $filters['max'],
    'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null, 'in_stock' => $filters['in_stock'] ? '1' : null,
], fn($v) => $v !== null && $v !== '');
if ($filters['condition'] && $filters['condition'] !== ['']) {
    $baseParams['condition'] = $filters['condition'];
}
$basePage = 'products';
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb"><a href="<?= url() ?>">Home</a> / <span>Products</span><?php if ($category): ?> / <span><?= e($category['name']) ?></span><?php endif; ?></nav>
        <h1><?= $category ? e($category['name']) : 'Browse products' ?></h1>
        <p class="muted"><?= $category ? e($category['description']) : 'Search, filter and sort every listing on the marketplace. Results update instantly.' ?></p>
    </div>
</section>

<section class="container listing-layout">
    <aside class="filters card" data-filters-panel>
        <div class="filters-head">
            <h3><?= icon('filter', 18) ?> Filters</h3>
            <button type="button" class="icon-btn filters-close" data-filters-close aria-label="Close filters"><?= icon('x') ?></button>
        </div>
        <form id="filter-form" action="<?= url('products') ?>" method="get" data-ajax-filter>
            <input type="hidden" name="page" value="products">
            <div class="form-group">
                <label for="f-q">Keywords</label>
                <input type="search" id="f-q" name="q" value="<?= e($filters['q']) ?>" placeholder="e.g. python book" autocomplete="off">
            </div>
            <div class="form-group">
                <label for="f-category">Category</label>
                <select id="f-category" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $filters['category'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?> (<?= (int)$c['product_count'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Price (<?= e(CURRENCY) ?>)</label>
                <div class="price-range">
                    <input type="number" name="min" min="0" step="1" placeholder="Min <?= (int)$range['min'] ?>" value="<?= e($filters['min']) ?>" aria-label="Minimum price">
                    <span>–</span>
                    <input type="number" name="max" min="0" step="1" placeholder="Max <?= (int)$range['max'] ?>" value="<?= e($filters['max']) ?>" aria-label="Maximum price">
                </div>
                <small class="field-error" data-price-error hidden>Minimum price cannot be higher than maximum.</small>
            </div>
            <div class="form-group">
                <label>Condition</label>
                <?php foreach (ProductModel::CONDITIONS as $cond): ?>
                    <label class="checkbox">
                        <input type="checkbox" name="condition[]" value="<?= e($cond) ?>" <?= in_array($cond, $filters['condition'], true) ? 'checked' : '' ?>>
                        <span><span class="badge-dot <?= condition_class($cond) ?>"></span><?= e($cond) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <label class="checkbox">
                <input type="checkbox" name="in_stock" value="1" <?= $filters['in_stock'] ? 'checked' : '' ?>>
                <span>In stock only</span>
            </label>
            <div class="btn-row">
                <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                <a href="<?= url('products') ?>" class="btn btn-ghost btn-sm" data-reset-filters>Reset</a>
            </div>
        </form>
    </aside>

    <div class="listing-main">
        <div class="listing-toolbar">
            <button type="button" class="btn btn-ghost btn-sm filters-open" data-filters-open><?= icon('filter', 16) ?> Filters</button>
            <p class="results-count" data-results-count><strong><?= (int)$result['total'] ?></strong> product<?= $result['total'] === 1 ? '' : 's' ?> found</p>
            <label class="sort-select">
                <span>Sort by</span>
                <select name="sort" form="filter-form" data-sort-select>
                    <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest first</option>
                    <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Price: low to high</option>
                    <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: high to low</option>
                    <option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>Most viewed</option>
                    <option value="rating" <?= $filters['sort'] === 'rating' ? 'selected' : '' ?>>Top rated</option>
                </select>
            </label>
        </div>

        <div class="results-wrap" data-results-wrap>
            <div class="loading-overlay" data-loading hidden><span class="spinner"></span></div>
            <div class="product-grid" data-product-results>
                <?php foreach ($result['items'] as $p) { require APP_ROOT . '/View/layouts/product_card.php'; } ?>
            </div>
            <div class="empty-state" data-empty-results <?= $result['items'] ? 'hidden' : '' ?>>
                <?= icon('search', 40) ?>
                <h3>No products match your search</h3>
                <p class="muted">Try fewer keywords, a different category or a wider price range.</p>
            </div>
        </div>
        <div data-pagination>
            <?php require APP_ROOT . '/View/layouts/pagination.php'; ?>
        </div>
    </div>
</section>
