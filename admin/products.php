<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Delete product (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'])) {
    validate_csrf_token($_POST['csrf_token'] ?? '');
    $del_id = (int) ($_POST['delete_id'] ?? 0);

    if ($del_id > 0) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = ?");
        $check->execute([$del_id]);
        if ($check->fetchColumn() > 0) {
            set_flash_message('error', 'Cannot delete product because it is referenced in past orders.');
        } else {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$del_id]);
            set_flash_message('success', 'Product deleted successfully.');
        }
    }
    header("Location: products.php");
    exit;
}

$search = $_GET['search'] ?? '';
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.name LIKE ? OR p.description LIKE ? ORDER BY p.id DESC");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $products = $stmt->fetchAll();
} else {
    $products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
}

// Stats
$total_products = count($products);
$in_stock = 0;
$low_stock = 0;
foreach($products as $p) {
    if ($p['stock_qty'] > 0) $in_stock++;
    if ($p['stock_qty'] <= 5 && $p['stock_qty'] > 0) $low_stock++;
}
$categories_count = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();

?>
<?php $page_title = 'Products'; require_once __DIR__ . '/includes/admin_header.php'; ?>
<link rel="stylesheet" href="../assets/css/base.css?v=3">
    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon blue"><i class="fas fa-box"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Total Products</span>
                    <span class="metric-value"><?= $total_products ?></span>
                </div>
            </div>
            <div class="metric-footer">
                <span class="metric-desc">All products in store</span>
                <div class="metric-chart" style="background: url('data:image/svg+xml;utf8,<svg viewBox=\'0 0 100 30\' xmlns=\'http://www.w3.org/2000/svg\'><path d=\'M0,30 L20,15 L40,20 L60,5 L80,10 L100,0\' fill=\'none\' stroke=\'%234361ee\' stroke-width=\'2\'/></svg>') no-repeat right center/contain;"></div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon green"><i class="fas fa-tag"></i></div>
                <div class="metric-info">
                    <span class="metric-title">In Stock</span>
                    <span class="metric-value"><?= $in_stock ?></span>
                </div>
            </div>
            <div class="metric-footer">
                <span class="metric-desc">Products available</span>
                <div class="metric-chart" style="background: url('data:image/svg+xml;utf8,<svg viewBox=\'0 0 100 30\' xmlns=\'http://www.w3.org/2000/svg\'><path d=\'M0,30 L20,25 L40,15 L60,20 L80,5 L100,0\' fill=\'none\' stroke=\'%2310b981\' stroke-width=\'2\'/></svg>') no-repeat right center/contain;"></div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon orange"><i class="fas fa-shopping-cart"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Low Stock</span>
                    <span class="metric-value"><?= $low_stock ?></span>
                </div>
            </div>
            <div class="metric-footer">
                <span class="metric-desc">Products low in stock</span>
                <div class="metric-chart" style="background: url('data:image/svg+xml;utf8,<svg viewBox=\'0 0 100 30\' xmlns=\'http://www.w3.org/2000/svg\'><path d=\'M0,30 L20,20 L40,25 L60,10 L80,15 L100,5\' fill=\'none\' stroke=\'%23f59e0b\' stroke-width=\'2\'/></svg>') no-repeat right center/contain;"></div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon purple"><i class="fas fa-cubes"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Categories</span>
                    <span class="metric-value"><?= $categories_count ?></span>
                </div>
            </div>
            <div class="metric-footer">
                <span class="metric-desc">Product categories</span>
                <div class="metric-chart" style="background: url('data:image/svg+xml;utf8,<svg viewBox=\'0 0 100 30\' xmlns=\'http://www.w3.org/2000/svg\'><path d=\'M0,30 L20,10 L40,20 L60,5 L80,15 L100,10\' fill=\'none\' stroke=\'%238b5cf6\' stroke-width=\'2\'/></svg>') no-repeat right center/contain;"></div>
            </div>
        </div>
    </div>

    <div class="admin-table-card table-wrapper">
        <div class="table-header-row">
            <div class="table-header-title">
                <h3>Products</h3>
                <p>Manage all your products</p>
            </div>
            <div class="table-actions">
                <form method="GET" style="display:flex; gap:10px; align-items:center;">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Search products..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    </div>
                    <button type="submit" class="btn btn-filter"><i class="fas fa-search"></i> Search</button>
                    <?php if(!empty($_GET['search'])): ?>
                        <a href="products.php" class="btn btn-secondary" style="padding: 8px 16px;">Reset</a>
                    <?php endif; ?>
                </form>
                <a href="product-form.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add New Product</a>
            </div>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td data-label="ID"><?= $p['id'] ?></td>
                    <td data-label="Product">
                        <div class="product-cell">
                            <div class="product-img-placeholder">
                                <?php if(!empty($p['image'])): ?>
                                    <img src="../<?= htmlspecialchars($p['image']) ?>" alt="img" onerror="this.style.display='none'; this.parentNode.innerHTML='<i class=\'fas fa-image\'></i>'">
                                <?php else: ?>
                                    <i class="fas fa-image"></i>
                                <?php endif; ?>
                            </div>
                            <div class="product-info">
                                <span class="product-name"><?= htmlspecialchars($p['name']) ?></span>
                                <span class="product-desc"><?= htmlspecialchars(substr($p['description'], 0, 30)) ?><?= strlen($p['description']) > 30 ? '...' : '' ?></span>
                            </div>
                        </div>
                    </td>
                    <td data-label="Category">
                        <?php 
                        $cat_colors = ['Accessories' => 'blue', 'Clothing' => 'purple', 'Electronics' => 'orange', 'Shoes' => 'red'];
                        $color = $cat_colors[$p['category_name']] ?? 'blue';
                        ?>
                        <span class="badge-light <?= $color ?>"><?= htmlspecialchars($p['category_name']) ?></span>
                    </td>
                    <td data-label="Price">$<?= number_format($p['price'], 2) ?></td>
                    <td data-label="Stock"><?= $p['stock_qty'] ?></td>
                    <td data-label="Status">
                        <?php if($p['stock_qty'] > 0): ?>
                            <span class="badge-dot-text success">In Stock</span>
                        <?php else: ?>
                            <span class="badge-dot-text warning">Out of Stock</span>
                        <?php endif; ?>
                    </td>
                    <td data-label="Actions">
                        <div style="display:flex; gap:8px;">
                            <a href="product-form.php?id=<?= $p['id'] ?>" class="btn-icon"><i class="far fa-edit"></i></a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
                                <button type="submit" name="delete_product" class="btn-icon danger"><i class="far fa-trash-alt"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="pagination-area">
            <div class="pagination-info">
                Showing 1 to <?= count($products) ?> of <?= count($products) ?> products
            </div>
            <div class="pagination-controls">
                <button class="page-btn"><i class="fas fa-chevron-left"></i></button>
                <button class="page-btn active">1</button>
                <button class="page-btn"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
