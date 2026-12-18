<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb"><a href="<?= url() ?>">Home</a> / <span>Categories</span></nav>
        <h1>All categories</h1>
        <p class="muted">This directory is read from <code>categories.xml</code> on the server using PHP SimpleXML.</p>
    </div>
</section>

<section class="container section-tight">
    <?php if (!$parsed['ok']): ?>
        <div class="alert alert-error"><?= e($parsed['error']) ?></div>
    <?php else: ?>
        <div class="xml-meta">
            <span class="pill"><?= icon('code', 14) ?> Source: categories.xml</span>
            <span class="pill"><?= count($parsed['categories']) ?> active categories</span>
            <?php if ($parsed['generated']): ?><span class="pill">Generated <?= e(date('d M Y, H:i', strtotime($parsed['generated']))) ?></span><?php endif; ?>
            <a href="<?= url('categories-xml') ?>" target="_blank" rel="noopener" class="link-arrow">View raw XML <?= icon('arrow', 14) ?></a>
        </div>

        <div class="form-group xml-filter">
            <input type="search" placeholder="Filter categories…" data-xml-dir-filter aria-label="Filter categories">
        </div>

        <div class="directory-grid" data-xml-directory>
            <?php foreach ($parsed['categories'] as $c): ?>
                <a href="<?= url('category', ['slug' => $c['slug']]) ?>" class="directory-card" data-name="<?= e(strtolower($c['name'] . ' ' . $c['description'])) ?>">
                    <span class="category-icon"><?= e($c['icon'] ?: '🛍️') ?></span>
                    <div>
                        <h3><?= e($c['name']) ?></h3>
                        <p><?= e($c['description']) ?></p>
                        <small class="muted">ID <?= (int)$c['id'] ?> · <?= (int)$c['productCount'] ?> product<?= (int)$c['productCount'] === 1 ? '' : 's' ?></small>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="empty-state" data-xml-dir-empty hidden><h3>No category matches your filter</h3></div>
    <?php endif; ?>
</section>
