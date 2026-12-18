<?php defined('LMS_APP') or exit('No direct script access.');
$useQuizJs = true; ?>
<div class="quiz-player" id="quiz-player" data-quiz-id="<?= (int) $quiz['id'] ?>"
     data-api="<?= e(BASE_URL . '/ajax/quiz.php') ?>" data-back="<?= e(url('quiz/view', ['id' => $quiz['id']])) ?>">
    <div class="quiz-topbar card">
        <div>
            <span class="muted small"><?= e($quiz['course_code']) ?> · <?= num($quiz['total_marks']) ?> marks</span>
            <h2><?= e($quiz['title']) ?></h2>
        </div>
        <div class="quiz-progress-wrap">
            <div class="progress"><span data-quiz-progress style="width:0%"></span></div>
            <small class="muted" data-quiz-answered>0 answered</small>
        </div>
        <div class="quiz-timer" data-quiz-timer><?= icon('clock') ?> <span>--:--</span></div>
    </div>

    <div class="quiz-layout">
        <div class="card quiz-question-card">
            <div class="card-body" data-quiz-body>
                <div class="loader-row"><span class="spinner"></span> Loading questions…</div>
            </div>
            <div class="card-footer quiz-nav">
                <button class="btn btn-light" type="button" data-quiz-prev disabled><?= icon('arrow-left') ?> Previous</button>
                <span class="save-state muted small" data-save-state></span>
                <button class="btn btn-light" type="button" data-quiz-next disabled>Next →</button>
            </div>
        </div>
        <aside class="card quiz-sidebar">
            <div class="card-header"><h3>Questions</h3></div>
            <div class="card-body">
                <div class="question-palette" data-quiz-palette></div>
                <div class="palette-legend"><span><i class="lg answered"></i> Answered</span><span><i class="lg current"></i> Current</span><span><i class="lg"></i> Not answered</span></div>
                <button class="btn btn-primary btn-block" type="button" data-quiz-submit disabled><?= icon('check') ?> Submit quiz</button>
            </div>
        </aside>
    </div>

    <div class="card quiz-result" data-quiz-result hidden>
        <div class="card-body text-center">
            <div class="result-ring" data-result-ring><span data-result-pct>0%</span></div>
            <h2>Quiz submitted!</h2>
            <p class="lead">You scored <strong data-result-score>0</strong> out of <strong data-result-total>0</strong> · Grade <strong data-result-grade>-</strong></p>
            <div class="btn-row">
                <a class="btn btn-primary" data-result-link href="#"><?= icon('eye') ?> Review answers</a>
                <a class="btn btn-light" href="<?= url('quiz/index') ?>">Back to quizzes</a>
            </div>
        </div>
    </div>
</div>
