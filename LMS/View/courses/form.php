<?php defined('LMS_APP') or exit('No direct script access.');
$v = fn($k, $d = '') => $course[$k] ?? $d;
$img = course_image_url($v('image') ?: null); ?>
<div class="page-head">
    <div><a class="back-link" href="<?= $isEdit ? url('course/view', ['id' => $v('id')]) : url(has_role('admin') ? 'course/index' : 'teacher/courses') ?>"><?= icon('arrow-left') ?> Back</a>
        <h2><?= $isEdit ? 'Edit ' . e($v('code')) : 'Create a new course' ?></h2></div>
</div>
<form class="card form" method="post" enctype="multipart/form-data" data-validate novalidate
      action="<?= $isEdit ? url('course/edit', ['id' => $v('id')]) : url('course/create') ?>">
    <div class="card-body">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label for="code">Course code</label>
                <input class="form-control<?= invalid($errors, 'code') ?>" id="code" name="code" value="<?= e($v('code')) ?>" required maxlength="20" placeholder="e.g. CSE-310" pattern="[A-Za-z0-9\-]+">
                <?= field_error($errors, 'code') ?>
            </div>
            <div class="form-group">
                <label for="title">Course title</label>
                <input class="form-control<?= invalid($errors, 'title') ?>" id="title" name="title" value="<?= e($v('title')) ?>" required minlength="3" maxlength="150">
                <?= field_error($errors, 'title') ?>
            </div>
            <div class="form-group full">
                <label for="description">Description</label>
                <textarea class="form-control<?= invalid($errors, 'description') ?>" id="description" name="description" rows="5" required minlength="10"><?= e($v('description')) ?></textarea>
                <?= field_error($errors, 'description') ?>
            </div>
            <div class="form-group">
                <label for="category_id">Category</label>
                <select class="form-control<?= invalid($errors, 'category_id') ?>" id="category_id" name="category_id">
                    <option value="">— Select —</option>
                    <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>"<?= selected($v('category_id'), $c['id']) ?>><?= e($c['name']) ?></option><?php endforeach; ?>
                </select>
                <input class="form-control mt-1" name="new_category" placeholder="…or type a new category" maxlength="80" value="<?= e($v('new_category')) ?>">
                <?= field_error($errors, 'category_id') ?>
            </div>
            <?php if (has_role('admin')): ?>
            <div class="form-group">
                <label for="teacher_id">Teacher</label>
                <select class="form-control<?= invalid($errors, 'teacher_id') ?>" id="teacher_id" name="teacher_id" required>
                    <option value="">— Assign a teacher —</option>
                    <?php foreach ($teachers as $t): ?><option value="<?= $t['teacher_id'] ?>"<?= selected($v('teacher_id'), $t['teacher_id']) ?>><?= e($t['name']) ?> (<?= e($t['department']) ?>)</option><?php endforeach; ?>
                </select>
                <?= field_error($errors, 'teacher_id') ?>
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label for="credit_hours">Credit hours</label>
                <input class="form-control<?= invalid($errors, 'credit_hours') ?>" type="number" step="0.5" min="0.5" max="12" id="credit_hours" name="credit_hours" value="<?= e($v('credit_hours', '3')) ?>" required>
                <?= field_error($errors, 'credit_hours') ?>
            </div>
            <div class="form-group">
                <label for="capacity">Capacity (seats)</label>
                <input class="form-control<?= invalid($errors, 'capacity') ?>" type="number" min="1" max="1000" id="capacity" name="capacity" value="<?= e($v('capacity', '60')) ?>" required>
                <?= field_error($errors, 'capacity') ?>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select class="form-control" id="status" name="status">
                    <?php foreach (['published' => 'Published (visible in catalog)', 'draft' => 'Draft (hidden)', 'archived' => 'Archived'] as $k => $label): ?>
                        <option value="<?= $k ?>"<?= selected($v('status', 'published'), $k) ?>><?= $label ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="image">Cover image <span class="muted">(JPG, PNG, WEBP, GIF · max <?= format_bytes(MAX_IMAGE_SIZE) ?>)</span></label>
                <input class="form-control<?= invalid($errors, 'image') ?>" type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,.gif"
                       data-max-size="<?= MAX_IMAGE_SIZE ?>" data-extensions="jpg,jpeg,png,webp,gif" data-preview="#image-preview">
                <?= field_error($errors, 'image') ?>
                <div class="image-preview" id="image-preview"><?php if ($img): ?><img src="<?= e($img) ?>" alt="Current cover"><?php endif; ?></div>
                <?php if ($img): ?><label class="checkbox"><input type="checkbox" name="remove_image" value="1"> <span>Remove current image</span></label><?php endif; ?>
            </div>
            <div class="form-group full">
                <label class="switch">
                    <input type="checkbox" name="requires_approval" value="1"<?= checked($v('requires_approval')) ?>>
                    <span class="switch-slider"></span>
                    <span>Enrollment requires approval by the teacher or an administrator</span>
                </label>
            </div>
        </div>
    </div>
    <div class="card-footer">
        <a class="btn btn-light" href="<?= $isEdit ? url('course/view', ['id' => $v('id')]) : url(home_route()) ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save changes' : 'Create course' ?></button>
    </div>
</form>
