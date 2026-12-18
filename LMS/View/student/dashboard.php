<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="welcome-banner">
    <div>
        <h2>Hi <?= e(explode(' ', current_user()['name'])[0]) ?>, ready to learn?</h2>
        <p>You have <strong data-stat="pending_assignments"><?= $stats['pending_assignments'] ?></strong> upcoming assignments and
           <strong data-stat="available_quizzes"><?= $stats['available_quizzes'] ?></strong> quizzes to take.</p>
    </div>
    <a class="btn btn-white" href="<?= url('course/index') ?>"><?= icon('grid') ?> Browse courses</a>
</div>

<div class="stats-grid stats-4" data-stats>
    <div class="stat-card"><div class="stat-icon c-indigo"><?= icon('book') ?></div>
        <div><span class="stat-label">Enrolled courses</span><strong class="stat-value" data-stat="courses"><?= $stats['courses'] ?></strong>
        <small class="muted"><span data-stat="pending_enrollments"><?= $stats['pending_enrollments'] ?></span> pending approval</small></div></div>
    <div class="stat-card"><div class="stat-icon c-amber"><?= icon('file') ?></div>
        <div><span class="stat-label">Assignments due</span><strong class="stat-value" data-stat="pending_assignments"><?= $stats['pending_assignments'] ?></strong></div></div>
    <div class="stat-card"><div class="stat-icon c-violet"><?= icon('help') ?></div>
        <div><span class="stat-label">Quizzes available</span><strong class="stat-value" data-stat="available_quizzes"><?= $stats['available_quizzes'] ?></strong></div></div>
    <div class="stat-card"><div class="stat-icon c-teal"><?= icon('award') ?></div>
        <div><span class="stat-label">Average score</span><strong class="stat-value" data-stat="average" data-suffix="%"><?= $stats['average'] !== null ? $stats['average'] . '%' : '—' ?></strong></div></div>
</div>
<div class="text-right small muted refresh-line"><button class="link-btn" type="button" data-refresh-stats><?= icon('refresh', 'icon-sm') ?> Refresh stats</button> <span data-stats-updated></span></div>

<div class="section-head"><h3>Continue learning</h3><a class="link" href="<?= url('student/courses') ?>">My courses →</a></div>
<?php if ($myCourses): ?>
    <div class="course-grid"><?php foreach ($myCourses as $c): require BASE_PATH . '/View/layouts/course_card.php'; endforeach; ?></div>
<?php else: ?>
    <div class="empty-state"><?= icon('book') ?><h3>You are not enrolled in any course yet</h3><p>Browse the catalog and enroll to get started.</p>
        <a class="btn btn-primary" href="<?= url('course/index') ?>">Browse courses</a></div>
<?php endif; ?>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header"><h3><?= icon('clock') ?> Upcoming deadlines</h3><a class="link" href="<?= url('assignment/index') ?>">All →</a></div>
        <div class="card-body list-compact">
            <?php foreach ($deadlines as $d): $hours = (strtotime($d['due_date']) - time()) / 3600; ?>
                <a class="list-item" href="<?= url('assignment/view', ['id' => $d['id']]) ?>">
                    <div><strong><?= e($d['title']) ?></strong><small class="muted d-block"><?= e($d['code']) ?> · <?= num($d['max_marks']) ?> marks</small></div>
                    <span class="badge <?= $hours < 48 ? 'badge-danger' : 'badge-info' ?>">Due <?= time_ago($d['due_date']) ?></span>
                </a>
            <?php endforeach; ?>
            <?php if (!$deadlines): ?><p class="empty-mini">No upcoming deadlines. Nice work!</p><?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3><?= icon('help') ?> Quizzes to take</h3><a class="link" href="<?= url('quiz/index') ?>">All →</a></div>
        <div class="card-body list-compact">
            <?php foreach ($quizzes as $q): ?>
                <a class="list-item" href="<?= url('quiz/view', ['id' => $q['id']]) ?>">
                    <div><strong><?= e($q['title']) ?></strong><small class="muted d-block"><?= e($q['course_code']) ?> · <?= (int) $q['question_count'] ?> questions · <?= (int) $q['duration_minutes'] ?> min</small></div>
                    <span class="badge badge-<?= $q['active_attempt'] ? 'warning' : 'success' ?>"><?= $q['active_attempt'] ? 'In progress' : 'Start' ?></span>
                </a>
            <?php endforeach; ?>
            <?php if (!$quizzes): ?><p class="empty-mini">No quizzes waiting for you.</p><?php endif; ?>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header"><h3><?= icon('award') ?> My results</h3><a class="link" href="<?= url('result/index') ?>">Details →</a></div>
        <div class="card-body">
            <?php foreach ($results as $r): ?>
                <div class="result-row">
                    <div><strong><?= e($r['code']) ?></strong> <span class="muted small"><?= e($r['title']) ?></span></div>
                    <div class="progress-inline"><div class="progress"><span style="width: <?= (float) $r['percentage'] ?>%"></span></div><?= num($r['percentage']) ?>% <span class="grade-pill"><?= e($r['grade']) ?></span></div>
                </div>
            <?php endforeach; ?>
            <?php if (!$results): ?><p class="empty-mini">Results appear once your work is graded.</p><?php endif; ?>
        </div>
    </div>
    <?php require BASE_PATH . '/View/layouts/events_widget.php'; ?>
</div>

<div class="card">
    <div class="card-header"><h3><?= icon('megaphone') ?> Announcements</h3><a class="link" href="<?= url('announcement/index') ?>">All →</a></div>
    <div class="card-body announcement-grid">
        <?php foreach ($announcements as $a): ?>
            <div class="announcement-mini"><strong><?= e($a['title']) ?></strong>
                <p class="muted small"><?= e(mb_strimwidth($a['body'], 0, 120, '…')) ?></p>
                <small class="muted"><?= e($a['author_name'] ?? 'System') ?> · <?= format_date($a['created_at']) ?><?= $a['course_code'] ? ' · ' . e($a['course_code']) : '' ?></small></div>
        <?php endforeach; ?>
        <?php if (!$announcements): ?><p class="empty-mini">No announcements.</p><?php endif; ?>
    </div>
</div>
