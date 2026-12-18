<?php defined('LMS_APP') or exit('No direct script access.');
$dueTs = strtotime($assignment['due_date']);
$overdue = $dueTs < time();
$canSubmit = has_role('student') && (!$submission || $submission['marks'] === null) && (!$overdue || $assignment['allow_late']); ?>
<div class="page-head">
    <div>
        <a class="back-link" href="<?= url('course/view', ['id' => $course['id'], 'tab' => 'assignments']) ?>"><?= icon('arrow-left') ?> <?= e($course['code']) ?> · <?= e($course['title']) ?></a>
        <h2><?= e($assignment['title']) ?></h2>
    </div>
    <?php if ($canManage): ?>
        <div class="page-actions">
            <a class="btn btn-light" href="<?= url('assignment/edit', ['id' => $assignment['id']]) ?>"><?= icon('edit') ?> Edit</a>
            <form method="post" action="<?= url('assignment/delete') ?>" data-confirm="Delete this assignment and all its submissions?"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $assignment['id'] ?>"><button class="btn btn-danger-soft"><?= icon('trash') ?> Delete</button></form>
        </div>
    <?php endif; ?>
</div>

<div class="grid grid-3-1">
    <div class="card"><div class="card-body prose">
        <h3>Instructions</h3>
        <p><?= nl2br(e($assignment['description'])) ?></p>
    </div></div>
    <div class="card"><div class="card-body">
        <ul class="facts">
            <li><span>Deadline</span><strong><?= format_datetime($assignment['due_date']) ?></strong></li>
            <li><span>Time left</span><strong class="<?= $overdue ? 'text-danger' : '' ?>" data-countdown="<?= date('c', $dueTs) ?>"><?= $overdue ? 'Closed' : time_ago($assignment['due_date']) ?></strong></li>
            <li><span>Maximum marks</span><strong><?= num($assignment['max_marks']) ?></strong></li>
            <li><span>Late submissions</span><strong><?= $assignment['allow_late'] ? 'Accepted' : 'Not accepted' ?></strong></li>
            <?php if ($canManage): ?><li><span>Submitted</span><strong><?= count($submissions) ?> / <?= $enrolled ?></strong></li><?php endif; ?>
        </ul>
    </div></div>
</div>

<?php if (has_role('student')): ?>
    <div class="grid grid-2">
        <div class="card">
            <div class="card-header"><h3><?= icon('file') ?> Your submission</h3><?= $submission ? status_badge($submission['marks'] !== null ? 'graded' : 'submitted') : status_badge($overdue ? 'overdue' : 'not submitted') ?></div>
            <div class="card-body">
                <?php if ($submission): ?>
                    <div class="file-item">
                        <span class="file-icon"><?= e(strtoupper(pathinfo($submission['original_name'], PATHINFO_EXTENSION))) ?></span>
                        <div class="file-info"><strong><?= e($submission['original_name']) ?></strong>
                            <small class="muted d-block">Submitted <?= format_datetime($submission['submitted_at']) ?> · <?= format_bytes((int) $submission['file_size']) ?> <?= $submission['is_late'] ? status_badge('late') : '' ?></small></div>
                        <a class="btn btn-sm btn-light" href="<?= url('assignment/download', ['id' => $submission['id']]) ?>"><?= icon('download') ?></a>
                    </div>
                    <?php if ($submission['comments']): ?><p class="muted small mt-1"><strong>Your comment:</strong> <?= e($submission['comments']) ?></p><?php endif; ?>
                    <?php if ($submission['marks'] !== null): ?>
                        <div class="grade-box">
                            <div class="grade-score"><?= num($submission['marks']) ?><span>/ <?= num($assignment['max_marks']) ?></span></div>
                            <div><strong>Feedback</strong><p><?= $submission['feedback'] ? nl2br(e($submission['feedback'])) : '<span class="muted">No written feedback.</span>' ?></p>
                                <small class="muted">Graded <?= format_datetime($submission['graded_at']) ?></small></div>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="muted">You have not submitted this assignment yet.</p>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($canSubmit): ?>
            <form class="card form" method="post" action="<?= url('assignment/submit', ['id' => $assignment['id']]) ?>" enctype="multipart/form-data" data-validate novalidate>
                <div class="card-header"><h3><?= icon('upload') ?> <?= $submission ? 'Replace submission' : 'Submit your work' ?></h3></div>
                <div class="card-body">
                    <?= csrf_field() ?>
                    <?php if ($overdue): ?><div class="alert alert-warning"><?= icon('clock') ?><span>The deadline has passed. Your submission will be marked as late.</span></div><?php endif; ?>
                    <div class="dropzone" data-dropzone>
                        <?= icon('upload') ?>
                        <p><strong>Choose a file</strong> or drag it here</p>
                        <small class="muted"><?= strtoupper(implode(', ', array_keys(SUBMISSION_TYPES))) ?> · max <?= format_bytes(MAX_UPLOAD_SIZE) ?></small>
                        <input type="file" name="file" required data-max-size="<?= MAX_UPLOAD_SIZE ?>" data-extensions="<?= implode(',', array_keys(SUBMISSION_TYPES)) ?>"
                               accept="<?= '.' . implode(',.', array_keys(SUBMISSION_TYPES)) ?>">
                        <span class="dropzone-file" data-dropzone-file></span>
                    </div>
                    <div class="form-group mt-1">
                        <label for="comments">Comment for your teacher <span class="muted">(optional)</span></label>
                        <textarea class="form-control" id="comments" name="comments" rows="3" maxlength="2000"></textarea>
                    </div>
                </div>
                <div class="card-footer"><button class="btn btn-primary" type="submit"><?= icon('upload') ?> <?= $submission ? 'Replace file' : 'Submit assignment' ?></button></div>
            </form>
        <?php elseif (!$submission && $overdue): ?>
            <div class="card"><div class="card-body"><div class="alert alert-error"><?= icon('lock') ?><span>The deadline has passed and late submissions are not accepted.</span></div></div></div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($canManage): ?>
    <div class="card">
        <div class="card-header"><h3><?= icon('users') ?> Submissions (<?= count($submissions) ?>)</h3></div>
        <div class="table-toolbar">
            <div class="search-box"><?= icon('search') ?><input type="search" class="form-control" placeholder="Search students…" data-table-search="#subs-table"></div>
            <select class="form-control" data-table-filter="#subs-table" data-filter-key="state">
                <option value="">All</option><option value="ungraded">Needs grading</option><option value="graded">Graded</option>
            </select>
        </div>
        <div class="table-wrap">
            <table class="table" id="subs-table">
                <thead><tr><th>Student</th><th>Submitted</th><th>File</th><th>Grade &amp; feedback</th></tr></thead>
                <tbody>
                <?php foreach ($submissions as $s): ?>
                    <tr id="sub-<?= $s['id'] ?>" data-state="<?= $s['marks'] === null ? 'ungraded' : 'graded' ?>">
                        <td><strong><?= e($s['student_name']) ?></strong><small class="muted d-block"><?= e($s['student_no']) ?></small>
                            <?php if ($s['comments']): ?><small class="muted d-block">“<?= e($s['comments']) ?>”</small><?php endif; ?></td>
                        <td class="nowrap"><?= format_datetime($s['submitted_at']) ?> <?= $s['is_late'] ? status_badge('late') : '' ?></td>
                        <td><a class="btn btn-xs btn-light" href="<?= url('assignment/download', ['id' => $s['id']]) ?>"><?= icon('download') ?> <?= e(mb_strimwidth($s['original_name'], 0, 24, '…')) ?></a></td>
                        <td>
                            <form class="grade-form" method="post" action="<?= url('assignment/grade') ?>" data-validate novalidate>
                                <?= csrf_field() ?><input type="hidden" name="submission_id" value="<?= $s['id'] ?>">
                                <div class="grade-inputs">
                                    <input class="form-control form-control-sm" type="number" name="marks" min="0" max="<?= e($assignment['max_marks']) ?>" step="0.5"
                                           value="<?= $s['marks'] !== null ? e(num($s['marks'])) : '' ?>" placeholder="Marks" required aria-label="Marks">
                                    <span class="muted">/ <?= num($assignment['max_marks']) ?></span>
                                    <button class="btn btn-sm btn-primary" type="submit"><?= $s['marks'] === null ? 'Save grade' : 'Update' ?></button>
                                </div>
                                <textarea class="form-control form-control-sm" name="feedback" rows="2" placeholder="Feedback for the student" maxlength="2000"><?= e($s['feedback'] ?? '') ?></textarea>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$submissions): ?><tr><td colspan="4" class="empty-cell">No submissions yet.</td></tr><?php endif; ?>
                <tr class="empty-row" hidden><td colspan="4">No submissions match.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
