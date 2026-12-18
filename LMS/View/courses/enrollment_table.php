<?php
/** Enrollment requests table shared by admin and teacher. Expects $requests, $status, $route. */
defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="tabs-inline">
    <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $label): ?>
        <a class="tab-pill<?= $status === $k ? ' active' : '' ?>" href="<?= url($route, ['status' => $k]) ?>"><?= $label ?></a>
    <?php endforeach; ?>
</div>
<div class="card">
    <div class="table-toolbar">
        <div class="search-box"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search student or course…" data-table-search="#enroll-table"></div>
    </div>
    <div class="table-wrap">
        <table class="table" id="enroll-table">
            <thead><tr><th>Student</th><th>Course</th><th>Requested</th><th>Status</th><th class="text-right">Decision</th></tr></thead>
            <tbody>
            <?php foreach ($requests as $r): ?>
                <tr>
                    <td><strong><?= e($r['student_name']) ?></strong><small class="muted d-block"><?= e($r['student_no']) ?> · <?= e($r['student_email']) ?></small></td>
                    <td><a href="<?= url('course/view', ['id' => $r['course_id']]) ?>"><?= e($r['code']) ?></a><small class="muted d-block"><?= e($r['course_title']) ?></small></td>
                    <td><?= format_datetime($r['enrolled_at']) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td class="text-right">
                        <div class="btn-group">
                            <?php if ($r['status'] !== 'approved'): ?>
                            <form method="post" action="<?= url('course/decide') ?>"><?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="decision" value="approved">
                                <button class="btn btn-xs btn-success"><?= icon('check') ?> Approve</button></form>
                            <?php endif; ?>
                            <?php if ($r['status'] !== 'rejected'): ?>
                            <form method="post" action="<?= url('course/decide') ?>" <?= $r['status'] === 'approved' ? 'data-confirm="Remove this student from the course?"' : '' ?>><?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="decision" value="rejected">
                                <button class="btn btn-xs btn-danger-soft"><?= icon('x') ?> Reject</button></form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$requests): ?><tr><td colspan="5" class="empty-cell">No <?= $status === 'all' ? '' : e($status) ?> enrollment requests.</td></tr><?php endif; ?>
            <tr class="empty-row" hidden><td colspan="5">No requests match your search.</td></tr>
            </tbody>
        </table>
    </div>
</div>
