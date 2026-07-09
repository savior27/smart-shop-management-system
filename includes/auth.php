<?php
// includes/auth.php — customer session & access control only

define('CUSTOMER_SESSION_NAME', 'CUSTOMER_SESSID');

function customer_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(CUSTOMER_SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/shop/',
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

customer_session_start();

require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/helpers.php';

function require_login(?PDO $pdo = null): void
{
    if (!is_logged_in()) {
        header('Location: ' . BASE_URL . 'user/login.php');
        exit;
    }

    if ($pdo !== null) {
        verify_customer_account($pdo);
    }
}

function verify_customer_account(PDO $pdo): void
{
    $stmt = $pdo->prepare('SELECT id, is_admin FROM users WHERE id = :id');
    $stmt->execute(['id' => get_logged_in_user_id()]);
    $user = $stmt->fetch();

    if (!$user || !empty($user['is_admin'])) {
        customer_destroy_session();
        set_flash_message('error', 'Administrator accounts must sign in through the admin portal.');
        header('Location: ' . BASE_URL . 'user/login.php');
        exit;
    }
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

function get_logged_in_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function customer_login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
}

function get_session_token(): string
{
    if (!isset($_SESSION['session_token'])) {
        $_SESSION['session_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['session_token'];
}

function customer_destroy_session(): void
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
