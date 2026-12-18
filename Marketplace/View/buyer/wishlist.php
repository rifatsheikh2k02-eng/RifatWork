<div class="card">
    <div class="card-head"><h2>Saved products (<span data-wishlist-total><?= count($items) ?></span>)</h2></div>
    <?php if (!$items): ?>
        <div class="empty-state"><?= icon('heart', 40) ?><h3>Your wishlist is empty</h3><p class="muted">Tap the heart on any product to save it for later.</p><a href="<?= url('products') ?>" class="btn btn-primary">Browse products</a></div>
    <?php else: ?>
        <div class="wishlist-list">
            <?php foreach ($items as $p):
                $available = $p['approval_status'] === 'approved' && (int)$p['is_available'] === 1 && (int)$p['stock'] > 0; ?>
                <div class="wishlist-row" data-wishlist-row="<?= (int)$p['id'] ?>">
                    <a href="<?= url('product', ['id' => $p['id']]) ?>"><img src="<?= e(product_image($p['image'])) ?>" alt=""></a>
                    <div class="wishlist-info">
                        <a href="<?= url('product', ['id' => $p['id']]) ?>"><strong><?= e($p['name']) ?></strong></a>
                        <small class="muted"><?= e($p['category_name']) ?> · <?= e($p['seller_name']) ?> · saved <?= e(time_ago($p['saved_at'])) ?></small>
                        <span class="badge <?= condition_class($p['item_condition']) ?>"><?= e($p['item_condition']) ?></span>
                        <?php if (!$available): ?><span class="badge badge-soldout">Unavailable</span><?php endif; ?>
                    </div>
                    <strong class="price"><?= money($p['price']) ?></strong>
                    <div class="btn-row">
                        <?php if ($available): ?>
                            <button type="button" class="btn btn-primary btn-sm" data-add-to-cart="<?= (int)$p['id'] ?>"><?= icon('cart', 14) ?> Add to cart</button>
                        <?php endif; ?>
                        <form method="post" action="<?= url('wishlist-action') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                            <input type="hidden" name="action" value="remove">
                            <button type="submit" class="btn btn-ghost btn-sm" data-wishlist-remove="<?= (int)$p['id'] ?>"><?= icon('trash', 14) ?> Remove</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
