<?php
/**
 * Global helper functions: escaping, URLs, CSRF, flash messages, auth checks,
 * validation, uploads, file downloads, notifications and activity logging.
 */
defined('LMS_APP') or exit('No direct script access.');

// ---------------------------------------------------------------------
// Output & URLs
// ---------------------------------------------------------------------

/** Escape a value for safe HTML output (XSS protection). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an application URL: url('course/view', ['id' => 3]) => /LMS/index.php?r=course/view&id=3 */
function url(string $route = '', array $params = []): string
{
    $query = http_build_query($params);
    if ($route !== '') {
        $query = 'r=' . str_replace('%2F', '/', rawurlencode($route)) . ($query !== '' ? '&' . $query : '');
    }
    return BASE_URL . '/index.php' . ($query !== '' ? '?' . $query : '');
}

/** URL of a static asset (CSS, JS, images). */
function asset(string $path): string
{
    $file = BASE_PATH . '/' . ltrim($path, '/');
    $version = is_file($file) ? '?v=' . filemtime($file) : '';
    return BASE_URL . '/' . ltrim($path, '/') . $version;
}

function redirect(string $route = '', array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function redirect_back(string $fallbackRoute = ''): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === explode(':', $host)[0]) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallbackRoute);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

function input(string $key, mixed $default = ''): mixed
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

function input_int(string $key, int $default = 0): int
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return filter_var($value, FILTER_VALIDATE_INT) !== false ? (int) $value : $default;
}

/** Render a view inside a layout. Variables in $data become local variables in the view. */
function view(string $template, array $data = [], string $layout = 'app'): void
{
    $file = BASE_PATH . '/View/' . $template . '.php';
    if (!is_file($file)) {
        throw new RuntimeException('View not found: ' . $template);
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    $content = ob_get_clean();
    require BASE_PATH . '/View/layouts/' . $layout . '.php';
}

/** Render an error page and stop. */
function abort(int $code, string $message = ''): never
{
    http_response_code($code);
    if (is_ajax() || str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/ajax/')) {
        json_response(['success' => false, 'message' => $message ?: 'Request failed.'], $code);
    }
    $titles = [403 => 'Access denied', 404 => 'Page not found', 419 => 'Session expired', 500 => 'Server error'];
    $title = $titles[$code] ?? 'Error';
    view('layouts/error', ['code' => $code, 'title' => $title, 'message' => $message, 'pageTitle' => $title],
        current_user() ? 'app' : 'auth');
    exit;
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ---------------------------------------------------------------------
// Flash messages & old input
// ---------------------------------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function set_old(array $data): void
{
    unset($data['password'], $data['password_confirm'], $data['current_password'], $data['_csrf']);
    $_SESSION['old'] = $data;
}

function old(string $key, mixed $default = ''): string
{
    return (string) ($_SESSION['old'][$key] ?? $default);
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

function set_errors(array $errors): void
{
    $_SESSION['errors'] = $errors;
}

function take_errors(): array
{
    $errors = $_SESSION['errors'] ?? [];
    unset($_SESSION['errors']);
    return $errors;
}

// ---------------------------------------------------------------------
// CSRF protection
// ---------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Verify the token from a form field or the X-CSRF-Token header (AJAX). Stops with 419 on failure. */
function verify_csrf(): void
{
    // When a request is bigger than post_max_size, PHP drops all POST data (including the token).
    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if (empty($_POST) && empty($_FILES) && $length > 0 && $length > ini_bytes((string) ini_get('post_max_size'))) {
        if (!is_ajax() && current_user()) {
            flash('error', 'The upload is too large. Files must be smaller than ' . format_bytes(MAX_UPLOAD_SIZE) . '.');
            redirect_back(home_route());
        }
        abort(413, 'The upload is too large. Files must be smaller than ' . format_bytes(MAX_UPLOAD_SIZE) . '.');
    }
    $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        abort(419, 'Your form expired or the security token is invalid. Please reload the page and try again.');
    }
}

// ---------------------------------------------------------------------
// Authentication & authorisation
// ---------------------------------------------------------------------

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function user_id(): int
{
    return (int) ($_SESSION['user']['id'] ?? 0);
}

function user_role(): string
{
    return $_SESSION['user']['role'] ?? '';
}

function has_role(string ...$roles): bool
{
    return in_array(user_role(), $roles, true);
}

function require_login(): void
{
    if (!current_user()) {
        if (is_ajax()) {
            json_response(['success' => false, 'message' => 'Please sign in again.'], 401);
        }
        flash('warning', 'Please sign in to continue.');
        redirect('auth/login');
    }
}

function require_role(string ...$roles): void
{
    require_login();
    if (!has_role(...$roles)) {
        abort(403, 'You do not have permission to open this page.');
    }
}

/** Dashboard route for a role. */
function home_route(?string $role = null): string
{
    return match ($role ?? user_role()) {
        'admin'   => 'admin/dashboard',
        'teacher' => 'teacher/dashboard',
        'student' => 'student/dashboard',
        default   => 'auth/login',
    };
}

// ---------------------------------------------------------------------
// Validation
// ---------------------------------------------------------------------

/**
 * Validate data against rules, e.g. ['email' => 'required|email|max:150'].
 * Supported rules: required, email, min:n, max:n, numeric, integer, between:a,b,
 * in:a,b,c, date, datetime, match:field, password.
 * Returns an array of field => first error message.
 */
function validate(array $data, array $rules, array $labels = []): array
{
    $errors = [];
    foreach ($rules as $field => $ruleString) {
        $value = $data[$field] ?? '';
        $value = is_string($value) ? trim($value) : $value;
        $label = $labels[$field] ?? ucfirst(str_replace('_', ' ', $field));
        foreach (explode('|', $ruleString) as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            $empty = $value === '' || $value === null || $value === [];
            if ($name !== 'required' && $empty) {
                continue;
            }
            $error = match ($name) {
                'required' => $empty ? "$label is required." : null,
                'email'    => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : "$label must be a valid email address.",
                'min'      => mb_strlen((string) $value) < (int) $arg ? "$label must be at least $arg characters." : null,
                'max'      => mb_strlen((string) $value) > (int) $arg ? "$label must not exceed $arg characters." : null,
                'numeric'  => is_numeric($value) ? null : "$label must be a number.",
                'integer'  => filter_var($value, FILTER_VALIDATE_INT) !== false ? null : "$label must be a whole number.",
                'between'  => (function () use ($value, $arg, $label) {
                    [$lo, $hi] = explode(',', $arg);
                    return is_numeric($value) && $value >= $lo && $value <= $hi ? null : "$label must be between $lo and $hi.";
                })(),
                'in'       => in_array((string) $value, explode(',', $arg), true) ? null : "$label has an invalid value.",
                'date'     => strtotime((string) $value) !== false ? null : "$label must be a valid date.",
                'datetime' => strtotime((string) $value) !== false ? null : "$label must be a valid date and time.",
                'match'    => $value === ($data[$arg] ?? null) ? null : "$label does not match.",
                'password' => preg_match('/^(?=.*[A-Za-z])(?=.*\d).{8,}$/', (string) $value)
                    ? null : "$label must be at least 8 characters and contain letters and numbers.",
                default    => null,
            };
            if ($error !== null) {
                $errors[$field] = $error;
                break;
            }
        }
    }
    return $errors;
}

// ---------------------------------------------------------------------
// File uploads & downloads
// ---------------------------------------------------------------------

/**
 * Validate and store an uploaded file under uploads/$folder with a random name.
 * $types is an extension => allowed MIME list map (see config.php).
 * Returns ['ok' => bool, 'error' => string, 'stored' => string, 'original' => string, 'size' => int, 'mime' => string].
 */
function handle_upload(?array $file, string $folder, array $types, int $maxSize): array
{
    $fail = fn(string $msg) => ['ok' => false, 'error' => $msg];
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $fail('Please choose a file to upload.');
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return $fail('The file is larger than the server allows.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return $fail('The upload failed. Please try again.');
    }
    if ($file['size'] <= 0 || $file['size'] > $maxSize) {
        return $fail('The file must be smaller than ' . format_bytes($maxSize) . '.');
    }
    $original = basename(str_replace('\\', '/', (string) $file['name']));
    $original = preg_replace('/[^\w.\- ()]+/u', '_', $original) ?: 'file';
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!isset($types[$ext])) {
        return $fail('File type not allowed. Allowed types: ' . strtoupper(implode(', ', array_keys($types))) . '.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: 'application/octet-stream';
    if (!in_array($mime, $types[$ext], true)) {
        return $fail('The file content does not match its .' . $ext . ' extension.');
    }
    $dir = UPLOAD_PATH . '/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return $fail('Upload folder is not writable.');
    }
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
        return $fail('Could not save the uploaded file.');
    }
    return ['ok' => true, 'error' => '', 'stored' => $stored, 'original' => $original,
            'size' => (int) $file['size'], 'mime' => $mime];
}

function delete_upload(string $folder, ?string $stored): void
{
    if ($stored && preg_match('/^[\w.\-]+$/', $stored)) {
        $path = UPLOAD_PATH . '/' . $folder . '/' . $stored;
        if (is_file($path)) {
            unlink($path);
        }
    }
}

/** Stream a protected file to the browser after access checks were done by the caller. */
function send_file(string $folder, string $stored, string $downloadName, string $mime = 'application/octet-stream'): never
{
    if (!preg_match('/^[\w.\-]+$/', $stored)) {
        abort(404, 'File not found.');
    }
    $path = UPLOAD_PATH . '/' . $folder . '/' . $stored;
    if (!is_file($path)) {
        abort(404, 'The file is missing from the server.');
    }
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $safeName = str_replace(['"', "\r", "\n"], '', $downloadName);
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: attachment; filename="' . $safeName . '"; filename*=UTF-8\'\'' . rawurlencode($downloadName));
    header('Cache-Control: private, no-store');
    readfile($path);
    exit;
}

// ---------------------------------------------------------------------
// Formatting
// ---------------------------------------------------------------------

function format_bytes(int|float $bytes): string
{
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, $i ? 1 : 0) . ' ' . $units[$i];
}

function format_date(?string $date, string $format = 'M j, Y'): string
{
    return $date ? date($format, strtotime($date)) : '—';
}

function format_datetime(?string $date): string
{
    return format_date($date, 'M j, Y g:i A');
}

function time_ago(?string $date): string
{
    if (!$date) {
        return '';
    }
    $diff = time() - strtotime($date);
    if ($diff < 0) {
        return 'in ' . human_duration(-$diff);
    }
    if ($diff < 60) {
        return 'just now';
    }
    return human_duration($diff) . ' ago';
}

function human_duration(int $seconds): string
{
    foreach ([86400 => 'day', 3600 => 'hour', 60 => 'minute'] as $unit => $name) {
        if ($seconds >= $unit) {
            $n = intdiv($seconds, $unit);
            return $n . ' ' . $name . ($n > 1 ? 's' : '');
        }
    }
    return $seconds . ' seconds';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim(preg_replace('/^(Dr\.|Prof\.|Mr\.|Ms\.|Mrs\.)\s*/i', '', $name)));
    $letters = mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[count($parts) - 1] ?? '', 0, 1);
    return mb_strtoupper(count($parts) > 1 ? $letters : mb_substr($parts[0] ?? '?', 0, 2));
}

/** Letter grade for a percentage. */
function grade_for(float $percentage): string
{
    return match (true) {
        $percentage >= 80 => 'A+',
        $percentage >= 75 => 'A',
        $percentage >= 70 => 'A-',
        $percentage >= 65 => 'B+',
        $percentage >= 60 => 'B',
        $percentage >= 55 => 'B-',
        $percentage >= 50 => 'C+',
        $percentage >= 45 => 'C',
        $percentage >= 40 => 'D',
        default           => 'F',
    };
}

function num(float|string|null $n): string
{
    $n = (float) $n;
    return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.');
}

/** Pick a stable gradient for a course card based on its id. */
function course_gradient(int $id): string
{
    $gradients = [
        'linear-gradient(135deg,#4f46e5,#7c3aed)', 'linear-gradient(135deg,#0ea5e9,#2563eb)',
        'linear-gradient(135deg,#10b981,#0d9488)', 'linear-gradient(135deg,#f59e0b,#ef4444)',
        'linear-gradient(135deg,#ec4899,#8b5cf6)', 'linear-gradient(135deg,#14b8a6,#3b82f6)',
    ];
    return $gradients[$id % count($gradients)];
}

function course_image_url(?string $image): ?string
{
    return $image ? BASE_URL . '/uploads/courses/' . rawurlencode($image) : null;
}

function status_badge(string $status): string
{
    $map = [
        'active' => 'success', 'approved' => 'success', 'published' => 'success', 'submitted' => 'info', 'graded' => 'success',
        'pending' => 'warning', 'draft' => 'neutral', 'in_progress' => 'warning', 'late' => 'danger', 'overdue' => 'danger',
        'suspended' => 'danger', 'rejected' => 'danger', 'archived' => 'neutral', 'not submitted' => 'neutral',
    ];
    $class = $map[strtolower($status)] ?? 'neutral';
    return '<span class="badge badge-' . $class . '">' . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

// ---------------------------------------------------------------------
// Notifications & activity log
// ---------------------------------------------------------------------

function notify(int $userId, string $message, ?string $link = null): void
{
    if ($userId <= 0) {
        return;
    }
    $stmt = Database::connect()->prepare('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)');
    $stmt->execute([$userId, mb_substr($message, 0, 255), $link]);
}

function log_activity(string $action, string $details = '', ?int $userId = null): void
{
    try {
        $stmt = Database::connect()->prepare(
            'INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)'
        );
        $uid = $userId ?? (user_id() ?: null);
        $stmt->execute([$uid, $action, mb_substr($details, 0, 255), $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $e) {
        error_log('Activity log failed: ' . $e->getMessage());
    }
}

// ---------------------------------------------------------------------
// Icons (inline SVG, no external library needed)
// ---------------------------------------------------------------------

function icon(string $name, string $class = ''): string
{
    static $paths = [
        'home'     => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'book'     => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'user-check' => '<path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/>',
        'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'clipboard'=> '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>',
        'award'    => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
        'chart'    => '<line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/>',
        'bell'     => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'megaphone'=> '<path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'menu'     => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'plus'     => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'edit'     => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'trash'    => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'check'    => '<polyline points="20 6 9 17 4 12"/>',
        'x'        => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'eye'      => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'help'     => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'refresh'  => '<polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>',
        'pin'      => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'mail'     => '<path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/>',
        'alert'    => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        'cap'      => '<path d="M22 10L12 5 2 10l10 5 10-5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>',
        'arrow-left' => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'folder'   => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        'play'     => '<polygon points="5 3 19 12 5 21 5 3"/>',
        'chevron-down' => '<polyline points="6 9 12 15 18 9"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'trending' => '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
    ];
    $svg = $paths[$name] ?? $paths['file'];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
         . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $svg . '</svg>';
}

// ---------------------------------------------------------------------
// Form helpers for views
// ---------------------------------------------------------------------

/** Inline error message under a form field. */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<div class="field-error">' . e($errors[$field]) . '</div>' : '';
}

/** " is-invalid" when the field has an error. */
function invalid(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

/** "selected" / "checked" helpers. */
function selected(mixed $a, mixed $b): string
{
    return (string) $a === (string) $b ? ' selected' : '';
}

function checked(mixed $value): string
{
    return $value ? ' checked' : '';
}

/** Convert php.ini sizes such as "8M" to bytes. */
function ini_bytes(string $value): int
{
    $value = trim($value);
    $number = (int) $value;
    return match (strtolower(substr($value, -1))) {
        'g' => $number * 1024 ** 3,
        'm' => $number * 1024 ** 2,
        'k' => $number * 1024,
        default => $number,
    };
}
