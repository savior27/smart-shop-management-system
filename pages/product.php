<?php
// product.php
require_once '../config/db.php';
require_once '../includes/auth.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("
    SELECT p.*, c.name AS category_name, c.slug AS category_slug 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.id = :id
");
$stmt->execute(['id' => $id]);
$product = $stmt->fetch();

if (!$product) {
    header("HTTP/1.0 404 Not Found");
    echo "<h1>404 Product Not Found</h1>";
    echo "<a href='shop.php'>Return to Shop</a>";
    exit;
}

// Handle wishlist
$in_wishlist = false;
$user_id = get_logged_in_user_id();
if ($user_id) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_wishlist'])) {
        validate_csrf_token($_POST['csrf_token'] ?? '');
        $check = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = :uid AND product_id = :pid");
        $check->execute(['uid' => $user_id, 'pid' => $id]);
        if ($check->fetch()) {
            // Remove
            $del = $pdo->prepare("DELETE FROM wishlist WHERE user_id = :uid AND product_id = :pid");
            $del->execute(['uid' => $user_id, 'pid' => $id]);
            set_flash_message('success', 'Removed from wishlist.');
        } else {
            // Add
            $ins = $pdo->prepare("INSERT INTO wishlist (user_id, product_id) VALUES (:uid, :pid)");
            $ins->execute(['uid' => $user_id, 'pid' => $id]);
            set_flash_message('success', 'Added to wishlist.');
        }
        header("Location: product.php?id=" . $id);
        exit;
    }

    $check = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = :uid AND product_id = :pid");
    $check->execute(['uid' => $user_id, 'pid' => $id]);
    $in_wishlist = (bool)$check->fetch();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($product['name']) ?> - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<style>
    .product-details { max-width: 1000px; margin: 40px auto; display: flex; gap: 40px; padding: 20px; }
    .product-image-large { flex: 1; background: #f8f9fa; border-radius: 8px; display: flex; align-items: center; justify-content: center; padding: 50px; font-size: 8rem; color: #333; position: relative; }
    .product-info-large { flex: 1; }
    .product-info-large h1 { margin-top: 0; font-size: 2.5rem; }
    .product-category { color: #666; font-size: 1.1rem; text-decoration: none; display: inline-block; margin-bottom: 10px; }
    .product-price-large { font-size: 2rem; font-weight: bold; margin: 20px 0; }
    .product-price-large .old-price { font-size: 1.2rem; color: #999; text-decoration: line-through; margin-left: 10px; }
    .product-desc { line-height: 1.6; color: #555; margin-bottom: 30px; }
    .stock-status { margin-bottom: 20px; font-weight: bold; }
    .in-stock { color: #28a745; }
    .out-stock { color: #dc3545; }
    .actions { display: flex; gap: 10px; margin-top: 20px; }
    .btn-add-cart, .btn-wishlist { padding: 12px 24px; border: none; border-radius: 4px; cursor: pointer; font-size: 1.1rem; }
    .btn-add-cart { background: #333; color: #fff; flex: 1; }
    .btn-add-cart:hover { background: #555; }
    .btn-add-cart:disabled { background: #ccc; cursor: not-allowed; }
    .btn-wishlist { background: #fff; border: 1px solid #ccc; color: #333; }
    .btn-wishlist.active { color: #dc3545; border-color: #dc3545; }
    .btn-wishlist:hover { background: #f8f9fa; }
    .qty-selector { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; }
    .qty-selector input { width: 60px; padding: 10px; border: 1px solid #ccc; border-radius: 4px; text-align: center; }
</style>
</head>
<body>
<?php include '../includes/header.php'; ?>

<main class="product-details">
    <div class="product-image-large">
        <?php if ($product['is_sale']): ?>
            <span style="position: absolute; top: 20px; left: 20px; background: #dc3545; color: white; padding: 5px 10px; border-radius: 4px; font-size: 1rem; font-weight: bold;">Sale</span>
        <?php elseif ($product['is_new']): ?>
            <span style="position: absolute; top: 20px; left: 20px; background: #007bff; color: white; padding: 5px 10px; border-radius: 4px; font-size: 1rem; font-weight: bold;">New</span>
        <?php endif; ?>
        <?php if (!empty($product['image'])): ?>
            <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" style="max-width: 100%; max-height: 400px; object-fit: contain;">
        <?php else: ?>
            <i class="fas <?= htmlspecialchars($product['icon'] ?? 'fa-box') ?>"></i>
        <?php endif; ?>
    </div>
    
    <div class="product-info-large">
        <a href="<?= BASE_URL ?>pages/shop.php?cat=<?= urlencode($product['category_slug']) ?>" class="product-category"><?= htmlspecialchars($product['category_name']) ?></a>
        <h1><?= htmlspecialchars($product['name']) ?></h1>
        
        <div>
            <?= render_stars($product['rating_avg']) ?>
            <span>(<?= $product['review_count'] ?> reviews)</span>
        </div>

        <div class="product-price-large">
            $<?= number_format($product['price'], 2) ?>
            <?php if ($product['old_price']): ?>
                <span class="old-price">$<?= number_format($product['old_price'], 2) ?></span>
            <?php endif; ?>
        </div>

        <p class="product-desc"><?= nl2br(htmlspecialchars($product['description'])) ?></p>

        <div class="stock-status <?= $product['stock_qty'] > 0 ? 'in-stock' : 'out-stock' ?>">
            <?= $product['stock_qty'] > 0 ? 'In Stock (' . $product['stock_qty'] . ' available)' : 'Out of Stock' ?>
        </div>

        <form action="<?= BASE_URL ?>user/cart.php" method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="add_to_cart" value="1">
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            
            <?php if ($product['stock_qty'] > 0): ?>
            <div class="qty-selector">
                <label>Quantity:</label>
                <input type="number" name="qty" value="1" min="1" max="<?= $product['stock_qty'] ?>">
            </div>
            <?php endif; ?>

            <div class="actions">
                <button type="submit" class="btn-add-cart" <?= $product['stock_qty'] == 0 ? 'disabled' : '' ?>>
                    <i class="fas fa-shopping-cart"></i> <?= $product['stock_qty'] > 0 ? 'Add to Cart' : 'Out of Stock' ?>
                </button>
            </div>
        </form>

        <?php if ($user_id): ?>
        <form action="product.php?id=<?= $id ?>" method="POST" style="margin-top: 10px;">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            <button type="submit" name="toggle_wishlist" value="1" class="btn-wishlist <?= $in_wishlist ? 'active' : '' ?>">
                <i class="<?= $in_wishlist ? 'fas' : 'far' ?> fa-heart"></i> <?= $in_wishlist ? 'Remove from Wishlist' : 'Add to Wishlist' ?>
            </button>
        </form>
        <?php endif; ?>

    </div>
</main>

<?php
// Fetch related products
$stmt = $pdo->prepare("
    SELECT * FROM products 
    WHERE category_id = :cat_id AND id != :id 
    ORDER BY RAND() LIMIT 4
");
$stmt->execute(['cat_id' => $product['category_id'], 'id' => $id]);
$related = $stmt->fetchAll();

if (!empty($related)):
?>
<section class="featured" id="related-products" style="max-width: 1200px; margin: 40px auto; padding: 20px;">
    <div class="featured-header">
        <h2>Related Products</h2>
    </div>
    <div class="products-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 20px;">
        <?php foreach ($related as $rel): ?>
            <div class="product-card" style="border: 1px solid #eee; border-radius: 8px; padding: 15px; text-align: center; position: relative;">
                <?php if ($rel['is_sale']): ?>
                    <span style="position:absolute; top:10px; left:10px; background:#dc3545; color:#fff; padding:2px 8px; border-radius:4px; font-size:0.8rem;">Sale</span>
                <?php endif; ?>
                <div class="product-image" style="margin-bottom: 15px;">
                    <a href="<?= BASE_URL ?>pages/product.php?id=<?= $rel['id'] ?>" style="color: inherit; text-decoration: none;">
                        <i class="fas <?= htmlspecialchars($rel['icon']) ?>" style="font-size: 3rem; color:#555;"></i>
                    </a>
                </div>
                <h3><a href="<?= BASE_URL ?>pages/product.php?id=<?= $rel['id'] ?>" style="text-decoration:none; color:#333; font-size:1.1rem;"><?= htmlspecialchars($rel['name']) ?></a></h3>
                <div style="margin-top: 10px; font-weight: bold; color: #e91e63;">
                    $<?= number_format($rel['price'], 2) ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>



