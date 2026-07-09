<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (is_admin_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if (isset($_GET['error']) && $_GET['error'] === 'access_denied') {
    $error = 'Access denied. Administrator credentials required.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token($_POST['csrf_token'] ?? '');

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please enter your email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email AND is_admin = 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            admin_login_user($user);
            header('Location: dashboard.php');
            exit;
        }

        $error = 'Invalid administrator credentials.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - E-Shop</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="assets/css/admin-base.css?v=1">
    <link rel="stylesheet" href="assets/css/login.css?v=1">
</head>
<body class="admin-login-page">
    <div class="admin-login-card">
        <div class="admin-login-header">
            <div class="admin-login-logo">
                <i class="fas fa-shield-halved"></i>
            </div>
            <h1>Administrator Login</h1>
            <p>Authorized personnel only. All access is monitored.</p>
        </div>

        <?php if ($error): ?>
            <div class="admin-login-error">
                <i class="fas fa-circle-exclamation"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" class="admin-login-form">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

            <div class="form-group">
                <label for="email">Admin Email</label>
                <div class="input-wrap">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email" required
                           value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                           placeholder="admin@example.com" autocomplete="username">
                </div>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <i class="fas fa-lock"></i>
                    <input type="password" id="password" name="password" required
                           placeholder="Enter your password" autocomplete="current-password">
                </div>
            </div>

            <button type="submit" class="btn-admin-login">
                <i class="fas fa-right-to-bracket"></i> Sign In
            </button>
        </form>

        <div class="admin-login-footer">
            <a href="<?= BASE_URL ?>pages/home.php"><i class="fas fa-arrow-left"></i> Return to Store</a>
        </div>
    </div>
</body>
</html>
