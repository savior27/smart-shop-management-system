<?php
// categories.php
require_once '../config/db.php';

$stmt = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count 
    FROM categories c 
    LEFT JOIN products p ON p.category_id = c.id 
    GROUP BY c.id
    ORDER BY c.name ASC
");
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Categories - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/categories.css?v=3">
</head>
<body>
<?php include '../includes/header.php'; ?>

<main class="categories-page">
    <div class="page-heading">
        <h1>All Categories</h1>
        <p>Browse products by category</p>
    </div>

    <div class="category-grid">
        <?php foreach ($categories as $cat): ?>
           <a href="<?= BASE_URL ?>pages/shop.php?cat=<?= urlencode($cat['slug']) ?>" class="category-card">
                <div class="cat-icon" style="font-size: 2rem; margin-bottom: 10px;">
                    <i class="fas <?= htmlspecialchars($cat['icon']) ?>"></i>
                </div>
                <h3><?= htmlspecialchars($cat['name']) ?></h3>
                <p><?= $cat['product_count'] ?> products</p>
            </a>
        <?php endforeach; ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>



