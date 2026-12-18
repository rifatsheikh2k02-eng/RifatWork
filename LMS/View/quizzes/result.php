<?php defined('LMS_APP') or exit('No direct script access.');
$pct = $attempt['total_marks'] > 0 ? round($attempt['score'] / $attempt['total_marks'] * 100, 1) : 0;
$correct = count(array_filter($review, fn($q) => $q['is_correct'])); ?>
<div class="page-head">
    <div><a class="back-link" href="<?= url('quiz/view', ['id' => $attempt['quiz_id']]) ?>"><?= icon('arrow-left') ?> Back to quiz</a>
        <h2><?= e($attempt['quiz_title']) ?> · result</h2>
        <p class="muted"><?= e($attempt['student_name']) ?> (<?= e($attempt['student_no']) ?>) · attempt <?= (int) $attempt['attempt_no'] ?> · submitted <?= format_datetime($attempt['submitted_at']) ?></p></div>
</div>
<div class="result-summary card">
    <div class="result-ring" style="--p: <?= $pct ?>"><span><?= $pct ?>%</span></div>
    <div class="result-numbers">
        <div><span class="muted">Score</span><strong><?= num($attempt['score']) ?> / <?= num($attempt['total_marks']) ?></strong></div>
        <div><span class="muted">Grade</span><strong><?= grade_for($pct) ?></strong></div>
        <div><span class="muted">Correct</span><strong><?= $correct ?> / <?= count($review) ?></strong></div>
        <div><span class="muted">Time taken</span><strong><?= human_duration(max(1, strtotime($attempt['submitted_at']) - strtotime($attempt['started_at']))) ?></strong></div>
    </div>
</div>
<?php foreach ($review as $i => $q): ?>
    <div class="card review-card <?= $q['is_correct'] ? 'is-correct' : 'is-wrong' ?>">
        <div class="card-body">
            <div class="review-head">
                <strong>Q<?= $i + 1 ?>. <?= e($q['question_text']) ?></strong>
                <span class="badge <?= $q['is_correct'] ? 'badge-success' : 'badge-danger' ?>"><?= $q['is_correct'] ? '+' . num($q['marks']) : '0' ?> / <?= num($q['marks']) ?></span>
            </div>
            <ul class="option-review">
                <?php foreach ($q['options'] as $o):
                    $chosen = $q['chosen'] === (int) $o['id'];
                    $cls = $o['is_correct'] ? 'correct' : ($chosen ? 'wrong' : ''); ?>
                    <li class="<?= $cls ?>">
                        <?= $o['is_correct'] ? icon('check', 'icon-sm') : ($chosen ? icon('x', 'icon-sm') : '<span class="icon-sm"></span>') ?>
                        <?= e($o['option_text']) ?> <?= $chosen ? '<em class="muted small">(your answer)</em>' : '' ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($q['chosen'] === null): ?><small class="muted">Not answered.</small><?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
