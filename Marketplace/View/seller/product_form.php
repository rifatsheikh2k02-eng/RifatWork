<?php
$p = $product ?? [];
$val = fn($k, $d = '') => old($k, $p[$k] ?? $d);
$remaining = MAX_IMAGES_PER_PRODUCT - count($images);
?>
<a href="<?= url('seller-products') ?>" class="back-link">← Back to my products</a>

<?php if ($product): ?>
    <div class="alert alert-info">Saving changes sends this listing back to the admin for approval. To only show or hide it, use the availability switch on <a href="<?= url('seller-products') ?>">My products</a>.</div>
<?php endif; ?>

<form method="post" action="<?= url('seller-product-save') ?>" enctype="multipart/form-data" class="product-form" data-validate novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($p['id'] ?? 0) ?>">
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_UPLOAD_BYTES ?>">

    <div class="card">
        <h3>Basic information</h3>
        <div class="form-group">
            <label for="name">Product name *</label>
            <input type="text" id="name" name="name" value="<?= e($val('name')) ?>" class="<?= has_error('name') ?>" required minlength="3" maxlength="150" placeholder="e.g. Casio fx-991EX Scientific Calculator">
            <?= field_error('name') ?>
        </div>
        <div class="form-group">
            <label for="description">Description *</label>
            <textarea id="description" name="description" rows="6" class="<?= has_error('description') ?>" required minlength="20" maxlength="5000" placeholder="Edition, model, age, any marks or damage, what's included…" data-char-count><?= e($val('description')) ?></textarea>
            <small class="muted"><span data-char-counter>0</span> / 5000 characters (min 20)</small>
            <?= field_error('description') ?>
        </div>
        <div class="form-grid">
            <div class="form-group">
                <label for="category_id">Category *</label>
                <select id="category_id" name="category_id" class="<?= has_error('category_id') ?>" required>
                    <option value="">Choose a category</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (string)$val('category_id') === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['icon'] . ' ' . $c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error('category_id') ?>
            </div>
            <div class="form-group">
                <label>Condition *</label>
                <div class="segmented">
                    <?php foreach (ProductModel::CONDITIONS as $cond): ?>
                        <label><input type="radio" name="item_condition" value="<?= e($cond) ?>" <?= $val('item_condition', 'Good') === $cond ? 'checked' : '' ?> required><span><?= e($cond) ?></span></label>
                    <?php endforeach; ?>
                </div>
                <?= field_error('item_condition') ?>
            </div>
        </div>
    </div>

    <div class="card">
        <h3>Price & availability</h3>
        <div class="form-grid form-grid-3">
            <div class="form-group">
                <label for="price">Price (<?= e(CURRENCY) ?>) *</label>
                <input type="number" id="price" name="price" value="<?= e($val('price')) ?>" class="<?= has_error('price') ?>" required min="1" max="10000000" step="0.01">
                <?= field_error('price') ?>
            </div>
            <div class="form-group">
                <label for="stock">Quantity in stock *</label>
                <input type="number" id="stock" name="stock" value="<?= e($val('stock', '1')) ?>" class="<?= has_error('stock') ?>" required min="0" max="999" step="1">
                <?= field_error('stock') ?>
            </div>
            <div class="form-group">
                <label>Visible to buyers</label>
                <label class="switch-row">
                    <input type="hidden" name="is_available" value="0">
                    <span class="switch"><input type="checkbox" name="is_available" value="1" <?= (string)$val('is_available', '1') === '1' ? 'checked' : '' ?>><span class="slider"></span></span>
                    <span>Available for sale</span>
                </label>
            </div>
        </div>
    </div>

    <div class="card">
        <h3>Photos</h3>
        <?php if ($images): ?>
            <div class="image-manager">
                <?php foreach ($images as $i => $img): ?>
                    <div class="image-tile">
                        <img src="<?= e(product_image($img['image_path'])) ?>" alt="Product photo <?= $i + 1 ?>">
                        <?php if ($i === 0): ?><span class="badge">Cover</span><?php endif; ?>
                        <button type="submit" form="del-img-<?= (int)$img['id'] ?>" class="icon-btn danger" title="Remove photo" data-confirm="Remove this photo?"><?= icon('trash', 16) ?></button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <?php if ($remaining > 0): ?>
            <label class="dropzone <?= has_error('images') ?>" data-dropzone>
                <input type="file" name="images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple data-image-input data-max-files="<?= $remaining ?>" data-max-bytes="<?= MAX_UPLOAD_BYTES ?>" <?= $images ? '' : 'required' ?>>
                <?= icon('upload', 32) ?>
                <strong>Click or drag photos here</strong>
                <small class="muted">JPG, PNG, WEBP or GIF · max <?= MAX_UPLOAD_BYTES / 1024 / 1024 ?> MB each · up to <?= $remaining ?> more photo<?= $remaining > 1 ? 's' : '' ?></small>
            </label>
            <div class="image-preview" data-image-preview></div>
        <?php else: ?>
            <p class="muted">This product already has the maximum of <?= MAX_IMAGES_PER_PRODUCT ?> photos. Remove one to upload another.</p>
        <?php endif; ?>
        <?= field_error('images') ?>
    </div>

    <div class="form-actions">
        <a href="<?= url('seller-products') ?>" class="btn btn-ghost">Cancel</a>
        <button type="submit" class="btn btn-primary btn-lg"><?= $product ? 'Save changes' : 'Submit for approval' ?></button>
    </div>
</form>

<?php foreach ($images as $img): ?>
    <form id="del-img-<?= (int)$img['id'] ?>" method="post" action="<?= url('seller-image-delete') ?>" hidden>
        <?= csrf_field() ?>
        <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
        <input type="hidden" name="image_id" value="<?= (int)$img['id'] ?>">
    </form>
<?php endforeach; ?>
