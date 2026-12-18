<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head">
    <div>
        <?php if ($student): ?><a class="back-link" href="javascript:history.back()"><?= icon('arrow-left') ?> Back</a><?php endif; ?>
        <h2><?= $student ? e($student['name']) . ' · results' : 'My results' ?></h2>
        <p class="muted"><?= $student ? e($student['student_no'] . ' · ' . $student['department']) : 'Marks from graded assignments and your best quiz attempts.' ?></p>
    </div>
    <button class="btn btn-light" type="button" data-print><?= icon('download') ?> Print / save PDF</button>
</div>
<div class="stats-grid stats-4">
    <div class="stat-card"><div class="stat-icon c-indigo"><?= icon('book') ?></div><div><span class="stat-label">Courses assessed</span><strong class="stat-value"><?= count($results) ?></strong></div></div>
    <div class="stat-card"><div class="stat-icon c-teal"><?= icon('award') ?></div><div><span class="stat-label">Average</span><strong class="stat-value"><?= $average !== null ? $average . '%' : '—' ?></strong></div></div>
    <div class="stat-card"><div class="stat-icon c-amber"><?= icon('file') ?></div><div><span class="stat-label">Graded assignments</span><strong class="stat-value"><?= count($assignments) ?></strong></div></div>
    <div class="stat-card"><div class="stat-icon c-violet"><?= icon('help') ?></div><div><span class="stat-label">Quiz attempts</span><strong class="stat-value"><?= count($quizzes) ?></strong></div></div>
</div>

<div class="card">
    <div class="card-header"><h3><?= icon('award') ?> Course results</h3></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Course</th><th>Assignments</th><th>Quizzes</th><th>Total</th><th>Percentage</th><th>Grade</th></tr></thead>
        <tbody>
        <?php foreach ($results as $r): ?>
            <tr><td><strong><?= e($r['code']) ?></strong><small class="muted d-block"><?= e($r['title']) ?></small></td>
                <td><?= num($r['assignment_marks']) ?> / <?= num($r['assignment_total']) ?></td>
                <td><?= num($r['quiz_marks']) ?> / <?= num($r['quiz_total']) ?></td>
                <td><strong><?= num($r['assignment_marks'] + $r['quiz_marks']) ?></strong> / <?= num($r['assignment_total'] + $r['quiz_total']) ?></td>
                <td><div class="progress-inline"><div class="progress"><span style="width: <?= (float) $r['percentage'] ?>%"></span></div><?= num($r['percentage']) ?>%</div></td>
                <td><span class="grade-pill"><?= e($r['grade']) ?></span></td></tr>
        <?php endforeach; ?>
        <?php if (!$results): ?><tr><td colspan="6" class="empty-cell">No results yet. They appear after assignments are graded or quizzes are submitted.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header"><h3><?= icon('file') ?> Assignment marks</h3></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Assignment</th><th>Marks</th><th>Feedback</th></tr></thead>
            <tbody>
            <?php foreach ($assignments as $a): ?>
                <tr><td><a href="<?= url('assignment/view', ['id' => $a['id']]) ?>"><?= e($a['title']) ?></a><small class="muted d-block"><?= e($a['code']) ?> · <?= format_date($a['graded_at']) ?></small></td>
                    <td class="nowrap"><strong><?= num($a['marks']) ?></strong> / <?= num($a['max_marks']) ?> <?= $a['is_late'] ? status_badge('late') : '' ?></td>
                    <td class="small"><?= e($a['feedback'] ?? '—') ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$assignments): ?><tr><td colspan="3" class="empty-cell">No graded assignments.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </div>
    <div class="card">
        <div class="card-header"><h3><?= icon('help') ?> Quiz marks</h3></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Quiz</th><th>Attempt</th><th>Score</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($quizzes as $q): ?>
                <tr><td><?= e($q['title']) ?><small class="muted d-block"><?= e($q['code']) ?> · <?= format_date($q['submitted_at']) ?></small></td>
                    <td><?= (int) $q['attempt_no'] ?></td>
                    <td><strong><?= num($q['score']) ?></strong> / <?= num($q['total_marks']) ?></td>
                    <td class="text-right"><a class="btn btn-xs btn-light" href="<?= url('quiz/result', ['attempt' => $q['attempt_id']]) ?>">Review</a></td></tr>
            <?php endforeach; ?>
            <?php if (!$quizzes): ?><tr><td colspan="4" class="empty-cell">No quiz attempts.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </div>
</div>
