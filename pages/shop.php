<?php
// shop.php
require_once '../config/db.php';

// Pagination setup
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 12;
$offset = ($page - 1) * $per_page;

$where = [];
$params = [];

// Filter by Category
$cat_slug = $_GET['cat'] ?? '';
$category_id = null;
if ($cat_slug) {
    $stmt = $pdo->prepare("SELECT id, name FROM categories WHERE slug = :slug");
    $stmt->execute(['slug' => $cat_slug]);
    $cat = $stmt->fetch();
    if ($cat) {
        $category_id = $cat['id'];
        $where[] = "p.category_id = :cat_id";
        $params['cat_id'] = $category_id;
    }
}

// Filter by Search query
$q = $_GET['q'] ?? '';
if ($q) {
    $where[] = "p.name LIKE :q";
    $params['q'] = "%" . $q . "%";
}

$where_sql = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";

// Get total for pagination
$stmt = $pdo->prepare("SELECT COUNT(*) FROM products p $where_sql");
$stmt->execute($params);
$total_products = $stmt->fetchColumn();
$total_pages = ceil($total_products / $per_page);

// Fetch products
$sql = "
    SELECT p.*, c.name AS category_name, c.slug AS category_slug 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    $where_sql 
    ORDER BY p.id DESC 
    LIMIT $per_page OFFSET $offset
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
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
<title>Shop - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/home.css?v=3">
<style>
    .pagination { display: flex; justify-content: center; margin-top: 2rem; gap: 10px; }
    .pagination a { padding: 8px 12px; background: #eee; border-radius: 4px; text-decoration: none; color: #333; }
    .pagination a.active { background: #333; color: #fff; }
    .empty-state { text-align: center; padding: 50px; font-size: 1.2rem; color: #666; }
</style>
</head>
<body>
<?php include '../includes/header.php'; ?>

<!-- ===== Categories Section ===== -->
<section class="categories">
    <a href="<?= BASE_URL ?>pages/shop.php" class="category-item <?= empty($cat_slug) ? 'active' : '' ?>">
        <div class="category-icon">
            <i class="fas fa-th-large"></i>
        </div>
        <span>All Categories</span>
    </a>
    <?php foreach ($all_categories as $c): ?>
        <a href="<?= BASE_URL ?>pages/shop.php?cat=<?= urlencode($c['slug']) ?>"
           class="category-item <?= ($cat_slug === $c['slug']) ? 'active' : '' ?>">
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
        <h2>
            <?php if ($q): ?>
                Search results for "<?= htmlspecialchars($q) ?>"
            <?php elseif ($category_id && isset($cat['name'])): ?>
                <?= htmlspecialchars($cat['name']) ?>
            <?php else: ?>
                All Products
            <?php endif; ?>
        </h2>
    </div>

    <?php if (empty($products)): ?>
        <div class="empty-state">
            No products found matching your criteria.
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <?php if ($product['is_sale']): ?>
                        <span class="product-badge sale">Sale</span>
                    <?php elseif ($product['is_new']): ?>
                        <span class="product-badge new">New</span>
                    <?php endif; ?>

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

        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                    <?php 
                        $params = $_GET;
                        $params['page'] = $i;
                        $qs = http_build_query($params);
                    ?>
                    <a href="?<?= $qs ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>

<?php include '../includes/footer.php'; ?>



