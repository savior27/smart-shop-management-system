<?php
require_once __DIR__ . '/includes/bootstrap.php';

if (isset($_POST['update_status'])) {
    validate_csrf_token($_POST['csrf_token'] ?? '');
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$_POST['status'], $_POST['order_id']]);
    set_flash_message('success', 'Order status updated.');
    header("Location: orders.php" . (isset($_GET['view']) ? "?view=" . urlencode($_GET['view']) : ""));
    exit;
}

$search = trim($_GET['search'] ?? '');
$status_filter = $_GET['filter_status'] ?? '';

$query = "SELECT * FROM orders WHERE 1=1";
$params = [];

if ($search !== '') {
    $query .= " AND (id LIKE ? OR full_name LIKE ? OR email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($status_filter !== '') {
    $query .= " AND status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$view_order = null;
$view_items = [];
if (isset($_GET['view'])) {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$_GET['view']]);
    $view_order = $stmt->fetch();
    if ($view_order) {
        $stmt = $pdo->prepare("SELECT oi.*, p.image FROM order_items oi LEFT JOIN products p ON oi.product_id = p.id WHERE oi.order_id = ?");
        $stmt->execute([$view_order['id']]);
        $view_items = $stmt->fetchAll();
    }
}
?>
<?php $page_title = 'Orders'; require_once __DIR__ . '/includes/admin_header.php'; ?>

<?php
// Stats
$total_orders = count($orders);
$pending_orders = 0;
$completed_orders = 0;
$total_revenue = 0;
foreach($orders as $o) {
    if ($o['status'] === 'pending' || $o['status'] === 'processing') $pending_orders++;
    if ($o['status'] === 'delivered') $completed_orders++;
    if ($o['status'] !== 'cancelled') $total_revenue += $o['total'];
}
?>

<?php if ($view_order): ?>
    <link rel="stylesheet" href="../assets/css/base.css?v=3">
<div class="admin-form-card" style="margin-bottom: 30px; max-width: 100%;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px;">
        <h2 style="font-size: 20px; color: var(--c-text-main); margin:0;">Order #<?= $view_order['id'] ?> Details</h2>
        <a href="orders.php" class="btn btn-secondary">Close View</a>
    </div>
    
    <div style="display: flex; gap: 30px; flex-wrap: wrap;">
        <div style="flex: 1; min-width: 300px;">
            <h3 style="font-size: 16px; margin-bottom: 12px; color: var(--c-primary);">Customer Info</h3>
            <div style="background: #f8fafc; padding: 16px; border-radius: var(--radius-md); border: 1px solid var(--c-border);">
                <p style="margin-bottom:8px; font-size:14px;"><strong style="color:var(--c-text-main);">Name:</strong> <span style="color:var(--c-text-muted);"><?= htmlspecialchars($view_order['full_name']) ?></span></p>
                <p style="margin-bottom:8px; font-size:14px;"><strong style="color:var(--c-text-main);">Email:</strong> <span style="color:var(--c-text-muted);"><?= htmlspecialchars($view_order['email']) ?></span></p>
                <p style="margin-bottom:8px; font-size:14px;"><strong style="color:var(--c-text-main);">Phone:</strong> <span style="color:var(--c-text-muted);"><?= htmlspecialchars($view_order['phone']) ?></span></p>
                <p style="margin-bottom:8px; font-size:14px;"><strong style="color:var(--c-text-main);">Address:</strong> <span style="color:var(--c-text-muted);"><?= htmlspecialchars($view_order['address']) ?>, <?= htmlspecialchars($view_order['city']) ?>, <?= htmlspecialchars($view_order['postal_code']) ?></span></p>
                <p style="margin-bottom:0; font-size:14px;"><strong style="color:var(--c-text-main);">Notes:</strong> <span style="color:var(--c-text-muted);"><?= nl2br(htmlspecialchars($view_order['notes'] ?? 'None')) ?></span></p>
            </div>
        </div>
        <div style="flex: 1; min-width: 300px;">
            <h3 style="font-size: 16px; margin-bottom: 12px; color: var(--c-primary);">Order Status</h3>
            <form method="POST" style="display:flex; gap:10px; align-items:center; margin-bottom:20px;">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                <input type="hidden" name="order_id" value="<?= $view_order['id'] ?>">
                <select name="status" class="form-input" style="width: auto; flex:1;">
                    <option value="pending" <?= $view_order['status']=='pending'?'selected':'' ?>>Pending</option>
                    <option value="processing" <?= $view_order['status']=='processing'?'selected':'' ?>>Processing</option>
                    <option value="shipped" <?= $view_order['status']=='shipped'?'selected':'' ?>>Shipped</option>
                    <option value="delivered" <?= $view_order['status']=='delivered'?'selected':'' ?>>Delivered</option>
                    <option value="cancelled" <?= $view_order['status']=='cancelled'?'selected':'' ?>>Cancelled</option>
                </select>
                <button type="submit" name="update_status" class="btn btn-primary">Update</button>
            </form>
            <div style="background: var(--c-primary); color: #fff; padding: 20px; border-radius: var(--radius-md);">
                <div style="display:flex; justify-content:space-between; margin-bottom:10px; font-size:14px;"><span>Subtotal:</span> <span>$<?= number_format($view_order['subtotal'], 2) ?></span></div>
                <div style="display:flex; justify-content:space-between; margin-bottom:10px; font-size:14px;"><span>Shipping:</span> <span>$<?= number_format($view_order['shipping'], 2) ?></span></div>
                <div style="display:flex; justify-content:space-between; margin-bottom:15px; font-size:14px;"><span>Tax:</span> <span>$<?= number_format($view_order['tax'], 2) ?></span></div>
                <div style="display:flex; justify-content:space-between; font-size:18px; font-weight:700; border-top:1px solid rgba(255,255,255,0.2); padding-top:15px;"><span>Total:</span> <span>$<?= number_format($view_order['total'], 2) ?></span></div>
            </div>
            
            <?php 
                $manual_methods = ['mobile_money', 'awash', 'cbe', 'abyssinia', 'dashen', 'oromia', 'hibret', 'amhara'];
                if (in_array($view_order['payment_method'], $manual_methods)): 
            ?>
            <div style="margin-top: 20px; background:#fff3cd; color:#856404; padding: 16px; border-radius: var(--radius-md); border:1px solid #ffeeba;">
                <h4 style="margin-top:0; font-size:14px;">Payment Verification</h4>
                <p style="font-size:14px; margin-bottom:8px;"><strong>Reference:</strong> <?= htmlspecialchars($view_order['payment_reference'] ?? 'N/A') ?></p>
                <?php if (!empty($view_order['payment_screenshot'])): ?>
                    <div style="margin-bottom: 10px; font-size:14px;">
                        <strong>Screenshot:</strong>
                        <button type="button" onclick="toggleScreenshot()" id="toggle-screenshot-btn" style="margin-left: 10px; padding: 4px 12px; cursor: pointer; border: 1px solid #ffeeba; border-radius: 4px; background: #fff; font-size: 12px; color:#856404;">Hide Details</button>
                    </div>
                    <div id="screenshot-container" style="display: block;">
                        <a href="../<?= htmlspecialchars($view_order['payment_screenshot']) ?>" target="_blank">
                            <img src="../<?= htmlspecialchars($view_order['payment_screenshot']) ?>" alt="Payment Receipt" style="max-width:100%; border-radius:8px;">
                        </a>
                    </div>
                    <script>
                        function toggleScreenshot() {
                            var container = document.getElementById('screenshot-container');
                            var btn = document.getElementById('toggle-screenshot-btn');
                            if (container.style.display === 'none') {
                                container.style.display = 'block';
                                btn.innerHTML = 'Hide Details';
                            } else {
                                container.style.display = 'none';
                                btn.innerHTML = 'Show Details';
                            }
                        }
                    </script>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <h3 style="margin-top: 30px; font-size: 16px; margin-bottom: 12px; color: var(--c-primary);">Order Items</h3>
    <div class="table-wrapper" style="box-shadow:none;">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width: 50px;"></th>
                    <th>Product Name</th>
                    <th>Unit Price</th>
                    <th>Quantity</th>
                    <th>Line Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($view_items as $item): ?>
                <tr>
                    <td data-label="Image">
                        <div style="width: 40px; height: 40px; border-radius: 4px; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #f8f9fa;">
                            <?php if(!empty($item['image'])): ?>
                                <img src="../<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['product_name']) ?>" style="width:100%; height:100%; object-fit:cover;">
                            <?php else: ?>
                                <i class="fas fa-image" style="color: #ccc;"></i>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td data-label="Product Name"><?= htmlspecialchars($item['product_name']) ?></td>
                    <td data-label="Unit Price">$<?= number_format($item['unit_price'], 2) ?></td>
                    <td data-label="Quantity"><?= $item['quantity'] ?></td>
                    <td data-label="Line Total"><strong>$<?= number_format($item['line_total'], 2) ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

    <div class="metrics-grid">
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon blue"><i class="fas fa-shopping-bag"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Total Orders</span>
                    <span class="metric-value"><?= $total_orders ?></span>
                </div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon orange"><i class="fas fa-clock"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Pending</span>
                    <span class="metric-value"><?= $pending_orders ?></span>
                </div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon green"><i class="fas fa-check-circle"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Completed</span>
                    <span class="metric-value"><?= $completed_orders ?></span>
                </div>
            </div>
        </div>
        <div class="metric-card">
            <div class="metric-header">
                <div class="metric-icon purple"><i class="fas fa-dollar-sign"></i></div>
                <div class="metric-info">
                    <span class="metric-title">Revenue</span>
                    <span class="metric-value">$<?= number_format($total_revenue, 2) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="admin-table-card table-wrapper">
        <div class="table-header-row">
            <div class="table-header-title">
                <h3>All Orders</h3>
                <p>Manage store orders</p>
            </div>
            <div class="table-actions">
                <form method="GET" style="display:flex; gap:10px; align-items:center;">
                    <div class="search-box">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" placeholder="Search by ID, Name, Email..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>" style="width: 250px;">
                    </div>
                    <select name="filter_status" class="form-input" style="padding: 8px; border-radius: 4px; border: 1px solid var(--c-border); width: 150px;">
                        <option value="">All Statuses</option>
                        <option value="pending" <?= ($_GET['filter_status'] ?? '') == 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="processing" <?= ($_GET['filter_status'] ?? '') == 'processing' ? 'selected' : '' ?>>Processing</option>
                        <option value="shipped" <?= ($_GET['filter_status'] ?? '') == 'shipped' ? 'selected' : '' ?>>Shipped</option>
                        <option value="delivered" <?= ($_GET['filter_status'] ?? '') == 'delivered' ? 'selected' : '' ?>>Delivered</option>
                        <option value="cancelled" <?= ($_GET['filter_status'] ?? '') == 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                    <button type="submit" class="btn btn-filter"><i class="fas fa-search"></i> Search</button>
                    <?php if(!empty($_GET['search']) || !empty($_GET['filter_status'])): ?>
                        <a href="orders.php" class="btn btn-secondary" style="padding: 8px 16px;">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Update Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td data-label="Order ID">#<?= $o['id'] ?></td>
                    <td data-label="Customer">
                        <span style="font-weight:700; color:var(--c-text-main); font-size:14px;"><?= htmlspecialchars($o['full_name']) ?></span>
                    </td>
                    <td data-label="Date">
                        <span style="color:var(--c-text-muted); font-size:14px;"><?= date('M j, Y', strtotime($o['created_at'])) ?></span>
                    </td>
                    <td data-label="Total">
                        <span style="font-weight:700;">$<?= number_format($o['total'], 2) ?></span>
                    </td>
                    <td data-label="Status">
                        <?php 
                        $status_class = [
                            'pending' => 'warning',
                            'processing' => 'purple',
                            'shipped' => 'blue',
                            'delivered' => 'success',
                            'cancelled' => 'red'
                        ][$o['status']] ?? 'neutral';
                        ?>
                        <span class="badge-dot-text <?= $status_class ?>"><?= ucfirst($o['status']) ?></span>
                    </td>
                    <td data-label="Update Status">
                        <form method="POST" style="display:flex; gap:8px; align-items:center;">
                            <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                            <select name="status" class="form-input" style="padding: 6px 12px; min-height: 32px; font-size:13px; width:120px;">
                                <option value="pending" <?= $o['status']=='pending'?'selected':'' ?>>Pending</option>
                                <option value="processing" <?= $o['status']=='processing'?'selected':'' ?>>Processing</option>
                                <option value="shipped" <?= $o['status']=='shipped'?'selected':'' ?>>Shipped</option>
                                <option value="delivered" <?= $o['status']=='delivered'?'selected':'' ?>>Delivered</option>
                                <option value="cancelled" <?= $o['status']=='cancelled'?'selected':'' ?>>Cancelled</option>
                            </select>
                            <button type="submit" name="update_status" class="btn-icon" title="Update"><i class="fas fa-check"></i></button>
                            <a href="orders.php?view=<?= $o['id'] ?>" class="btn-icon" style="background:rgba(14, 165, 233, 0.1); color:#0ea5e9;" title="View Details"><i class="far fa-eye"></i></a>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="pagination-area">
            <div class="pagination-info">
                Showing 1 to <?= count($orders) ?> of <?= count($orders) ?> orders
            </div>
            <div class="pagination-controls">
                <button class="page-btn"><i class="fas fa-chevron-left"></i></button>
                <button class="page-btn active">1</button>
                <button class="page-btn"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
