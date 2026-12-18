<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head"><div><h2>My students</h2><p class="muted"><?= count($rows) ?> enrollments across your courses</p></div></div>
<div class="card">
    <form class="table-toolbar" method="get" action="<?= BASE_URL ?>/index.php">
        <input type="hidden" name="r" value="teacher/students">
        <div class="search-box"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search students…" data-table-search="#students-table"></div>
        <select class="form-control" name="course_id" data-autosubmit>
            <option value="">All my courses</option>
            <?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>"<?= selected($courseId, $c['id']) ?>><?= e($c['code'] . ' · ' . $c['title']) ?></option><?php endforeach; ?>
        </select>
    </form>
    <div class="table-wrap">
        <table class="table" id="students-table">
            <thead><tr><th>Student</th><th>Student ID</th><th>Course</th><th>Semester</th><th>Enrolled</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $s): ?>
                <tr>
                    <td><div class="cell-user"><span class="avatar avatar-sm"><?= e(initials($s['name'])) ?></span><div><?= e($s['name']) ?><small class="muted d-block"><?= e($s['email']) ?></small></div></div></td>
                    <td><?= e($s['student_no']) ?></td>
                    <td><a href="<?= url('course/view', ['id' => $s['course_id']]) ?>"><?= e($s['course_code']) ?></a></td>
                    <td><?= e($s['semester'] ?? '—') ?></td>
                    <td><?= format_date($s['enrolled_at']) ?></td>
                    <td class="text-right"><a class="btn btn-xs btn-light" href="<?= url('result/student', ['id' => $s['user_id']]) ?>"><?= icon('award') ?> Results</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6" class="empty-cell">No students enrolled yet.</td></tr><?php endif; ?>
            <tr class="empty-row" hidden><td colspan="6">No students match.</td></tr>
            </tbody>
        </table>
    </div>
</div>
