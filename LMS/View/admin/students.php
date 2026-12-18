<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head">
    <div><h2>Students</h2><p class="muted"><?= count($students) ?> registered students</p></div>
    <a class="btn btn-primary" href="<?= url('admin/userCreate', ['role' => 'student']) ?>"><?= icon('plus') ?> Add student</a>
</div>
<div class="card">
    <div class="table-toolbar">
        <div class="search-box"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search by name, email or ID…" data-table-search="#students-table"></div>
        <select class="form-control" data-table-filter="#students-table" data-filter-key="status" aria-label="Filter by status">
            <option value="">All statuses</option><option value="active">Active</option><option value="suspended">Suspended</option>
        </select>
    </div>
    <div class="table-wrap">
        <table class="table" id="students-table">
            <thead><tr><th>Student</th><th>Student ID</th><th>Department</th><th>Sem.</th><th>Courses</th><th>Status</th><th>Joined</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($students as $s): ?>
                <tr data-status="<?= e($s['status']) ?>">
                    <td><div class="cell-user"><span class="avatar avatar-sm"><?= e(initials($s['name'])) ?></span><div><?= e($s['name']) ?><small class="muted d-block"><?= e($s['email']) ?></small></div></div></td>
                    <td><?= e($s['student_no']) ?></td>
                    <td><?= e($s['department']) ?></td>
                    <td><?= e($s['semester'] ?? '—') ?></td>
                    <td><?= (int) $s['course_count'] ?></td>
                    <td><?= status_badge($s['status']) ?></td>
                    <td><?= format_date($s['created_at']) ?></td>
                    <td class="text-right">
                        <div class="btn-group">
                            <a class="btn btn-xs btn-light" href="<?= url('result/student', ['id' => $s['id']]) ?>" title="Results"><?= icon('award') ?></a>
                            <a class="btn btn-xs btn-light" href="<?= url('admin/userEdit', ['id' => $s['id']]) ?>" title="Edit"><?= icon('edit') ?></a>
                            <form method="post" action="<?= url('admin/userStatus') ?>"><?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <input type="hidden" name="status" value="<?= $s['status'] === 'active' ? 'suspended' : 'active' ?>">
                                <button class="btn btn-xs btn-light" title="<?= $s['status'] === 'active' ? 'Suspend' : 'Activate' ?>"><?= icon($s['status'] === 'active' ? 'lock' : 'check') ?></button>
                            </form>
                            <form method="post" action="<?= url('admin/userDelete') ?>" data-confirm="Delete <?= e($s['name']) ?>? Their enrollments, submissions and results will also be removed."><?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $s['id'] ?>">
                                <button class="btn btn-xs btn-danger-soft" title="Delete"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr class="empty-row" hidden><td colspan="8">No students match your search.</td></tr>
            </tbody>
        </table>
    </div>
</div>
