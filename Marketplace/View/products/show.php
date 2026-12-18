<?php
$p = $product;
$isOwner = has_role('seller') && (int)$p['seller_id'] === user_id();
$canBuy = (!is_logged_in() || has_role('buyer'));
$purchasable = $p['approval_status'] === 'approved' && (int)$p['is_available'] === 1 && (int)$p['stock'] > 0;
$maxQty = max(1, (int)$p['stock'] - (int)$inCart);
?>
<section class="container section-tight">
    <nav class="breadcrumb">
        <a href="<?= url() ?>">Home</a> /
        <a href="<?= url('category', ['slug' => $p['category_slug']]) ?>"><?= e($p['category_name']) ?></a> /
        <span><?= e($p['name']) ?></span>
    </nav>

    <?php if ($p['approval_status'] !== 'approved'): ?>
        <div class="alert alert-warning">This listing is <strong><?= e($p['approval_status']) ?></strong> and is not visible to buyers.
            <?php if ($p['rejection_reason']): ?>Reason: <?= e($p['rejection_reason']) ?><?php endif; ?></div>
    <?php endif; ?>

    <div class="product-detail">
        <div class="gallery" data-gallery>
            <div class="gallery-main">
                <img src="<?= e(product_image($images[0]['image_path'] ?? null)) ?>" alt="<?= e($p['name']) ?>" data-gallery-main>
                <span class="badge badge-lg <?= condition_class($p['item_condition']) ?>"><?= e($p['item_condition']) ?></span>
            </div>
            <?php if (count($images) > 1): ?>
            <div class="gallery-thumbs">
                <?php foreach ($images as $i => $img): ?>
                    <button type="button" class="<?= $i === 0 ? 'active' : '' ?>" data-gallery-thumb="<?= e(product_image($img['image_path'])) ?>">
                        <img src="<?= e(product_image($img['image_path'])) ?>" alt="Photo <?= $i + 1 ?>">
                    </button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="detail-info">
            <a href="<?= url('category', ['slug' => $p['category_slug']]) ?>" class="product-cat"><?= e($p['category_name']) ?></a>
            <h1><?= e($p['name']) ?></h1>
            <div class="detail-rating">
                <?= stars((float)$summary['average']) ?>
                <a href="#reviews"><?= $summary['count'] ? e($summary['average']) . ' · ' . (int)$summary['count'] . ' review' . ($summary['count'] === 1 ? '' : 's') : 'No reviews yet' ?></a>
                <span class="muted">· <?= (int)$p['views'] ?> views</span>
            </div>
            <div class="detail-price"><?= money($p['price']) ?></div>

            <ul class="detail-facts">
                <li><span>Condition</span><strong><span class="badge <?= condition_class($p['item_condition']) ?>"><?= e($p['item_condition']) ?></span></strong></li>
                <li><span>Availability</span><strong>
                    <?php if (!$purchasable): ?><span class="text-danger">Not available</span>
                    <?php elseif ((int)$p['stock'] <= 2): ?><span class="text-warning">Only <?= (int)$p['stock'] ?> left</span>
                    <?php else: ?><span class="text-success"><?= (int)$p['stock'] ?> in stock</span><?php endif; ?>
                </strong></li>
                <li><span>Listed</span><strong><?= e(date('d M Y', strtotime($p['created_at']))) ?></strong></li>
                <li><span>Product ID</span><strong>#<?= (int)$p['id'] ?></strong></li>
            </ul>

            <?php if ($isOwner): ?>
                <div class="owner-box">
                    <p>This is your listing.</p>
                    <a href="<?= url('seller-product-edit', ['id' => $p['id']]) ?>" class="btn btn-primary"><?= icon('edit', 16) ?> Edit product</a>
                </div>
            <?php elseif ($canBuy && $purchasable): ?>
                <form method="post" action="<?= url('cart-action') ?>" class="buy-box" data-add-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                    <div class="qty-stepper" data-qty-stepper>
                        <button type="button" data-step="-1" aria-label="Decrease">−</button>
                        <input type="number" name="quantity" value="1" min="1" max="<?= $maxQty ?>" aria-label="Quantity" data-qty-input>
                        <button type="button" data-step="1" aria-label="Increase">+</button>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg"><?= icon('cart', 18) ?> Add to cart</button>
                    <button type="submit" name="buy_now" value="1" class="btn btn-dark btn-lg" data-buy-now>Buy now</button>
                    <button type="button" class="btn btn-ghost btn-lg wish-inline <?= $inWishlist ? 'saved' : '' ?>" data-wishlist="<?= (int)$p['id'] ?>" title="Save to wishlist"><?= icon('heart', 18) ?></button>
                </form>
                <?php if ($inCart): ?><p class="muted small">You already have <?= (int)$inCart ?> in your <a href="<?= url('cart') ?>">cart</a>.</p><?php endif; ?>
            <?php elseif ($canBuy): ?>
                <div class="alert alert-info">This item is currently unavailable. <button type="button" class="link-btn" data-wishlist="<?= (int)$p['id'] ?>">Save it to your wishlist</button> to check back later.</div>
            <?php else: ?>
                <div class="alert alert-info">Log in with a buyer account to purchase this product.</div>
            <?php endif; ?>

            <div class="seller-card">
                <span class="avatar"><?= e(initials($p['seller_name'])) ?></span>
                <div>
                    <small class="muted">Sold by</small>
                    <strong><?= e($p['seller_name']) ?></strong>
                    <small><?= e($p['seller_university'] ?: 'Student seller') ?> · <?= $sellerRating['count'] ? '★ ' . e($sellerRating['average']) . ' seller rating' : 'New seller' ?></small>
                </div>
            </div>

            <div class="trust-row">
                <span><?= icon('cash', 16) ?> Cash on Delivery</span>
                <span><?= icon('shield', 16) ?> Admin-approved listing</span>
                <span><?= icon('map', 16) ?> Campus meetup</span>
            </div>
        </div>
    </div>

    <div class="detail-tabs card">
        <h2>Description</h2>
        <div class="description"><?= nl2br(e($p['description'])) ?></div>
    </div>

    <div class="detail-tabs card" id="reviews">
        <h2>Ratings & reviews</h2>
        <div class="reviews-layout">
            <div class="rating-summary">
                <div class="rating-big"><?= $summary['count'] ? e($summary['average']) : '–' ?></div>
                <?= stars((float)$summary['average']) ?>
                <p class="muted"><?= (int)$summary['count'] ?> review<?= $summary['count'] === 1 ? '' : 's' ?></p>
                <?php foreach ($summary['distribution'] as $star => $n): ?>
                    <div class="rating-bar">
                        <span><?= $star ?>★</span>
                        <div class="bar"><span style="width: <?= $summary['count'] ? round($n / $summary['count'] * 100) : 0 ?>%"></span></div>
                        <span><?= $n ?></span>
                    </div>
                <?php endforeach; ?>
                <p class="muted small">Only buyers who received this product can review it.</p>
            </div>
            <div class="review-list">
                <?php if (!$reviews): ?>
                    <div class="empty-state small"><?= icon('star', 32) ?><p class="muted">No reviews yet.</p></div>
                <?php endif; ?>
                <?php foreach ($reviews as $r): ?>
                    <article class="review">
                        <div class="review-head">
                            <span class="avatar avatar-sm"><?= e(initials($r['buyer_name'])) ?></span>
                            <div>
                                <strong><?= e($r['buyer_name']) ?></strong>
                                <small class="muted"><?= e(date('d M Y', strtotime($r['created_at']))) ?> · Verified purchase</small>
                            </div>
                            <?= stars((float)$r['rating']) ?>
                        </div>
                        <?php if ($r['comment']): ?><p><?= nl2br(e($r['comment'])) ?></p><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <?php if ($related): ?>
    <div class="section-tight">
        <div class="section-head"><h2>More in <?= e($p['category_name']) ?></h2></div>
        <div class="product-grid product-grid-4">
            <?php $wishlist = []; foreach ($related as $p) { require APP_ROOT . '/View/layouts/product_card.php'; } ?>
        </div>
    </div>
    <?php endif; ?>
</section>
