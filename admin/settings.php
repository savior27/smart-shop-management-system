<?php
require_once __DIR__ . '/includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf_token($_POST['csrf_token'] ?? '');
    
    $store_name = trim($_POST['store_name'] ?? '');
    $contact_email = trim($_POST['contact_email'] ?? '');
    $tax_rate = (float)($_POST['tax_rate'] ?? 0);
    $shipping_flat_rate = (float)($_POST['shipping_flat_rate'] ?? 0);
    
    if ($tax_rate < 0 || $tax_rate > 100) {
        set_flash_message('error', 'Tax rate must be between 0 and 100.');
    } elseif (!filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
        set_flash_message('error', 'Invalid email address.');
    } else {
        $stmt = $pdo->prepare("INSERT INTO settings (id, store_name, contact_email, tax_rate, shipping_flat_rate) 
                               VALUES (1, ?, ?, ?, ?) 
                               ON DUPLICATE KEY UPDATE store_name=VALUES(store_name), contact_email=VALUES(contact_email), tax_rate=VALUES(tax_rate), shipping_flat_rate=VALUES(shipping_flat_rate)");
        $stmt->execute([$store_name, $contact_email, $tax_rate, $shipping_flat_rate]);
        set_flash_message('success', 'Settings saved successfully.');
        header("Location: settings.php");
        exit;
    }
}

$settings = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetch();
if (!$settings) {
    $settings = ['store_name' => 'E-Shop', 'contact_email' => 'support@e-shop.com', 'tax_rate' => 15.00, 'shipping_flat_rate' => 9.99];
}
?>
<?php $page_title = 'Settings'; require_once __DIR__ . '/includes/admin_header.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>

    <link rel="stylesheet" href="../assets/css/base.css?v=3">
</head>
<body>
      <div class="admin-form-card" style="margin: 0 auto;">
        <h3 style="margin-bottom: 24px; font-size: 20px; color: var(--c-text-main);">General Store Settings</h3>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
            <div class="form-group">
                <label class="form-label">Store Name</label>
                <input type="text" name="store_name" class="form-input" value="<?= htmlspecialchars($settings['store_name']) ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Contact Email</label>
                <input type="email" name="contact_email" class="form-input" value="<?= htmlspecialchars($settings['contact_email']) ?>" required>
            </div>
            <div style="display:flex; gap:20px;">
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Tax Rate (%)</label>
                    <input type="number" step="0.01" name="tax_rate" class="form-input" value="<?= htmlspecialchars($settings['tax_rate']) ?>" required min="0" max="100">
                </div>
                <div class="form-group" style="flex:1;">
                    <label class="form-label">Shipping Flat Rate ($)</label>
                    <input type="number" step="0.01" name="shipping_flat_rate" class="form-input" value="<?= htmlspecialchars($settings['shipping_flat_rate']) ?>" required min="0">
                </div>
            </div>
            <div style="margin-top: 20px;">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
            </div>
        </form>
    </div>

</body>
</html>
  
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
