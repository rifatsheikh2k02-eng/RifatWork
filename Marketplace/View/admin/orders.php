<div class="stat-grid stat-grid-4">
    <div class="stat-card"><span class="stat-icon bg-indigo"><?= icon('truck') ?></span><div><small>All orders</small><strong><?= (int)$stats['total'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-amber"><?= icon('clock') ?></span><div><small>Pending</small><strong><?= (int)$stats['pending'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-green"><?= icon('check') ?></span><div><small>Delivered</small><strong><?= (int)$stats['delivered'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-rose"><?= icon('x') ?></span><div><small>Cancelled</small><strong><?= (int)$stats['cancelled'] ?></strong></div></div>
</div>
<div class="card">
    <div class="card-head">
        <div class="filter-tabs">
            <a href="<?= url('admin-orders') ?>" class="<?= $status === '' ? 'active' : '' ?>">All</a>
            <?php foreach (OrderModel::STATUSES as $s): ?>
                <a href="<?= url('admin-orders', ['status' => $s]) ?>" class="<?= $status === $s ? 'active' : '' ?>"><?= e($s) ?></a>
            <?php endforeach; ?>
        </div>
        <form method="get" action="<?= url('admin-orders') ?>" class="card-tools">
            <input type="hidden" name="page" value="admin-orders">
            <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= e($search) ?>" class="table-search" placeholder="Order no., buyer or seller" data-table-filter="#admin-orders-table" aria-label="Search orders">
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('search', 16) ?></button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="table" id="admin-orders-table">
            <thead><tr><th>Order</th><th>Buyer</th><th>Seller</th><th>Items</th><th>Total</th><th>Status</th><th>Change status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): $next = OrderModel::allowedNext($o['status'], 'admin'); ?>
                <tr data-order-row="<?= (int)$o['id'] ?>">
                    <td><strong><?= e($o['order_number']) ?></strong><br><small class="muted"><?= e(date('d M Y', strtotime($o['created_at']))) ?></small></td>
                    <td><?= e($o['buyer_name']) ?></td>
                    <td><?= e($o['seller_name']) ?></td>
                    <td class="truncate" title="<?= e($o['product_names']) ?>"><?= e($o['product_names']) ?></td>
                    <td><?= money($o['total_amount']) ?></td>
                    <td><span class="status <?= status_class($o['status']) ?>" data-status-badge><?= e($o['status']) ?></span></td>
                    <td>
                        <?php if ($next): ?>
                            <select class="status-inline" data-inline-status="<?= (int)$o['id'] ?>" aria-label="Change status">
                                <option value="">Set to…</option>
                                <?php foreach ($next as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?>
                            </select>
                        <?php else: ?><span class="muted small">Final</span><?php endif; ?>
                    </td>
                    <td><a href="<?= url('admin-order', ['id' => $o['id']]) ?>" class="btn btn-ghost btn-sm">View</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?><tr><td colspan="8" class="muted center">No orders found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
