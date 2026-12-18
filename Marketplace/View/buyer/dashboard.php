<div class="welcome-card">
    <div>
        <h2>Hello, <?= e(explode(' ', current_user()['full_name'])[0]) ?> 👋</h2>
        <p>Track your orders, review what you bought and find your next great deal.</p>
    </div>
    <a href="<?= url('products') ?>" class="btn btn-light"><?= icon('search', 16) ?> Browse products</a>
</div>

<div class="stat-grid" data-live-stats>
    <div class="stat-card"><span class="stat-icon bg-indigo"><?= icon('box') ?></span><div><small>Total orders</small><strong data-stat="orders"><?= (int)$stats['total'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-amber"><?= icon('truck') ?></span><div><small>In progress</small><strong data-stat="active"><?= (int)($stats['pending'] + $stats['active']) ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-green"><?= icon('check') ?></span><div><small>Delivered</small><strong data-stat="delivered"><?= (int)$stats['delivered'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-pink"><?= icon('cash') ?></span><div><small>Total spent</small><strong data-stat="spent"><?= money($stats['gross']) ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-sky"><?= icon('cart') ?></span><div><small>In cart</small><strong data-stat="cart"><?= (int)$cartCount ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-rose"><?= icon('heart') ?></span><div><small>Wishlist</small><strong data-stat="wishlist"><?= (int)$wishlistCount ?></strong></div></div>
</div>
<p class="muted small stats-updated">Statistics refresh automatically · <span data-stats-updated>now</span></p>

<div class="dash-grid">
    <div class="card">
        <div class="card-head"><h3>Recent orders</h3><a href="<?= url('orders') ?>" class="link-arrow">All orders <?= icon('arrow', 14) ?></a></div>
        <?php if (!$recent): ?>
            <div class="empty-state small"><p class="muted">You haven't ordered anything yet.</p><a href="<?= url('products') ?>" class="btn btn-primary btn-sm">Start shopping</a></div>
        <?php else: ?>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($recent as $o): ?>
                    <tr>
                        <td><a href="<?= url('order', ['id' => $o['id']]) ?>"><strong><?= e($o['order_number']) ?></strong></a><br><small class="muted truncate"><?= e($o['product_names']) ?></small></td>
                        <td><?= e(date('d M', strtotime($o['created_at']))) ?></td>
                        <td><?= money($o['total_amount']) ?></td>
                        <td><span class="status <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head"><h3>Waiting for your review</h3><a href="<?= url('buyer-reviews') ?>" class="link-arrow">My reviews <?= icon('arrow', 14) ?></a></div>
        <?php if (!$toReview): ?>
            <div class="empty-state small"><?= icon('star', 28) ?><p class="muted">Nothing to review right now.</p></div>
        <?php else: ?>
            <ul class="mini-list">
                <?php foreach ($toReview as $r): ?>
                    <li>
                        <img src="<?= e(product_image($r['image'])) ?>" alt="">
                        <div><strong><?= e($r['product_name']) ?></strong><small class="muted"><?= e($r['order_number']) ?></small></div>
                        <a href="<?= url('order', ['id' => $r['order_id']]) ?>" class="btn btn-primary btn-sm">Review</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<?php if ($suggested): ?>
<div class="card">
    <div class="card-head"><h3>New on the marketplace</h3><a href="<?= url('products') ?>" class="link-arrow">See all <?= icon('arrow', 14) ?></a></div>
    <div class="product-grid product-grid-4">
        <?php $wishlist = (new WishlistModel())->productIds(user_id()); foreach ($suggested as $p) { require APP_ROOT . '/View/layouts/product_card.php'; } ?>
    </div>
</div>
<?php endif; ?>
