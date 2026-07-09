<?php
// includes/header.php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';

$cart_count = get_cart_count($pdo);
?>
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/cart-animation.css?v=1">
<header class="header">
    <div class="header-left">
        <!-- Hamburger Menu Toggle -->
        <button class="hamburger-menu" id="mobile-menu-toggle" aria-label="Toggle navigation">
            <i class="fas fa-bars"></i>
        </button>
        <a href="<?= BASE_URL ?>pages/home.php" class="logo">
            <i class="fas fa-shopping-bag"></i>
            <span>E-Shop</span>
        </a>
    </div>

    <!-- Sidebar Navigation -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <div class="right-menu">
        <form action="<?= BASE_URL ?>pages/shop.php" method="GET" class="search-box">
            <input type="text" name="q" class="search-input" placeholder="Search..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
            <button type="submit" class="search-btn"><i class="fas fa-search"></i></button>
        </form>

        <?php require_once __DIR__ . '/navbar.php'; ?>
    </div>
</header>

<?php
$flashes = get_flash_messages();
if (!empty($flashes)): ?>
    <div class="flash-messages" style="padding: 15px; text-align: center;">
        <?php foreach ($flashes as $type => $message): ?>
            <div class="flash flash-<?= $type ?>" style="background-color: <?= $type === 'error' ? 'var(--c-danger)' : 'var(--c-success)' ?>; color: #fff; padding: 10px; margin-bottom: 10px; border-radius: 4px;">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<script>
    // Sidebar toggle logic
    var toggleBtn = document.getElementById('mobile-menu-toggle');
    var closeBtn = document.getElementById('sidebar-close');
    var nav = document.getElementById('main-nav');
    var overlay = document.getElementById('sidebar-overlay');

    function openSidebar() {
        nav.classList.add('active');
        overlay.classList.add('active');
    }

    function closeSidebar() {
        nav.classList.remove('active');
        overlay.classList.remove('active');
    }

    if(toggleBtn) toggleBtn.addEventListener('click', openSidebar);
    if(closeBtn) closeBtn.addEventListener('click', closeSidebar);
    if(overlay) overlay.addEventListener('click', closeSidebar);
</script>
