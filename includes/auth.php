<?php
/**
 * Authentication, Session, CSRF, and Role-Based Access Control Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

start_secure_session();

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf_token(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? '');
    if ($submitted === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submitted);
}

function require_valid_csrf(): void
{
    if (!verify_csrf_token()) {
        http_response_code(403);
        set_flash('error', 'Security verification failed (invalid CSRF token). Please try again.');
        $referer = $_SERVER['HTTP_REFERER'] ?? url('index.php');
        header('Location: ' . $referer);
        exit;
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = [
        'type'    => $type,
        'message' => $message,
    ];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}

function current_user(): ?array
{
    static $cachedUser = false;

    if ($cachedUser !== false) {
        return $cachedUser;
    }

    if (empty($_SESSION['user_id'])) {
        $cachedUser = null;
        return null;
    }

    try {
        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT id, full_name, email, role, status, created_at FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([(int) $_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || $user['status'] !== 'active') {
            logout_user();
            $cachedUser = null;
            return null;
        }

        $cachedUser = $user;
        return $cachedUser;
    } catch (Throwable $e) {
        $cachedUser = null;
        return null;
    }
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role($roles): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    $allowed = is_array($roles) ? $roles : [$roles];
    return in_array($user['role'], $allowed, true);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = $user['role'];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function require_login(?string $redirectAfter = null): array
{
    $user = current_user();
    if (!$user) {
        set_flash('warning', 'Please log in to continue.');
        $target = url('login.php');
        if ($redirectAfter !== null) {
            $target .= '?redirect=' . urlencode($redirectAfter);
        } elseif (!empty($_SERVER['REQUEST_URI'])) {
            $target .= '?redirect=' . urlencode($_SERVER['REQUEST_URI']);
        }
        header('Location: ' . $target);
        exit;
    }
    return $user;
}

function require_role($roles): array
{
    $user = require_login();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array($user['role'], $allowed, true)) {
        http_response_code(403);
        set_flash('error', 'You do not have permission to access that page.');
        header('Location: ' . dashboard_url_for_role($user['role']));
        exit;
    }
    return $user;
}

function dashboard_url_for_role(string $role): string
{
    return match ($role) {
        'admin'      => url('admin/index.php'),
        'employer'   => url('employer/index.php'),
        'job_seeker' => url('seeker/index.php'),
        default      => url('index.php'),
    };
}
