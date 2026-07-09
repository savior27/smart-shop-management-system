<?php
require_once __DIR__ . '/includes/bootstrap.php';

$id = $_GET['id'] ?? null;
$category = [
    'name' => '', 'slug' => '', 'icon' => ''
];
$errors = [];

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $category = $stmt->fetch() ?: $category;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token($_POST['csrf_token'] ?? '');

    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $icon = trim($_POST['icon'] ?? '');

    if (empty($name)) $errors[] = "Name is required.";
    if (empty($slug)) $errors[] = "Slug is required.";
    if (empty($icon)) $errors[] = "Icon is required.";

    // Check slug uniqueness
    $stmt = $pdo->prepare("SELECT id FROM categories WHERE slug = ? AND id != ?");
    $stmt->execute([$slug, $id ?? 0]);
    if ($stmt->fetchColumn()) {
        $errors[] = "Slug must be unique.";
    }

    if (empty($errors)) {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE categories SET name=?, slug=?, icon=? WHERE id=?");
            $stmt->execute([$name, $slug, $icon, $id]);
            set_flash_message('success', 'Category updated successfully.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO categories (name, slug, icon) VALUES (?, ?, ?)");
            $stmt->execute([$name, $slug, $icon]);
            set_flash_message('success', 'Category added successfully.');
        }
        header("Location: categories.php");
        exit;
    } else {
        $category = array_merge($category, $_POST);
    }
}

$page_title = $id ? 'Edit Category' : 'Add Category';
require_once __DIR__ . '/includes/admin_header.php';
?>

<h2><?= $id ? 'Edit Category' : 'Add New Category' ?></h2>

<div class="card">
    <?php if (!empty($errors)): ?>
        <div class="alert" style="color: #721c24; background-color: #f8d7da; padding: 15px; margin-bottom: 20px; border-radius: 4px;">
            <?php foreach ($errors as $err) echo "<div>" . htmlspecialchars($err) . "</div>"; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
        
        <div class="form-group">
            <label>Name</label>
            <input type="text" id="cat_name" name="name" value="<?= htmlspecialchars($category['name'] ?? '') ?>" required>
        </div>
        
        <div class="form-group">
            <label>Slug</label>
            <input type="text" id="cat_slug" name="slug" value="<?= htmlspecialchars($category['slug'] ?? '') ?>" required>
            <small style="color:#666;">URL-friendly string. Auto-generated from name if left empty.</small>
        </div>
        
        <div class="form-group">
            <label>Font Awesome Icon Class</label>
            <div style="display:flex; align-items:center; gap: 10px;">
                <input type="text" id="cat_icon" name="icon" value="<?= htmlspecialchars($category['icon'] ?? '') ?>" required placeholder="e.g. fa-desktop">
                <div style="font-size: 24px; width: 40px; text-align: center;">
                    <i id="icon_preview" class="fas <?= htmlspecialchars($category['icon'] ?? 'fa-question') ?>"></i>
                </div>
            </div>
            <small style="color:#666;">Enter a valid Font Awesome class (e.g. fa-shoe-prints).</small>
        </div>

        <button type="submit" class="btn"><?= $id ? 'Update Category' : 'Add Category' ?></button>
        <a href="categories.php" class="btn btn-danger" style="text-decoration: none; display: inline-block;">Cancel</a>
    </form>
</div>

<script>
document.getElementById('cat_name').addEventListener('input', function() {
    let name = this.value;
    let slugField = document.getElementById('cat_slug');
    // Only auto-generate if we are not editing an existing slug, or if it matches what would be generated
    // Actually, simple approach: always auto-fill if user types, but user can override. 
    // If they manually focus out, don't overwrite if not empty? 
    // A simple approach is just replace slug when name changes IF the form is empty, 
    // or just always slugify the name in realtime unless the user edited it.
    // We'll just aggressively slugify for simplicity:
    if (!document.getElementById('cat_slug').hasAttribute('data-manually-edited')) {
        let slug = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
        slugField.value = slug;
    }
});

document.getElementById('cat_slug').addEventListener('input', function() {
    this.setAttribute('data-manually-edited', 'true');
});

document.getElementById('cat_icon').addEventListener('input', function() {
    let iconClass = this.value.trim();
    if (iconClass) {
        document.getElementById('icon_preview').className = 'fas ' + iconClass;
    } else {
        document.getElementById('icon_preview').className = 'fas fa-question';
    }
});
</script>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
