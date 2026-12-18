<?php defined('LMS_APP') or exit('No direct script access.'); ?>
<div class="page-head">
    <div>
        <a class="back-link" href="<?= url('course/view', ['id' => $course['id'], 'tab' => 'quizzes']) ?>"><?= icon('arrow-left') ?> <?= e($course['code']) ?> · <?= e($course['title']) ?></a>
        <h2><?= e($quiz['title']) ?> <?= $canManage ? ($quiz['is_published'] ? status_badge('published') : status_badge('draft')) : '' ?></h2>
    </div>
    <?php if ($canManage): ?>
        <div class="page-actions">
            <form method="post" action="<?= url('quiz/publish') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $quiz['id'] ?>">
                <button class="btn btn-light"><?= icon($quiz['is_published'] ? 'eye' : 'check') ?> <?= $quiz['is_published'] ? 'Unpublish' : 'Publish' ?></button></form>
            <a class="btn btn-light" href="<?= url('quiz/edit', ['id' => $quiz['id']]) ?>"><?= icon('edit') ?> Edit</a>
            <form method="post" action="<?= url('quiz/delete') ?>" data-confirm="Delete this quiz and all attempts?"><?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $quiz['id'] ?>"><button class="btn btn-danger-soft"><?= icon('trash') ?> Delete</button></form>
        </div>
    <?php endif; ?>
</div>

<div class="stats-grid stats-4">
    <div class="stat-card"><div class="stat-icon c-indigo"><?= icon('file') ?></div><div><span class="stat-label">Questions</span><strong class="stat-value"><?= (int) $quiz['question_count'] ?></strong></div></div>
    <div class="stat-card"><div class="stat-icon c-teal"><?= icon('award') ?></div><div><span class="stat-label">Total marks</span><strong class="stat-value"><?= num($quiz['total_marks']) ?></strong></div></div>
    <div class="stat-card"><div class="stat-icon c-amber"><?= icon('clock') ?></div><div><span class="stat-label">Duration</span><strong class="stat-value"><?= (int) $quiz['duration_minutes'] ?> min</strong></div></div>
    <div class="stat-card"><div class="stat-icon c-violet"><?= icon('refresh') ?></div><div><span class="stat-label">Attempts allowed</span><strong class="stat-value"><?= (int) $quiz['max_attempts'] ?></strong></div></div>
</div>

<?php if (!$canManage):
    $used = count(array_filter($attempts, fn($a) => $a['status'] === 'submitted'));
    $active = array_filter($attempts, fn($a) => $a['status'] === 'in_progress');
    $left = (int) $quiz['max_attempts'] - $used; ?>
    <div class="grid grid-2">
        <div class="card"><div class="card-body prose">
            <h3>Before you start</h3>
            <?php if ($quiz['description']): ?><p><?= nl2br(e($quiz['description'])) ?></p><?php endif; ?>
            <ul>
                <li>The timer starts when you press <strong>Start</strong> and keeps running if you leave the page.</li>
                <li>Answers are saved automatically as you choose them.</li>
                <li>The quiz is submitted automatically when time runs out.</li>
                <li>You have <strong><?= max(0, $left) ?></strong> of <?= (int) $quiz['max_attempts'] ?> attempt<?= $quiz['max_attempts'] > 1 ? 's' : '' ?> left. Your best score counts.</li>
                <?php if ($quiz['available_until']): ?><li>Closes on <strong><?= format_datetime($quiz['available_until']) ?></strong>.</li><?php endif; ?>
            </ul>
            <?php if ($active): ?>
                <a class="btn btn-primary btn-lg" href="<?= url('quiz/attempt', ['id' => $quiz['id']]) ?>"><?= icon('play') ?> Resume attempt</a>
            <?php elseif ($availability): ?>
                <div class="alert alert-warning"><?= icon('clock') ?><span><?= e($availability) ?></span></div>
            <?php elseif ($left > 0): ?>
                <a class="btn btn-primary btn-lg" href="<?= url('quiz/attempt', ['id' => $quiz['id']]) ?>" data-confirm-link="Start the quiz now? The <?= (int) $quiz['duration_minutes'] ?>-minute timer begins immediately."><?= icon('play') ?> Start quiz</a>
            <?php else: ?>
                <div class="alert alert-info"><?= icon('check') ?><span>You have used all attempts for this quiz.</span></div>
            <?php endif; ?>
        </div></div>
        <div class="card">
            <div class="card-header"><h3><?= icon('award') ?> Your attempts</h3></div>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>#</th><th>Submitted</th><th>Score</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($attempts as $a): ?>
                    <tr><td><?= (int) $a['attempt_no'] ?></td>
                        <td><?= $a['status'] === 'submitted' ? format_datetime($a['submitted_at']) : status_badge('in_progress') ?></td>
                        <td><?= $a['status'] === 'submitted' ? '<strong>' . num($a['score']) . '</strong> / ' . num($a['total_marks']) : '—' ?></td>
                        <td class="text-right"><?php if ($a['status'] === 'submitted'): ?><a class="btn btn-xs btn-light" href="<?= url('quiz/result', ['attempt' => $a['id']]) ?>">Review</a><?php endif; ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$attempts): ?><tr><td colspan="4" class="empty-cell">No attempts yet.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
    </div>
<?php else: ?>
    <div class="grid grid-2">
        <div class="card">
            <div class="card-header"><h3><?= icon('chart') ?> Results (<?= count($results) ?>)</h3>
                <?php if ($results): ?><span class="muted small">Average <?= num(array_sum(array_column($results, 'score')) / count($results)) ?> / <?= num($quiz['total_marks']) ?></span><?php endif; ?></div>
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Student</th><th>Attempt</th><th>Score</th><th>Submitted</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($results as $r): $pct = $r['total_marks'] > 0 ? $r['score'] / $r['total_marks'] * 100 : 0; ?>
                    <tr><td><?= e($r['student_name']) ?><small class="muted d-block"><?= e($r['student_no']) ?></small></td>
                        <td><?= (int) $r['attempt_no'] ?></td>
                        <td><div class="progress-inline"><div class="progress"><span style="width: <?= round($pct) ?>%"></span></div><?= num($r['score']) ?>/<?= num($r['total_marks']) ?></div></td>
                        <td><?= format_datetime($r['submitted_at']) ?></td>
                        <td class="text-right"><a class="btn btn-xs btn-light" href="<?= url('quiz/result', ['attempt' => $r['id']]) ?>">Review</a></td></tr>
                <?php endforeach; ?>
                <?php if (!$results): ?><tr><td colspan="5" class="empty-cell">No submissions yet.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
        </div>
        <div class="card">
            <div class="card-header"><h3><?= icon('help') ?> Questions &amp; answer key</h3></div>
            <div class="card-body">
                <?php foreach ($questions as $i => $q): ?>
                    <div class="question-preview">
                        <p><strong>Q<?= $i + 1 ?>.</strong> <?= e($q['question_text']) ?> <span class="muted small">(<?= num($q['marks']) ?> marks)</span></p>
                        <ul class="option-preview">
                            <?php foreach ($q['options'] as $o): ?><li class="<?= $o['is_correct'] ? 'correct' : '' ?>"><?= $o['is_correct'] ? icon('check', 'icon-sm') : '' ?> <?= e($o['option_text']) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
                <?php if (!$questions): ?><p class="empty-mini">No questions yet. <a href="<?= url('quiz/edit', ['id' => $quiz['id']]) ?>">Add questions</a>.</p><?php endif; ?>
            </div>
        </div>
    </div>
<?php endif; ?>
