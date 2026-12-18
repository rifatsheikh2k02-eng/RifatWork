<?php defined('LMS_APP') or exit('No direct script access.');
$isStudent = has_role('student'); ?>
<div class="page-head">
    <div><h2>Quizzes</h2><p class="muted"><?= count($quizzes) ?> quizzes</p></div>
    <?php if (!$isStudent): ?><a class="btn btn-primary" href="<?= url('quiz/create') ?>"><?= icon('plus') ?> Create quiz</a><?php endif; ?>
</div>
<?php if (!$quizzes): ?>
    <div class="empty-state"><?= icon('help') ?><h3>No quizzes yet</h3>
        <p><?= $isStudent ? 'Quizzes from your enrolled courses will appear here.' : 'Build a multiple-choice quiz for one of your courses.' ?></p>
        <?php if (!$isStudent): ?><a class="btn btn-primary" href="<?= url('quiz/create') ?>">Create quiz</a><?php endif; ?></div>
<?php else: ?>
<div class="quiz-grid">
    <?php foreach ($quizzes as $q):
        $used = (int) ($q['attempts_used'] ?? 0);
        $done = $isStudent && $used >= (int) $q['max_attempts'] && !$q['active_attempt']; ?>
        <div class="quiz-card">
            <div class="quiz-card-top">
                <span class="quiz-icon"><?= icon('help') ?></span>
                <div>
                    <span class="muted small"><?= e($q['course_code']) ?> · <?= e($q['course_title']) ?></span>
                    <h4><a href="<?= url('quiz/view', ['id' => $q['id']]) ?>"><?= e($q['title']) ?></a></h4>
                </div>
            </div>
            <div class="quiz-stats">
                <span><?= icon('file', 'icon-sm') ?> <?= (int) $q['question_count'] ?> questions</span>
                <span><?= icon('clock', 'icon-sm') ?> <?= (int) $q['duration_minutes'] ?> min</span>
                <span><?= icon('award', 'icon-sm') ?> <?= num($q['total_marks']) ?> marks</span>
            </div>
            <div class="quiz-card-foot">
                <?php if ($isStudent): ?>
                    <?php if ($q['best_score'] !== null): ?><span class="muted small">Best: <strong><?= num($q['best_score']) ?>/<?= num($q['total_marks']) ?></strong> · <?= $used ?>/<?= (int) $q['max_attempts'] ?> attempts</span>
                    <?php else: ?><span class="muted small"><?= (int) $q['max_attempts'] ?> attempt<?= $q['max_attempts'] > 1 ? 's' : '' ?> allowed</span><?php endif; ?>
                    <a class="btn btn-sm <?= $done ? 'btn-light' : 'btn-primary' ?>" href="<?= url('quiz/view', ['id' => $q['id']]) ?>">
                        <?= $q['active_attempt'] ? 'Resume' : ($done ? 'View result' : 'Start quiz') ?></a>
                <?php else: ?>
                    <span><?= $q['is_published'] ? status_badge('published') : status_badge('draft') ?> <span class="muted small"><?= (int) $q['attempt_count'] ?> attempts</span></span>
                    <a class="btn btn-sm btn-light" href="<?= url('quiz/view', ['id' => $q['id']]) ?>">Manage</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
