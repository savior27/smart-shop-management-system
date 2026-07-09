<?php
// login.php
require_once '../config/db.php';
require_once '../includes/auth.php';

if (is_logged_in()) {
    header("Location: profile.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token($_POST['csrf_token'] ?? '');

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter email and password.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if (!empty($user['is_admin'])) {
                $error = 'Administrator accounts must sign in through the admin portal.';
            } else {
            customer_login_user($user);

            // Migrate guest cart to user cart
            if (isset($_SESSION['session_token'])) {
                $session_token = $_SESSION['session_token'];
                $user_id = $user['id'];

                // Find guest cart items
                $stmt = $pdo->prepare("SELECT product_id, quantity FROM cart_items WHERE session_id = :session_token AND user_id IS NULL");
                $stmt->execute(['session_token' => $session_token]);
                $guest_items = $stmt->fetchAll();

                foreach ($guest_items as $g_item) {
                    // Check if user already has this product in cart
                    $check_stmt = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE user_id = :user_id AND product_id = :product_id");
                    $check_stmt->execute(['user_id' => $user_id, 'product_id' => $g_item['product_id']]);
                    $existing = $check_stmt->fetch();

                    if ($existing) {
                        // Update quantity
                        $upd = $pdo->prepare("UPDATE cart_items SET quantity = quantity + :qty WHERE id = :id");
                        $upd->execute(['qty' => $g_item['quantity'], 'id' => $existing['id']]);
                    } else {
                        // Insert new row for user
                        $ins = $pdo->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:user_id, :product_id, :qty)");
                        $ins->execute(['user_id' => $user_id, 'product_id' => $g_item['product_id'], 'qty' => $g_item['quantity']]);
                    }
                }
                
                // Delete guest cart items
                $del = $pdo->prepare("DELETE FROM cart_items WHERE session_id = :session_token AND user_id IS NULL");
                $del->execute(['session_token' => $session_token]);
            }

            set_flash_message('success', 'Welcome back, ' . htmlspecialchars($user['full_name']) . '!');
            header("Location: " . BASE_URL . "pages/shop.php");
            exit;
            }
        } else {
            $error = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - E-Shop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/login.css?v=1">
</head>
<body class="login-page">

<div class="login-layout">
    <!-- Left Section -->
    <div class="login-left">
        <div class="brand-header">
            <div class="brand-logo">
                <i class="fa-solid fa-bag-shopping"></i> 
                <div>
                    E-Shop
                    <div class="logo-sub">Shop More, Save More</div>
                </div>
            </div>
        </div>

        <div class="hero-content">
            <h1 class="hero-title">
                Welcome Back!<br>
                <span class="text-primary">Log in to E-Shop</span> 
                <span class="title-icons"><i class="fa-solid fa-cart-shopping"></i></span>
            </h1>
            <p class="hero-subtitle">Access your account to continue shopping,<br>track orders, and enjoy exclusive offers.</p>

            <div class="features-list">
                <div class="feature-item">
                    <div class="feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
                    <div class="feature-text">
                        <h4>Secure & Trusted</h4>
                        <p>Your data is safe with us.</p>
                    </div>
                </div>
                <div class="feature-item">
                    <div class="feature-icon"><i class="fa-solid fa-tag"></i></div>
                    <div class="feature-text">
                        <h4>Best Deals</h4>
                        <p>Exclusive offers just for you.</p>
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
                        <p>We're always here to help.</p>
                    </div>
                </div>
            </div>

            <div class="illustration-container">
                <img src="<?= BASE_URL ?>assets/images/login_illustration.png" alt="Shopping Illustration" class="shopping-img">
            </div>
        </div>

        <div class="bottom-trust-box">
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
                <i class="fa-solid fa-lock"></i>
                <div class="trust-text">
                    <strong>Secure Payments</strong>
                    <span>100% secure checkout</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Section -->
    <div class="login-right">
        <div class="bg-shape shape-1"></div>
        <div class="bg-shape shape-2"></div>
        
        <div class="auth-wrapper">
            <div class="auth-card">
                <div class="auth-header">
                    <div class="user-avatar">
                        <i class="fa-regular fa-user"></i>
                    </div>
                    <h2>Log In</h2>
                    <div class="title-divider">
                        <span class="line"></span>
                        <i class="fa-solid fa-cart-shopping"></i>
                        <span class="line"></span>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="error-msg"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="login.php" class="login-form">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    
                    <div class="form-group">
                        <label for="email">Email Address</label>
                        <div class="input-with-icon">
                            <i class="fa-regular fa-envelope input-icon"></i>
                            <input type="email" id="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="Enter your email address">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">Password</label>
                        <div class="input-with-icon">
                            <i class="fa-solid fa-lock input-icon"></i>
                            <input type="password" id="password" name="password" required placeholder="Enter your password">
                            <i class="fa-regular fa-eye input-icon-right"></i>
                        </div>
                    </div>
                    
                    <div class="forgot-password">
                        <a href="#">Forgot Password?</a>
                    </div>
                    
                    <button type="submit" class="btn-submit btn-primary">
                        Log In <i class="fa-solid fa-arrow-right-to-bracket"></i>
                    </button>
                </form>

                <div class="divider">
                    <span>or continue with</span>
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
                    <span class="text-muted">Don't have an account?</span> <a href="<?= BASE_URL ?>user/register.php" class="register-link">Register</a>
                </div>
            </div>

            <!-- Protection Card -->
            <div class="protection-card">
                <div class="prot-icon">
                    <i class="fa-solid fa-shield-check"></i>
                </div>
                <div class="prot-text">
                    <strong>Your account is protected</strong>
                    <p>We use advanced security to keep your information safe.</p>
                </div>
                <div class="prot-bg-icon">
                    <i class="fa-solid fa-shield-check"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const togglePassword = document.querySelector('.input-icon-right.fa-eye');
    const passwordInput = document.getElementById('password');

    if (togglePassword && passwordInput) {
        togglePassword.style.cursor = 'pointer';
        togglePassword.addEventListener('click', function() {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            
            if (type === 'password') {
                this.classList.remove('fa-eye-slash');
                this.classList.add('fa-eye');
            } else {
                this.classList.remove('fa-eye');
                this.classList.add('fa-eye-slash');
            }
        });
    }
});
</script>
</body>
</html>
