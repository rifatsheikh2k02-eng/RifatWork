<?php
$role = user_role();
$u = current_user();
$menus = [
    'admin' => [
        ['admin', 'grid', 'Dashboard'],
        ['admin-users', 'users', 'Users'],
        ['admin-products', 'box', 'Products'],
        ['admin-categories', 'tag', 'Categories'],
        ['admin-orders', 'truck', 'Orders'],
        ['admin-reviews', 'star', 'Reviews'],
        ['admin-reports', 'chart', 'Reports'],
        ['admin-activity', 'activity', 'Activity'],
    ],
    'seller' => [
        ['seller', 'grid', 'Dashboard'],
        ['seller-products', 'box', 'My products'],
        ['seller-product-new', 'plus', 'Add product'],
        ['seller-orders', 'truck', 'Orders received'],
        ['seller-customers', 'users', 'Customers'],
        ['seller-reviews', 'star', 'Reviews'],
    ],
    'buyer' => [
        ['buyer', 'grid', 'Dashboard'],
        ['orders', 'box', 'My orders'],
        ['cart', 'cart', 'Shopping cart'],
        ['wishlist', 'heart', 'Wishlist'],
        ['buyer-reviews', 'star', 'My reviews'],
        ['products', 'search', 'Browse products'],
    ],
];
$current = $_GET['page'] ?? 'home';
// Highlight the parent menu entry for detail pages
$aliases = ['seller-product-edit' => 'seller-products', 'seller-order' => 'seller-orders', 'order' => 'orders', 'admin-order' => 'admin-orders'];
$activePage = $aliases[$current] ?? $current;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php require APP_ROOT . '/View/layouts/head.php'; ?>
</head>
<body class="dashboard-body">
<div class="dash-shell">
    <aside class="dash-sidebar" data-sidebar>
        <div class="dash-brand">
            <a href="<?= url() ?>" class="brand brand-light">
                <span class="brand-mark">C</span>
                <span class="brand-text"><?= e(APP_NAME) ?><small><?= e(ucfirst($role)) ?> panel</small></span>
            </a>
            <button type="button" class="icon-btn sidebar-close" data-sidebar-close aria-label="Close menu"><?= icon('x') ?></button>
        </div>
        <nav class="dash-nav">
            <?php foreach ($menus[$role] ?? [] as [$page, $ic, $label]): ?>
                <a href="<?= url($page) ?>" class="<?= $activePage === $page ? 'active' : '' ?>"><?= icon($ic, 18) ?><span><?= e($label) ?></span></a>
            <?php endforeach; ?>
            <div class="dash-nav-sep"></div>
            <a href="<?= url('profile') ?>" class="<?= $activePage === 'profile' ? 'active' : '' ?>"><?= icon('user', 18) ?><span>Profile</span></a>
            <a href="<?= url('notifications') ?>" class="<?= $activePage === 'notifications' ? 'active' : '' ?>"><?= icon('bell', 18) ?><span>Notifications</span></a>
            <a href="<?= url() ?>"><?= icon('store', 18) ?><span>Visit marketplace</span></a>
            <form method="post" action="<?= url('logout') ?>">
                <?= csrf_field() ?>
                <button type="submit"><?= icon('logout', 18) ?><span>Log out</span></button>
            </form>
        </nav>
    </aside>
    <div class="sidebar-backdrop" data-sidebar-close></div>

    <div class="dash-main">
        <header class="dash-topbar">
            <button type="button" class="icon-btn sidebar-open" data-sidebar-open aria-label="Open menu"><?= icon('menu') ?></button>
            <h1 class="dash-title"><?= e($title ?? 'Dashboard') ?></h1>
            <?php require APP_ROOT . '/View/layouts/user_menu.php'; ?>
        </header>
        <?php require APP_ROOT . '/View/layouts/flash.php'; ?>
        <div class="dash-content">
            <?= $content ?>
        </div>
    </div>
</div>

<div class="toast-container" id="toast-container" aria-live="polite"></div>

<script src="<?= asset('JS/ajax.js') ?>"></script>
<script src="<?= asset('JS/validation.js') ?>"></script>
<script src="<?= asset('JS/search.js') ?>"></script>
<script src="<?= asset('JS/cart.js') ?>"></script>
<script src="<?= asset('JS/product.js') ?>"></script>
</body>
</html>
