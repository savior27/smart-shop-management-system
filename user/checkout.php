<?php
// checkout.php
require_once '../config/db.php';
require_once '../includes/auth.php';

require_login($pdo);
$user_id = get_logged_in_user_id();

// Fetch cart items
$stmt = $pdo->prepare("
    SELECT ci.id AS cart_item_id, ci.quantity, p.id AS product_id, p.name, p.price, p.image, p.stock_qty
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = :uid
");
$stmt->execute(['uid' => $user_id]);
$cartItems = $stmt->fetchAll();

if (empty($cartItems)) {
    set_flash_message('error', 'Your cart is empty.');
    header('Location: cart.php');
    exit;
}

$subtotal = 0;
foreach ($cartItems as &$item) {
    if ($item['quantity'] > $item['stock_qty']) {
        // Adjust to max stock
        $item['quantity'] = $item['stock_qty'];
        $upd = $pdo->prepare("UPDATE cart_items SET quantity = :qty WHERE id = :id");
        $upd->execute(['qty' => $item['quantity'], 'id' => $item['cart_item_id']]);
        set_flash_message('error', "Quantity for {$item['name']} adjusted due to stock limits.");
    }
    $item['lineTotal'] = $item['price'] * $item['quantity'];
    $subtotal += $item['lineTotal'];
}

// Fetch settings
$settings = $pdo->query("SELECT tax_rate, shipping_flat_rate FROM settings WHERE id = 1")->fetch();
$tax_rate_percent = $settings ? (float)$settings['tax_rate'] : 15.00;
$shipping = $settings ? (float)$settings['shipping_flat_rate'] : 9.99;

$tax = round($subtotal * ($tax_rate_percent / 100), 2);
$total = $subtotal + $shipping + $tax;

$errors = [];

// Handle order placement
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token($_POST['csrf_token'] ?? '');

    $required = ['full_name', 'email', 'phone', 'address', 'city'];
    foreach ($required as $field) {
        if (empty(trim($_POST[$field] ?? ''))) {
            $errors[] = 'Please fill in all required shipping fields.';
            break;
        }
    }

    if (empty($_POST['payment_method'])) {
        $errors[] = 'Please select a payment method.';
    }

    $payment_reference = null;
    $payment_screenshot = null;

    $manual_methods = ['mobile_money', 'awash', 'cbe', 'abyssinia', 'dashen', 'oromia', 'hibret', 'amhara'];

    if (in_array($_POST['payment_method'], $manual_methods)) {
        $payment_reference = trim($_POST['payment_reference'] ?? '');
        if (empty($payment_reference)) {
            $errors[] = 'Please enter your payment reference number.';
        }

        // Handle Image Upload
        if (isset($_FILES['payment_screenshot']) && $_FILES['payment_screenshot']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['payment_screenshot'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

            if ($file['size'] > 5 * 1024 * 1024) {
                $errors[] = "Screenshot must be less than 5MB.";
            } elseif (!in_array($ext, $allowedExts) || !in_array($mime, $allowedMimes)) {
                $errors[] = "Only JPG, PNG, and WEBP images are allowed for screenshots.";
            } else {
                $uploadDir = __DIR__ . '/assets/uploads/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                $filename = uniqid('receipt_') . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                    $payment_screenshot = 'assets/uploads/' . $filename;
                } else {
                    $errors[] = "Failed to save screenshot.";
                }
            }
        } else {
            $errors[] = "Please upload a screenshot of your payment receipt.";
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Double check stock one more time
            foreach ($cartItems as $c_item) {
                $check = $pdo->prepare("SELECT stock_qty FROM products WHERE id = :id FOR UPDATE");
                $check->execute(['id' => $c_item['product_id']]);
                $current_stock = $check->fetchColumn();
                if ($current_stock < $c_item['quantity']) {
                    throw new Exception("Not enough stock for " . $c_item['name']);
                }
            }

            // Insert into orders
            $stmt = $pdo->prepare("
                INSERT INTO orders (user_id, full_name, email, phone, address, city, postal_code, notes, payment_method, subtotal, shipping, tax, total, status, payment_reference, payment_screenshot)
                VALUES (:user_id, :full_name, :email, :phone, :address, :city, :postal_code, :notes, :payment_method, :subtotal, :shipping, :tax, :total, 'pending', :payment_reference, :payment_screenshot)
            ");
            $stmt->execute([
                'user_id' => $user_id,
                'full_name' => trim($_POST['full_name']),
                'email' => trim($_POST['email']),
                'phone' => trim($_POST['phone']),
                'address' => trim($_POST['address']),
                'city' => trim($_POST['city']),
                'postal_code' => trim($_POST['postal_code'] ?? ''),
                'notes' => trim($_POST['notes'] ?? ''),
                'payment_method' => $_POST['payment_method'],
                'subtotal' => $subtotal,
                'shipping' => $shipping,
                'tax' => $tax,
                'total' => $total,
                'payment_reference' => $payment_reference,
                'payment_screenshot' => $payment_screenshot
            ]);
            $order_id = $pdo->lastInsertId();

            // Insert into order_items and update stock
            foreach ($cartItems as $item) {
                $ins = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total)
                    VALUES (:order_id, :product_id, :product_name, :unit_price, :quantity, :line_total)
                ");
                $ins->execute([
                    'order_id' => $order_id,
                    'product_id' => $item['product_id'],
                    'product_name' => $item['name'],
                    'unit_price' => $item['price'],
                    'quantity' => $item['quantity'],
                    'line_total' => $item['lineTotal']
                ]);

                // Update stock
                $upd_stock = $pdo->prepare("UPDATE products SET stock_qty = stock_qty - :qty WHERE id = :id");
                $upd_stock->execute(['qty' => $item['quantity'], 'id' => $item['product_id']]);
            }

            // Clear user's cart
            $del_cart = $pdo->prepare("DELETE FROM cart_items WHERE user_id = :uid");
            $del_cart->execute(['uid' => $user_id]);

            $pdo->commit();

            set_flash_message('success', 'Order placed successfully!');
            header("Location: " . BASE_URL . "pages/order-confirmation.php?order_id=" . $order_id);
            exit;

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Checkout - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/checkout.css?v=3">
<style>
    .alert { padding: 15px; margin-bottom: 20px; border: 1px solid transparent; border-radius: 4px; }
    .alert-error { color: #a94442; background-color: #f2dede; border-color: #ebccd1; }
</style>
</head>
<body>
<?php include '../includes/header.php'; ?>

<main class="checkout-page">

    <div class="page-heading">
        <h1>Checkout</h1>
        <div class="checkout-steps">
            <span class="step done">1. Cart</span>
            <span class="step-sep">→</span>
            <span class="step active">2. Checkout</span>
            <span class="step-sep">→</span>
            <span class="step">3. Confirmation</span>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $err): ?>
                <p><?= htmlspecialchars($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="checkout-layout">
        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
        <div class="checkout-form">

            <!-- Shipping -->
            <section class="checkout-card">
                <h2>Shipping Information</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" value="<?= htmlspecialchars($_POST['full_name'] ?? $_SESSION['user_name'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="tel" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" placeholder="+251 9XX XXX XXX" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? $_SESSION['user_email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Street Address *</label>
                    <input type="text" name="address" value="<?= htmlspecialchars($_POST['address'] ?? '') ?>" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>City *</label>
                        <input type="text" name="city" value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Postal Code</label>
                        <input type="text" name="postal_code" value="<?= htmlspecialchars($_POST['postal_code'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Order Notes (optional)</label>
                    <textarea name="notes" rows="3" placeholder="Delivery instructions, landmark, etc."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                </div>
            </section>

            <!-- Payment -->
            <section class="checkout-card">
                <h2>Payment Method</h2>
                <div class="payment-options">
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="card" <?= (($_POST['payment_method']??'') === 'card') ? 'checked' : '' ?>>
                        <span class="payment-icon">💳</span>
                        <span>Credit / Debit Card</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="mobile_money" <?= (($_POST['payment_method']??'') === 'mobile_money') ? 'checked' : '' ?>>
                        <span class="payment-icon">📱</span>
                        <span>Telebirr</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="cbe" <?= (($_POST['payment_method']??'') === 'cbe') ? 'checked' : '' ?>>
                        <span class="payment-icon">🏦</span>
                        <span>Commercial Bank of Ethiopia (CBE)</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="awash" <?= (($_POST['payment_method']??'') === 'awash') ? 'checked' : '' ?>>
                        <span class="payment-icon">🏦</span>
                        <span>Awash Bank</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="abyssinia" <?= (($_POST['payment_method']??'') === 'abyssinia') ? 'checked' : '' ?>>
                        <span class="payment-icon">🏦</span>
                        <span>Bank of Abyssinia</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="dashen" <?= (($_POST['payment_method']??'') === 'dashen') ? 'checked' : '' ?>>
                        <span class="payment-icon">🏦</span>
                        <span>Dashen Bank</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="oromia" <?= (($_POST['payment_method']??'') === 'oromia') ? 'checked' : '' ?>>
                        <span class="payment-icon">🏦</span>
                        <span>Cooperative Bank of Oromia</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="hibret" <?= (($_POST['payment_method']??'') === 'hibret') ? 'checked' : '' ?>>
                        <span class="payment-icon">🏦</span>
                        <span>Hibret Bank</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="amhara" <?= (($_POST['payment_method']??'') === 'amhara') ? 'checked' : '' ?>>
                        <span class="payment-icon">🏦</span>
                        <span>Amhara Bank</span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="cod" <?= (empty($_POST['payment_method']) || $_POST['payment_method'] === 'cod') ? 'checked' : '' ?>>
                        <span class="payment-icon">💵</span>
                        <span>Cash on Delivery</span>
                    </label>
                </div>

                <div class="card-fields" id="cardFields" style="display: <?= (($_POST['payment_method']??'') === 'card') ? 'block' : 'none' ?>;">
                    <div class="form-group">
                        <label>Card Number</label>
                        <input type="text" name="card_number" placeholder="1234 5678 9012 3456">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Expiry Date</label>
                            <input type="text" name="card_expiry" placeholder="MM/YY">
                        </div>
                        <div class="form-group">
                            <label>CVV</label>
                            <input type="text" name="card_cvv" placeholder="123">
                        </div>
                    </div>
                </div>

                <div class="mobile-money-fields" id="mobileMoneyFields" style="display: <?= (in_array(($_POST['payment_method']??''), ['mobile_money', 'awash', 'cbe', 'abyssinia', 'dashen', 'oromia', 'hibret', 'amhara'])) ? 'block' : 'none' ?>; background:#f8f9fa; padding:15px; border-radius:4px; margin-top:15px;">
                    <p style="margin-top:0; font-size:14px; color:#555;">Please transfer the total amount to our account and upload your payment receipt below.</p>
                    <div class="form-group" style="margin-top:15px;">
                        <label>Transaction Reference Number *</label>
                        <input type="text" name="payment_reference" value="<?= htmlspecialchars($_POST['payment_reference'] ?? '') ?>" placeholder="e.g. 8A7B6C5D">
                    </div>
                    <div class="form-group">
                        <label>Payment Screenshot *</label>
                        <input type="file" name="payment_screenshot" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                </div>
            </section>

        </div>

        <!-- Order Summary -->
        <aside class="checkout-summary">
            <h2>Order Summary</h2>

            <div class="summary-items">
                <?php foreach ($cartItems as $item): ?>
                    <div class="summary-item">
                        <div class="summary-item-icon" style="width: 40px; height: 40px; border-radius: 4px; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #f8f9fa;">
                            <?php if(!empty($item['image'])): ?>
                                <img src="<?= BASE_URL ?><?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" style="width:100%; height:100%; object-fit:cover;">
                            <?php else: ?>
                                <i class="fas fa-image" style="color: #ccc;"></i>
                            <?php endif; ?>
                        </div>
                        <div class="summary-item-info">
                            <p class="summary-item-name"><?= htmlspecialchars($item['name']) ?></p>
                            <p class="summary-item-qty">Qty: <?= $item['quantity'] ?></p>
                        </div>
                        <span class="summary-item-price">$<?= number_format($item['lineTotal'], 2) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="summary-row"><span>Subtotal</span><span>$<?= number_format($subtotal, 2) ?></span></div>
            <div class="summary-row"><span>Shipping</span><span>$<?= number_format($shipping, 2) ?></span></div>
            <div class="summary-row"><span>Tax (<?= number_format($tax_rate_percent, 2) ?>%)</span><span>$<?= number_format($tax, 2) ?></span></div>
            <div class="summary-row total-row"><span>Total</span><span>$<?= number_format($total, 2) ?></span></div>

            <button type="submit" class="btn-place-order">Place Order</button>
            <a href="<?= BASE_URL ?>user/cart.php" class="continue-link">← Back to Cart</a>
        </aside>

    </form>

</main>

<script>
// Show/hide card fields based on payment method
const cardFields = document.getElementById('cardFields');
const mobileMoneyFields = document.getElementById('mobileMoneyFields');
const manualMethods = ['mobile_money', 'awash', 'cbe', 'abyssinia', 'dashen', 'oromia', 'hibret', 'amhara'];

document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
    radio.addEventListener('change', function() {
        cardFields.style.display = this.value === 'card' ? 'block' : 'none';
        mobileMoneyFields.style.display = manualMethods.includes(this.value) ? 'block' : 'none';
    });
});
</script>

<?php include '../includes/footer.php'; ?>




