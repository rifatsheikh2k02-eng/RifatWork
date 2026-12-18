<?php defined('LMS_APP') or exit('No direct script access.');
$v = fn($k, $d = '') => $assignment[$k] ?? $d;
$due = $v('due_date') && strtotime($v('due_date')) ? date('Y-m-d\TH:i', strtotime($v('due_date'))) : ''; ?>
<div class="page-head">
    <div><a class="back-link" href="<?= $isEdit ? url('assignment/view', ['id' => $v('id')]) : url('assignment/index') ?>"><?= icon('arrow-left') ?> Back</a>
        <h2><?= $isEdit ? 'Edit assignment' : 'New assignment' ?></h2></div>
</div>
<?php if (!$courses): ?>
    <div class="empty-state"><?= icon('book') ?><h3>Create a course first</h3><p>Assignments belong to a course.</p><a class="btn btn-primary" href="<?= url('course/create') ?>">Create course</a></div>
<?php else: ?>
<form class="card form" method="post" data-validate novalidate action="<?= $isEdit ? url('assignment/edit', ['id' => $v('id')]) : url('assignment/create') ?>">
    <div class="card-body">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="form-group">
                <label for="course_id">Course</label>
                <select class="form-control<?= invalid($errors, 'course_id') ?>" id="course_id" name="course_id" required>
                    <option value="">— Select course —</option>
                    <?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>"<?= selected($v('course_id'), $c['id']) ?>><?= e($c['code'] . ' · ' . $c['title']) ?></option><?php endforeach; ?>
                </select>
                <?= field_error($errors, 'course_id') ?>
            </div>
            <div class="form-group">
                <label for="title">Title</label>
                <input class="form-control<?= invalid($errors, 'title') ?>" id="title" name="title" value="<?= e($v('title')) ?>" required minlength="3" maxlength="150">
                <?= field_error($errors, 'title') ?>
            </div>
            <div class="form-group full">
                <label for="description">Instructions</label>
                <textarea class="form-control<?= invalid($errors, 'description') ?>" id="description" name="description" rows="6" required minlength="10"><?= e($v('description')) ?></textarea>
                <?= field_error($errors, 'description') ?>
            </div>
            <div class="form-group">
                <label for="due_date">Deadline</label>
                <input class="form-control<?= invalid($errors, 'due_date') ?>" type="datetime-local" id="due_date" name="due_date" value="<?= e($due) ?>" required>
                <?= field_error($errors, 'due_date') ?>
            </div>
            <div class="form-group">
                <label for="max_marks">Maximum marks</label>
                <input class="form-control<?= invalid($errors, 'max_marks') ?>" type="number" min="1" max="1000" step="0.5" id="max_marks" name="max_marks" value="<?= e(num($v('max_marks', 100))) ?>" required>
                <?= field_error($errors, 'max_marks') ?>
            </div>
            <div class="form-group full">
                <label class="switch"><input type="checkbox" name="allow_late" value="1"<?= checked($v('allow_late')) ?>><span class="switch-slider"></span>
                    <span>Accept late submissions after the deadline (they are marked as late)</span></label>
            </div>
        </div>
    </div>
    <div class="card-footer">
        <a class="btn btn-light" href="<?= url('assignment/index') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save changes' : 'Create assignment' ?></button>
    </div>
</form>
<?php endif; ?>
