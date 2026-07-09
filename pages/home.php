<?php
// home.php
require_once '../config/db.php';

// Fetch categories
$stmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $stmt->fetchAll();

// Fetch featured products (for home page, maybe top 6 by rating)
$stmt = $pdo->query("SELECT * FROM products ORDER BY rating_avg DESC LIMIT 6");
$products = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>E-Shop - Home</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/home.css?v=3">
</head>
<body>
<?php include '../includes/header.php'; ?>

<!-- ===== Hero Section ===== -->
<section class="hero">
    <div class="hero-left">
        <span class="badge">Best Quality Products</span>
        <h1>Premium products <span>for everyday life</span></h1>
        <p>Discover our exclusive collection of electronics, clothing, and home essentials. Fast shipping and secure payments guaranteed.</p>

        <div class="hero-buttons">
            <a href="#products" class="btn-primary">Shop Now <i class="fas fa-arrow-right"></i></a>
            <a href="<?= BASE_URL ?>pages/deals.php" class="btn-secondary">Explore Deals</a>
        </div>

        <div class="hero-features">
            <div class="hero-feature">
                <i class="fas fa-truck"></i>
                <div>
                    <strong>Free Shipping</strong>
                    <span>On orders over $50</span>
                </div>
            </div>
            <div class="hero-feature">
                <i class="fas fa-briefcase"></i>
                <div>
                    <strong>Secure Payment</strong>
                    <span>100% protected</span>
                </div>
            </div>
            <div class="hero-feature">
                <i class="fas fa-clock"></i>
                <div>
                    <strong>24/7 Support</strong>
                    <span>Always here to help</span>
                </div>
            </div>
        </div>
    </div>

    <div class="hero-right">
        <i class="fas fa-headphones product-icon icon-1"></i>
        <i class="fas fa-mobile-screen-button product-icon icon-2"></i>
        <i class="fas fa-clock product-icon icon-3"></i>
    </div>
</section>

<!-- ===== Categories Section ===== -->
<section class="categories">
    <a href="<?= BASE_URL ?>pages/shop.php" class="category-item active">
        <div class="category-icon">
            <i class="fas fa-th-large"></i>
        </div>
        <span>All Categories</span>
    </a>
    <?php foreach ($categories as $cat): ?>
        <a href="<?= BASE_URL ?>pages/shop.php?cat=<?php echo urlencode($cat['slug']); ?>"
           class="category-item">
            <div class="category-icon">
                <i class="fas <?php echo htmlspecialchars($cat['icon']); ?>"></i>
            </div>
            <span><?php echo htmlspecialchars($cat['name']); ?></span>
        </a>
    <?php endforeach; ?>
</section>

<!-- ===== Featured Products Section ===== -->
<section class="featured" id="products">
    <div class="featured-header">
        <h2><i class="fas fa-sparkles"></i> Featured Products</h2>
        <a href="<?= BASE_URL ?>pages/shop.php" class="view-all">View All Products <i class="fas fa-arrow-right"></i></a>
    </div>

    <div class="products-grid">
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <?php if ($product['is_sale']): ?>
                    <span class="product-badge sale">Sale</span>
                <?php elseif ($product['is_new']): ?>
                    <span class="product-badge new">New</span>
                <?php endif; ?>

                <div class="product-image">
                    <a href="<?= BASE_URL ?>pages/product.php?id=<?= $product['id'] ?>" style="color: inherit;">
                        <i class="fas <?php echo htmlspecialchars($product['icon']); ?>" style="font-size: 3rem;"></i>
                    </a>
                </div>

                <div class="product-info">
                    <h3><a href="<?= BASE_URL ?>pages/product.php?id=<?= $product['id'] ?>" style="text-decoration:none; color:inherit;"><?php echo htmlspecialchars($product['name']); ?></a></h3>
                    <p class="product-category">
                        <?php 
                        // Find category name
                        $catName = 'Unknown';
                        foreach($categories as $c) {
                            if($c['id'] == $product['category_id']) { $catName = $c['name']; break; }
                        }
                        echo htmlspecialchars($catName); 
                        ?>
                    </p>

                    <div class="product-rating">
                        <?php echo render_stars($product['rating_avg']); ?>
                        <span>(<?php echo $product['review_count']; ?>)</span>
                    </div>

                    <div class="product-footer">
                        <div class="product-price">
                            $<?php echo number_format($product['price'], 2); ?>
                            <?php if ($product['old_price']): ?>
                                <span class="old-price">$<?php echo number_format($product['old_price'], 2); ?></span>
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
</section>

<?php include '../includes/footer.php'; ?>



