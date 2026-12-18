<?php
/**
 * Loaded first by index.php and every ajax/*.php endpoint.
 * Sets up config, secure sessions, autoloading and helper functions.
 */
require_once __DIR__ . '/config.php';

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
date_default_timezone_set(APP_TIMEZONE);

// ---- Secure session -------------------------------------------------
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('SBM_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL === '' ? '/' : BASE_URL . '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Inactivity timeout
if (isset($_SESSION['user_id'], $_SESSION['last_activity'])
    && time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['flash'][] = ['type' => 'warning', 'message' => 'Your session expired. Please log in again.'];
}
$_SESSION['last_activity'] = time();

// ---- Autoload Models and Controllers --------------------------------
spl_autoload_register(function (string $class): void {
    foreach (['Model', 'Controller', 'core'] as $dir) {
        $file = APP_ROOT . "/$dir/$class.php";
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

require_once APP_ROOT . '/Model/db.php';
require_once __DIR__ . '/helpers.php';
