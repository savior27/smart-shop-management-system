<?php
$current_page = basename($_SERVER['SCRIPT_NAME']);
$admin_initial = strtoupper(substr(get_admin_user_name(), 0, 1));
?>
<div class="admin-sidebar" id="admin-sidebar">
    <div class="admin-sidebar-header">
        <a href="dashboard.php" class="logo"><i class="fas fa-shopping-bag"></i> E-Shop<br><span style="font-size:12px; font-weight:400; color:#a3aed1;">Admin Panel</span></a>
        <button id="admin-sidebar-close"><i class="fas fa-times"></i></button>
    </div>
    <nav class="admin-sidebar-nav">
        <a href="dashboard.php" class="<?= $current_page == 'dashboard.php' ? 'active' : '' ?>"><i class="fas fa-home"></i> Dashboard</a>
        <a href="orders.php" class="<?= $current_page == 'orders.php' ? 'active' : '' ?>"><i class="fas fa-shopping-cart"></i> Orders</a>
        <a href="products.php" class="<?= in_array($current_page, ['products.php', 'product-form.php']) ? 'active' : '' ?>"><i class="fas fa-box"></i> Products</a>
        <a href="categories.php" class="<?= in_array($current_page, ['categories.php', 'category-form.php']) ? 'active' : '' ?>"><i class="fas fa-tags"></i> Categories</a>
        <a href="customers.php" class="<?= $current_page == 'customers.php' ? 'active' : '' ?>"><i class="fas fa-users"></i> Customers</a>
        <a href="settings.php" class="<?= $current_page == 'settings.php' ? 'active' : '' ?>"><i class="fas fa-cog"></i> Settings</a>
    </nav>
    <div class="admin-sidebar-profile">
        <div class="admin-profile-info">
            <div class="admin-avatar blue"><?= $admin_initial ?></div>
            <div class="admin-profile-text">
                <span class="admin-profile-name"><?= htmlspecialchars(get_admin_user_name()) ?></span>
                <span class="admin-profile-email"><?= htmlspecialchars(get_admin_user_email()) ?></span>
            </div>
        </div>
        <a href="logout.php" class="admin-logout-btn" title="Sign Out"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</div>
