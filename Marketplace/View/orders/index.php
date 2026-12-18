<div class="stat-grid stat-grid-4">
    <div class="stat-card"><span class="stat-icon bg-indigo"><?= icon('box') ?></span><div><small>Total orders</small><strong><?= (int)$stats['total'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-amber"><?= icon('clock') ?></span><div><small>In progress</small><strong><?= (int)($stats['pending'] + $stats['active']) ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-green"><?= icon('check') ?></span><div><small>Delivered</small><strong><?= (int)$stats['delivered'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-pink"><?= icon('cash') ?></span><div><small>Total spent</small><strong><?= money($stats['gross']) ?></strong></div></div>
</div>

<div class="card">
    <div class="card-head">
        <h2>Order history</h2>
        <div class="filter-tabs">
            <a href="<?= url('orders') ?>" class="<?= $status === '' ? 'active' : '' ?>">All</a>
            <?php foreach (OrderModel::STATUSES as $s): ?>
                <a href="<?= url('orders', ['status' => $s]) ?>" class="<?= $status === $s ? 'active' : '' ?>"><?= e($s) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php if (!$orders): ?>
        <div class="empty-state"><?= icon('box', 40) ?><h3>No orders here</h3><p class="muted">When you place an order it will show up here.</p><a href="<?= url('products') ?>" class="btn btn-primary">Browse products</a></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Order</th><th>Items</th><th>Seller</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($orders as $o): ?>
                    <tr>
                        <td><strong><?= e($o['order_number']) ?></strong></td>
                        <td class="truncate" title="<?= e($o['product_names']) ?>"><?= e($o['product_names']) ?></td>
                        <td><?= e($o['seller_name']) ?></td>
                        <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
                        <td><?= money($o['total_amount']) ?></td>
                        <td><span class="status <?= status_class($o['status']) ?>"><?= e($o['status']) ?></span></td>
                        <td><a href="<?= url('order', ['id' => $o['id']]) ?>" class="btn btn-ghost btn-sm">Track</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
