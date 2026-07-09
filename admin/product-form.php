<?php
require_once __DIR__ . '/includes/bootstrap.php';

$id = $_GET['id'] ?? null;
$product = [
    'name' => '', 'description' => '', 'price' => '', 'old_price' => '', 
    'category_id' => '', 'stock_qty' => '', 'is_new' => 0, 'is_sale' => 0, 'image' => ''
];
$errors = [];

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch() ?: $product;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token($_POST['csrf_token'] ?? '');

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $old_price = !empty($_POST['old_price']) ? (float)$_POST['old_price'] : null;
    $category_id = (int)($_POST['category_id'] ?? 0);
    $stock_qty = (int)($_POST['stock_qty'] ?? 0);
    $is_new = isset($_POST['is_new']) ? 1 : 0;
    $is_sale = isset($_POST['is_sale']) ? 1 : 0;
    $imagePath = $product['image']; // default to existing

    if (empty($name)) $errors[] = "Name is required.";
    if ($price <= 0) $errors[] = "Price must be greater than 0.";
    if ($stock_qty < 0) $errors[] = "Stock quantity cannot be negative.";
    
    // Check category exists
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE id = ?");
    $stmt->execute([$category_id]);
    if (!$stmt->fetchColumn()) {
        $errors[] = "Invalid category.";
    }

    // Handle Image Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];

        if ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = "Image must be less than 2MB.";
        } elseif (!in_array($ext, $allowedExts) || !in_array($mime, $allowedMimes)) {
            $errors[] = "Only JPG, PNG, and WEBP images are allowed.";
        } else {
            $uploadDir = __DIR__ . '/../assets/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $filename = uniqid('prod_') . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
                $imagePath = 'assets/uploads/' . $filename;
            } else {
                $errors[] = "Failed to save image.";
            }
        }
    }

    if (empty($errors)) {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE products SET name=?, description=?, price=?, old_price=?, category_id=?, stock_qty=?, is_new=?, is_sale=?, image=? WHERE id=?");
            $stmt->execute([$name, $description, $price, $old_price, $category_id, $stock_qty, $is_new, $is_sale, $imagePath, $id]);
            set_flash_message('success', 'Product updated successfully.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (name, description, price, old_price, category_id, stock_qty, is_new, is_sale, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $price, $old_price, $category_id, $stock_qty, $is_new, $is_sale, $imagePath]);
            set_flash_message('success', 'Product added successfully.');
        }
        header("Location: products.php");
        exit;
    } else {
        // preserve input on error
        $product = array_merge($product, $_POST);
        $product['image'] = $imagePath;
    }
}

$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
$page_title = $id ? 'Edit Product' : 'Add Product';
require_once __DIR__ . '/includes/admin_header.php';
?>

<h2><?= $id ? 'Edit Product' : 'Add New Product' ?></h2>

<div class="card">
    <?php if (!empty($errors)): ?>
        <div class="alert" style="color: #721c24; background-color: #f8d7da; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
            <?php foreach ($errors as $err) echo "<div>" . htmlspecialchars($err) . "</div>"; ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
        
        <div class="form-group">
            <label>Name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($product['name'] ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="4"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
        </div>
        
        <div style="display: flex; gap: 20px;">
            <div class="form-group" style="flex: 1;">
                <label>Price</label>
                <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($product['price'] ?? '') ?>" required>
            </div>
            <div class="form-group" style="flex: 1;">
                <label>Old Price (Optional)</label>
                <input type="number" step="0.01" name="old_price" value="<?= htmlspecialchars($product['old_price'] ?? '') ?>">
            </div>
        </div>

        <div style="display: flex; gap: 20px;">
            <div class="form-group" style="flex: 1;">
                <label>Category</label>
                <select name="category_id" required>
                    <option value="">Select Category...</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ($product['category_id'] == $cat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="flex: 1;">
                <label>Stock Quantity</label>
                <input type="number" name="stock_qty" value="<?= htmlspecialchars($product['stock_qty'] ?? 0) ?>" required min="0">
            </div>
        </div>

        <div class="form-group">
            <label>Product Image</label>
            <?php if (!empty($product['image'])): ?>
                <div style="margin-bottom: 10px;">
                    <img src="../<?= htmlspecialchars($product['image']) ?>" alt="Current Image" style="max-height: 100px;">
                </div>
            <?php endif; ?>
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp">
            <small style="color: #666;">Leave empty to keep current image. Max 2MB (JPG, PNG, WEBP).</small>
        </div>

        <div class="form-group">
            <label style="display: inline-flex; align-items: center; cursor: pointer; font-weight: normal; margin-right: 20px;">
                <input type="checkbox" name="is_new" value="1" <?= (!empty($product['is_new'])) ? 'checked' : '' ?> style="width: auto; margin-right: 5px;">
                Mark as "New"
            </label>
            
            <label style="display: inline-flex; align-items: center; cursor: pointer; font-weight: normal;">
                <input type="checkbox" name="is_sale" value="1" <?= (!empty($product['is_sale'])) ? 'checked' : '' ?> style="width: auto; margin-right: 5px;">
                Mark as "On Sale"
            </label>
        </div>

        <button type="submit" class="btn"><?= $id ? 'Update Product' : 'Add Product' ?></button>
        <a href="products.php" class="btn btn-danger" style="text-decoration: none; display: inline-block;">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
