<?php defined('LMS_APP') or exit('No direct script access.');
$max = max(1, ...array_map(fn($r) => (int) $r['total'], $chart ?: [['total' => 1]])); ?>
<div class="welcome-banner">
    <div>
        <h2>Welcome back, <?= e(current_user()['name']) ?></h2>
        <p>You have <strong data-stat="to_grade"><?= $stats['to_grade'] ?></strong> submissions to grade and
           <strong data-stat="pending_enrollments"><?= $stats['pending_enrollments'] ?></strong> enrollment requests.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-white" href="<?= url('assignment/create') ?>"><?= icon('file') ?> New assignment</a>
        <a class="btn btn-white" href="<?= url('quiz/create') ?>"><?= icon('help') ?> New quiz</a>
    </div>
</div>

<div class="stats-grid stats-4" data-stats>
    <div class="stat-card"><div class="stat-icon c-indigo"><?= icon('book') ?></div>
        <div><span class="stat-label">My courses</span><strong class="stat-value" data-stat="courses"><?= $stats['courses'] ?></strong></div></div>
    <div class="stat-card"><div class="stat-icon c-teal"><?= icon('users') ?></div>
        <div><span class="stat-label">Students</span><strong class="stat-value" data-stat="students"><?= $stats['students'] ?></strong></div></div>
    <div class="stat-card"><div class="stat-icon c-amber"><?= icon('file') ?></div>
        <div><span class="stat-label">To grade</span><strong class="stat-value" data-stat="to_grade"><?= $stats['to_grade'] ?></strong></div></div>
    <div class="stat-card"><div class="stat-icon c-violet"><?= icon('help') ?></div>
        <div><span class="stat-label">Quizzes</span><strong class="stat-value" data-stat="quizzes"><?= $stats['quizzes'] ?></strong></div></div>
</div>
<div class="text-right small muted refresh-line"><button class="link-btn" type="button" data-refresh-stats><?= icon('refresh', 'icon-sm') ?> Refresh stats</button> <span data-stats-updated></span></div>

<div class="section-head"><h3>My courses</h3><a class="link" href="<?= url('teacher/courses') ?>">All courses →</a></div>
<div class="course-grid">
    <?php foreach ($myCourses as $c): require BASE_PATH . '/View/layouts/course_card.php'; endforeach; ?>
    <a class="course-card course-card-add" href="<?= url('course/create') ?>"><?= icon('plus') ?><span>Create a course</span></a>
</div>

<div class="grid grid-3-1">
    <div class="card">
        <div class="card-header"><h3><?= icon('file') ?> Recent submissions</h3><a class="link" href="<?= url('assignment/index') ?>">Assignments →</a></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Student</th><th>Assignment</th><th>Submitted</th><th>Marks</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($submissions as $s): ?>
                    <tr>
                        <td><?= e($s['student_name']) ?></td>
                        <td><?= e($s['title']) ?><small class="muted d-block"><?= e($s['code']) ?></small></td>
                        <td><?= time_ago($s['submitted_at']) ?> <?= $s['is_late'] ? status_badge('late') : '' ?></td>
                        <td><?= $s['marks'] !== null ? num($s['marks']) . ' / ' . num($s['max_marks']) : status_badge('pending') ?></td>
                        <td class="text-right"><a class="btn btn-xs btn-light" href="<?= url('assignment/view', ['id' => $s['assignment_id']]) ?>#sub-<?= $s['id'] ?>"><?= $s['marks'] === null ? 'Grade' : 'View' ?></a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$submissions): ?><tr><td colspan="5" class="empty-cell">No submissions yet.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3><?= icon('chart') ?> Enrollments</h3></div>
        <div class="card-body">
            <div class="bar-chart">
                <?php foreach ($chart as $row): ?>
                    <div class="bar-row" title="<?= e($row['title']) ?>"><span class="bar-label"><?= e($row['code']) ?></span>
                        <div class="bar-track"><div class="bar-fill" style="--w: <?= round($row['total'] / $max * 100) ?>%"></div></div>
                        <span class="bar-value"><?= (int) $row['total'] ?></span></div>
                <?php endforeach; ?>
                <?php if (!$chart): ?><p class="empty-mini">Create a course to see enrollments.</p><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header"><h3><?= icon('award') ?> Course performance</h3><a class="link" href="<?= url('result/index') ?>">Details →</a></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Course</th><th>Students</th><th>Assessed</th><th>Average</th></tr></thead>
                <tbody>
                <?php foreach ($performance as $p): ?>
                    <tr><td><?= e($p['code']) ?></td><td><?= (int) $p['students'] ?></td><td><?= (int) $p['assessed'] ?></td>
                        <td><?= $p['average'] !== null ? '<div class="progress-inline"><div class="progress"><span style="width:' . (float) $p['average'] . '%"></span></div>' . num($p['average']) . '%</div>' : '—' ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php require BASE_PATH . '/View/layouts/events_widget.php'; ?>
</div>

<div class="card">
    <div class="card-header"><h3><?= icon('megaphone') ?> Announcements</h3><a class="link" href="<?= url('announcement/create') ?>">+ Publish</a></div>
    <div class="card-body announcement-grid">
        <?php foreach ($announcements as $a): ?>
            <div class="announcement-mini"><strong><?= e($a['title']) ?></strong>
                <p class="muted small"><?= e(mb_strimwidth($a['body'], 0, 120, '…')) ?></p>
                <small class="muted"><?= e($a['author_name'] ?? 'System') ?> · <?= format_date($a['created_at']) ?><?= $a['course_code'] ? ' · ' . e($a['course_code']) : '' ?></small></div>
        <?php endforeach; ?>
        <?php if (!$announcements): ?><p class="empty-mini">No announcements.</p><?php endif; ?>
    </div>
</div>
