<?php
/**
 * Layout for sign-in / registration and public error pages.
 */
defined('LMS_APP') or exit('No direct script access.');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title><?= e(($pageTitle ?? 'Welcome') . ' · ' . APP_NAME) ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%234f46e5' stroke-width='2'><path d='M22 10L12 5 2 10l10 5 10-5z'/><path d='M6 12v5c3 3 9 3 12 0v-5'/></svg>">
    <link rel="stylesheet" href="<?= asset('Design/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('Design/responsive.css') ?>">
</head>
<body class="auth-body">
<div class="auth-wrapper">
    <section class="auth-hero">
        <a class="brand brand-light" href="<?= url('auth/login') ?>">
            <span class="brand-logo"><?= icon('cap') ?></span>
            <span class="brand-text"><?= e(APP_NAME) ?><small><?= e(APP_TAGLINE) ?></small></span>
        </a>
        <div class="auth-hero-body">
            <h2>Learn, teach and track progress in one place.</h2>
            <p>Courses, study materials, assignments, online quizzes and results for students, teachers and administrators.</p>
            <ul class="auth-features">
                <li><?= icon('book') ?> Course catalog with instant search</li>
                <li><?= icon('file') ?> Assignment submission &amp; grading</li>
                <li><?= icon('help') ?> Timed MCQ quizzes with auto-scoring</li>
                <li><?= icon('award') ?> Results and performance reports</li>
            </ul>
        </div>
        <p class="auth-hero-foot">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?></p>
    </section>
    <section class="auth-panel">
        <div class="auth-card">
            <?php require __DIR__ . '/flash.php'; ?>
            <?= $content ?>
        </div>
    </section>
</div>
<div class="toast-container" id="toast-container" aria-live="polite"></div>
<script src="<?= asset('JS/ajax.js') ?>"></script>
<script src="<?= asset('JS/validation.js') ?>"></script>
</body>
</html>
