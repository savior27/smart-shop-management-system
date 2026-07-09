<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Fetch key metrics
$metrics = [
    'sales' => $pdo->query("SELECT SUM(total) FROM orders WHERE status != 'cancelled'")->fetchColumn() ?: 0,
    'orders' => $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'customers' => $pdo->query("SELECT COUNT(*) FROM users WHERE is_admin = FALSE")->fetchColumn(),
    'products' => $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn()
];

// Fetch recent orders
$recent_orders = $pdo->query("SELECT o.*, u.full_name as user_name FROM orders o LEFT JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5")->fetchAll();

// Fetch low stock products
$low_stock = $pdo->query("SELECT name, stock_qty FROM products WHERE stock_qty < 10 ORDER BY stock_qty ASC")->fetchAll();

// Fetch sales by category
$sales_by_cat = $pdo->query("
    SELECT c.name, SUM(oi.line_total) as total_sales
    FROM categories c
    JOIN products p ON c.id = p.category_id
    JOIN order_items oi ON p.id = oi.product_id
    JOIN orders o ON oi.order_id = o.id
    WHERE o.status != 'cancelled'
    GROUP BY c.id
    ORDER BY total_sales DESC
")->fetchAll();

$max_sales = 0;
foreach ($sales_by_cat as $cat) {
    if ($cat['total_sales'] > $max_sales) {
        $max_sales = $cat['total_sales'];
    }
}
?>
<?php $page_title = 'Dashboard Overview'; require_once __DIR__ . '/includes/admin_header.php'; ?>
<link rel="stylesheet" href="../assets/css/base.css?v=3">
    <div class="metrics-grid">
        <div class="card metric-card">
            <h3>$<?= number_format($metrics['sales'], 2) ?></h3>
            <p>Total Sales</p>
        </div>
        <div class="card metric-card">
            <h3><?= $metrics['orders'] ?></h3>
            <p>Total Orders</p>
        </div>
        <div class="card metric-card">
            <h3><?= $metrics['customers'] ?></h3>
            <p>Total Customers</p>
        </div>
        <div class="card metric-card">
            <h3><?= $metrics['products'] ?></h3>
            <p>Products</p>
        </div>
    </div>

    <div class="dashboard-sections">
        <div class="card dashboard-section">
            <h3 style="margin-top:0; font-size: 18px; margin-bottom: 20px;">Sales by Category</h3>
            <?php if (empty($sales_by_cat)): ?>
                <p class="text-muted">No sales data available yet.</p>
            <?php else: ?>
                <div>
                    <?php foreach ($sales_by_cat as $cat): ?>
                        <?php 
                        $pct = $max_sales > 0 ? ($cat['total_sales'] / $max_sales) * 100 : 0; 
                        ?>
                        <div style="margin-bottom: 15px;">
                            <div style="display:flex; justify-content:space-between; margin-bottom:6px; font-size:14px;">
                                <span style="font-weight: 600;"><?= htmlspecialchars($cat['name']) ?></span>
                                <span>$<?= number_format($cat['total_sales'], 2) ?></span>
                            </div>
                            <div style="background:var(--c-border); border-radius:4px; height:8px; width:100%; overflow:hidden;">
                                <div style="background:var(--c-primary); width:<?= $pct ?>%; height:100%; border-radius:4px;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="card dashboard-section" style="border-top: 4px solid var(--c-danger);">
            <h3 style="margin-top:0; font-size: 18px; margin-bottom: 20px;">Low Stock Alerts</h3>
            <?php if (empty($low_stock)): ?>
                <div class="empty-state" style="padding: 20px; border: none;">
                    <i class="fas fa-check-circle" style="color: var(--c-success); font-size: 32px; margin-bottom: 10px;"></i>
                    <p style="margin:0;">All products are well stocked.</p>
                </div>
            <?php else: ?>
                <ul style="list-style:none; padding:0; margin:0;">
                    <?php foreach ($low_stock as $item): ?>
                        <li style="padding: 12px 0; border-bottom: 1px solid var(--c-border); display:flex; justify-content:space-between; align-items: center;">
                            <span style="font-weight: 500; font-size: 14px;"><?= htmlspecialchars($item['name']) ?></span>
                            <span class="badge badge-danger"><?= $item['stock_qty'] ?> left</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>

    <h3 style="margin-bottom: 16px; font-size: 18px;">Recent Orders</h3>
    <div class="table-wrapper responsive-table">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_orders as $order): ?>
                <tr>
                    <td data-label="Order ID">#<?= htmlspecialchars($order['id']) ?></td>
                    <td data-label="Customer"><?= htmlspecialchars($order['full_name']) ?></td>
                    <td data-label="Date"><?= date('M j, Y', strtotime($order['created_at'])) ?></td>
                    <td data-label="Total">$<?= number_format($order['total'], 2) ?></td>
                    <td data-label="Status"><span class="badge badge-<?= strtolower($order['status']) ?>"><?= ucfirst($order['status']) ?></span></td>
                    <td data-label="Action"><a href="orders.php?view=<?= $order['id'] ?>" class="btn btn-secondary" style="padding: 6px 12px; min-height: 0;">View</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
