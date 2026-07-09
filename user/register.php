<?php
// register.php
require_once '../config/db.php';
require_once '../includes/auth.php';

if (is_logged_in()) {
    header("Location: profile.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token($_POST['csrf_token'] ?? '');

    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Invalid email format.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $error = "Email is already registered.";
        } else {
            // Insert user
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, phone) VALUES (:full_name, :email, :hash, :phone)");
            if ($stmt->execute([
                'full_name' => $full_name,
                'email' => $email,
                'hash' => $hash,
                'phone' => $phone ?: null
            ])) {
                set_flash_message('success', 'Registration successful! Please log in.');
                header('Location: ' . BASE_URL . 'user/login.php');
                exit;
            } else {
                $error = "An error occurred during registration. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - E-Shop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/register.css?v=1">
</head>
<body class="register-page">

<div class="register-layout">
    <!-- Left Section -->
    <div class="register-left">
        <div class="brand-header">
            <div class="brand-logo">
                <i class="fa-solid fa-bag-shopping"></i> E-Shop
            </div>
        </div>

        <div class="hero-content">
            <h1 class="hero-title">
                Welcome to<br>
                <span class="text-primary">E-Shop</span> 
                <span class="title-icons"><i class="fa-solid fa-cart-shopping"></i><i class="fa-solid fa-sparkles"></i></span>
            </h1>
            <p class="hero-subtitle">Your one-stop destination for everything you love.</p>

            <div class="features-list">
                <div class="feature-item">
                    <div class="feature-icon"><i class="fa-regular fa-shield-check"></i></div>
                    <div class="feature-text">
                        <h4>Trusted & Secure</h4>
                        <p>Your data is safe with us.</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="fa-solid fa-tags"></i></div>
                    <div class="feature-text">
                        <h4>Best Deals</h4>
                        <p>Get exclusive offers and discounts.</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="fa-solid fa-box-open"></i></div>
                    <div class="feature-text">
                        <h4>Wide Selection</h4>
                        <p>Top brands, quality products.</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="fa-solid fa-headset"></i></div>
                    <div class="feature-text">
                        <h4>24/7 Support</h4>
                        <p>We are here to help you.</p>
                    </div>
                </div>
            </div>

            <div class="illustration-container">
                <img src="<?= BASE_URL ?>assets/images/shopping_illustration.png" alt="Shopping Illustration" class="shopping-img">
            </div>
        </div>

        <div class="bottom-trust-badges">
            <div class="trust-badge">
                <i class="fa-solid fa-truck-fast"></i>
                <div class="trust-text">
                    <strong>Fast Delivery</strong>
                    <span>On all orders</span>
                </div>
            </div>
            <div class="trust-badge">
                <i class="fa-solid fa-arrow-rotate-left"></i>
                <div class="trust-text">
                    <strong>Easy Returns</strong>
                    <span>30 day return policy</span>
                </div>
            </div>
            <div class="trust-badge">
                <i class="fa-solid fa-shield-halved"></i>
                <div class="trust-text">
                    <strong>Secure Payments</strong>
                    <span>100% secure checkout</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Section -->
    <div class="register-right">
        <div class="bg-shape shape-1"></div>
        <div class="bg-shape shape-2"></div>
        
        <div class="auth-card">
            <div class="auth-header">
                <div class="user-avatar">
                    <i class="fa-regular fa-user"></i>
                </div>
                <h2>Create an Account</h2>
                <div class="title-divider">
                    <span class="line"></span>
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span class="line"></span>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="error-msg"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="register.php" class="register-form">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" placeholder=" ">
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder=" ">
                </div>
                
                <div class="form-group">
                    <label for="phone">Phone Number</label>
                    <input type="text" id="phone" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder=" ">
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" required minlength="6" placeholder=" ">
                </div>
                
                <button type="submit" class="btn-submit">Register</button>
            </form>

            <div class="divider">
                <span>or register with</span>
            </div>

            <div class="social-login">
                <button type="button" class="btn-social btn-google" onclick="return false;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" width="18px" height="18px">
                      <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                      <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                      <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                      <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
                      <path fill="none" d="M0 0h48v48H0z"/>
                    </svg>
                    Google
                </button>
            </div>

            <div class="auth-footer">
                <a href="<?= BASE_URL ?>user/login.php" class="login-link">Already have an account? Log in</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
