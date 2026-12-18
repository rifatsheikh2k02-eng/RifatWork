<!DOCTYPE html>
<html lang="en">
<head>
<?php require APP_ROOT . '/View/layouts/head.php'; ?>
</head>
<body>
<header class="site-header">
    <div class="container nav-bar">
        <button type="button" class="icon-btn nav-toggle" data-nav-toggle aria-label="Open menu"><?= icon('menu') ?></button>
        <a href="<?= url() ?>" class="brand">
            <span class="brand-mark">C</span>
            <span class="brand-text"><?= e(APP_NAME) ?><small>Student Marketplace</small></span>
        </a>

        <form class="nav-search" action="<?= url('products') ?>" method="get" role="search" data-live-search>
            <input type="hidden" name="page" value="products">
            <?= icon('search', 18) ?>
            <input type="search" name="q" placeholder="Search books, laptops, calculators…" value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off" aria-label="Search products" data-suggest-input>
            <div class="suggest-box" data-suggest-box hidden></div>
        </form>

        <nav class="nav-links" data-nav-links>
            <a href="<?= url('products') ?>" class="<?= is_active_page('products') ?>">Browse</a>
            <a href="<?= url('categories') ?>" class="<?= is_active_page('categories', 'category') ?>">Categories</a>
            <?php if (has_role('seller')): ?>
                <a href="<?= url('seller-product-new') ?>" class="nav-sell"><?= icon('plus', 16) ?> Sell</a>
            <?php elseif (!is_logged_in()): ?>
                <a href="<?= url('register', ['role' => 'seller']) ?>" class="nav-sell"><?= icon('tag', 16) ?> Start selling</a>
            <?php endif; ?>
        </nav>

        <?php require APP_ROOT . '/View/layouts/user_menu.php'; ?>
    </div>

    <!-- Category strip: built by JavaScript from categories.xml (see JS/product.js loadXmlCategoryStrip) -->
    <div class="category-strip">
        <div class="container">
            <div class="category-strip-inner" data-xml-category-strip>
                <a href="<?= url('categories') ?>" class="chip">All categories</a>
            </div>
        </div>
    </div>
</header>

<?php require APP_ROOT . '/View/layouts/flash.php'; ?>

<main class="site-main">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a href="<?= url() ?>" class="brand brand-light">
                <span class="brand-mark">C</span>
                <span class="brand-text"><?= e(APP_NAME) ?><small>Student Marketplace</small></span>
            </a>
            <p class="footer-text">A safe place for university students to buy and sell books, electronics, study materials and everyday essentials on campus.</p>
        </div>
        <div>
            <h4>Marketplace</h4>
            <a href="<?= url('products') ?>">Browse products</a>
            <a href="<?= url('categories') ?>">All categories</a>
            <a href="<?= url('products', ['sort' => 'newest']) ?>">New listings</a>
        </div>
        <div>
            <h4>Account</h4>
            <?php if (is_logged_in()): ?>
                <a href="<?= url(dashboard_page()) ?>">Dashboard</a>
                <a href="<?= url('profile') ?>">Profile</a>
            <?php else: ?>
                <a href="<?= url('login') ?>">Log in</a>
                <a href="<?= url('register') ?>">Create account</a>
                <a href="<?= url('register', ['role' => 'seller']) ?>">Become a seller</a>
            <?php endif; ?>
        </div>
        <div>
            <h4>Safe trading</h4>
            <p class="footer-text">Meet in public campus spots, check items before paying, and use Cash on Delivery.</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · Web Technologies course project</span>
        <a href="<?= url('categories-xml') ?>" target="_blank" rel="noopener">categories.xml</a>
    </div>
</footer>

<div class="toast-container" id="toast-container" aria-live="polite"></div>

<script src="<?= asset('JS/ajax.js') ?>"></script>
<script src="<?= asset('JS/validation.js') ?>"></script>
<script src="<?= asset('JS/search.js') ?>"></script>
<script src="<?= asset('JS/cart.js') ?>"></script>
<script src="<?= asset('JS/product.js') ?>"></script>
</body>
</html>
