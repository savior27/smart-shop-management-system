<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (isset($_POST['toggle_admin'])) {
    validate_csrf_token($_POST['csrf_token'] ?? '');
    $target_id = $_POST['user_id'];
    $new_status = $_POST['is_admin'] ? 1 : 0;
    
    if ($target_id != get_admin_user_id()) {
        $stmt = $pdo->prepare("UPDATE users SET is_admin = ? WHERE id = ?");
        $stmt->execute([$new_status, $target_id]);
        set_flash_message('success', 'Admin status updated.');
    } else {
        set_flash_message('error', 'Cannot change your own admin status.');
    }
    header("Location: customers.php");
    exit;
}

$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("
        SELECT u.*, 
               COUNT(o.id) as order_count, 
               SUM(o.total) as total_spent 
        FROM users u 
        LEFT JOIN orders o ON u.id = o.user_id 
        WHERE u.full_name LIKE ? OR u.email LIKE ?
        GROUP BY u.id 
        ORDER BY u.created_at DESC
    ");
    $stmt->execute(['%' . $search . '%', '%' . $search . '%']);
    $customers = $stmt->fetchAll();
} else {
    $customers = $pdo->query("
        SELECT u.*, 
               COUNT(o.id) as order_count, 
               SUM(o.total) as total_spent 
        FROM users u 
        LEFT JOIN orders o ON u.id = o.user_id 
        GROUP BY u.id 
        ORDER BY u.created_at DESC
    ")->fetchAll();
}
?>
<?php $page_title = 'Customers'; require_once __DIR__ . '/includes/admin_header.php'; ?>

<?php
// Stats
$total_customers = count($customers);
$new_customers = 0;
$total_revenue = 0;
$current_month = date('Y-m');
$active_customers = 0;
foreach($customers as $c) {
    if (strpos($c['created_at'], $current_month) === 0) $new_customers++;
    $total_revenue += $c['total_spent'] ?: 0;
    if ($c['order_count'] > 0) $active_customers++;
}
?>

    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon blue"><i class="fas fa-users"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Total Customers</span>
                    <span class="metric-value"><?= $total_customers ?></span>
                </div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon green"><i class="fas fa-user-plus"></i></div>
                <div class="metric-info">
                    <span class="metric-title">New This Month</span>
                    <span class="metric-value"><?= $new_customers ?></span>
                </div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon orange"><i class="fas fa-user-check"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Active Buyers</span>
                    <span class="metric-value"><?= $active_customers ?></span>
                </div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon purple"><i class="fas fa-hand-holding-usd"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Customer LTV</span>
                    <span class="metric-value">$<?= $total_customers > 0 ? number_format($total_revenue / $total_customers, 2) : '0.00' ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="admin-table-card table-wrapper">
        <div class="table-header-row">
            <div class="table-header-title">
                <h3>Customers</h3>
                <p>Manage store users and admins</p>
            </div>
            <div class="table-actions">
                <form method="GET" style="display:flex; gap:10px; align-items:center;">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Search by name/email..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" style="width: 250px;">
                    </div>
                    <button type="submit" class="btn btn-filter"><i class="fas fa-search"></i> Search</button>
                    <?php if(!empty($_GET['search'])): ?>
                        <a href="customers.php" class="btn btn-secondary" style="padding: 8px 16px;">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Contact</th>
                    <th>Orders</th>
                    <th>Total Spent</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($customers as $c): ?>
                <tr>
                    <td data-label="ID"><?= $c['id'] ?></td>
                    <td data-label="Customer">
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div class="admin-avatar blue" style="width: 32px; height: 32px; font-size: 12px;"><?= strtoupper(substr($c['full_name'], 0, 1)) ?></div>
                            <div style="display:flex; flex-direction:column;">
                                <span style="font-weight:700; color:var(--c-text-main); font-size:14px; display:flex; align-items:center; gap:6px;">
                                    <?= htmlspecialchars($c['full_name']) ?>
                                    <?php if ($c['is_admin']): ?> <span class="badge-dot-text purple" style="padding: 2px 6px; font-size:10px;">Admin</span> <?php endif; ?>
                                </span>
                            </div>
                        </div>
                    </td>
                    <td data-label="Contact">
                        <div style="display:flex; flex-direction:column; gap:4px;">
                            <span style="font-size:13px; color:var(--c-text-main);"><i class="far fa-envelope" style="color:var(--c-text-muted); width:16px;"></i> <?= htmlspecialchars($c['email']) ?></span>
                            <span style="font-size:13px; color:var(--c-text-muted);"><i class="fas fa-phone-alt" style="width:16px;"></i> <?= htmlspecialchars($c['phone'] ?? 'N/A') ?></span>
                        </div>
                    </td>
                    <td data-label="Orders"><?= $c['order_count'] ?></td>
                    <td data-label="Total Spent"><strong style="color:var(--c-text-main);">$<?= number_format($c['total_spent'] ?: 0, 2) ?></strong></td>
                    <td data-label="Joined">
                        <span style="color:var(--c-text-muted); font-size:13px;"><?= date('M j, Y', strtotime($c['created_at'])) ?></span>
                    </td>
                    <td data-label="Actions">
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                            <input type="hidden" name="user_id" value="<?= $c['id'] ?>">
                            <input type="hidden" name="is_admin" value="<?= $c['is_admin'] ? 0 : 1 ?>">
                            <button type="submit" name="toggle_admin" class="btn btn-secondary" style="padding: 6px 12px; font-size:12px; min-height:auto;" <?= $c['id'] == get_admin_user_id() ? 'disabled title="Cannot change own status"' : '' ?>>
                                <?= $c['is_admin'] ? 'Remove Admin' : 'Make Admin' ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="pagination-area">
            <div class="pagination-info">
                Showing 1 to <?= count($customers) ?> of <?= count($customers) ?> customers
            </div>
            <div class="pagination-controls">
                <button class="page-btn"><i class="fas fa-chevron-left"></i></button>
                <button class="page-btn active">1</button>
                <button class="page-btn"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
