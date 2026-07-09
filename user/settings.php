<?php
// settings.php
require_once '../config/db.php';
require_once '../includes/auth.php';

require_login($pdo);
$user_id = get_logged_in_user_id();

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch();

$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token($_POST['csrf_token'] ?? '');

    if (isset($_POST['update_profile'])) {
        $name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if (empty($name)) {
            $errorMsg = 'Full name is required.';
        } else {
            $stmt = $pdo->prepare("UPDATE users SET full_name = :name, phone = :phone WHERE id = :id");
            if ($stmt->execute(['name' => $name, 'phone' => $phone, 'id' => $user_id])) {
                $_SESSION['user_name'] = $name;
                $user['full_name'] = $name;
                $user['phone'] = $phone;
                $successMsg = 'Profile updated successfully.';
            } else {
                $errorMsg = 'Failed to update profile.';
            }
        }
    }

    if (isset($_POST['update_password'])) {
        $currPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (!password_verify($currPass, $user['password_hash'])) {
            $errorMsg = 'Current password is incorrect.';
        } elseif ($newPass !== $confirmPass) {
            $errorMsg = 'New passwords do not match.';
        } elseif (strlen($newPass) < 6) {
            $errorMsg = 'New password must be at least 6 characters.';
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = :hash WHERE id = :id");
            if ($stmt->execute(['hash' => $hash, 'id' => $user_id])) {
                $user['password_hash'] = $hash;
                $successMsg = 'Password changed successfully.';
            } else {
                $errorMsg = 'Failed to update password.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Settings - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/settings.css?v=3">
<style>
    .alert { padding: 15px; margin-bottom: 20px; border: 1px solid transparent; border-radius: 4px; }
    .alert-success { color: #3c763d; background-color: #dff0d8; border-color: #d6e9c6; }
    .alert-error { color: #a94442; background-color: #f2dede; border-color: #ebccd1; }
</style>
</head>
<body>
<?php include '../includes/header.php'; ?>

<main class="settings-page">

    <div class="page-heading">
        <h1>Account Settings</h1>
        <p>Manage your profile, security, and preferences</p>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert alert-success"><?= htmlspecialchars($successMsg) ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        <div class="alert alert-error"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <div class="settings-layout">

        <!-- Sidebar tabs -->
        <aside class="settings-sidebar">
            <a href="#profile" class="tab-link active" data-tab="profile">👤 Profile</a>
            <a href="#security" class="tab-link" data-tab="security">🔒 Security</a>
            <a href="#preferences" class="tab-link" data-tab="preferences">⚙️ Preferences</a>
            <a href="#notifications" class="tab-link" data-tab="notifications">🔔 Notifications</a>
        </aside>

        <!-- Content -->
        <div class="settings-content">

            <!-- Profile Section -->
            <section id="profile" class="settings-panel active">
                <h2>Profile Information</h2>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address (Cannot be changed)</label>
                        <input type="email" value="<?= htmlspecialchars($user['email']) ?>" readonly style="background:#eee;">
                    </div>
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+251 9XX XXX XXX">
                    </div>
                    <button type="submit" name="update_profile" class="btn-save">Save Changes</button>
                </form>
            </section>

            <!-- Security Section -->
            <section id="security" class="settings-panel">
                <h2>Change Password</h2>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <div class="form-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password</label>
                        <input type="password" name="confirm_password" required minlength="6">
                    </div>
                    <button type="submit" name="update_password" class="btn-save">Update Password</button>
                </form>
            </section>

            <!-- Preferences Section -->
            <section id="preferences" class="settings-panel">
                <h2>Preferences</h2>
                <div class="toggle-row">
                    <div>
                        <h4>Dark Mode</h4>
                        <p>Switch between light and dark theme</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox">
                        <span class="slider"></span>
                    </label>
                </div>
                <div class="toggle-row">
                    <div>
                        <h4>Language</h4>
                        <p>Choose your preferred language</p>
                    </div>
                    <select class="select-input">
                        <option>English</option>
                        <option>Amharic</option>
                        <option>Afaan Oromo</option>
                    </select>
                </div>
                <div class="toggle-row">
                    <div>
                        <h4>Currency</h4>
                        <p>Display prices in your preferred currency</p>
                    </div>
                    <select class="select-input">
                        <option>USD ($)</option>
                        <option>ETB (Br)</option>
                    </select>
                </div>
            </section>

            <!-- Notifications Section -->
            <section id="notifications" class="settings-panel">
                <h2>Notification Settings</h2>
                <div class="toggle-row">
                    <div>
                        <h4>Order Updates</h4>
                        <p>Get notified about your order status</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" checked>
                        <span class="slider"></span>
                    </label>
                </div>
                <div class="toggle-row">
                    <div>
                        <h4>Promotions & Deals</h4>
                        <p>Receive emails about sales and discounts</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox" checked>
                        <span class="slider"></span>
                    </label>
                </div>
                <div class="toggle-row">
                    <div>
                        <h4>Newsletter</h4>
                        <p>Weekly product recommendations</p>
                    </div>
                    <label class="switch">
                        <input type="checkbox">
                        <span class="slider"></span>
                    </label>
                </div>
            </section>

        </div>
    </div>
</main>

<script>
// Tab switching
document.querySelectorAll('.tab-link').forEach(tab => {
    tab.addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelectorAll('.tab-link').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.settings-panel').forEach(p => p.classList.remove('active'));
        this.classList.add('active');
        document.getElementById(this.dataset.tab).classList.add('active');
    });
});
</script>

<?php include '../includes/footer.php'; ?>



