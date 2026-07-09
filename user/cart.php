<?php
// cart.php
require_once '../config/db.php';
require_once '../includes/auth.php';

$user_id = get_logged_in_user_id();
$session_token = get_session_token();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token($_POST['csrf_token'] ?? '');

    if (isset($_POST['add_to_cart'])) {
        $product_id = (int)$_POST['product_id'];
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        
        // Verify product exists and has stock
        $stmt = $pdo->prepare("SELECT stock_qty FROM products WHERE id = :id");
        $stmt->execute(['id' => $product_id]);
        $stock = $stmt->fetchColumn();
        
        if ($stock !== false && $stock >= $qty) {
            // Check if already in cart
            if ($user_id) {
                $check = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE user_id = :uid AND product_id = :pid");
                $check->execute(['uid' => $user_id, 'pid' => $product_id]);
            } else {
                $check = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE session_id = :sid AND user_id IS NULL AND product_id = :pid");
                $check->execute(['sid' => $session_token, 'pid' => $product_id]);
            }
            $existing = $check->fetch();
            
            if ($existing) {
                $new_qty = min($stock, $existing['quantity'] + $qty);
                $upd = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE id = :id");
                $upd->execute(['qty' => $new_qty, 'id' => $existing['id']]);
            } else {
                if ($user_id) {
                    $ins = $pdo->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:uid, :pid, :qty)");
                    $ins->execute(['uid' => $user_id, 'pid' => $product_id, 'qty' => $qty]);
                } else {
                    $ins = $pdo->prepare("INSERT INTO cart_items (session_id, product_id, quantity) VALUES (:sid, :pid, :qty)");
                    $ins->execute(['sid' => $session_token, 'pid' => $product_id, 'qty' => $qty]);
                }
            }
            set_flash_message('success', 'Item added to cart.');
        } else {
            set_flash_message('error', 'Not enough stock available.');
        }
    }
    
    if (isset($_POST['update_qty'])) {
        $cart_item_id = (int)$_POST['cart_item_id'];
        $qty = max(1, (int)$_POST['qty']);
        
        // ensure owner
        if ($user_id) {
            $upd = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE id = :id AND user_id = :uid");
            $upd->execute(['qty' => $qty, 'id' => $cart_item_id, 'uid' => $user_id]);
        } else {
            $upd = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE id = :id AND session_id = :sid");
            $upd->execute(['qty' => $qty, 'id' => $cart_item_id, 'sid' => $session_token]);
        }
    }
    
    if (isset($_POST['remove_item'])) {
        $cart_item_id = (int)$_POST['cart_item_id'];
        if ($user_id) {
            $del = $pdo->prepare("DELETE FROM cart_items WHERE id = :id AND user_id = :uid");
            $del->execute(['id' => $cart_item_id, 'uid' => $user_id]);
        } else {
            $del = $pdo->prepare("DELETE FROM cart_items WHERE id = :id AND session_id = :sid");
            $del->execute(['id' => $cart_item_id, 'sid' => $session_token]);
        }
    }
    
    if (isset($_POST['clear_cart'])) {
        if ($user_id) {
            $del = $pdo->prepare("DELETE FROM cart_items WHERE user_id = :uid");
            $del->execute(['uid' => $user_id]);
        } else {
            $del = $pdo->prepare("DELETE FROM cart_items WHERE session_id = :sid AND user_id IS NULL");
            $del->execute(['sid' => $session_token]);
        }
    }
    header('Location: cart.php');
    exit;
}

// Fetch cart items
if ($user_id) {
    $stmt = $pdo->prepare("
        SELECT ci.id AS cart_item_id, ci.quantity, p.id AS product_id, p.name, p.price, p.image, p.stock_qty
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        WHERE ci.user_id = :uid
    ");
    $stmt->execute(['uid' => $user_id]);
} else {
    $stmt = $pdo->prepare("
        SELECT ci.id AS cart_item_id, ci.quantity, p.id AS product_id, p.name, p.price, p.image, p.stock_qty
        FROM cart_items ci
        JOIN products p ON ci.product_id = p.id
        WHERE ci.session_id = :sid AND ci.user_id IS NULL
    ");
    $stmt->execute(['sid' => $session_token]);
}
$cartItems = $stmt->fetchAll();

$subtotal = 0;
foreach ($cartItems as &$item) {
    // Check if quantity exceeds stock
    if ($item['quantity'] > $item['stock_qty']) {
        $item['quantity'] = $item['stock_qty'];
        if ($user_id) {
            $upd = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE id = :id");
            $upd->execute(['qty' => $item['quantity'], 'id' => $item['cart_item_id']]);
        } else {
            $upd = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE id = :id");
            $upd->execute(['qty' => $item['quantity'], 'id' => $item['cart_item_id']]);
        }
    }
    
    $item['lineTotal'] = $item['price'] * $item['quantity'];
    $subtotal += $item['lineTotal'];
}

$shipping = $subtotal > 0 ? 9.99 : 0;
$tax = round($subtotal * 0.15, 2); // 15% VAT
$total = $subtotal + $shipping + $tax;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Your Cart - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/cart.css?v=3">
</head>
<body>
<?php include '../includes/header.php'; ?>

<main class="cart-page">

    <div class="page-heading">
        <h1>Shopping Cart</h1>
        <p><?= count($cartItems) ?> item(s) in your cart</p>
    </div>

    <?php if (empty($cartItems)): ?>

        <div class="empty-cart">
            <div class="empty-icon"><i class="fas fa-shopping-cart" style="font-size: 4rem; color: #ccc;"></i></div>
            <h2>Your cart is empty</h2>
            <p>Looks like you haven't added anything yet.</p>
            <a href="<?= BASE_URL ?>pages/shop.php" class="btn-primary" style="display:inline-block; padding: 10px 20px; background: #333; color: #fff; text-decoration:none; border-radius:4px; margin-top:20px;">Continue Shopping</a>
        </div>

    <?php else: ?>

        <div class="cart-layout">

            <!-- Cart Items -->
            <div class="cart-items">
                <?php foreach ($cartItems as $item): ?>
                    <div class="cart-item">
                        <div class="item-icon" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; background: #f4f7fe; border-radius: 4px; overflow: hidden;">
                            <?php if(!empty($item['image'])): ?>
                                <img src="<?= BASE_URL ?><?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" style="width:100%; height:100%; object-fit:cover;">
                            <?php else: ?>
                                <i class="fas fa-image" style="font-size: 1.5rem; color: #ccc;"></i>
                            <?php endif; ?>
                        </div>

                        <div class="item-info">
                            <h3><a href="<?= BASE_URL ?>pages/product.php?id=<?= $item['product_id'] ?>" style="text-decoration:none; color:inherit;"><?= htmlspecialchars($item['name']) ?></a></h3>
                            <p class="item-price">$<?= number_format($item['price'], 2) ?> each</p>
                        </div>

                        <form method="POST" class="qty-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="cart_item_id" value="<?= $item['cart_item_id'] ?>">
                            <button type="submit" name="update_qty" value="1"
                                    class="qty-btn"
                                    onclick="this.form.qty.value=<?= max(1, $item['quantity'] - 1) ?>">−</button>
                            <input type="number" name="qty" value="<?= $item['quantity'] ?>" min="1" max="<?= $item['stock_qty'] ?>" class="qty-input" readonly>
                            <button type="submit" name="update_qty" value="1"
                                    class="qty-btn"
                                    onclick="this.form.qty.value=<?= min($item['stock_qty'], $item['quantity'] + 1) ?>">+</button>
                        </form>

                        <div class="item-total">$<?= number_format($item['lineTotal'], 2) ?></div>

                        <form method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="cart_item_id" value="<?= $item['cart_item_id'] ?>">
                            <button type="submit" name="remove_item" class="remove-btn" title="Remove">✕</button>
                        </form>
                    </div>
                <?php endforeach; ?>

                <form method="POST" class="clear-cart-form" style="margin-top: 20px; text-align: right;">
                    <?= csrf_field() ?>
                    <button type="submit" name="clear_cart" class="btn-clear" style="padding: 10px 20px; background: transparent; border: 1px solid #ccc; cursor: pointer; border-radius:4px;">Clear Cart</button>
                </form>
            </div>

            <!-- Order Summary -->
            <aside class="cart-summary">
                <h2>Order Summary</h2>
                <div class="summary-row">
                    <span>Subtotal</span>
                    <span>$<?= number_format($subtotal, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Shipping</span>
                    <span>$<?= number_format($shipping, 2) ?></span>
                </div>
                <div class="summary-row">
                    <span>Tax (15%)</span>
                    <span>$<?= number_format($tax, 2) ?></span>
                </div>
                <div class="summary-row total-row">
                    <span>Total</span>
                    <span>$<?= number_format($total, 2) ?></span>
                </div>

                <form action="checkout.php" method="GET">
                    <button type="submit" class="btn-checkout">Proceed to Checkout</button>
                </form>
                <a href="<?= BASE_URL ?>pages/shop.php" class="continue-link" style="display:block; text-align:center; margin-top:10px; color:#666; text-decoration:none;">← Continue Shopping</a>
            </aside>

        </div>

    <?php endif; ?>

</main>

<?php include '../includes/footer.php'; ?>



