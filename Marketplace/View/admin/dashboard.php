<div class="stat-grid" data-live-stats>
    <div class="stat-card"><span class="stat-icon bg-indigo"><?= icon('users') ?></span><div><small>Total users</small><strong data-stat="users"><?= (int)($users['buyer'] + $users['seller']) ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-sky"><?= icon('cart') ?></span><div><small>Buyers</small><strong data-stat="buyers"><?= (int)$users['buyer'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-pink"><?= icon('store') ?></span><div><small>Sellers</small><strong data-stat="sellers"><?= (int)$users['seller'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-amber"><?= icon('box') ?></span><div><small>Products</small><strong data-stat="products"><?= (int)$products['total'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-rose"><?= icon('clock') ?></span><div><small>Pending approval</small><strong data-stat="pending_products"><?= (int)$products['pending'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-violet"><?= icon('truck') ?></span><div><small>Orders</small><strong data-stat="orders"><?= (int)$orders['total'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-green"><?= icon('cash') ?></span><div><small>Delivered sales</small><strong data-stat="revenue"><?= money($orders['revenue']) ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-teal"><?= icon('chart') ?></span><div><small>Gross order value</small><strong data-stat="gross"><?= money($orders['gross']) ?></strong></div></div>
</div>
<p class="muted small stats-updated">Statistics refresh automatically · <span data-stats-updated>now</span></p>

<div class="dash-grid">
    <div class="card">
        <div class="card-head"><h3>Order value, last 7 days</h3><a href="<?= url('admin-reports') ?>" class="link-arrow">Reports <?= icon('arrow', 14) ?></a></div>
        <?php require APP_ROOT . '/View/layouts/sales_chart.php'; ?>
    </div>
    <div class="card">
        <div class="card-head"><h3>Waiting for approval</h3><a href="<?= url('admin-products', ['status' => 'pending']) ?>" class="link-arrow">Review all <?= icon('arrow', 14) ?></a></div>
        <?php if (!$pendingProducts): ?>
            <div class="empty-state small"><?= icon('check', 28) ?><p class="muted">All listings are reviewed.</p></div>
        <?php else: ?>
            <ul class="mini-list">
                <?php foreach ($pendingProducts as $p): ?>
                    <li data-approval-row="<?= (int)$p['id'] ?>">
                        <img src="<?= e(product_image($p['image'])) ?>" alt="">
                        <div><a href="<?= url('product', ['id' => $p['id']]) ?>"><strong><?= e($p['name']) ?></strong></a><small class="muted"><?= e($p['seller_name']) ?> · <?= money($p['price']) ?></small></div>
                        <div class="btn-row">
                            <button type="button" class="btn btn-success btn-sm" data-approve="<?= (int)$p['id'] ?>" data-decision="approved"><?= icon('check', 14) ?></button>
                            <button type="button" class="btn btn-danger btn-sm" data-approve="<?= (int)$p['id'] ?>" data-decision="rejected"><?= icon('x', 14) ?></button>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>

<div class="dash-grid">
    <div class="card">
        <div class="card-head"><h3>Latest orders</h3><a href="<?= url('admin-orders') ?>" class="link-arrow">All orders <?= icon('arrow', 14) ?></a></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Order</th><th>Buyer → Seller</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($recentOrders as $o): ?>
                <tr>
                    <td><a href="<?= url('admin-order', ['id' => $o['id']]) ?>"><strong><?= e($o['order_number']) ?></strong></a><br><small class="muted"><?= e(time_ago($o['created_at'])) ?></small></td>
                    <td><?= e($o['buyer_name']) ?> → <?= e($o['seller_name']) ?></td>
                    <td><?= money($o['total_amount']) ?></td>
                    <td><span class="status <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recentOrders): ?><tr><td colspan="4" class="muted">No orders yet.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </div>
    <div class="card">
        <div class="card-head"><h3>Platform activity</h3><a href="<?= url('admin-activity') ?>" class="link-arrow">Full log <?= icon('arrow', 14) ?></a></div>
        <ul class="activity-list">
            <?php foreach ($activity as $a): ?>
                <li><span class="activity-dot"></span><div><strong><?= e($a['details'] ?: $a['action']) ?></strong><small class="muted"><?= e($a['full_name'] ?? 'Guest') ?> · <?= e(time_ago($a['created_at'])) ?></small></div></li>
            <?php endforeach; ?>
        </ul>
    </div>
</div>

<div class="card">
    <div class="card-head"><h3>New members</h3><a href="<?= url('admin-users') ?>" class="link-arrow">Manage users <?= icon('arrow', 14) ?></a></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Joined</th></tr></thead>
        <tbody>
        <?php foreach ($newUsers as $u): ?>
            <tr>
                <td><div class="table-user"><span class="avatar avatar-sm"><?= e(initials($u['full_name'])) ?></span><?= e($u['full_name']) ?></div></td>
                <td><?= e($u['email']) ?></td>
                <td><span class="role-pill role-<?= e($u['role']) ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                <td><span class="status status-<?= e($u['status']) ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                <td><?= e(time_ago($u['created_at'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
