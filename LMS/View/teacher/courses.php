<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head">
    <div><h2>My teaching courses</h2><p class="muted"><?= count($courses) ?> courses</p></div>
    <a class="btn btn-primary" href="<?= url('course/create') ?>"><?= icon('plus') ?> Create course</a>
</div>
<?php if (!$courses): ?>
    <div class="empty-state"><?= icon('book') ?><h3>No courses yet</h3><p>Create your first course to start uploading materials.</p>
        <a class="btn btn-primary" href="<?= url('course/create') ?>">Create course</a></div>
<?php else: ?>
<div class="card">
    <div class="table-toolbar">
        <div class="search-box"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search my courses…" data-table-search="#my-courses"></div>
        <select class="form-control" data-table-filter="#my-courses" data-filter-key="status">
            <option value="">All statuses</option><option value="published">Published</option><option value="draft">Draft</option><option value="archived">Archived</option>
        </select>
    </div>
    <div class="table-wrap">
        <table class="table" id="my-courses">
            <thead><tr><th>Course</th><th>Category</th><th>Students</th><th>Materials</th><th>Approval</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($courses as $c): ?>
                <tr data-status="<?= e($c['status']) ?>">
                    <td><div class="cell-user"><span class="course-dot" style="background: <?= e(course_gradient((int) $c['id'])) ?>"><?= e(initials($c['title'])) ?></span>
                        <div><a href="<?= url('course/view', ['id' => $c['id']]) ?>"><strong><?= e($c['title']) ?></strong></a><small class="muted d-block"><?= e($c['code']) ?> · <?= num($c['credit_hours']) ?> credits</small></div></div></td>
                    <td><?= e($c['category_name'] ?? '—') ?></td>
                    <td><?= (int) $c['enrolled_count'] ?> / <?= (int) $c['capacity'] ?></td>
                    <td><?= (int) $c['material_count'] ?></td>
                    <td><?= $c['requires_approval'] ? 'Required' : 'Open' ?></td>
                    <td><?= status_badge($c['status']) ?></td>
                    <td class="text-right"><div class="btn-group">
                        <a class="btn btn-xs btn-light" href="<?= url('course/view', ['id' => $c['id']]) ?>" title="Open"><?= icon('eye') ?></a>
                        <a class="btn btn-xs btn-light" href="<?= url('course/edit', ['id' => $c['id']]) ?>" title="Edit"><?= icon('edit') ?></a>
                        <form method="post" action="<?= url('course/delete') ?>" data-confirm="Delete <?= e($c['code']) ?>? All materials, assignments, quizzes and results of this course will be removed."><?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-xs btn-danger-soft" title="Delete"><?= icon('trash') ?></button></form>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            <tr class="empty-row" hidden><td colspan="7">No courses match.</td></tr>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
