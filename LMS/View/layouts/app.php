<?php
/**
 * Main application layout: sidebar, top bar, flash messages and page content.
 * Expects $content (rendered view) and optional $pageTitle, $scripts.
 */
defined('LMS_APP') or exit('No direct script access.');
$user = current_user();
$role = $user['role'] ?? '';
$route = $_GET['r'] ?? '';
$isActive = function (string ...$prefixes) use ($route): string {
    foreach ($prefixes as $p) {
        if ($route === $p || str_starts_with($route, rtrim($p, '*'))) {
            return ' active';
        }
    }
    return '';
};
$menus = [
    'admin' => [
        'Overview'   => [['admin/dashboard', 'Dashboard', 'home']],
        'People'     => [['admin/students', 'Students', 'users'], ['admin/teachers', 'Teachers', 'user-check'],
                         ['admin/enrollments', 'Enrollments', 'clipboard']],
        'Academics'  => [['course/', 'Courses', 'book'], ['assignment/', 'Assignments', 'file'], ['quiz/', 'Quizzes', 'help'],
                         ['result/', 'Results', 'award']],
        'Communication' => [['announcement/', 'Announcements', 'megaphone'], ['admin/events', 'Academic events', 'calendar'],
                         ['admin/activity', 'System activity', 'activity']],
    ],
    'teacher' => [
        'Overview'  => [['teacher/dashboard', 'Dashboard', 'home']],
        'Teaching'  => [['teacher/courses', 'My courses', 'book'], ['course/index', 'Course catalog', 'grid'],
                        ['teacher/students', 'My students', 'users'], ['teacher/enrollments', 'Enrollment requests', 'clipboard']],
        'Assessment'=> [['assignment/', 'Assignments', 'file'], ['quiz/', 'Quizzes', 'help'], ['result/', 'Results', 'award']],
        'Communication' => [['announcement/', 'Announcements', 'megaphone']],
    ],
    'student' => [
        'Overview'  => [['student/dashboard', 'Dashboard', 'home']],
        'Learning'  => [['student/courses', 'My courses', 'book'], ['course/index', 'Browse courses', 'grid'],
                        ['assignment/', 'Assignments', 'file'], ['quiz/', 'Quizzes', 'help'], ['result/', 'My results', 'award']],
        'Communication' => [['announcement/', 'Announcements', 'megaphone']],
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(BASE_URL) ?>">
    <title><?= e(($pageTitle ?? 'Dashboard') . ' · ' . APP_NAME) ?></title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%234f46e5' stroke-width='2'><path d='M22 10L12 5 2 10l10 5 10-5z'/><path d='M6 12v5c3 3 9 3 12 0v-5'/></svg>">
    <link rel="stylesheet" href="<?= asset('Design/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('Design/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= asset('Design/responsive.css') ?>">
</head>
<body class="role-<?= e($role) ?>">
<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="Main navigation">
        <a class="brand" href="<?= url(home_route()) ?>">
            <span class="brand-logo"><?= icon('cap') ?></span>
            <span class="brand-text"><?= e(APP_NAME) ?><small><?= e(ucfirst($role)) ?> portal</small></span>
        </a>
        <nav class="nav">
            <?php foreach ($menus[$role] ?? [] as $section => $items): ?>
                <div class="nav-section"><?= e($section) ?></div>
                <?php foreach ($items as [$r, $label, $ic]): ?>
                    <?php $target = str_ends_with($r, '/') ? $r . 'index' : $r; ?>
                    <a class="nav-link<?= $isActive(str_ends_with($r, '/') ? $r . '*' : $r) ?>" href="<?= url($target) ?>">
                        <?= icon($ic) ?><span><?= e($label) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <a class="sidebar-user" href="<?= url('auth/profile') ?>">
                <span class="avatar avatar-sm"><?= e(initials($user['name'] ?? '?')) ?></span>
                <span><strong><?= e($user['name'] ?? '') ?></strong><small><?= e($user['email'] ?? '') ?></small></span>
            </a>
        </div>
    </aside>
    <div class="sidebar-backdrop" data-sidebar-close></div>

    <div class="main">
        <header class="topbar">
            <button class="icon-btn menu-toggle" type="button" data-sidebar-toggle aria-label="Open menu"><?= icon('menu') ?></button>
            <div class="topbar-title">
                <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
                <span class="topbar-date"><?= date('l, F j, Y') ?></span>
            </div>
            <form class="topbar-search" action="<?= BASE_URL ?>/index.php" method="get" role="search">
                <input type="hidden" name="r" value="course/index">
                <?= icon('search') ?>
                <input type="search" name="q" placeholder="Search courses…" aria-label="Search courses" value="<?= e(($route === 'course/index') ? ($_GET['q'] ?? '') : '') ?>">
            </form>
            <div class="topbar-actions">
                <div class="dropdown" id="notif-dropdown">
                    <button class="icon-btn" type="button" data-dropdown-toggle aria-label="Notifications">
                        <?= icon('bell') ?><span class="dot-badge" id="notif-count" hidden>0</span>
                    </button>
                    <div class="dropdown-menu dropdown-wide" role="menu">
                        <div class="dropdown-header">
                            <strong>Notifications</strong>
                            <button type="button" class="link-btn" id="notif-read-all">Mark all as read</button>
                        </div>
                        <div class="notif-list" id="notif-list"><div class="empty-mini">Loading…</div></div>
                    </div>
                </div>
                <div class="dropdown">
                    <button class="user-chip" type="button" data-dropdown-toggle>
                        <span class="avatar avatar-sm"><?= e(initials($user['name'] ?? '?')) ?></span>
                        <span class="user-chip-name"><?= e($user['name'] ?? '') ?></span>
                        <?= icon('chevron-down', 'icon-sm') ?>
                    </button>
                    <div class="dropdown-menu" role="menu">
                        <a class="dropdown-item" href="<?= url('auth/profile') ?>"><?= icon('user') ?> My profile</a>
                        <a class="dropdown-item" href="<?= url(home_route()) ?>"><?= icon('home') ?> Dashboard</a>
                        <form action="<?= url('auth/logout') ?>" method="post">
                            <?= csrf_field() ?>
                            <button class="dropdown-item danger" type="submit"><?= icon('logout') ?> Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="content" id="main-content">
            <?php require __DIR__ . '/flash.php'; ?>
            <?= $content ?>
        </main>
        <footer class="app-footer">
            &copy; <?= date('Y') ?> <?= e(APP_NAME) ?> · <?= e(APP_TAGLINE) ?>
        </footer>
    </div>
</div>
<div class="toast-container" id="toast-container" aria-live="polite"></div>
<div class="modal" id="confirm-modal" hidden>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="confirm-title">
        <h3 id="confirm-title">Are you sure?</h3>
        <p id="confirm-text">This action cannot be undone.</p>
        <div class="modal-actions">
            <button class="btn btn-light" type="button" data-confirm-cancel>Cancel</button>
            <button class="btn btn-danger" type="button" data-confirm-ok>Confirm</button>
        </div>
    </div>
</div>
<script src="<?= asset('JS/ajax.js') ?>"></script>
<script src="<?= asset('JS/validation.js') ?>"></script>
<script src="<?= asset('JS/dashboard.js') ?>"></script>
<?php if (!empty($useQuizJs)): ?><script src="<?= asset('JS/quiz.js') ?>"></script><?php endif; ?>
</body>
</html>
