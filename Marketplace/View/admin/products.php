<div class="card">
    <div class="card-head">
        <div class="filter-tabs">
            <a href="<?= url('admin-products') ?>" class="<?= $status === '' ? 'active' : '' ?>">All (<span data-count="total"><?= (int)$counts['total'] ?></span>)</a>
            <a href="<?= url('admin-products', ['status' => 'pending']) ?>" class="<?= $status === 'pending' ? 'active' : '' ?>">Pending (<span data-count="pending"><?= (int)$counts['pending'] ?></span>)</a>
            <a href="<?= url('admin-products', ['status' => 'approved']) ?>" class="<?= $status === 'approved' ? 'active' : '' ?>">Approved (<span data-count="approved"><?= (int)$counts['approved'] ?></span>)</a>
            <a href="<?= url('admin-products', ['status' => 'rejected']) ?>" class="<?= $status === 'rejected' ? 'active' : '' ?>">Rejected (<span data-count="rejected"><?= (int)$counts['rejected'] ?></span>)</a>
        </div>
        <form method="get" action="<?= url('admin-products') ?>" class="card-tools">
            <input type="hidden" name="page" value="admin-products">
            <?php if ($status): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= e($search) ?>" class="table-search" placeholder="Product or seller" data-table-filter="#admin-products-table" aria-label="Search products">
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('search', 16) ?></button>
        </form>
    </div>
    <div class="table-wrap">
        <table class="table" id="admin-products-table">
            <thead><tr><th>Product</th><th>Seller</th><th>Price</th><th>Stock</th><th>Listed</th><th>Approval</th><th class="right">Moderation</th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr data-approval-row="<?= (int)$p['id'] ?>">
                    <td>
                        <div class="table-product">
                            <img src="<?= e(product_image($p['image'])) ?>" alt="">
                            <div><a href="<?= url('product', ['id' => $p['id']]) ?>" target="_blank" rel="noopener"><strong><?= e($p['name']) ?></strong></a>
                                <small class="muted"><?= e($p['category_name']) ?> · <?= e($p['item_condition']) ?><?= (int)$p['is_available'] ? '' : ' · hidden by seller' ?></small></div>
                        </div>
                    </td>
                    <td><?= e($p['seller_name']) ?></td>
                    <td><?= money($p['price']) ?></td>
                    <td><?= (int)$p['stock'] ?></td>
                    <td><small><?= e(date('d M Y', strtotime($p['created_at']))) ?></small></td>
                    <td>
                        <span class="status status-<?= e($p['approval_status']) ?>" data-approval-badge><?= e(ucfirst($p['approval_status'])) ?></span>
                        <small class="text-danger" data-approval-reason><?= e($p['rejection_reason'] ?? '') ?></small>
                    </td>
                    <td class="right nowrap">
                        <button type="button" class="btn btn-success btn-sm" data-approve="<?= (int)$p['id'] ?>" data-decision="approved" <?= $p['approval_status'] === 'approved' ? 'hidden' : '' ?>><?= icon('check', 14) ?> Approve</button>
                        <button type="button" class="btn btn-ghost btn-sm" data-approve="<?= (int)$p['id'] ?>" data-decision="rejected" <?= $p['approval_status'] === 'rejected' ? 'hidden' : '' ?>><?= icon('x', 14) ?> Reject</button>
                        <form method="post" action="<?= url('admin-product-delete') ?>" class="inline" data-remove-product-form>
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                            <input type="hidden" name="reason" value="">
                            <button type="submit" class="icon-btn danger" title="Remove inappropriate product" data-confirm="Remove &quot;<?= e($p['name']) ?>&quot; permanently?"><?= icon('trash', 18) ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$products): ?><tr><td colspan="7" class="muted center">No products found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <noscript><p class="muted small">JavaScript is off: approve or reject from the product page instead.</p></noscript>
</div>
