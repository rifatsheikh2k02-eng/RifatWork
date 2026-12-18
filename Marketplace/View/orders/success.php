<section class="container section">
    <div class="success-card card">
        <div class="success-icon"><?= icon('check', 40) ?></div>
        <h1>Thank you! Your order was placed.</h1>
        <p class="muted">The seller has been notified. You can follow the status of your order at any time.</p>
        <?php foreach ($orders as $o): ?>
            <div class="success-order">
                <div>
                    <small class="muted">Order number</small>
                    <strong><?= e($o['order_number']) ?></strong>
                </div>
                <div><small class="muted">Seller</small><strong><?= e($o['seller_name']) ?></strong></div>
                <div><small class="muted">Items</small><strong><?= count($o['items']) ?></strong></div>
                <div><small class="muted">Total</small><strong><?= money($o['total_amount']) ?></strong></div>
                <a href="<?= url('order', ['id' => $o['id']]) ?>" class="btn btn-ghost btn-sm">Track order</a>
            </div>
        <?php endforeach; ?>
        <div class="btn-row center">
            <a href="<?= url('orders') ?>" class="btn btn-primary">View my orders</a>
            <a href="<?= url('products') ?>" class="btn btn-ghost">Continue shopping</a>
        </div>
    </div>
</section>
