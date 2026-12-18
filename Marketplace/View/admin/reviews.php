<div class="card">
    <div class="card-head">
        <div class="filter-tabs">
            <a href="<?= url('admin-reviews') ?>" class="<?= !$rating ? 'active' : '' ?>">All</a>
            <?php for ($s = 5; $s >= 1; $s--): ?>
                <a href="<?= url('admin-reviews', ['rating' => $s]) ?>" class="<?= $rating === $s ? 'active' : '' ?>"><?= $s ?>★</a>
            <?php endfor; ?>
        </div>
        <form method="get" action="<?= url('admin-reviews') ?>" class="card-tools">
            <input type="hidden" name="page" value="admin-reviews">
            <input type="search" name="q" value="<?= e($search) ?>" class="table-search" placeholder="Product, buyer or text" data-table-filter="#reviews-table" aria-label="Search reviews">
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('search', 16) ?></button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="table" id="reviews-table">
            <thead><tr><th>Product</th><th>Buyer</th><th>Seller</th><th>Rating</th><th>Comment</th><th>Date</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><a href="<?= url('product', ['id' => $r['product_id']]) ?>"><?= e($r['product_name']) ?></a></td>
                    <td><?= e($r['buyer_name']) ?></td>
                    <td><?= e($r['seller_name']) ?></td>
                    <td class="nowrap"><?= stars((float)$r['rating']) ?></td>
                    <td class="wrap"><?= e($r['comment'] ?: '—') ?></td>
                    <td><small><?= e(date('d M Y', strtotime($r['created_at']))) ?></small></td>
                    <td>
                        <form method="post" action="<?= url('admin-review-delete') ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button type="submit" class="icon-btn danger" title="Remove review" data-confirm="Remove this review?"><?= icon('trash', 18) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reviews): ?><tr><td colspan="7" class="muted center">No reviews found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
