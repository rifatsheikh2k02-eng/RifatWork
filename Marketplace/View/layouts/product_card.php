<?php
/**
 * Product card partial. Expects $p (product row) and optional $wishlist (array of ids).
 * The same markup is produced in JavaScript by JS/search.js renderCard() for AJAX results.
 */
$wishlist = $wishlist ?? [];
$saved = in_array((int)$p['id'], $wishlist, true);
$canBuy = !is_logged_in() || has_role('buyer');
?>
<article class="product-card">
    <a href="<?= url('product', ['id' => $p['id']]) ?>" class="product-thumb">
        <img src="<?= e(product_image($p['image'] ?? null)) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
        <span class="badge <?= condition_class($p['item_condition']) ?>"><?= e($p['item_condition']) ?></span>
        <?php if ((int)$p['stock'] === 0): ?><span class="badge badge-soldout">Sold out</span><?php endif; ?>
    </a>
    <?php if ($canBuy): ?>
    <button type="button" class="wish-btn <?= $saved ? 'saved' : '' ?>" data-wishlist="<?= (int)$p['id'] ?>" aria-label="Save to wishlist" title="Save to wishlist"><?= icon('heart', 18) ?></button>
    <?php endif; ?>
    <div class="product-body">
        <div class="product-cat"><?= e($p['category_name']) ?></div>
        <h3 class="product-name"><a href="<?= url('product', ['id' => $p['id']]) ?>"><?= e($p['name']) ?></a></h3>
        <div class="product-meta">
            <?php if ((int)$p['review_count'] > 0): ?>
                <?= stars((float)$p['avg_rating']) ?> <span class="muted">(<?= (int)$p['review_count'] ?>)</span>
            <?php else: ?>
                <span class="muted">No reviews yet</span>
            <?php endif; ?>
        </div>
        <div class="product-seller"><?= icon('user', 14) ?> <?= e($p['seller_name']) ?></div>
        <div class="product-foot">
            <span class="price"><?= money($p['price']) ?></span>
            <?php if ($canBuy && (int)$p['stock'] > 0): ?>
                <button type="button" class="btn btn-primary btn-sm btn-icon" data-add-to-cart="<?= (int)$p['id'] ?>" title="Add to cart"><?= icon('cart', 16) ?><span>Add</span></button>
            <?php endif; ?>
        </div>
    </div>
</article>
