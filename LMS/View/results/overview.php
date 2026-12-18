<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head">
    <div><h2><?= e($pageTitle) ?></h2><p class="muted">Course-wise performance and student-wise results.</p></div>
    <button class="btn btn-light" type="button" data-print><?= icon('download') ?> Print / save PDF</button>
</div>

<div class="card">
    <div class="card-header"><h3><?= icon('chart') ?> Course performance</h3></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Course</th><th>Students</th><th>Assessed</th><th>Average</th><th>Highest</th><th>Lowest</th><th>Pass rate</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($performance as $p): ?>
            <tr class="<?= $course && (int) $course['id'] === (int) $p['id'] ? 'row-active' : '' ?>">
                <td><strong><?= e($p['code']) ?></strong><small class="muted d-block"><?= e($p['title']) ?></small></td>
                <td><?= (int) $p['students'] ?></td>
                <td><?= (int) $p['assessed'] ?></td>
                <td><?= $p['average'] !== null ? '<div class="progress-inline"><div class="progress"><span style="width:' . (float) $p['average'] . '%"></span></div>' . num($p['average']) . '%</div>' : '—' ?></td>
                <td><?= $p['highest'] !== null ? num($p['highest']) . '%' : '—' ?></td>
                <td><?= $p['lowest'] !== null ? num($p['lowest']) . '%' : '—' ?></td>
                <td><?= $p['assessed'] ? round($p['passed'] / $p['assessed'] * 100) . '%' : '—' ?></td>
                <td class="text-right"><a class="btn btn-xs btn-light" href="<?= url('result/index', ['course_id' => $p['id']]) ?>">Students</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$performance): ?><tr><td colspan="8" class="empty-cell">No courses yet.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>

<div class="card">
    <form class="table-toolbar" method="get" action="<?= BASE_URL ?>/index.php">
        <input type="hidden" name="r" value="result/index">
        <h3 class="toolbar-title"><?= icon('users') ?> <?= $course ? e($course['code'] . ' · ' . $course['title']) : 'All student results' ?></h3>
        <div class="search-box"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search students…" data-table-search="#results-table"></div>
        <select class="form-control" name="course_id" data-autosubmit aria-label="Course">
            <?php if (has_role('admin')): ?><option value="">All courses</option><?php endif; ?>
            <?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>"<?= selected($course['id'] ?? '', $c['id']) ?>><?= e($c['code'] . ' · ' . $c['title']) ?></option><?php endforeach; ?>
        </select>
    </form>
    <div class="table-wrap"><table class="table" id="results-table">
        <thead><tr><th>Student</th><?php if (!$course): ?><th>Course</th><?php endif; ?><th>Assignments</th><th>Quizzes</th><th>Percentage</th><th>Grade</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $has = $r['percentage'] !== null; ?>
            <tr>
                <td><strong><?= e($r['student_name']) ?></strong><small class="muted d-block"><?= e($r['student_no']) ?></small></td>
                <?php if (!$course): ?><td><?= e($r['code']) ?></td><?php endif; ?>
                <td><?= $has ? num($r['assignment_marks']) . ' / ' . num($r['assignment_total']) : '—' ?></td>
                <td><?= $has ? num($r['quiz_marks']) . ' / ' . num($r['quiz_total']) : '—' ?></td>
                <td><?= $has ? '<div class="progress-inline"><div class="progress"><span style="width:' . (float) $r['percentage'] . '%"></span></div>' . num($r['percentage']) . '%</div>' : '<span class="muted">Not assessed</span>' ?></td>
                <td><?= $has ? '<span class="grade-pill">' . e($r['grade']) . '</span>' : '—' ?></td>
                <td class="text-right"><?php $uid = $r['user_id'] ?? null; ?>
                    <?php if ($uid): ?><a class="btn btn-xs btn-light" href="<?= url('result/student', ['id' => $uid]) ?>">Details</a><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="empty-cell">No results to show.</td></tr><?php endif; ?>
        <tr class="empty-row" hidden><td colspan="7">No students match.</td></tr>
        </tbody>
    </table></div>
</div>
