<section class="page-banner">
    <div class="container">
        <nav class="breadcrumb"><a href="<?= url() ?>">Home</a> / <span>Shopping cart</span></nav>
        <h1>Shopping cart</h1>
    </div>
</section>

<section class="container section-tight">
    <div class="empty-state" data-cart-empty <?= $cart['items'] ? 'hidden' : '' ?>>
        <?= icon('cart', 48) ?>
        <h3>Your cart is empty</h3>
        <p class="muted">Looks like you haven't added anything yet.</p>
        <a href="<?= url('products') ?>" class="btn btn-primary">Start shopping</a>
    </div>

    <?php if ($cart['items']): ?>
    <div class="cart-layout" data-cart-layout>
        <div class="card cart-items">
            <div class="cart-head">
                <h2>Items (<span data-cart-count-text><?= (int)$cart['count'] ?></span>)</h2>
            </div>
            <?php foreach ($cart['items'] as $it): ?>
                <div class="cart-row <?= $it['purchasable'] ? '' : 'cart-row-disabled' ?>" data-cart-row="<?= (int)$it['product_id'] ?>">
                    <a href="<?= url('product', ['id' => $it['product_id']]) ?>" class="cart-thumb"><img src="<?= e(product_image($it['image'])) ?>" alt="<?= e($it['name']) ?>"></a>
                    <div class="cart-info">
                        <a href="<?= url('product', ['id' => $it['product_id']]) ?>" class="cart-name"><?= e($it['name']) ?></a>
                        <div class="muted small">Seller: <?= e($it['seller_name']) ?> · <span class="badge <?= condition_class($it['item_condition']) ?>"><?= e($it['item_condition']) ?></span></div>
                        <div class="muted small">Unit price: <?= money($it['price']) ?></div>
                        <div class="cart-problem" data-cart-problem <?= $it['problem'] ? '' : 'hidden' ?>><?= e($it['problem']) ?></div>
                    </div>
                    <form method="post" action="<?= url('cart-action') ?>" class="cart-qty" data-cart-qty-form>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="product_id" value="<?= (int)$it['product_id'] ?>">
                        <div class="qty-stepper" data-qty-stepper>
                            <button type="button" data-step="-1" aria-label="Decrease">−</button>
                            <input type="number" name="quantity" value="<?= (int)$it['quantity'] ?>" min="1" max="<?= max(1, (int)$it['stock']) ?>" data-cart-qty="<?= (int)$it['product_id'] ?>" aria-label="Quantity" <?= $it['purchasable'] ? '' : 'disabled' ?>>
                            <button type="button" data-step="1" aria-label="Increase">+</button>
                        </div>
                        <noscript><button type="submit" class="btn btn-ghost btn-sm">Update</button></noscript>
                    </form>
                    <div class="cart-line-total" data-line-total><?= money($it['line_total']) ?></div>
                    <form method="post" action="<?= url('cart-action') ?>" data-cart-remove-form>
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="product_id" value="<?= (int)$it['product_id'] ?>">
                        <button type="submit" class="icon-btn danger" title="Remove" data-cart-remove="<?= (int)$it['product_id'] ?>"><?= icon('trash', 18) ?></button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>

        <aside class="card order-summary">
            <h2>Order summary</h2>
            <div class="summary-line"><span>Subtotal</span><strong data-cart-subtotal><?= money($cart['subtotal']) ?></strong></div>
            <div class="summary-line"><span>Campus delivery</span><strong data-cart-delivery><?= $cart['delivery'] > 0 ? money($cart['delivery']) : 'Free' ?></strong></div>
            <div class="summary-line summary-total"><span>Total</span><strong data-cart-total><?= money($cart['total']) ?></strong></div>
            <div class="alert alert-warning small" data-cart-warning <?= $cart['has_problems'] ? '' : 'hidden' ?>>Some items are unavailable or exceed stock. Fix or remove them to check out.</div>
            <a href="<?= url('checkout') ?>" class="btn btn-primary btn-block btn-lg <?= $cart['has_problems'] ? 'disabled' : '' ?>" data-checkout-btn>Proceed to checkout</a>
            <a href="<?= url('products') ?>" class="btn btn-ghost btn-block">Continue shopping</a>
            <p class="muted small center"><?= icon('lock', 14) ?> Prices and stock are verified again when you place the order.</p>
        </aside>
    </div>
    <?php endif; ?>
</section>
