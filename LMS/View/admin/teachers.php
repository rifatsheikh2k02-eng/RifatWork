<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head">
    <div><h2>Teachers</h2><p class="muted"><?= count($teachers) ?> teachers · <?= count(array_filter($teachers, fn($t) => $t['status'] === 'pending')) ?> awaiting approval</p></div>
    <a class="btn btn-primary" href="<?= url('admin/userCreate', ['role' => 'teacher']) ?>"><?= icon('plus') ?> Add teacher</a>
</div>
<div class="card">
    <div class="table-toolbar">
        <div class="search-box"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search teachers…" data-table-search="#teachers-table"></div>
        <select class="form-control" data-table-filter="#teachers-table" data-filter-key="status" aria-label="Filter by status">
            <option value="">All statuses</option><option value="pending">Pending approval</option><option value="active">Active</option><option value="suspended">Suspended</option>
        </select>
    </div>
    <div class="table-wrap">
        <table class="table" id="teachers-table">
            <thead><tr><th>Teacher</th><th>Employee ID</th><th>Department</th><th>Designation</th><th>Courses</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($teachers as $t): ?>
                <tr data-status="<?= e($t['status']) ?>">
                    <td><div class="cell-user"><span class="avatar avatar-sm"><?= e(initials($t['name'])) ?></span><div><?= e($t['name']) ?><small class="muted d-block"><?= e($t['email']) ?></small></div></div></td>
                    <td><?= e($t['employee_no']) ?></td>
                    <td><?= e($t['department']) ?></td>
                    <td><?= e($t['designation'] ?? '—') ?></td>
                    <td><?= (int) $t['course_count'] ?></td>
                    <td><?= status_badge($t['status']) ?></td>
                    <td class="text-right">
                        <div class="btn-group">
                        <?php if ($t['status'] === 'pending'): ?>
                            <form method="post" action="<?= url('admin/userStatus') ?>"><?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $t['id'] ?>"><input type="hidden" name="status" value="active">
                                <button class="btn btn-xs btn-success"><?= icon('check') ?> Approve</button></form>
                            <form method="post" action="<?= url('admin/userDelete') ?>" data-confirm="Reject and remove the registration of <?= e($t['name']) ?>?"><?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                <button class="btn btn-xs btn-danger-soft"><?= icon('x') ?> Reject</button></form>
                        <?php else: ?>
                            <a class="btn btn-xs btn-light" href="<?= url('admin/userEdit', ['id' => $t['id']]) ?>" title="Edit"><?= icon('edit') ?></a>
                            <form method="post" action="<?= url('admin/userStatus') ?>"><?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                <input type="hidden" name="status" value="<?= $t['status'] === 'active' ? 'suspended' : 'active' ?>">
                                <button class="btn btn-xs btn-light" title="<?= $t['status'] === 'active' ? 'Suspend' : 'Activate' ?>"><?= icon($t['status'] === 'active' ? 'lock' : 'check') ?></button></form>
                            <form method="post" action="<?= url('admin/userDelete') ?>" data-confirm="Delete <?= e($t['name']) ?>? Their courses will become unassigned."><?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                <button class="btn btn-xs btn-danger-soft" title="Delete"><?= icon('trash') ?></button></form>
                        <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <tr class="empty-row" hidden><td colspan="7">No teachers match your search.</td></tr>
            </tbody>
        </table>
    </div>
</div>
