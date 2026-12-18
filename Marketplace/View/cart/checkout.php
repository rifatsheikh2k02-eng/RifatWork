<?php
$bySeller = [];
foreach ($cart['items'] as $it) {
    $bySeller[$it['seller_name']][] = $it;
}
?>
<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb"><a href="<?= url() ?>">Home</a> / <a href="<?= url('cart') ?>">Cart</a> / <span>Checkout</span></nav>
        <h1>Checkout</h1>
        <div class="steps"><span class="done">1. Cart</span><span class="active">2. Delivery & payment</span><span>3. Confirmation</span></div>
    </div>
</section>

<section class="container section-tight">
    <form method="post" action="<?= url('checkout') ?>" class="checkout-layout" data-validate novalidate data-checkout-form>
        <?= csrf_field() ?>
        <div>
            <div class="card">
                <h2><?= icon('map', 20) ?> Delivery details</h2>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="name">Full name *</label>
                        <input type="text" id="name" name="name" value="<?= e(old('name', $user['full_name'])) ?>" class="<?= has_error('name') ?>" required minlength="3" maxlength="100">
                        <?= field_error('name') ?>
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone *</label>
                        <input type="tel" id="phone" name="phone" value="<?= e(old('phone', $user['phone'])) ?>" class="<?= has_error('phone') ?>" required pattern="\+?[0-9\s\-]{7,20}">
                        <?= field_error('phone') ?>
                    </div>
                    <div class="form-group span-2">
                        <label for="address">Delivery address / hall & room *</label>
                        <input type="text" id="address" name="address" value="<?= e(old('address', $user['address'])) ?>" class="<?= has_error('address') ?>" required minlength="5" maxlength="255">
                        <?= field_error('address') ?>
                    </div>
                    <div class="form-group span-2">
                        <label for="notes">Note for the seller (optional)</label>
                        <textarea id="notes" name="notes" rows="2" maxlength="255" placeholder="e.g. I'm free after 2 PM near the library"><?= e(old('notes')) ?></textarea>
                    </div>
                </div>
            </div>

            <div class="card">
                <h2><?= icon('cash', 20) ?> Payment method</h2>
                <p class="muted small">This is an academic project, so no real payment is taken. Choose how you will pay the seller.</p>
                <div class="pay-options">
                    <?php $pm = old('payment_method', 'cod'); foreach (OrderModel::PAYMENT_METHODS as $key => $label): ?>
                        <label class="pay-option">
                            <input type="radio" name="payment_method" value="<?= e($key) ?>" <?= $pm === $key ? 'checked' : '' ?> required>
                            <span>
                                <?= icon($key === 'cod' ? 'truck' : 'map', 22) ?>
                                <strong><?= e($label) ?></strong>
                                <small><?= $key === 'cod' ? 'Pay cash when the item is delivered to your hall.' : 'Meet the seller on campus and pay in person.' ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <?= field_error('payment_method') ?>
            </div>
        </div>

        <aside class="card order-summary">
            <h2>Your order</h2>
            <?php if (count($bySeller) > 1): ?>
                <p class="muted small">Your cart has items from <?= count($bySeller) ?> sellers, so <?= count($bySeller) ?> separate orders will be created.</p>
            <?php endif; ?>
            <?php foreach ($bySeller as $seller => $items): ?>
                <div class="checkout-seller">
                    <small class="muted">From <?= e($seller) ?></small>
                    <?php foreach ($items as $it): ?>
                        <div class="checkout-item <?= $it['purchasable'] ? '' : 'cart-row-disabled' ?>">
                            <img src="<?= e(product_image($it['image'])) ?>" alt="">
                            <div><span><?= e($it['name']) ?></span><small class="muted">Qty <?= (int)$it['quantity'] ?> × <?= money($it['price']) ?></small>
                                <?php if ($it['problem']): ?><small class="text-danger"><?= e($it['problem']) ?></small><?php endif; ?></div>
                            <strong><?= money($it['line_total']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            <div class="summary-line"><span>Subtotal</span><strong><?= money($cart['subtotal']) ?></strong></div>
            <div class="summary-line"><span>Campus delivery</span><strong>Free</strong></div>
            <div class="summary-line summary-total"><span>Total to pay</span><strong><?= money($cart['total']) ?></strong></div>
            <?php if ($cart['has_problems']): ?>
                <div class="alert alert-warning small">Please <a href="<?= url('cart') ?>">fix your cart</a> before placing the order.</div>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary btn-block btn-lg" <?= $cart['has_problems'] ? 'disabled' : '' ?> data-place-order>Place order</button>
            <p class="muted small center"><?= icon('shield', 14) ?> Totals are recalculated on the server.</p>
        </aside>
    </form>
</section>
