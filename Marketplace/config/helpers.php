<?php
/**
 * Global helper functions used by controllers, views and AJAX endpoints.
 */

/** Escape output for HTML (XSS protection). */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an application URL: url('product', ['id' => 5]) => /Marketplace/index.php?page=product&id=5 */
function url(string $page = 'home', array $params = []): string
{
    $query = $page === 'home' && !$params ? '' : '?' . http_build_query(array_merge(['page' => $page], $params));
    return BASE_URL . '/index.php' . $query;
}

/** URL of a static file (CSS, JS, images). */
function asset(string $path): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** URL of a product image, with a fallback placeholder. */
function product_image(?string $path): string
{
    return $path ? asset($path) : asset('uploads/products/seed/placeholder.svg');
}

function redirect(string $page = 'home', array $params = []): void
{
    header('Location: ' . url($page, $params));
    exit;
}

function redirect_back(string $fallbackPage = 'home'): void
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === ($_SERVER['HTTP_HOST'] ?? '')) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallbackPage);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function money($amount): string
{
    return CURRENCY . "\u{00A0}" . number_format((float)$amount, 2);   // non-breaking space
}

/** Read a trimmed string from GET/POST. */
function input(string $key, $default = '', ?array $source = null): string
{
    $source = $source ?? array_merge($_GET, $_POST);
    $value = $source[$key] ?? $default;
    return is_string($value) ? trim($value) : (is_scalar($value) ? (string)$value : (string)$default);
}

function input_int(string $key, int $default = 0): int
{
    $v = filter_var(input($key), FILTER_VALIDATE_INT);
    return $v === false ? $default : (int)$v;
}

// ---- Flash messages -------------------------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// ---- Old form input (re-fill forms after validation errors) ----------
function keep_old(array $data): void
{
    unset($data['password'], $data['password_confirm'], $data['current_password'], $data['_csrf']);
    $_SESSION['old'] = $data;
}

function old(string $key, $default = ''): string
{
    return (string)($_SESSION['old'][$key] ?? $default);
}

function clear_old(): void
{
    unset($_SESSION['old'], $_SESSION['errors']);
}

// ---- CSRF protection -------------------------------------------------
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

function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
}

/** Stop a normal form POST if the CSRF token is missing or wrong. */
function verify_csrf(): void
{
    if (!csrf_valid()) {
        flash('error', 'Your form expired or was not sent from this site. Please try again.');
        redirect_back();
    }
}

// ---- Authentication & roles -----------------------------------------
function current_user(): ?array
{
    static $user = null;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    if ($user === null || (int)$user['id'] !== (int)$_SESSION['user_id']) {
        $user = (new UserModel())->findById((int)$_SESSION['user_id']);
        if (!$user || $user['status'] !== 'active') {
            $_SESSION = [];
            return $user = null;
        }
    }
    return $user;
}

function user_id(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

function user_role(): string
{
    return (string)($_SESSION['user_role'] ?? '');
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(string ...$roles): bool
{
    return is_logged_in() && in_array(user_role(), $roles, true);
}

function dashboard_page(?string $role = null): string
{
    return match ($role ?? user_role()) {
        'admin'  => 'admin',
        'seller' => 'seller',
        'buyer'  => 'buyer',
        default  => 'home',
    };
}

/** Allow only logged-in users with one of the given roles. */
function require_role(string ...$roles): void
{
    if (!is_logged_in()) {
        flash('warning', 'Please log in to continue.');
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? null;
        redirect('login');
    }
    if ($roles && !in_array(user_role(), $roles, true)) {
        http_response_code(403);
        view('errors/403', ['title' => 'Access denied']);
        exit;
    }
}

// ---- Views & JSON ----------------------------------------------------
/**
 * Render View/<template>.php inside a layout.
 * $layout: 'main' (public site), 'dashboard' (sidebar) or null (no layout).
 */
function view(string $template, array $data = [], ?string $layout = 'main'): void
{
    $file = APP_ROOT . '/View/' . $template . '.php';
    if (!is_file($file)) {
        throw new RuntimeException("View not found: $template");
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $file;
    $content = ob_get_clean();
    if ($layout === null) {
        echo $content;
    } else {
        require APP_ROOT . '/View/layouts/' . $layout . '.php';
    }
    clear_old();
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $status = 400, array $extra = []): void
{
    json_response(array_merge(['success' => false, 'message' => $message], $extra), $status);
}

/** Guard for AJAX endpoints: login, role and (for POST) CSRF. */
function ajax_guard(array $roles = [], bool $needCsrf = true): void
{
    if (!is_logged_in()) {
        json_error('Please log in first.', 401, ['redirect' => url('login')]);
    }
    if ($roles && !in_array(user_role(), $roles, true)) {
        json_error('You are not allowed to do that.', 403);
    }
    if ($needCsrf && is_post() && !csrf_valid()) {
        json_error('Security token expired. Refresh the page and try again.', 403);
    }
}

// ---- Activity & notifications ---------------------------------------
function log_activity(string $action, string $details = '', ?int $userId = null): void
{
    try {
        $stmt = Database::get()->prepare(
            'INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId ?? (user_id() ?: null), $action, mb_substr($details, 0, 255), $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $e) {
        // Logging must never break the request.
    }
}

function notify(int $userId, string $type, string $message, string $link = ''): void
{
    (new NotificationModel())->create($userId, $type, $message, $link);
}

// ---- Small view helpers ----------------------------------------------
function condition_class(string $condition): string
{
    return 'badge-cond-' . strtolower(str_replace(' ', '-', $condition));
}

function status_class(string $status): string
{
    return 'status-' . strtolower($status);
}

function stars(float $rating): string
{
    $out = '<span class="stars" aria-label="' . e(number_format($rating, 1)) . ' out of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= $rating >= $i - 0.25 ? '★' : '<span class="star-empty">★</span>';
    }
    return $out . '</span>';
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff / 60) . ' min ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' h ago';
    if ($diff < 604800) return floor($diff / 86400) . ' d ago';
    return date('d M Y', strtotime($datetime));
}

function is_active_page(string ...$pages): string
{
    return in_array($_GET['page'] ?? 'home', $pages, true) ? 'active' : '';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    $s = mb_substr($parts[0] ?? '', 0, 1) . mb_substr($parts[1] ?? '', 0, 1);
    return mb_strtoupper($s ?: '?');
}

/** Inline SVG icon (stroke icons, 24x24 viewBox). */
function icon(string $name, int $size = 20): string
{
    static $paths = [
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'cart'     => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
        'heart'    => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>',
        'bell'     => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
        'user'     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'box'      => '<path d="M21 16V8a2 2 0 0 0-1-1.7l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.7l7 4a2 2 0 0 0 2 0l7-4a2 2 0 0 0 1-1.7z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/>',
        'tag'      => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/>',
        'truck'    => '<rect x="1" y="3" width="15" height="13"/><path d="M16 8h4l3 3v5h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'star'     => '<path d="m12 2 3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z"/>',
        'chart'    => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 6-6"/>',
        'activity' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'edit'     => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.1 2.1 0 0 1 3 3L12 15l-4 1 1-4z"/>',
        'trash'    => '<path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m3 0v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'     => '<path d="M3 12h18M3 6h18M3 18h18"/>',
        'x'        => '<path d="M18 6 6 18M6 6l12 12"/>',
        'check'    => '<path d="M20 6 9 17l-5-5"/>',
        'home'     => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
        'list'     => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
        'eye'      => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'filter'   => '<path d="M22 3H2l8 9.5V19l4 2v-8.5z"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
        'refresh'  => '<path d="M23 4v6h-6M1 20v-6h6"/><path d="M3.5 9a9 9 0 0 1 14.9-3.4L23 10M1 14l4.6 4.4A9 9 0 0 0 20.5 15"/>',
        'map'      => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'phone'    => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
        'mail'     => '<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="m22 6-10 7L2 6"/>',
        'book'     => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V2H6.5A2.5 2.5 0 0 0 4 4.5v15zM20 17v5H6.5a2.5 2.5 0 0 1 0-5"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'arrow'    => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'cash'     => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 12h.01M18 12h.01"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'store'    => '<path d="M3 9l1.5-5h15L21 9M3 9v11h18V9M3 9h18M9 20v-6h6v6"/>',
        'code'     => '<path d="m16 18 6-6-6-6M8 6l-6 6 6 6"/>',
    ];
    $p = $paths[$name] ?? $paths['box'];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

// ---- Validation error display (errors saved by Validator::flashErrors) ----
/** Field error shown under an input (reads errors saved by flashErrors()). */
function field_error(string $key): string
{
    $msg = $_SESSION['errors'][$key] ?? '';
    return $msg ? '<small class="field-error">' . e($msg) . '</small>' : '';
}

function has_error(string $key): string
{
    return isset($_SESSION['errors'][$key]) ? 'is-invalid' : '';
}
