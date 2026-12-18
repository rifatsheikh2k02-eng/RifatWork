<?php
/**
 * Bootstrap: loaded by index.php and every file in /ajax.
 * Sets up configuration, class autoloading, error handling and a secure session.
 */
define('LMS_APP', true);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';
require_once BASE_PATH . '/Model/db.php';

date_default_timezone_set(APP_TIMEZONE);

// Autoload models (…Model) and controllers (…Controller).
spl_autoload_register(function (string $class): void {
    if (!preg_match('/^[A-Za-z]+$/', $class)) {
        return;
    }
    if (str_ends_with($class, 'Model')) {
        $file = BASE_PATH . '/Model/' . $class . '.php';
    } elseif (str_ends_with($class, 'Controller')) {
        $file = BASE_PATH . '/Controller/' . $class . '.php';
    } else {
        $file = BASE_PATH . '/config/' . $class . '.php';
    }
    if (is_file($file)) {
        require_once $file;
    }
});

// Security headers.
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ---- Secure session ----
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('LMSSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => (BASE_URL === '' ? '/' : BASE_URL . '/'),
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Inactivity timeout and basic session-hijack protection (user agent binding).
if (!empty($_SESSION['user'])) {
    $agent = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    $expired = isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT);
    if ($expired || ($_SESSION['agent'] ?? '') !== $agent) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('warning', $expired ? 'Your session expired. Please sign in again.' : 'Please sign in again.');
    } else {
        $_SESSION['last_activity'] = time();
    }
}
