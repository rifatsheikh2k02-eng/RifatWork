<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head"><div><a class="back-link" href="<?= url('announcement/index') ?>"><?= icon('arrow-left') ?> Announcements</a><h2>New announcement</h2></div></div>
<form class="card form form-narrow" method="post" action="<?= url('announcement/create') ?>" data-validate novalidate>
    <div class="card-body">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label for="course_id">Publish to</label>
                <select class="form-control<?= invalid($errors, 'course_id') ?>" id="course_id" name="course_id" data-toggle-audience <?= has_role('admin') ? '' : 'required' ?>>
                    <?php if (has_role('admin')): ?><option value="">Whole university (global)</option><?php else: ?><option value="">— Select a course —</option><?php endif; ?>
                    <?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>"<?= selected($data['course_id'] ?? '', $c['id']) ?>>Students of <?= e($c['code'] . ' · ' . $c['title']) ?></option><?php endforeach; ?>
                </select>
                <?= field_error($errors, 'course_id') ?>
            </div>
            <?php if (has_role('admin')): ?>
            <div class="form-group" data-audience-group>
                <label for="audience">Audience</label>
                <select class="form-control" id="audience" name="audience">
                    <?php foreach (['all' => 'Everyone', 'students' => 'Students only', 'teachers' => 'Teachers only'] as $k => $label): ?>
                        <option value="<?= $k ?>"<?= selected($data['audience'] ?? 'all', $k) ?>><?= $label ?></option><?php endforeach; ?>
                </select>
            </div>
            <?php else: ?><input type="hidden" name="audience" value="students"><?php endif; ?>
            <div class="form-group full">
                <label for="title">Title</label>
                <input class="form-control<?= invalid($errors, 'title') ?>" id="title" name="title" value="<?= e($data['title'] ?? '') ?>" required minlength="3" maxlength="150">
                <?= field_error($errors, 'title') ?>
            </div>
            <div class="form-group full">
                <label for="body">Message</label>
                <textarea class="form-control<?= invalid($errors, 'body') ?>" id="body" name="body" rows="7" required minlength="5" maxlength="5000" data-counter><?= e($data['body'] ?? '') ?></textarea>
                <?= field_error($errors, 'body') ?>
            </div>
        </div>
    </div>
    <div class="card-footer">
        <a class="btn btn-light" href="<?= url('announcement/index') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('megaphone') ?> Publish &amp; notify</button>
    </div>
</form>
