<?php defined('LMS_APP') or exit('No direct script access.');
$img = course_image_url($course['image']);
$status = $enrollment['status'] ?? null;
$tab = in_array($_GET['tab'] ?? '', ['overview', 'materials', 'assignments', 'quizzes', 'announcements', 'students'], true) ? $_GET['tab'] : 'overview';
$fileIcon = fn($name) => strtoupper(pathinfo($name, PATHINFO_EXTENSION)); ?>
<div class="course-hero" style="background: <?= e(course_gradient((int) $course['id'])) ?>">
    <?php if ($img): ?><img class="course-hero-img" src="<?= e($img) ?>" alt=""><?php endif; ?>
    <div class="course-hero-inner">
        <div>
            <span class="chip-light"><?= e($course['code']) ?></span>
            <span class="chip-light"><?= e($course['category_name'] ?? 'General') ?></span>
            <?php if ($course['status'] !== 'published'): ?><span class="chip-light"><?= e(ucfirst($course['status'])) ?></span><?php endif; ?>
            <h2><?= e($course['title']) ?></h2>
            <p><?= icon('user', 'icon-sm') ?> <?= e($course['teacher_name'] ?? 'Unassigned') ?> · <?= num($course['credit_hours']) ?> credit hours ·
               <span data-enrolled-count><?= (int) $course['enrolled_count'] ?></span> / <?= (int) $course['capacity'] ?> students</p>
        </div>
        <div class="course-hero-actions">
            <?php if ($canManage): ?>
                <a class="btn btn-white" href="<?= url('course/edit', ['id' => $course['id']]) ?>"><?= icon('edit') ?> Edit course</a>
                <form method="post" action="<?= url('course/delete') ?>" data-confirm="Delete <?= e($course['code']) ?>? All materials, assignments, quizzes and results of this course will be removed.">
                    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $course['id'] ?>">
                    <button class="btn btn-white-outline"><?= icon('trash') ?> Delete</button>
                </form>
            <?php elseif (has_role('student')): ?>
                <?php if ($status === 'approved'): ?>
                    <span class="chip-light chip-lg"><?= icon('check') ?> Enrolled</span>
                <?php elseif ($status === 'pending'): ?>
                    <span class="chip-light chip-lg"><?= icon('clock') ?> Waiting for approval</span>
                <?php else: ?>
                    <form method="post" action="<?= url('course/enroll', ['id' => $course['id']]) ?>" data-ajax-enroll="<?= $course['id'] ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-white btn-lg" type="submit"><?= icon('plus') ?> <?= $course['requires_approval'] ? 'Request enrollment' : 'Enroll now' ?></button>
                    </form>
                    <?php if ($status === 'rejected'): ?><small class="hero-note">Your previous request was rejected. You may request again.</small><?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="tabs" data-tabs>
    <div class="tab-list" role="tablist">
        <button class="tab<?= $tab === 'overview' ? ' active' : '' ?>" data-tab="overview" role="tab"><?= icon('book') ?> Overview</button>
        <?php if ($hasAccess): ?>
            <button class="tab<?= $tab === 'materials' ? ' active' : '' ?>" data-tab="materials" role="tab"><?= icon('folder') ?> Materials <span class="count"><?= count($materials) ?></span></button>
            <button class="tab<?= $tab === 'assignments' ? ' active' : '' ?>" data-tab="assignments" role="tab"><?= icon('file') ?> Assignments <span class="count"><?= count($assignments) ?></span></button>
            <button class="tab<?= $tab === 'quizzes' ? ' active' : '' ?>" data-tab="quizzes" role="tab"><?= icon('help') ?> Quizzes <span class="count"><?= count($quizzes) ?></span></button>
            <button class="tab<?= $tab === 'announcements' ? ' active' : '' ?>" data-tab="announcements" role="tab"><?= icon('megaphone') ?> Announcements</button>
        <?php endif; ?>
        <?php if ($canManage): ?>
            <button class="tab<?= $tab === 'students' ? ' active' : '' ?>" data-tab="students" role="tab"><?= icon('users') ?> Students <span class="count"><?= count($students) ?></span>
                <?php if ($pending): ?><span class="count count-warn"><?= count($pending) ?> pending</span><?php endif; ?></button>
        <?php endif; ?>
    </div>

    <!-- Overview -->
    <section class="tab-pane<?= $tab === 'overview' ? ' active' : '' ?>" data-pane="overview">
        <div class="grid grid-3-1">
            <div class="card"><div class="card-body prose">
                <h3>About this course</h3>
                <p><?= nl2br(e($course['description'])) ?></p>
                <?php if (!$hasAccess && has_role('student')): ?>
                    <div class="alert alert-info"><?= icon('lock') ?><span>Enroll in this course to access its materials, assignments and quizzes.</span></div>
                <?php endif; ?>
            </div></div>
            <div class="card"><div class="card-body">
                <ul class="facts">
                    <li><span>Course code</span><strong><?= e($course['code']) ?></strong></li>
                    <li><span>Teacher</span><strong><?= e($course['teacher_name'] ?? '—') ?></strong></li>
                    <li><span>Category</span><strong><?= e($course['category_name'] ?? '—') ?></strong></li>
                    <li><span>Credit hours</span><strong><?= num($course['credit_hours']) ?></strong></li>
                    <li><span>Seats</span><strong><?= (int) $course['enrolled_count'] ?> / <?= (int) $course['capacity'] ?></strong></li>
                    <li><span>Enrollment</span><strong><?= $course['requires_approval'] ? 'Needs approval' : 'Open' ?></strong></li>
                    <li><span>Materials</span><strong><?= (int) $course['material_count'] ?></strong></li>
                    <li><span>Created</span><strong><?= format_date($course['created_at']) ?></strong></li>
                </ul>
            </div></div>
        </div>
    </section>

    <?php if ($hasAccess): ?>
    <!-- Materials -->
    <section class="tab-pane<?= $tab === 'materials' ? ' active' : '' ?>" data-pane="materials">
        <?php if ($canManage): ?>
            <form class="card form upload-card" method="post" action="<?= url('course/uploadMaterial') ?>" enctype="multipart/form-data" data-validate novalidate>
                <div class="card-header"><h3><?= icon('upload') ?> Upload study material</h3></div>
                <div class="card-body">
                    <?= csrf_field() ?><input type="hidden" name="course_id" value="<?= $course['id'] ?>">
                    <div class="form-grid">
                        <div class="form-group"><label for="m-title">Title</label><input class="form-control" id="m-title" name="title" required maxlength="150" placeholder="e.g. Lecture 02 - CSS Layout"></div>
                        <div class="form-group"><label for="m-file">File <span class="muted">(<?= strtoupper(implode(', ', array_keys(MATERIAL_TYPES))) ?> · max <?= format_bytes(MAX_UPLOAD_SIZE) ?>)</span></label>
                            <input class="form-control" type="file" id="m-file" name="file" required data-max-size="<?= MAX_UPLOAD_SIZE ?>" data-extensions="<?= implode(',', array_keys(MATERIAL_TYPES)) ?>"
                                   accept="<?= '.' . implode(',.', array_keys(MATERIAL_TYPES)) ?>"></div>
                        <div class="form-group full"><label for="m-desc">Description <span class="muted">(optional)</span></label><input class="form-control" id="m-desc" name="description" maxlength="500"></div>
                    </div>
                </div>
                <div class="card-footer"><button class="btn btn-primary" type="submit"><?= icon('upload') ?> Upload</button></div>
            </form>
        <?php endif; ?>
        <div class="card">
            <div class="file-list">
                <?php foreach ($materials as $m): ?>
                    <div class="file-item">
                        <span class="file-icon ext-<?= e(strtolower($fileIcon($m['original_name']))) ?>"><?= e($fileIcon($m['original_name'])) ?></span>
                        <div class="file-info"><strong><?= e($m['title']) ?></strong>
                            <small class="muted d-block"><?= e($m['description'] ?: $m['original_name']) ?></small>
                            <small class="muted"><?= format_bytes((int) $m['file_size']) ?> · <?= e($m['uploader'] ?? '') ?> · <?= format_date($m['created_at']) ?></small></div>
                        <div class="btn-group">
                            <a class="btn btn-sm btn-light" href="<?= url('course/download', ['id' => $m['id']]) ?>"><?= icon('download') ?> Download</a>
                            <?php if ($canManage): ?>
                                <form method="post" action="<?= url('course/deleteMaterial') ?>" data-confirm="Delete “<?= e($m['title']) ?>”?"><?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $m['id'] ?>"><button class="btn btn-sm btn-danger-soft" title="Delete"><?= icon('trash') ?></button></form>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!$materials): ?><div class="empty-state small"><?= icon('folder') ?><p>No materials uploaded yet.</p></div><?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Assignments -->
    <section class="tab-pane<?= $tab === 'assignments' ? ' active' : '' ?>" data-pane="assignments">
        <?php if ($canManage): ?><div class="text-right mb-2"><a class="btn btn-primary" href="<?= url('assignment/create', ['course_id' => $course['id']]) ?>"><?= icon('plus') ?> New assignment</a></div><?php endif; ?>
        <div class="card"><div class="table-wrap"><table class="table">
            <thead><tr><th>Assignment</th><th>Due</th><th>Marks</th><th><?= $canManage ? 'Submissions' : 'Status' ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($assignments as $a): $overdue = strtotime($a['due_date']) < time(); ?>
                <tr>
                    <td><strong><?= e($a['title']) ?></strong></td>
                    <td class="nowrap"><?= format_datetime($a['due_date']) ?><small class="muted d-block"><?= $overdue ? 'Closed ' : 'Due ' ?><?= time_ago($a['due_date']) ?></small></td>
                    <td><?= num($a['max_marks']) ?></td>
                    <td><?php if ($canManage): ?><?= (int) $a['submission_count'] ?> submitted<?= $a['ungraded_count'] ? ' · <span class="badge badge-warning">' . (int) $a['ungraded_count'] . ' to grade</span>' : '' ?>
                        <?php elseif ($a['marks'] !== null): ?><?= status_badge('graded') ?> <?= num($a['marks']) ?>/<?= num($a['max_marks']) ?>
                        <?php elseif ($a['submission_id']): ?><?= status_badge('submitted') ?>
                        <?php else: ?><?= status_badge($overdue ? 'overdue' : 'not submitted') ?><?php endif; ?></td>
                    <td class="text-right"><a class="btn btn-xs btn-light" href="<?= url('assignment/view', ['id' => $a['id']]) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$assignments): ?><tr><td colspan="5" class="empty-cell">No assignments yet.</td></tr><?php endif; ?>
            </tbody>
        </table></div></div>
    </section>

    <!-- Quizzes -->
    <section class="tab-pane<?= $tab === 'quizzes' ? ' active' : '' ?>" data-pane="quizzes">
        <?php if ($canManage): ?><div class="text-right mb-2"><a class="btn btn-primary" href="<?= url('quiz/create', ['course_id' => $course['id']]) ?>"><?= icon('plus') ?> New quiz</a></div><?php endif; ?>
        <div class="card"><div class="table-wrap"><table class="table">
            <thead><tr><th>Quiz</th><th>Questions</th><th>Duration</th><th><?= $canManage ? 'Attempts' : 'Your best' ?></th><th></th></tr></thead>
            <tbody>
            <?php foreach ($quizzes as $q): ?>
                <tr>
                    <td><strong><?= e($q['title']) ?></strong> <?= $canManage && !$q['is_published'] ? status_badge('draft') : '' ?></td>
                    <td><?= (int) $q['question_count'] ?> · <?= num($q['total_marks']) ?> marks</td>
                    <td><?= (int) $q['duration_minutes'] ?> min</td>
                    <td><?= $canManage ? (int) $q['attempt_count'] : ($q['best_score'] !== null ? num($q['best_score']) . ' / ' . num($q['total_marks']) : '—') ?></td>
                    <td class="text-right"><a class="btn btn-xs btn-light" href="<?= url('quiz/view', ['id' => $q['id']]) ?>">Open</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$quizzes): ?><tr><td colspan="5" class="empty-cell">No quizzes yet.</td></tr><?php endif; ?>
            </tbody>
        </table></div></div>
    </section>

    <!-- Announcements -->
    <section class="tab-pane<?= $tab === 'announcements' ? ' active' : '' ?>" data-pane="announcements">
        <?php if ($canManage): ?><div class="text-right mb-2"><a class="btn btn-primary" href="<?= url('announcement/create', ['course_id' => $course['id']]) ?>"><?= icon('plus') ?> New announcement</a></div><?php endif; ?>
        <?php foreach ($announcements as $a): ?>
            <article class="card announcement">
                <div class="card-body">
                    <h4><?= e($a['title']) ?></h4>
                    <p><?= nl2br(e($a['body'])) ?></p>
                    <small class="muted"><?= e($a['author_name'] ?? 'System') ?> · <?= format_datetime($a['created_at']) ?></small>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (!$announcements): ?><div class="empty-state small"><?= icon('megaphone') ?><p>No announcements for this course.</p></div><?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($canManage): ?>
    <!-- Students -->
    <section class="tab-pane<?= $tab === 'students' ? ' active' : '' ?>" data-pane="students">
        <?php if ($pending): ?>
            <div class="card">
                <div class="card-header"><h3><?= icon('clock') ?> Pending requests</h3></div>
                <div class="table-wrap"><table class="table"><tbody>
                    <?php foreach ($pending as $p): ?>
                        <tr><td><strong><?= e($p['name']) ?></strong><small class="muted d-block"><?= e($p['student_no']) ?> · <?= e($p['email']) ?></small></td>
                            <td><?= time_ago($p['enrolled_at']) ?></td>
                            <td class="text-right"><div class="btn-group">
                                <form method="post" action="<?= url('course/decide') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['enrollment_id'] ?>"><input type="hidden" name="decision" value="approved">
                                    <button class="btn btn-xs btn-success"><?= icon('check') ?> Approve</button></form>
                                <form method="post" action="<?= url('course/decide') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $p['enrollment_id'] ?>"><input type="hidden" name="decision" value="rejected">
                                    <button class="btn btn-xs btn-danger-soft"><?= icon('x') ?> Reject</button></form>
                            </div></td></tr>
                    <?php endforeach; ?>
                </tbody></table></div>
            </div>
        <?php endif; ?>
        <div class="card">
            <div class="table-toolbar">
                <div class="search-box"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search enrolled students…" data-table-search="#course-students"></div>
                <a class="btn btn-light" href="<?= url('result/index', ['course_id' => $course['id']]) ?>"><?= icon('award') ?> Course results</a>
            </div>
            <div class="table-wrap"><table class="table" id="course-students">
                <thead><tr><th>Student</th><th>Student ID</th><th>Department</th><th>Enrolled</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($students as $s): ?>
                    <tr><td><div class="cell-user"><span class="avatar avatar-sm"><?= e(initials($s['name'])) ?></span><div><?= e($s['name']) ?><small class="muted d-block"><?= e($s['email']) ?></small></div></div></td>
                        <td><?= e($s['student_no']) ?></td><td><?= e($s['department']) ?></td><td><?= format_date($s['enrolled_at']) ?></td>
                        <td class="text-right"><div class="btn-group">
                            <a class="btn btn-xs btn-light" href="<?= url('result/student', ['id' => $s['user_id']]) ?>"><?= icon('award') ?></a>
                            <form method="post" action="<?= url('course/decide') ?>" data-confirm="Remove <?= e($s['name']) ?> from this course?"><?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= $s['enrollment_id'] ?>"><input type="hidden" name="decision" value="rejected">
                                <button class="btn btn-xs btn-danger-soft" title="Remove"><?= icon('x') ?></button></form>
                        </div></td></tr>
                <?php endforeach; ?>
                <?php if (!$students): ?><tr><td colspan="5" class="empty-cell">No students enrolled yet.</td></tr><?php endif; ?>
                <tr class="empty-row" hidden><td colspan="5">No students match.</td></tr>
                </tbody>
            </table></div>
        </div>
    </section>
    <?php endif; ?>
</div>
