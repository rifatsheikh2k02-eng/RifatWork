<div class="card">
    <div class="card-head"><h2>Waiting for your review</h2></div>
    <?php if (!$pending): ?>
        <p class="muted">You have reviewed everything you received. Thank you!</p>
    <?php else: ?>
        <ul class="mini-list">
            <?php foreach ($pending as $r): ?>
                <li>
                    <img src="<?= e(product_image($r['image'])) ?>" alt="">
                    <div><strong><?= e($r['product_name']) ?></strong><small class="muted">Order <?= e($r['order_number']) ?></small></div>
                    <a href="<?= url('order', ['id' => $r['order_id']]) ?>" class="btn btn-primary btn-sm"><?= icon('star', 14) ?> Write review</a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-head"><h2>Reviews you wrote</h2></div>
    <?php if (!$mine): ?>
        <div class="empty-state small"><?= icon('star', 32) ?><p class="muted">No reviews yet.</p></div>
    <?php else: ?>
        <?php foreach ($mine as $r): ?>
            <article class="review">
                <div class="review-head">
                    <div><a href="<?= url('product', ['id' => $r['product_id']]) ?>"><strong><?= e($r['product_name']) ?></strong></a>
                        <small class="muted"><?= e(date('d M Y', strtotime($r['created_at']))) ?></small></div>
                    <?= stars((float)$r['rating']) ?>
                </div>
                <?php if ($r['comment']): ?><p><?= nl2br(e($r['comment'])) ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
