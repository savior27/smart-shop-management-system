<?php
// orders.php
require_once '../config/db.php';
require_once '../includes/auth.php';

require_login($pdo);
$user_id = get_logged_in_user_id();

// Fetch all orders
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC");
$stmt->execute(['uid' => $user_id]);
$orders = $stmt->fetchAll();

$order_ids = array_column($orders, 'id');
$order_items_by_order = [];
if (!empty($order_ids)) {
    $placeholders = implode(',', array_fill(0, count($order_ids), '?'));
    $item_stmt = $pdo->prepare("
        SELECT oi.order_id, oi.product_id, oi.product_name, oi.quantity, p.image, p.icon 
        FROM order_items oi 
        LEFT JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id IN ($placeholders)
    ");
    $item_stmt->execute($order_ids);
    $items = $item_stmt->fetchAll();
    foreach ($items as $item) {
        $order_items_by_order[$item['order_id']][] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Orders - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/profile.css?v=3">
<style>
    .orders-page { max-width: 1000px; margin: 40px auto; padding: 20px; }
    .page-title { margin-bottom: 30px; text-align: center; }
    .empty-state { text-align: center; padding: 50px; font-size: 1.2rem; color: #666; }
</style>
</head>
<body>
<?php include '../includes/header.php'; ?>

<main class="orders-page">
    <div class="page-title">
        <h1>All Orders</h1>
        <p>Review your complete order history</p>
    </div>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <i class="fas fa-box-open" style="font-size: 3rem; margin-bottom: 20px; color: #ccc;"></i><br>
            You haven't placed any orders yet.
            <br><br>
            <a href="<?= BASE_URL ?>pages/shop.php" class="btn-primary" style="display:inline-block; padding:10px 20px; background:#333; color:#fff; text-decoration:none; border-radius:4px;">Start Shopping</a>
        </div>
    <?php else: ?>
        <div class="orders-list">
            <?php foreach ($orders as $order): ?>
                <div class="order-card" style="border: 1px solid #ddd; border-radius: 8px; margin-bottom: 20px; padding: 20px; background: #fff;">
                    <div class="order-row" style="display: flex; justify-content: space-between; border-bottom: 1px solid #eee; padding-bottom: 15px; margin-bottom: 15px; align-items: center; flex-wrap: wrap; gap: 10px;">
                        <span class="order-id"><strong>Order #<?= htmlspecialchars($order['id']) ?></strong></span>
                        <span><?= date('M j, Y, g:i a', strtotime($order['created_at'])) ?></span>
                        <span class="order-total"><strong>$<?= number_format($order['total'], 2) ?></strong></span>
                        <span class="status-badge status-<?= strtolower($order['status']) ?>">
                            <?= htmlspecialchars(ucfirst($order['status'])) ?>
                        </span>
                        <span>
                            <a href="<?= BASE_URL ?>pages/order-confirmation.php?order_id=<?= $order['id'] ?>" class="btn-primary" style="padding: 6px 12px; font-size: 0.9em; text-decoration: none; border-radius: 4px; display: inline-block;">View Receipt</a>
                        </span>
                    </div>
                    <div class="order-items-preview" style="display: flex; gap: 15px; overflow-x: auto; padding-bottom: 5px;">
                        <?php 
                        $items = $order_items_by_order[$order['id']] ?? [];
                        foreach ($items as $item): 
                        ?>
                            <div class="item-thumbnail" style="min-width: 60px; max-width: 60px; text-align: center;" title="<?= htmlspecialchars($item['product_name']) ?>">
                                <div style="width: 60px; height: 60px; border-radius: 4px; overflow: hidden; background: #f8f9fa; display: flex; align-items: center; justify-content: center; margin-bottom: 5px; border: 1px solid #eee;">
                                    <?php if(!empty($item['image'])): ?>
                                        <img src="<?= BASE_URL ?><?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" style="width:100%; height:100%; object-fit:cover;">
                                    <?php else: ?>
                                        <i class="fas <?= htmlspecialchars($item['icon'] ?: 'fa-image') ?>" style="font-size: 1.5rem; color:#ccc;"></i>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size: 0.75rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; color: #666;">
                                    Qty: <?= $item['quantity'] ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include '../includes/footer.php'; ?>
