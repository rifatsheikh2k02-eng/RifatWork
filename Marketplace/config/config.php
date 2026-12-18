<?php
/**
 * Application configuration.
 * Change the DB_* values if your XAMPP MySQL uses a password or another port.
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'student_marketplace');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default root password is empty

define('APP_NAME', 'CampusCart');
define('APP_TAGLINE', 'Student Buy & Sell Marketplace');
define('CURRENCY', '৳');        // Change to $, €, Rs, etc. if you prefer
define('APP_TIMEZONE', 'Asia/Dhaka');   // Your local timezone (used by PHP and MySQL)

define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_DIR', APP_ROOT . '/uploads/products');
define('UPLOAD_URL_PATH', 'uploads/products');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024);   // 2 MB per image
define('MAX_IMAGES_PER_PRODUCT', 4);
define('CATEGORIES_XML', APP_ROOT . '/categories.xml');

define('SESSION_TIMEOUT', 60 * 60);   // log out after 1 hour of inactivity
define('PRODUCTS_PER_PAGE', 12);

// Show errors while developing on XAMPP. Set to false before deploying.
define('APP_DEBUG', true);

/*
 * Base URL is detected automatically, e.g. "/Marketplace".
 * Works no matter what you name the folder inside htdocs.
 */
$__script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
$__base   = rtrim(dirname($__script), '/');
if (substr($__base, -5) === '/ajax') {
    $__base = substr($__base, 0, -5);
}
define('BASE_URL', $__base);
unset($__script, $__base);
