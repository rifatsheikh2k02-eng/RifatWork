<?php $c = $editing ?? []; $val = fn($k, $d = '') => old($k, $c[$k] ?? $d); ?>
<div class="dash-grid dash-grid-wide">
    <div class="card">
        <div class="card-head">
            <h3>All categories</h3>
            <input type="search" class="table-search" placeholder="Filter…" data-table-filter="#cat-table" aria-label="Filter categories">
        </div>
        <div class="table-wrap">
            <table class="table" id="cat-table">
                <thead><tr><th>ID</th><th>Category</th><th>Products</th><th>Status</th><th class="right">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td>#<?= (int)$cat['id'] ?></td>
                        <td><div class="table-user"><span class="category-icon category-icon-sm"><?= e($cat['icon'] ?: '🛍️') ?></span><div><strong><?= e($cat['name']) ?></strong><br><small class="muted"><?= e($cat['description']) ?></small></div></div></td>
                        <td><?= (int)$cat['product_count'] ?></td>
                        <td><span class="status status-<?= e($cat['status']) ?>"><?= e(ucfirst($cat['status'])) ?></span></td>
                        <td class="right nowrap">
                            <a href="<?= url('admin-categories', ['edit' => $cat['id']]) ?>" class="icon-btn" title="Edit"><?= icon('edit', 18) ?></a>
                            <form method="post" action="<?= url('admin-category-delete') ?>" class="inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                <button type="submit" class="icon-btn danger" title="Delete" data-confirm="Delete category &quot;<?= e($cat['name']) ?>&quot;?"><?= icon('trash', 18) ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="card">
            <h3><?= $editing ? 'Edit category' : 'Add a category' ?></h3>
            <form method="post" action="<?= url('admin-category-save') ?>" data-validate novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int)($c['id'] ?? 0) ?>">
                <div class="form-group">
                    <label for="cat-name">Name *</label>
                    <input type="text" id="cat-name" name="name" value="<?= e($val('name')) ?>" class="<?= has_error('name') ?>" required minlength="2" maxlength="100">
                    <?= field_error('name') ?>
                </div>
                <div class="form-group">
                    <label for="cat-desc">Description</label>
                    <textarea id="cat-desc" name="description" rows="3" maxlength="255"><?= e($val('description')) ?></textarea>
                    <?= field_error('description') ?>
                </div>
                <div class="form-grid">
                    <div class="form-group">
                        <label for="cat-icon">Icon (emoji)</label>
                        <input type="text" id="cat-icon" name="icon" value="<?= e($val('icon')) ?>" maxlength="10" placeholder="📚">
                    </div>
                    <div class="form-group">
                        <label for="cat-status">Status</label>
                        <select id="cat-status" name="status">
                            <option value="active" <?= $val('status', 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $val('status') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Save changes' : 'Add category' ?></button>
                    <?php if ($editing): ?><a href="<?= url('admin-categories') ?>" class="btn btn-ghost">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card-head">
                <h3><?= icon('code', 18) ?> categories.xml</h3>
                <button type="button" class="btn btn-ghost btn-sm" data-xml-reload><?= icon('refresh', 14) ?> Reload</button>
            </div>
            <p class="muted small">Every change above re-exports <code>categories.xml</code> with PHP DOMDocument. The list below is loaded with AJAX from <code>ajax/categories.php</code>, which parses the XML file with SimpleXML.</p>
            <div class="xml-preview" data-xml-preview>
                <?php if (!$xml['ok']): ?>
                    <div class="alert alert-error"><?= e($xml['error']) ?></div>
                <?php else: ?>
                    <small class="muted"><?= count($xml['categories']) ?> categories in XML</small>
                <?php endif; ?>
            </div>
            <div class="btn-row">
                <form method="post" action="<?= url('admin-category-export') ?>" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm"><?= icon('download', 14) ?> Export DB → XML</button>
                </form>
                <form method="post" action="<?= url('admin-category-import') ?>" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-ghost btn-sm" data-confirm="Import categories from categories.xml into the database? New names are added, existing ones updated."><?= icon('upload', 14) ?> Import XML → DB</button>
                </form>
                <a href="<?= url('categories-xml') ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><?= icon('eye', 14) ?> View XML</a>
            </div>
        </div>
    </div>
</div>
