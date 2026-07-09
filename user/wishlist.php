<?php
// wishlist.php
require_once '../config/db.php';
require_once '../includes/auth.php';

require_login($pdo);
$user_id = get_logged_in_user_id();

// Handle removal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_wishlist'])) {
    validate_csrf_token($_POST['csrf_token'] ?? '');
    $product_id = (int)$_POST['product_id'];
    $del = $pdo->prepare("DELETE FROM wishlist WHERE user_id = :uid AND product_id = :pid");
    $del->execute(['uid' => $user_id, 'pid' => $product_id]);
    set_flash_message('success', 'Item removed from wishlist.');
    header("Location: wishlist.php");
    exit;
}

// Fetch wishlist
$stmt = $pdo->prepare("
    SELECT p.*, w.added_at 
    FROM wishlist w 
    JOIN products p ON w.product_id = p.id 
    WHERE w.user_id = :uid 
    ORDER BY w.added_at DESC
");
$stmt->execute(['uid' => $user_id]);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Wishlist - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/home.css?v=3">
<style>
    .page-heading { text-align: center; margin: 40px 0; }
    .empty-state { text-align: center; padding: 50px; font-size: 1.2rem; color: #666; }
</style>
</head>
<body>
<?php include '../includes/header.php'; ?>

<main class="wishlist-page">

    <div class="page-heading">
        <h1><i class="fas fa-heart" style="color:#dc3545;"></i> My Wishlist</h1>
        <p><?= count($products) ?> items saved</p>
    </div>

    <?php if (empty($products)): ?>
        <div class="empty-state">
            Your wishlist is empty. Start adding items you love!
            <br><br>
            <a href="<?= BASE_URL ?>pages/shop.php" class="btn-primary" style="display:inline-block; padding:10px 20px; background:#333; color:#fff; text-decoration:none; border-radius:4px;">Browse Shop</a>
        </div>
    <?php else: ?>
        <section class="featured" id="products">
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <div class="product-image">
                            <a href="<?= BASE_URL ?>pages/product.php?id=<?= $product['id'] ?>" style="color: inherit; display: block; height: 100%; display: flex; align-items: center; justify-content: center; overflow: hidden; background: #f8f9fa;">
                                <?php if(!empty($product['image'])): ?>
                                    <img src="<?= BASE_URL ?><?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" style="width:100%; height:100%; object-fit:cover;">
                                <?php else: ?>
                                    <i class="fas <?= htmlspecialchars($product['icon'] ?: 'fa-image') ?>" style="font-size: 3rem; color:#ccc;"></i>
                                <?php endif; ?>
                            </a>
                        </div>

                        <div class="product-info">
                            <h3><a href="<?= BASE_URL ?>pages/product.php?id=<?= $product['id'] ?>" style="text-decoration:none; color:inherit;"><?= htmlspecialchars($product['name']) ?></a></h3>

                            <div class="product-footer">
                                <div class="product-price">
                                    $<?= number_format($product['price'], 2) ?>
                                </div>
                                <div style="display:flex; gap:10px;">
                                    <form action="<?= BASE_URL ?>user/cart.php" method="POST" style="margin:0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="add_to_cart" value="1">
                                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                        <input type="hidden" name="qty" value="1">
                                        <button type="submit" class="add-to-cart" title="Add to cart" style="border:none; cursor:pointer;">
                                            <i class="fas fa-shopping-cart"></i>
                                        </button>
                                    </form>
                                    <form action="wishlist.php" method="POST" style="margin:0;">
                                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                        <input type="hidden" name="remove_wishlist" value="1">
                                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                        <button type="submit" class="add-to-cart" title="Remove from wishlist" style="border:none; cursor:pointer; background:#dc3545; color:white;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

</main>

<?php include '../includes/footer.php'; ?>



