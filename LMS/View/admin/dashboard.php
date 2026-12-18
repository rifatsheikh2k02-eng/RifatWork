<?php defined('LMS_APP') or exit('No direct script access.');
$max = max(1, ...array_map(fn($r) => (int) $r['total'], $chart ?: [['total' => 1]])); ?>
<div class="page-head">
    <div>
        <h2>Good <?= date('H') < 12 ? 'morning' : (date('H') < 17 ? 'afternoon' : 'evening') ?>, <?= e(explode(' ', current_user()['name'])[0]) ?></h2>
        <p class="muted">Here is what is happening across the LMS today.</p>
    </div>
    <div class="page-actions">
        <span class="muted small" data-stats-updated></span>
        <button class="btn btn-light" type="button" data-refresh-stats><?= icon('refresh') ?> Refresh</button>
        <a class="btn btn-primary" href="<?= url('course/create') ?>"><?= icon('plus') ?> New course</a>
    </div>
</div>

<div class="stats-grid" data-stats>
    <div class="stat-card"><div class="stat-icon c-indigo"><?= icon('users') ?></div>
        <div><span class="stat-label">Students</span><strong class="stat-value" data-stat="students"><?= $stats['students'] ?></strong>
        <small class="muted"><span data-stat="enrollments"><?= $stats['enrollments'] ?></span> active enrollments</small></div></div>
    <div class="stat-card"><div class="stat-icon c-teal"><?= icon('user-check') ?></div>
        <div><span class="stat-label">Teachers</span><strong class="stat-value" data-stat="teachers"><?= $stats['teachers'] ?></strong>
        <small class="muted"><span data-stat="pending_teachers"><?= $stats['pending_teachers'] ?></span> awaiting approval</small></div></div>
    <div class="stat-card"><div class="stat-icon c-blue"><?= icon('book') ?></div>
        <div><span class="stat-label">Courses</span><strong class="stat-value" data-stat="courses"><?= $stats['courses'] ?></strong>
        <small class="muted"><span data-stat="published_courses"><?= $stats['published_courses'] ?></span> published</small></div></div>
    <div class="stat-card"><div class="stat-icon c-amber"><?= icon('clipboard') ?></div>
        <div><span class="stat-label">Pending enrollments</span><strong class="stat-value" data-stat="pending_enrollments"><?= $stats['pending_enrollments'] ?></strong>
        <small><a href="<?= url('admin/enrollments') ?>">Review requests →</a></small></div></div>
    <div class="stat-card"><div class="stat-icon c-pink"><?= icon('file') ?></div>
        <div><span class="stat-label">Assignments</span><strong class="stat-value" data-stat="assignments"><?= $stats['assignments'] ?></strong>
        <small class="muted"><span data-stat="submissions"><?= $stats['submissions'] ?></span> submissions</small></div></div>
    <div class="stat-card"><div class="stat-icon c-violet"><?= icon('help') ?></div>
        <div><span class="stat-label">Quizzes</span><strong class="stat-value" data-stat="quizzes"><?= $stats['quizzes'] ?></strong>
        <small class="muted">Average result <span data-stat="average"><?= $stats['average'] !== null ? $stats['average'] . '%' : '—' ?></span></small></div></div>
</div>

<div class="grid grid-3-1">
    <div class="card">
        <div class="card-header"><h3><?= icon('chart') ?> Enrollments by course</h3><a class="link" href="<?= url('result/index') ?>">Performance →</a></div>
        <div class="card-body">
            <?php if (!$chart): ?><p class="empty-mini">No courses yet.</p><?php endif; ?>
            <div class="bar-chart">
                <?php foreach ($chart as $row): ?>
                    <div class="bar-row" title="<?= e($row['title']) ?>">
                        <span class="bar-label"><?= e($row['code']) ?></span>
                        <div class="bar-track"><div class="bar-fill" style="--w: <?= round($row['total'] / $max * 100) ?>%"></div></div>
                        <span class="bar-value"><?= (int) $row['total'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3><?= icon('clipboard') ?> Pending approvals</h3></div>
        <div class="card-body list-compact">
            <?php if (!$pendingEnrollments && !$stats['pending_teachers']): ?><p class="empty-mini">Nothing waiting. 🎉</p><?php endif; ?>
            <?php if ($stats['pending_teachers']): ?>
                <a class="list-item" href="<?= url('admin/teachers') ?>"><span><span class="badge badge-warning"><?= $stats['pending_teachers'] ?></span> teacher account(s) to approve</span><span class="link">Review →</span></a>
            <?php endif; ?>
            <?php foreach ($pendingEnrollments as $p): ?>
                <div class="list-item">
                    <div><strong><?= e($p['student_name']) ?></strong><small class="muted d-block"><?= e($p['code']) ?> · <?= time_ago($p['enrolled_at']) ?></small></div>
                    <div class="btn-group">
                        <form method="post" action="<?= url('course/decide') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="decision" value="approved">
                            <button class="btn btn-xs btn-success" title="Approve"><?= icon('check') ?></button></form>
                        <form method="post" action="<?= url('course/decide') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="decision" value="rejected">
                            <button class="btn btn-xs btn-danger-soft" title="Reject"><?= icon('x') ?></button></form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header"><h3><?= icon('activity') ?> Recent activity</h3><a class="link" href="<?= url('admin/activity') ?>">View all →</a></div>
        <div class="card-body">
            <ul class="timeline" data-activity-list>
                <?php foreach ($activity as $a): ?>
                    <li><span class="timeline-dot"></span><div><strong><?= e($a['user_name'] ?? 'System') ?></strong> <span class="muted"><?= e($a['details'] ?: $a['action']) ?></span>
                        <small class="muted d-block"><?= time_ago($a['created_at']) ?></small></div></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
    <?php require BASE_PATH . '/View/layouts/events_widget.php'; ?>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header"><h3><?= icon('users') ?> Newest accounts</h3><a class="link" href="<?= url('admin/students') ?>">Manage →</a></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Joined</th></tr></thead>
                <tbody>
                <?php foreach ($recentUsers as $u): ?>
                    <tr><td><div class="cell-user"><span class="avatar avatar-sm"><?= e(initials($u['name'])) ?></span><div><?= e($u['name']) ?><small class="muted d-block"><?= e($u['email']) ?></small></div></div></td>
                        <td><?= e(ucfirst($u['role'])) ?></td><td><?= status_badge($u['status']) ?></td><td><?= format_date($u['created_at']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><h3><?= icon('megaphone') ?> Latest announcements</h3><a class="link" href="<?= url('announcement/create') ?>">+ New</a></div>
        <div class="card-body">
            <?php foreach ($announcements as $a): ?>
                <div class="announcement-mini"><strong><?= e($a['title']) ?></strong>
                    <small class="muted d-block"><?= e($a['author_name'] ?? 'System') ?> · <?= format_date($a['created_at']) ?> · <?= $a['course_code'] ? e($a['course_code']) : e(ucfirst($a['audience'])) ?></small></div>
            <?php endforeach; ?>
            <?php if (!$announcements): ?><p class="empty-mini">No announcements yet.</p><?php endif; ?>
        </div>
    </div>
</div>
