<div class="stat-grid stat-grid-3">
    <div class="stat-card"><span class="stat-icon bg-amber"><?= icon('star') ?></span><div><small>Average rating</small><strong><?= $average['count'] ? e($average['average']) . ' / 5' : '—' ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-indigo"><?= icon('list') ?></span><div><small>Total reviews</small><strong><?= (int)$average['count'] ?></strong></div></div>
    <div class="stat-card"><span class="stat-icon bg-green"><?= icon('check') ?></span><div><small>5-star reviews</small><strong><?= count(array_filter($reviews, fn($r) => (int)$r['rating'] === 5)) ?></strong></div></div>
</div>
<div class="card">
    <div class="card-head"><h2>Reviews of your products</h2></div>
    <?php if (!$reviews): ?>
        <div class="empty-state"><?= icon('star', 40) ?><h3>No reviews yet</h3><p class="muted">Buyers can review products after their order is delivered.</p></div>
    <?php else: ?>
        <?php foreach ($reviews as $r): ?>
            <article class="review">
                <div class="review-head">
                    <span class="avatar avatar-sm"><?= e(initials($r['buyer_name'])) ?></span>
                    <div><strong><?= e($r['buyer_name']) ?></strong> on <a href="<?= url('product', ['id' => $r['product_id']]) ?>"><?= e($r['product_name']) ?></a>
                        <small class="muted"><?= e(date('d M Y', strtotime($r['created_at']))) ?></small></div>
                    <?= stars((float)$r['rating']) ?>
                </div>
                <?php if ($r['comment']): ?><p><?= nl2br(e($r['comment'])) ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
