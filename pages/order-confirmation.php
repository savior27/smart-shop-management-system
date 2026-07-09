<?php
// order-confirmation.php
require_once '../config/db.php';
require_once '../includes/auth.php';

require_login($pdo);

$order_id = (int)($_GET['order_id'] ?? 0);
$user_id = get_logged_in_user_id();

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = :id AND user_id = :uid");
$stmt->execute(['id' => $order_id, 'uid' => $user_id]);
$order = $stmt->fetch();

if (!$order) {
    set_flash_message('error', 'Order not found or access denied.');
    header('Location: ' . BASE_URL . 'pages/home.php');
    exit;
}

$stmt = $pdo->prepare("SELECT oi.*, p.image FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = :id");
$stmt->execute(['id' => $order_id]);
$orderItems = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Order Confirmation - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<style>
    .confirmation-page { max-width: 800px; margin: 50px auto; padding: 20px; text-align: center; }
    .success-icon { font-size: 4rem; color: #28a745; margin-bottom: 20px; }
    .receipt { background: #f8f9fa; border: 1px solid #ddd; padding: 20px; margin-top: 30px; text-align: left; border-radius: 8px; }
    .receipt h3 { margin-top: 0; border-bottom: 1px solid #ccc; padding-bottom: 10px; }
    .receipt-details { margin-bottom: 20px; line-height: 1.6; }
    .receipt-items table { width: 100%; border-collapse: collapse; }
    .receipt-items th, .receipt-items td { padding: 10px; border-bottom: 1px solid #ddd; text-align: left; }
    .receipt-totals { margin-top: 20px; text-align: right; line-height: 1.6; }
    .btn-continue { display: inline-block; padding: 10px 20px; background: #333; color: #fff; text-decoration: none; border-radius: 4px; margin-top: 30px; }
</style>
</head>
<body>
<?php include '../includes/header.php'; ?>

<main class="confirmation-page">
    <i class="fas fa-check-circle success-icon"></i>
    <h1>Thank you for your order!</h1>
    <p>Your order #<?= htmlspecialchars($order['id']) ?> has been placed successfully.</p>
    <p>A confirmation email has been sent to <?= htmlspecialchars($order['email']) ?>.</p>

    <div class="receipt">
        <h3>Order Summary</h3>
        <div class="receipt-details">
            <strong>Date:</strong> <?= htmlspecialchars($order['created_at']) ?><br>
            <strong>Shipping Address:</strong><br>
            <?= htmlspecialchars($order['full_name']) ?><br>
            <?= htmlspecialchars($order['address']) ?>, <?= htmlspecialchars($order['city']) ?> <?= htmlspecialchars($order['postal_code']) ?><br>
            <strong>Payment Method:</strong> <?= htmlspecialchars($order['payment_method']) ?>
        </div>

        <div class="receipt-items">
            <table>
                <thead>
                    <tr>
                        <th style="width: 50px;"></th>
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orderItems as $item): ?>
                    <tr>
                        <td>
                            <div style="width: 40px; height: 40px; border-radius: 4px; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #f8f9fa;">
                                <?php if(!empty($item['image'])): ?>
                                    <img src="<?= BASE_URL ?><?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" style="width:100%; height:100%; object-fit:cover;">
                                <?php else: ?>
                                    <i class="fas fa-image" style="color: #ccc;"></i>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($item['product_name']) ?></td>
                        <td><?= $item['quantity'] ?></td>
                        <td>$<?= number_format($item['unit_price'], 2) ?></td>
                        <td>$<?= number_format($item['line_total'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
            <div>Subtotal: $<?= number_format($order['subtotal'], 2) ?></div>
            <div>Shipping: $<?= number_format($order['shipping'], 2) ?></div>
            <div>Tax: $<?= number_format($order['tax'], 2) ?></div>
            <div><strong>Total: $<?= number_format($order['total'], 2) ?></strong></div>
        </div>
    </div>

    <a href="<?= BASE_URL ?>pages/shop.php" class="btn-continue">Continue Shopping</a>
</main>

<?php include '../includes/footer.php'; ?>



