<?php
// admin/includes/admin_auth.php — isolated administrator session & access control

define('ADMIN_SESSION_NAME', 'ADMIN_SESSID');

function admin_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(ADMIN_SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/shop/admin/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

function is_admin_logged_in(): bool
{
    return !empty($_SESSION['admin_user_id']);
}

function get_admin_user_id(): ?int
{
    return isset($_SESSION['admin_user_id']) ? (int) $_SESSION['admin_user_id'] : null;
}

function get_admin_user_name(): string
{
    return $_SESSION['admin_name'] ?? 'Administrator';
}

function get_admin_user_email(): string
{
    return $_SESSION['admin_email'] ?? '';
}

/**
 * Verify admin session against database on every protected request.
 * Returns the verified admin user row or terminates with 403 / redirect.
 */
function require_admin_auth(PDO $pdo): array
{
    if (!is_admin_logged_in()) {
        header('Location: ' . BASE_URL . 'admin/login.php');
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, full_name, email, is_admin FROM users WHERE id = :id');
    $stmt->execute(['id' => get_admin_user_id()]);
    $user = $stmt->fetch();

    if (!$user || !$user['is_admin']) {
        admin_destroy_session();
        http_response_code(403);
        header('Location: ' . BASE_URL . 'admin/login.php?error=access_denied');
        exit;
    }

    $_SESSION['admin_name'] = $user['full_name'];
    $_SESSION['admin_email'] = $user['email'];

    return $user;
}

function admin_login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['admin_user_id'] = (int) $user['id'];
    $_SESSION['admin_name'] = $user['full_name'];
    $_SESSION['admin_email'] = $user['email'];
}

function admin_destroy_session(): void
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
    session_destroy();
}
