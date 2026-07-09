<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Delete category (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'])) {
    validate_csrf_token($_POST['csrf_token'] ?? '');
    $del_id = (int) ($_POST['delete_id'] ?? 0);

    if ($del_id > 0) {
        $check = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $check->execute([$del_id]);
        if ($check->fetchColumn() > 0) {
            set_flash_message('error', 'Cannot delete category because it contains products. Reassign them first.');
        } else {
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$del_id]);
            set_flash_message('success', 'Category deleted successfully.');
        }
    }
    header("Location: categories.php");
    exit;
}

$search = $_GET['search'] ?? '';
if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT c.*, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        WHERE c.name LIKE ?
        GROUP BY c.id 
        ORDER BY c.name ASC
    ");
    $stmt->execute(['%' . $search . '%']);
    $categories = $stmt->fetchAll();
} else {
    $categories = $pdo->query("
        SELECT c.*, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON c.id = p.category_id 
        GROUP BY c.id 
        ORDER BY c.name ASC
    ")->fetchAll();
}

$total_categories = count($categories);
$total_products_in_categories = 0;
foreach($categories as $c) {
    $total_products_in_categories += $c['product_count'];
}
?>
<?php $page_title = 'Categories'; require_once __DIR__ . '/includes/admin_header.php'; ?>
    <div class="metrics-grid">
        <div class="metric-card" style="min-width: 200px;">
            <div class="metric-header">
                <div class="metric-icon blue"><i class="fas fa-tags"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Total Categories</span>
                    <span class="metric-value"><?= $total_categories ?></span>
                </div>
            </div>
        </div>
        <div class="metric-card" style="min-width: 200px;">
            <div class="metric-header">
                <div class="metric-icon purple"><i class="fas fa-box-open"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Categorized Products</span>
                    <span class="metric-value"><?= $total_products_in_categories ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="admin-table-card table-wrapper">
        <div class="table-header-row">
            <div class="table-header-title">
                <h3>Categories</h3>
                <p>Manage product categories</p>
            </div>
            <div class="table-actions">
                <form method="GET" style="display:flex; gap:10px; align-items:center;">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Search categories..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    </div>
                    <button type="submit" class="btn btn-filter"><i class="fas fa-search"></i> Search</button>
                    <?php if(!empty($_GET['search'])): ?>
                        <a href="categories.php" class="btn btn-secondary" style="padding: 8px 16px;">Reset</a>
                    <?php endif; ?>
                </form>
                <a href="category-form.php" class="btn btn-primary"><i class="fas fa-plus"></i> Add Category</a>
            </div>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Icon</th>
                    <th>Name</th>
                    <th>Slug</th>
                    <th>Products</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($categories as $c): ?>
                <tr>
                    <td data-label="ID"><?= $c['id'] ?></td>
                    <td data-label="Icon">
                        <div style="width:40px; height:40px; background:#f4f7fe; border-radius:8px; display:flex; align-items:center; justify-content:center; color:var(--c-primary); font-size:18px;">
                            <i class="fas <?= htmlspecialchars($c['icon']) ?>"></i>
                        </div>
                    </td>
                    <td data-label="Name">
                        <span style="font-weight:700; color:var(--c-text-main); font-size:14px;"><?= htmlspecialchars($c['name']) ?></span>
                    </td>
                    <td data-label="Slug">
                        <span style="color:var(--c-text-muted); font-size:13px;"><?= htmlspecialchars($c['slug']) ?></span>
                    </td>
                    <td data-label="Products">
                        <span class="badge-dot-text success"><?= $c['product_count'] ?> Products</span>
                    </td>
                    <td data-label="Actions">
                        <div style="display:flex; gap:8px;">
                            <a href="category-form.php?id=<?= $c['id'] ?>" class="btn-icon"><i class="far fa-edit"></i></a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Are you sure you want to delete this category?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="delete_id" value="<?= $c['id'] ?>">
                                <button type="submit" name="delete_category" class="btn-icon danger"><i class="far fa-trash-alt"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="pagination-area">
            <div class="pagination-info">
                Showing 1 to <?= count($categories) ?> of <?= count($categories) ?> categories
            </div>
            <div class="pagination-controls">
                <button class="page-btn"><i class="fas fa-chevron-left"></i></button>
                <button class="page-btn active">1</button>
                <button class="page-btn"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
