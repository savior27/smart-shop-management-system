<?php
// deals.php
require_once '../config/db.php';

// Fetch products
$sql = "
    SELECT p.*, c.name AS category_name, c.slug AS category_slug 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.is_sale = 1 AND p.old_price IS NOT NULL
    ORDER BY p.id DESC
";
$stmt = $pdo->query($sql);
$products = $stmt->fetchAll();

// Fetch all categories for sidebar/header
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$all_categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Deals - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/home.css?v=3">
<style>
    .empty-state { text-align: center; padding: 50px; font-size: 1.2rem; color: #666; }
</style>
</head>
<body>
<?php include '../includes/header.php'; ?>

<!-- ===== Categories Section ===== -->
<section class="categories">
    <a href="<?= BASE_URL ?>pages/shop.php" class="category-item">
        <div class="category-icon">
            <i class="fas fa-th-large"></i>
        </div>
        <span>All Categories</span>
    </a>
    <?php foreach ($all_categories as $c): ?>
        <a href="<?= BASE_URL ?>pages/shop.php?cat=<?= urlencode($c['slug']) ?>"
           class="category-item">
            <div class="category-icon">
                <i class="fas <?= htmlspecialchars($c['icon']) ?>"></i>
            </div>
            <span><?= htmlspecialchars($c['name']) ?></span>
        </a>
    <?php endforeach; ?>
</section>

<!-- ===== Products Section ===== -->
<section class="featured" id="products">
    <div class="featured-header">
        <h2>🔥 Special Deals</h2>
    </div>

    <?php if (empty($products)): ?>
        <div class="empty-state">
            No deals available at the moment. Please check back later!
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <span class="product-badge sale">Sale</span>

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
                        <p class="product-category"><?= htmlspecialchars($product['category_name']) ?></p>

                        <div class="product-rating">
                            <?= render_stars($product['rating_avg']) ?>
                            <span>(<?= $product['review_count'] ?>)</span>
                        </div>

                        <div class="product-footer">
                            <div class="product-price">
                                $<?= number_format($product['price'], 2) ?>
                                <?php if ($product['old_price']): ?>
                                    <span class="old-price">$<?= number_format($product['old_price'], 2) ?></span>
                                <?php endif; ?>
                            </div>
                            <form action="<?= BASE_URL ?>user/cart.php" method="POST" style="margin:0;">
                                <?= csrf_field() ?>
                                <input type="hidden" name="add_to_cart" value="1">
                                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                                <input type="hidden" name="qty" value="1">
                                <button type="submit" class="add-to-cart" title="Add to cart">
                                    <i class="fas fa-shopping-cart"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php include '../includes/footer.php'; ?>



