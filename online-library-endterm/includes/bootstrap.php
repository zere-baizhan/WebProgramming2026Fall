<?php
/* bootstrap.php — loaded by every page: configuration, session, database, security helpers. */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
$CONFIG = require APP_ROOT . '/config.php';
date_default_timezone_set($CONFIG['timezone']);

/* ---------- session (secure cookie settings) ---------- */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,          // JavaScript cannot read the session cookie
        'samesite' => 'Lax',         // basic protection against cross-site requests
    ]);
    session_name('OLSESSID');
    session_start();
}
// log the user out after 2 hours without activity
if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > 7200) {
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_seen'] = time();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

/* ---------- output escaping (XSS protection) ---------- */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------- database (PDO + prepared statements only) ---------- */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        global $CONFIG;
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $CONFIG['db_host'], $CONFIG['db_port'], $CONFIG['db_name']);
        $pdo = new PDO($dsn, $CONFIG['db_user'], $CONFIG['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,   // real prepared statements
        ]);
    }
    return $pdo;
}

/* ---------- error handling: no technical details for visitors ---------- */
function is_api_request(): bool
{
    return strpos($_SERVER['SCRIPT_NAME'] ?? '', '/api/') !== false;
}

function fail_with_error(Throwable $ex): void
{
    global $CONFIG;
    error_log('[online-library] ' . get_class($ex) . ': ' . $ex->getMessage() . ' in ' . $ex->getFile() . ':' . $ex->getLine());
    if (!headers_sent()) http_response_code(500);
    if (is_api_request()) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Server error. Please try again later.'], JSON_UNESCAPED_UNICODE);
    } else {
        $detail = !empty($CONFIG['debug']) ? '<pre>' . e($ex->getMessage()) . '</pre>' : '';
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Server error</title>'
           . '<meta name="viewport" content="width=device-width, initial-scale=1"></head><body style="font-family:Georgia,serif;text-align:center;padding:60px">'
           . '<h1>Something went wrong</h1><p>The server could not complete your request (database or server error). Please try again later.</p>'
           . $detail . '<p><a href="javascript:history.back()">Go back</a></p></body></html>';
    }
    exit;
}
set_exception_handler('fail_with_error');

/* ---------- small helpers ---------- */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function json_out(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function fmt_date(?string $iso): string
{
    if (!$iso) return '—';
    $d = DateTime::createFromFormat('Y-m-d', substr($iso, 0, 10));
    return $d ? $d->format('d.m.Y') : '—';
}

function fmt_datetime(?string $iso): string
{
    if (!$iso) return '—';
    $d = new DateTime($iso);
    return $d->format('d.m.Y H:i');
}

function is_valid_date(string $s): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}

function add_days(string $iso, int $n): string
{
    return (new DateTime($iso))->modify(($n >= 0 ? '+' : '') . $n . ' days')->format('Y-m-d');
}

function today(): string
{
    return date('Y-m-d');
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/* ---------- flash messages (shown once after a redirect) ---------- */
function flash(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['m' => $message, 't' => $type];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/* ---------- CSRF protection ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

/** Stops the request when a state-changing form was sent without a valid CSRF token. */
function require_csrf(): void
{
    if (!csrf_valid()) {
        if (is_api_request()) json_out(['ok' => false, 'error' => 'Invalid security token. Reload the page and try again.'], 403);
        http_response_code(403);
        render_error_page(403, 'Security check failed', 'The form was sent without a valid security token. Please go back, reload the page and try again.');
    }
}

/* ---------- authentication / roles ---------- */
function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false) return $cache;
    $cache = null;
    if (!empty($_SESSION['user_id'])) {
        $st = db()->prepare('SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.dob, u.created_at, r.name AS role
                             FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?');
        $st->execute([(int)$_SESSION['user_id']]);
        $cache = $st->fetch() ?: null;
        if (!$cache) { unset($_SESSION['user_id']); }
    }
    return $cache;
}

function is_admin(): bool
{
    $u = current_user();
    return $u !== null && $u['role'] === 'admin';
}

function login_user(int $userId): void
{
    session_regenerate_id(true);           // prevents session fixation
    $_SESSION['user_id'] = $userId;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Page guard: redirects guests to the login page. $root is '' or '../' */
function require_login(string $root = ''): array
{
    $u = current_user();
    if (!$u) {
        if (is_api_request()) json_out(['ok' => false, 'error' => 'Please log in first.'], 401);
        redirect($root . 'login.php');
    }
    return $u;
}

/** Page guard: only administrators (checked on the server for every request). */
function require_admin(string $root = ''): array
{
    $u = require_login($root);
    if ($u['role'] !== 'admin') {
        if (is_api_request()) json_out(['ok' => false, 'error' => 'Administrator access required.'], 403);
        http_response_code(403);
        render_error_page(403, 'Access denied', 'This section is available only to administrators.', $root);
    }
    return $u;
}

function render_error_page(int $code, string $title, string $text, string $root = ''): void
{
    http_response_code($code);
    require_once APP_ROOT . '/includes/layout.php';
    page_header($title . ' — Online Library', $root, ['nav' => null, 'public' => true]);
    echo '<main id="main"><div class="container"><div class="empty-state" style="margin:60px 0"><h1>' . e($code . ' — ' . $title) . '</h1><p>' . e($text) . '</p>'
       . '<a class="btn btn-primary" href="' . e($root) . 'index.php">BACK TO HOME</a></div></div></main>';
    page_footer($root);
    exit;
}

function log_action(string $action, string $details = '', ?int $userId = null): void
{
    try {
        $userId = $userId ?? ($_SESSION['user_id'] ?? null);
        db()->prepare('INSERT INTO activity_log (user_id, action, details, ip) VALUES (?, ?, ?, ?)')
            ->execute([$userId, $action, mb_substr($details, 0, 255), client_ip()]);
    } catch (Throwable $e) { /* logging must never break the page */ }
}

require_once APP_ROOT . '/includes/validation.php';
require_once APP_ROOT . '/includes/queries.php';
