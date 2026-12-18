<div class="welcome-card">
    <div>
        <h2>Your store at a glance</h2>
        <p>Keep listings fresh, confirm new orders quickly and keep your buyers happy.</p>
    </div>
    <a href="<?= url('seller-product-new') ?>" class="btn btn-light"><?= icon('plus', 16) ?> Add product</a>
</div>

<div class="stat-grid" data-live-stats>
    <div class="stat-card"><span class="stat-icon bg-indigo"><?= icon('box') ?></span><div><small>My products</small><strong data-stat="products"><?= (int)$counts['total'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-amber"><?= icon('clock') ?></span><div><small>Awaiting approval</small><strong data-stat="pending_products"><?= (int)$counts['pending'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-sky"><?= icon('truck') ?></span><div><small>Total orders</small><strong data-stat="orders"><?= (int)$stats['total'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-rose"><?= icon('bell') ?></span><div><small>New orders</small><strong data-stat="new_orders"><?= (int)$stats['pending'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-green"><?= icon('cash') ?></span><div><small>Earned (delivered)</small><strong data-stat="revenue"><?= money($stats['revenue']) ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-pink"><?= icon('star') ?></span><div><small>Average rating</small><strong data-stat="rating"><?= $rating['count'] ? e($rating['average']) . ' / 5' : 'No ratings' ?></strong></div></div>
</div>
<p class="muted small stats-updated">Statistics refresh automatically · <span data-stats-updated>now</span></p>

<div class="dash-grid">
    <div class="card">
        <div class="card-head"><h3>Sales in the last 7 days</h3></div>
        <?php require APP_ROOT . '/View/layouts/sales_chart.php'; ?>
    </div>
    <div class="card">
        <div class="card-head"><h3>Low stock</h3><a href="<?= url('seller-products') ?>" class="link-arrow">Manage <?= icon('arrow', 14) ?></a></div>
        <?php if (!$lowStock): ?>
            <p class="muted">All your products have healthy stock.</p>
        <?php else: ?>
            <ul class="mini-list">
                <?php foreach ($lowStock as $p): ?>
                    <li>
                        <img src="<?= e(product_image($p['image'])) ?>" alt="">
                        <div><strong><?= e($p['name']) ?></strong><small class="<?= (int)$p['stock'] === 0 ? 'text-danger' : 'text-warning' ?>"><?= (int)$p['stock'] === 0 ? 'Sold out' : 'Only ' . (int)$p['stock'] . ' left' ?></small></div>
                        <a href="<?= url('seller-product-edit', ['id' => $p['id']]) ?>" class="btn btn-ghost btn-sm">Restock</a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3>Recent orders</h3><a href="<?= url('seller-orders') ?>" class="link-arrow">All orders <?= icon('arrow', 14) ?></a></div>
    <?php if (!$recent): ?>
        <p class="muted">No orders yet. Once buyers order your products they appear here.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Order</th><th>Buyer</th><th>Items</th><th>Total</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($recent as $o): ?>
                <tr>
                    <td><strong><?= e($o['order_number']) ?></strong><br><small class="muted"><?= e(time_ago($o['created_at'])) ?></small></td>
                    <td><?= e($o['buyer_name']) ?></td>
                    <td class="truncate"><?= e($o['product_names']) ?></td>
                    <td><?= money($o['total_amount']) ?></td>
                    <td><span class="status <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
                    <td><a href="<?= url('seller-order', ['id' => $o['id']]) ?>" class="btn btn-ghost btn-sm">Open</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</div>
