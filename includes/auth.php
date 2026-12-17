<?php
/**
 * LostLink - Session Management, Authentication & Security Helpers
 */

require_once __DIR__ . '/../config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Generate or retrieve CSRF token for forms.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Validate submitted CSRF token.
 */
function verify_csrf_token(?string $token = null): bool
{
    $submitted = $token ?? ($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !is_string($submitted)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * Set a one-time flash message stored in session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // success | error | warning | info
        'message' => $message,
    ];
}

/**
 * Retrieve and clear the one-time flash message.
 */
function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Safe redirect helper.
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/* ============================================================================
 * Student Authentication
 * ========================================================================== */

function is_student_logged_in(): bool
{
    return !empty($_SESSION['user_id']) && is_numeric($_SESSION['user_id']);
}

function current_student_id(): ?int
{
    return is_student_logged_in() ? (int)$_SESSION['user_id'] : null;
}

function current_student(): ?array
{
    if (!is_student_logged_in()) {
        return null;
    }
    return [
        'id'         => (int)$_SESSION['user_id'],
        'name'       => $_SESSION['user_name'] ?? '',
        'email'      => $_SESSION['user_email'] ?? '',
        'student_id' => $_SESSION['student_id'] ?? '',
        'phone'      => $_SESSION['user_phone'] ?? '',
    ];
}

function login_student(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']    = (int)$user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['student_id'] = $user['student_id'];
    $_SESSION['user_phone'] = $user['phone'];
}

function logout_student(): void
{
    unset(
        $_SESSION['user_id'],
        $_SESSION['user_name'],
        $_SESSION['user_email'],
        $_SESSION['student_id'],
        $_SESSION['user_phone']
    );
    session_regenerate_id(true);
}

function require_student_login(): void
{
    if (!is_student_logged_in()) {
        set_flash('warning', 'Please log in with your student account to access this feature.');
        $currentUri = $_SERVER['REQUEST_URI'] ?? '';
        $loginUrl = BASE_URL . '/login.php';
        if ($currentUri !== '' && strpos($currentUri, 'login.php') === false) {
            $loginUrl .= '?redirect=' . urlencode($currentUri);
        }
        redirect($loginUrl);
    }
}

/* ============================================================================
 * Admin Authentication (Strictly Separate from Student Sessions)
 * ========================================================================== */

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['is_admin']) && $_SESSION['is_admin'] === true;
}

function current_admin(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }
    return [
        'id'        => (int)$_SESSION['admin_id'],
        'username'  => $_SESSION['admin_username'] ?? '',
        'full_name' => $_SESSION['admin_name'] ?? 'Administrator',
        'email'     => $_SESSION['admin_email'] ?? '',
    ];
}

function login_admin(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['is_admin']       = true;
    $_SESSION['admin_id']       = (int)$admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_name']     = $admin['full_name'];
    $_SESSION['admin_email']    = $admin['email'];
}

function logout_admin(): void
{
    unset(
        $_SESSION['is_admin'],
        $_SESSION['admin_id'],
        $_SESSION['admin_username'],
        $_SESSION['admin_name'],
        $_SESSION['admin_email']
    );
    session_regenerate_id(true);
}

function require_admin_login(): void
{
    if (!is_admin_logged_in()) {
        set_flash('error', 'Administrator authentication is required to access the Admin Portal.');
        redirect(BASE_URL . '/admin/login.php');
    }
}
