<?php
$flow = ['Pending', 'Confirmed', 'Processing', 'Shipped', 'Delivered'];
$reached = [];
foreach ($history as $h) {
    $reached[$h['status']] = $h['created_at'];
}
$currentIndex = array_search($order['status'], $flow, true);
$backPage = ['buyer' => 'orders', 'seller' => 'seller-orders', 'admin' => 'admin-orders'][$role];
?>
<a href="<?= url($backPage) ?>" class="back-link">← Back to orders</a>

<div class="order-header card">
    <div>
        <small class="muted">Order number</small>
        <h2><?= e($order['order_number']) ?></h2>
        <small class="muted">Placed on <?= e(date('d M Y, h:i A', strtotime($order['created_at']))) ?></small>
    </div>
    <div class="order-header-right">
        <span class="status status-lg <?= status_class($order['status']) ?>" data-order-status-badge><?= e($order['status']) ?></span>
        <strong class="order-total"><?= money($order['total_amount']) ?></strong>
    </div>
</div>

<div class="card">
    <h3>Order tracking</h3>
    <?php if ($order['status'] === 'Cancelled'): ?>
        <div class="alert alert-error">This order was cancelled on <?= e(date('d M Y, h:i A', strtotime($reached['Cancelled'] ?? $order['updated_at']))) ?>. Stock was returned to the seller.</div>
    <?php endif; ?>
    <ol class="tracker">
        <?php foreach ($flow as $i => $step): ?>
            <?php $done = $order['status'] !== 'Cancelled' && $currentIndex !== false && $i <= $currentIndex; ?>
            <li class="<?= $done ? 'done' : '' ?> <?= $order['status'] === $step ? 'current' : '' ?>">
                <span class="tracker-dot"><?= $done ? icon('check', 14) : $i + 1 ?></span>
                <strong><?= e($step) ?></strong>
                <small><?= isset($reached[$step]) ? e(date('d M, h:i A', strtotime($reached[$step]))) : '' ?></small>
            </li>
        <?php endforeach; ?>
    </ol>

    <?php if ($next): ?>
        <form class="status-form" method="post" action="<?= url('order-status') ?>" data-order-status-form>
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
            <?php if ($role === 'buyer'): ?>
                <input type="hidden" name="status" value="Cancelled">
                <input type="text" name="note" maxlength="255" placeholder="Reason for cancelling (optional)">
                <button type="submit" class="btn btn-danger" data-confirm="Cancel this order?">Cancel order</button>
            <?php else: ?>
                <label for="status-select">Update status</label>
                <select name="status" id="status-select" data-status-select>
                    <?php foreach ($next as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?>
                </select>
                <input type="text" name="note" maxlength="255" placeholder="Note for the buyer (optional)">
                <button type="submit" class="btn btn-primary">Update</button>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</div>

<div class="order-grid">
    <div class="card">
        <h3>Items</h3>
        <div class="order-items">
            <?php foreach ($items as $it): ?>
                <div class="order-item">
                    <img src="<?= e(product_image($it['image'])) ?>" alt="">
                    <div class="order-item-info">
                        <?php if ($it['product_id']): ?>
                            <a href="<?= url('product', ['id' => $it['product_id']]) ?>"><strong><?= e($it['product_name']) ?></strong></a>
                        <?php else: ?>
                            <strong><?= e($it['product_name']) ?></strong> <small class="muted">(listing removed)</small>
                        <?php endif; ?>
                        <small class="muted"><?= (int)$it['quantity'] ?> × <?= money($it['unit_price']) ?></small>
                    </div>
                    <strong><?= money($it['subtotal']) ?></strong>

                    <?php if ($role === 'buyer' && $order['status'] === 'Delivered' && $it['product_id']): ?>
                        <div class="order-item-review">
                            <?php if ($it['review_id']): ?>
                                <span class="muted small">Your rating: <?= stars((float)$it['review_rating']) ?></span>
                            <?php else: ?>
                                <details>
                                    <summary class="btn btn-ghost btn-sm"><?= icon('star', 14) ?> Write a review</summary>
                                    <form method="post" action="<?= url('review') ?>" class="review-form" data-validate novalidate>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="order_item_id" value="<?= (int)$it['id'] ?>">
                                        <div class="star-input" data-star-input>
                                            <?php for ($s = 5; $s >= 1; $s--): ?>
                                                <input type="radio" id="r<?= (int)$it['id'] ?>-<?= $s ?>" name="rating" value="<?= $s ?>" required>
                                                <label for="r<?= (int)$it['id'] ?>-<?= $s ?>" title="<?= $s ?> star<?= $s > 1 ? 's' : '' ?>">★</label>
                                            <?php endfor; ?>
                                        </div>
                                        <textarea name="comment" rows="3" maxlength="1000" placeholder="How was the product? (optional)"></textarea>
                                        <button type="submit" class="btn btn-primary btn-sm">Submit review</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="summary-line summary-total"><span>Total</span><strong><?= money($order['total_amount']) ?></strong></div>
    </div>

    <div>
        <div class="card">
            <h3>Delivery & payment</h3>
            <ul class="info-list">
                <li><span>Recipient</span><strong><?= e($order['shipping_name']) ?></strong></li>
                <li><span>Phone</span><strong><?= e($order['shipping_phone']) ?></strong></li>
                <li><span>Address</span><strong><?= e($order['shipping_address']) ?></strong></li>
                <li><span>Payment</span><strong><?= e(OrderModel::PAYMENT_METHODS[$order['payment_method']] ?? $order['payment_method']) ?></strong></li>
                <li><span>Payment status</span><strong class="<?= $order['payment_status'] === 'paid' ? 'text-success' : 'text-warning' ?>"><?= e(ucfirst($order['payment_status'])) ?></strong></li>
                <?php if ($order['notes']): ?><li><span>Buyer note</span><strong><?= e($order['notes']) ?></strong></li><?php endif; ?>
            </ul>
        </div>
        <div class="card">
            <?php if ($role !== 'buyer'): ?>
                <h3>Customer</h3>
                <ul class="info-list">
                    <li><span>Name</span><strong><?= e($order['buyer_name']) ?></strong></li>
                    <li><span>Email</span><strong><?= e($order['buyer_email']) ?></strong></li>
                    <li><span>Phone</span><strong><?= e($order['buyer_phone'] ?: '—') ?></strong></li>
                    <li><span>University</span><strong><?= e($order['buyer_university'] ?: '—') ?></strong></li>
                </ul>
            <?php endif; ?>
            <?php if ($role !== 'seller'): ?>
                <h3>Seller</h3>
                <ul class="info-list">
                    <li><span>Name</span><strong><?= e($order['seller_name']) ?></strong></li>
                    <li><span>Phone</span><strong><?= e($order['seller_phone'] ?: '—') ?></strong></li>
                    <li><span>Email</span><strong><?= e($order['seller_email']) ?></strong></li>
                </ul>
            <?php endif; ?>
        </div>
        <div class="card">
            <h3>Status history</h3>
            <ul class="timeline" data-order-history>
                <?php foreach (array_reverse($history) as $h): ?>
                    <li>
                        <span class="status <?= status_class($h['status']) ?>"><?= e($h['status']) ?></span>
                        <div>
                            <small class="muted"><?= e(date('d M Y, h:i A', strtotime($h['created_at']))) ?><?= $h['changed_by_name'] ? ' · by ' . e($h['changed_by_name']) . ' (' . e($h['changed_by_role']) . ')' : '' ?></small>
                            <?php if ($h['note']): ?><p><?= e($h['note']) ?></p><?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
