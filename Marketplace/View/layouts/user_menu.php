<?php
/** Right side of the top navigation: wishlist, cart, notifications, account. */
$u = current_user();
$role = user_role();
?>
<div class="nav-actions">
    <?php if (!$u || $role === 'buyer'): ?>
        <?php if ($u): ?>
        <a href="<?= url('wishlist') ?>" class="icon-btn" title="Wishlist"><?= icon('heart') ?></a>
        <?php endif; ?>
        <a href="<?= url('cart') ?>" class="icon-btn cart-link" title="Shopping cart">
            <?= icon('cart') ?>
            <span class="badge-count" data-cart-count <?= $u && ($c = (new CartModel())->count((int)$u['id'])) ? '' : 'hidden' ?>><?= $u ? (int)($c ?? 0) : 0 ?></span>
        </a>
    <?php endif; ?>

    <?php if ($u): ?>
        <div class="dropdown" data-dropdown>
            <button type="button" class="icon-btn" data-dropdown-toggle data-notif-toggle title="Notifications" aria-haspopup="true">
                <?= icon('bell') ?>
                <span class="badge-count" data-notif-count hidden>0</span>
            </button>
            <div class="dropdown-menu dropdown-wide" role="menu">
                <div class="dropdown-head">
                    <strong>Notifications</strong>
                    <button type="button" class="link-btn" data-notif-readall>Mark all read</button>
                </div>
                <div class="notif-list" data-notif-list><div class="notif-empty">Loading…</div></div>
                <a class="dropdown-foot" href="<?= url('notifications') ?>">View all notifications</a>
            </div>
        </div>
        <div class="dropdown" data-dropdown>
            <button type="button" class="avatar-btn" data-dropdown-toggle aria-haspopup="true">
                <span class="avatar"><?= e(initials($u['full_name'])) ?></span>
                <span class="avatar-name"><?= e(explode(' ', $u['full_name'])[0]) ?></span>
            </button>
            <div class="dropdown-menu" role="menu">
                <div class="dropdown-head">
                    <div><strong><?= e($u['full_name']) ?></strong><br><small class="muted"><?= e(ucfirst($role)) ?> account</small></div>
                </div>
                <a href="<?= url(dashboard_page()) ?>"><?= icon('grid', 16) ?> Dashboard</a>
                <?php if ($role === 'buyer'): ?>
                    <a href="<?= url('orders') ?>"><?= icon('box', 16) ?> My orders</a>
                    <a href="<?= url('wishlist') ?>"><?= icon('heart', 16) ?> Wishlist</a>
                <?php elseif ($role === 'seller'): ?>
                    <a href="<?= url('seller-product-new') ?>"><?= icon('plus', 16) ?> Sell an item</a>
                    <a href="<?= url('seller-orders') ?>"><?= icon('truck', 16) ?> Orders received</a>
                <?php else: ?>
                    <a href="<?= url('admin-products', ['status' => 'pending']) ?>"><?= icon('shield', 16) ?> Review listings</a>
                <?php endif; ?>
                <a href="<?= url('profile') ?>"><?= icon('user', 16) ?> Profile</a>
                <form method="post" action="<?= url('logout') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="dropdown-item-btn"><?= icon('logout', 16) ?> Log out</button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <a href="<?= url('login') ?>" class="btn btn-ghost btn-sm">Log in</a>
        <a href="<?= url('register') ?>" class="btn btn-primary btn-sm">Sign up</a>
    <?php endif; ?>
</div>
