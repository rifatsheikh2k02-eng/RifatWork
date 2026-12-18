<div class="card">
    <div class="card-head">
        <div class="filter-tabs">
            <a href="<?= url('seller-orders') ?>" class="<?= $status === '' ? 'active' : '' ?>">All</a>
            <?php foreach (OrderModel::STATUSES as $s): ?>
                <a href="<?= url('seller-orders', ['status' => $s]) ?>" class="<?= $status === $s ? 'active' : '' ?>"><?= e($s) ?></a>
            <?php endforeach; ?>
        </div>
        <form method="get" action="<?= url('seller-orders') ?>" class="card-tools">
            <input type="hidden" name="page" value="seller-orders">
            <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= e($search) ?>" class="table-search" placeholder="Order no. or buyer…" aria-label="Search orders">
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('search', 16) ?></button>
        </form>
    </div>
    <?php if (!$orders): ?>
        <div class="empty-state"><?= icon('truck', 40) ?><h3>No orders found</h3><p class="muted">Orders for your products will appear here.</p></div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Order</th><th>Buyer</th><th>Items</th><th>Total</th><th>Payment</th><th>Status</th><th>Change status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($orders as $o): $next = OrderModel::allowedNext($o['status'], 'seller'); ?>
                <tr data-order-row="<?= (int)$o['id'] ?>">
                    <td><strong><?= e($o['order_number']) ?></strong><br><small class="muted"><?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></small></td>
                    <td><?= e($o['buyer_name']) ?><br><small class="muted"><?= e($o['shipping_phone']) ?></small></td>
                    <td class="truncate" title="<?= e($o['product_names']) ?>"><?= e($o['product_names']) ?></td>
                    <td><?= money($o['total_amount']) ?></td>
                    <td><small><?= e(OrderModel::PAYMENT_METHODS[$o['payment_method']] ?? '') ?></small></td>
                    <td><span class="status <?= status_class($o['status']) ?>" data-status-badge><?= e($o['status']) ?></span></td>
                    <td>
                        <?php if ($next): ?>
                            <select class="status-inline" data-inline-status="<?= (int)$o['id'] ?>" aria-label="Change status">
                                <option value="">Move to…</option>
                                <?php foreach ($next as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?>
                            </select>
                        <?php else: ?><span class="muted small">Final</span><?php endif; ?>
                    </td>
                    <td><a href="<?= url('seller-order', ['id' => $o['id']]) ?>" class="btn btn-ghost btn-sm">Details</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
