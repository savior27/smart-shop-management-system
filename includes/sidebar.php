<?php // includes/sidebar.php ?>
<!-- Sidebar Overlay -->
<div class="sidebar-overlay" id="sidebar-overlay"></div>

<nav id="main-nav" class="sidebar-nav">
    <div class="sidebar-header">
        <h2>Menu</h2>
        <button id="sidebar-close"><i class="fas fa-times"></i></button>
    </div>
    <ul>
        <li><a href="<?= BASE_URL ?>pages/home.php"><i class="fas fa-home"></i> Home</a></li>
        <li><a href="<?= BASE_URL ?>pages/shop.php"><i class="fas fa-shopping-cart"></i> Shop</a></li>
        <li><a href="<?= BASE_URL ?>pages/categories.php"><i class="fas fa-tags"></i> Categories</a></li>
        <li><a href="<?= BASE_URL ?>pages/deals.php"><i class="fas fa-fire"></i> Deals</a></li>
        <li><a href="<?= BASE_URL ?>pages/about.php"><i class="fas fa-info-circle"></i> About Us</a></li>
    </ul>
</nav>
