<?php
/**
 * Application configuration.
 * Edit the database settings below if your XAMPP MySQL uses a password.
 */
defined('LMS_APP') or exit('No direct script access.');

// ---- Database (XAMPP default: user "root" with an empty password) ----
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'lms_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- Application ----
define('APP_NAME', 'EduSphere LMS');
define('APP_TAGLINE', 'Student Learning Management System');
// Change to your own time zone, e.g. 'Asia/Dhaka', 'Europe/London', 'America/New_York'.
define('APP_TIMEZONE', 'Asia/Dhaka');
define('SESSION_TIMEOUT', 1800);          // seconds of inactivity before automatic logout

// ---- Paths ----
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('EVENTS_XML', BASE_PATH . '/events.xml');

// Base URL is detected automatically (e.g. "/LMS" when opened at http://localhost/LMS/).
$__script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (basename($__script) === 'ajax') {
    $__script = dirname($__script);
}
define('BASE_URL', rtrim(str_replace('\\', '/', $__script), '/'));
unset($__script);

// ---- Upload rules ----
define('MAX_UPLOAD_SIZE', 10 * 1024 * 1024);   // 10 MB for materials and submissions
define('MAX_IMAGE_SIZE', 2 * 1024 * 1024);     // 2 MB for course images

// extension => list of accepted MIME types (checked with finfo, not the browser's claim)
const MATERIAL_TYPES = [
    'pdf'  => ['application/pdf'],
    'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/octet-stream'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    'ppt'  => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/octet-stream'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
    'xls'  => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/octet-stream'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
    'txt'  => ['text/plain'],
    'zip'  => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
];
const SUBMISSION_TYPES = [
    'pdf'  => ['application/pdf'],
    'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/octet-stream'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
    'txt'  => ['text/plain'],
    'zip'  => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
];
const IMAGE_TYPES = [
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png'  => ['image/png'],
    'webp' => ['image/webp'],
    'gif'  => ['image/gif'],
];
