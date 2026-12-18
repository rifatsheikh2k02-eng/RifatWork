<?php defined('LMS_APP') or exit('No direct script access.');
$useQuizJs = true;
$v = fn($k, $d = '') => $quiz[$k] ?? $d;
if (!$questions) {
    $questions = [['text' => '', 'marks' => '1', 'options' => ['', '', '', ''], 'correct' => -1]];
}
$questionErrors = array_filter($errors, fn($k) => str_starts_with($k, 'question'), ARRAY_FILTER_USE_KEY); ?>
<div class="page-head">
    <div><a class="back-link" href="<?= $isEdit ? url('quiz/view', ['id' => $v('id')]) : url('quiz/index') ?>"><?= icon('arrow-left') ?> Back</a>
        <h2><?= $isEdit ? 'Edit quiz' : 'Create a quiz' ?></h2></div>
</div>
<?php if (!$courses): ?>
    <div class="empty-state"><?= icon('book') ?><h3>Create a course first</h3><a class="btn btn-primary" href="<?= url('course/create') ?>">Create course</a></div>
<?php else: ?>
<form class="form" method="post" id="quiz-builder" data-validate novalidate action="<?= $isEdit ? url('quiz/edit', ['id' => $v('id')]) : url('quiz/create') ?>">
    <?= csrf_field() ?>
    <div class="card">
        <div class="card-header"><h3><?= icon('grid') ?> Quiz settings</h3></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label for="course_id">Course</label>
                    <select class="form-control<?= invalid($errors, 'course_id') ?>" id="course_id" name="course_id" required>
                        <option value="">— Select course —</option>
                        <?php foreach ($courses as $c): ?><option value="<?= $c['id'] ?>"<?= selected($v('course_id'), $c['id']) ?>><?= e($c['code'] . ' · ' . $c['title']) ?></option><?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'course_id') ?>
                </div>
                <div class="form-group">
                    <label for="title">Quiz title</label>
                    <input class="form-control<?= invalid($errors, 'title') ?>" id="title" name="title" value="<?= e($v('title')) ?>" required minlength="3" maxlength="150">
                    <?= field_error($errors, 'title') ?>
                </div>
                <div class="form-group full">
                    <label for="description">Instructions <span class="muted">(optional)</span></label>
                    <textarea class="form-control" id="description" name="description" rows="2" maxlength="1000"><?= e($v('description')) ?></textarea>
                </div>
                <div class="form-group">
                    <label for="duration_minutes">Duration (minutes)</label>
                    <input class="form-control<?= invalid($errors, 'duration_minutes') ?>" type="number" min="1" max="300" id="duration_minutes" name="duration_minutes" value="<?= e($v('duration_minutes', 15)) ?>" required>
                    <?= field_error($errors, 'duration_minutes') ?>
                </div>
                <div class="form-group">
                    <label for="max_attempts">Allowed attempts</label>
                    <input class="form-control<?= invalid($errors, 'max_attempts') ?>" type="number" min="1" max="10" id="max_attempts" name="max_attempts" value="<?= e($v('max_attempts', 1)) ?>" required>
                    <small class="muted">1 = no retakes (duplicate attempts are blocked).</small>
                    <?= field_error($errors, 'max_attempts') ?>
                </div>
                <div class="form-group">
                    <label for="available_from">Opens <span class="muted">(optional)</span></label>
                    <input class="form-control<?= invalid($errors, 'available_from') ?>" type="datetime-local" id="available_from" name="available_from" value="<?= e($v('available_from')) ?>">
                    <?= field_error($errors, 'available_from') ?>
                </div>
                <div class="form-group">
                    <label for="available_until">Closes <span class="muted">(optional)</span></label>
                    <input class="form-control<?= invalid($errors, 'available_until') ?>" type="datetime-local" id="available_until" name="available_until" value="<?= e($v('available_until')) ?>">
                    <?= field_error($errors, 'available_until') ?>
                </div>
                <div class="form-group full">
                    <label class="switch"><input type="checkbox" name="is_published" value="1"<?= checked($v('is_published')) ?>><span class="switch-slider"></span>
                        <span>Published (enrolled students can take this quiz)</span></label>
                </div>
            </div>
        </div>
    </div>

    <?php if ($locked): ?>
        <div class="alert alert-info"><?= icon('lock') ?><span>Students have already attempted this quiz, so its questions are locked to keep scores fair. You can still change the settings above.</span></div>
    <?php else: ?>
        <?php if ($questionErrors): ?>
            <div class="alert alert-error"><?= icon('alert') ?><span><?= implode('<br>', array_map('e', $questionErrors)) ?></span></div>
        <?php endif; ?>
        <div class="section-head">
            <h3>Questions <span class="muted small" data-question-summary></span></h3>
            <button class="btn btn-light" type="button" data-add-question><?= icon('plus') ?> Add question</button>
        </div>
        <div id="question-list">
            <?php foreach ($questions as $qi => $q): ?>
                <div class="card question-card" data-question>
                    <div class="question-head">
                        <span class="question-number" data-question-number>Question <?= $qi + 1 ?></span>
                        <div class="question-tools">
                            <label class="marks-input">Marks <input class="form-control form-control-sm" type="number" min="0.5" max="100" step="0.5"
                                   name="questions[<?= $qi ?>][marks]" value="<?= e($q['marks']) ?>" required data-marks></label>
                            <button class="btn btn-xs btn-danger-soft" type="button" data-remove-question title="Remove question"><?= icon('trash') ?></button>
                        </div>
                    </div>
                    <textarea class="form-control" name="questions[<?= $qi ?>][text]" rows="2" placeholder="Type the question…" required><?= e($q['text']) ?></textarea>
                    <div class="option-list" data-options>
                        <?php foreach ($q['options'] as $oi => $opt): ?>
                            <div class="option-row" data-option>
                                <label class="correct-toggle" title="Mark as correct answer">
                                    <input type="radio" name="questions[<?= $qi ?>][correct]" value="<?= $oi ?>"<?= checked((int) $q['correct'] === $oi) ?>>
                                    <span><?= icon('check', 'icon-sm') ?></span>
                                </label>
                                <input class="form-control" name="questions[<?= $qi ?>][options][]" value="<?= e($opt) ?>" placeholder="Option <?= chr(65 + $oi) ?>">
                                <button class="icon-btn" type="button" data-remove-option title="Remove option"><?= icon('x') ?></button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button class="link-btn" type="button" data-add-option><?= icon('plus', 'icon-sm') ?> Add option</button>
                    <small class="muted d-block">Click the circle next to the correct answer.</small>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="btn btn-light btn-block dashed" type="button" data-add-question><?= icon('plus') ?> Add another question</button>
    <?php endif; ?>

    <div class="sticky-actions">
        <a class="btn btn-light" href="<?= url('quiz/index') ?>">Cancel</a>
        <button class="btn btn-primary" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save quiz' : 'Create quiz' ?></button>
    </div>
</form>
<?php endif; ?>
