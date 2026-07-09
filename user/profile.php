<?php
// profile.php
require_once '../config/db.php';
require_once '../includes/auth.php';

require_login($pdo);
$user_id = get_logged_in_user_id();

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
$stmt->execute(['id' => $user_id]);
$user = $stmt->fetch();

// Fetch recent orders
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC LIMIT 5");
$stmt->execute(['uid' => $user_id]);
$orders = $stmt->fetchAll();

// Get order stats
$stmt = $pdo->prepare("SELECT COUNT(*) AS total_orders, SUM(total) AS total_spent FROM orders WHERE user_id = :uid AND status != 'cancelled'");
$stmt->execute(['uid' => $user_id]);
$stats = $stmt->fetch();
$total_orders = $stats['total_orders'] ?? 0;
$total_spent = $stats['total_spent'] ?? 0.00;

// Get wishlist count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = :uid");
$stmt->execute(['uid' => $user_id]);
$wishlist_count = $stmt->fetchColumn();

// Get initials for avatar fallback
$nameParts = explode(' ', trim($user['full_name']));
$initials = strtoupper(substr($nameParts[0], 0, 1) . (isset($nameParts[1]) ? substr($nameParts[1], 0, 1) : ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Profile - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/profile.css?v=3">
</head>
<body>
<?php include '../includes/header.php'; ?>

<main class="profile-page">

    <!-- Profile header card -->
    <section class="profile-hero">
        <div class="avatar">
            <span><?= htmlspecialchars($initials) ?></span>
        </div>
        <div class="profile-hero-info">
            <h1><?= htmlspecialchars($user['full_name']) ?></h1>
            <p><?= htmlspecialchars($user['email']) ?></p>
            <span class="member-since">Member since <?= date('F Y', strtotime($user['created_at'])) ?></span>
        </div>
        <a href="<?= BASE_URL ?>user/settings.php" class="btn-edit">Edit Profile</a>
    </section>

    <!-- Quick stats -->
    <section class="profile-stats">
        <div class="stat-card">
            <h3><?= $total_orders ?></h3>
            <p>Total Orders</p>
        </div>
        <div class="stat-card">
            <h3>$<?= number_format($total_spent, 2) ?></h3>
            <p>Total Spent</p>
        </div>
        <div class="stat-card">
            <h3><?= $wishlist_count ?></h3>
            <p>Wishlist Items</p>
        </div>
        <div class="stat-card">
            <h3>1</h3>
            <p>Saved Addresses</p>
        </div>
    </section>

    <div class="profile-layout">

        <!-- Contact info -->
        <aside class="profile-sidebar">
            <h2>Contact Information</h2>
            <div class="info-row">
                <span class="info-label">📧 Email</span>
                <span class="info-value"><?= htmlspecialchars($user['email']) ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">📱 Phone</span>
                <span class="info-value"><?= htmlspecialchars($user['phone'] ?? 'Not added') ?></span>
            </div>
            <div class="info-row">
                <span class="info-label">📍 Address</span>
                <span class="info-value">Used from orders</span>
            </div>

            <div class="sidebar-links">
                <a href="<?= BASE_URL ?>user/settings.php">⚙️ Account Settings</a>
                <a href="<?= BASE_URL ?>user/cart.php">🛒 My Cart</a>
                <a href="wishlist.php">❤️ Wishlist</a>
                <a href="logout.php" class="logout-link">🚪 Logout</a>
            </div>
        </aside>

        <!-- Recent orders -->
        <div class="profile-main">
            <h2>Recent Orders</h2>

            <?php if (empty($orders)): ?>
                <p class="no-orders">You haven't placed any orders yet.</p>
            <?php else: ?>
                <div class="orders-table">
                    <div class="orders-header">
                        <span>Order</span>
                        <span>Date</span>
                        <span>Total</span>
                        <span>Status</span>
                    </div>
                    <?php foreach ($orders as $order): ?>
                        <div class="order-row">
                            <span class="order-id"><a href="<?= BASE_URL ?>pages/order-confirmation.php?order_id=<?= $order['id'] ?>" style="color:inherit;">#<?= htmlspecialchars($order['id']) ?></a></span>
                            <span><?= date('M j, Y', strtotime($order['created_at'])) ?></span>
                            <span class="order-total">$<?= number_format($order['total'], 2) ?></span>
                            <span class="status-badge status-<?= strtolower($order['status']) ?>">
                                <?= htmlspecialchars(ucfirst($order['status'])) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    </div>

</main>

<?php include '../includes/footer.php'; ?>



