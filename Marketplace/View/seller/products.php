<div class="card">
    <div class="card-head">
        <div class="filter-tabs">
            <a href="<?= url('seller-products') ?>" class="<?= $status === '' ? 'active' : '' ?>">All (<?= (int)$counts['total'] ?>)</a>
            <a href="<?= url('seller-products', ['status' => 'approved']) ?>" class="<?= $status === 'approved' ? 'active' : '' ?>">Approved (<?= (int)$counts['approved'] ?>)</a>
            <a href="<?= url('seller-products', ['status' => 'pending']) ?>" class="<?= $status === 'pending' ? 'active' : '' ?>">Pending (<?= (int)$counts['pending'] ?>)</a>
            <a href="<?= url('seller-products', ['status' => 'rejected']) ?>" class="<?= $status === 'rejected' ? 'active' : '' ?>">Rejected (<?= (int)$counts['rejected'] ?>)</a>
        </div>
        <div class="card-tools">
            <input type="search" class="table-search" placeholder="Quick filter…" data-table-filter="#seller-products-table" aria-label="Filter table">
            <a href="<?= url('seller-product-new') ?>" class="btn btn-primary btn-sm"><?= icon('plus', 16) ?> Add product</a>
        </div>
    </div>

    <?php if (!$products): ?>
        <div class="empty-state"><?= icon('box', 40) ?><h3>No products here</h3><p class="muted">List your first item and start selling.</p><a href="<?= url('seller-product-new') ?>" class="btn btn-primary">Add product</a></div>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table" id="seller-products-table">
            <thead><tr><th>Product</th><th>Price</th><th>Stock</th><th>Approval</th><th>Available</th><th>Rating</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr>
                    <td>
                        <div class="table-product">
                            <img src="<?= e(product_image($p['image'])) ?>" alt="">
                            <div><a href="<?= url('product', ['id' => $p['id']]) ?>"><strong><?= e($p['name']) ?></strong></a>
                                <small class="muted"><?= e($p['category_name']) ?> · <?= e($p['item_condition']) ?> · <?= (int)$p['views'] ?> views</small></div>
                        </div>
                    </td>
                    <td><?= money($p['price']) ?></td>
                    <td class="<?= (int)$p['stock'] === 0 ? 'text-danger' : '' ?>"><?= (int)$p['stock'] ?></td>
                    <td>
                        <span class="status status-<?= e($p['approval_status']) ?>"><?= e(ucfirst($p['approval_status'])) ?></span>
                        <?php if ($p['rejection_reason']): ?><br><small class="text-danger"><?= e($p['rejection_reason']) ?></small><?php endif; ?>
                    </td>
                    <td>
                        <label class="switch" title="Show or hide this product from buyers">
                            <input type="checkbox" data-availability-toggle="<?= (int)$p['id'] ?>" <?= (int)$p['is_available'] === 1 ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                    </td>
                    <td><?= (int)$p['review_count'] ? stars((float)$p['avg_rating']) : '<span class="muted">—</span>' ?></td>
                    <td class="right nowrap">
                        <a href="<?= url('seller-product-edit', ['id' => $p['id']]) ?>" class="icon-btn" title="Edit"><?= icon('edit', 18) ?></a>
                        <form method="post" action="<?= url('seller-product-delete') ?>" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" class="icon-btn danger" title="Delete" data-confirm="Delete &quot;<?= e($p['name']) ?>&quot;? This cannot be undone."><?= icon('trash', 18) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
