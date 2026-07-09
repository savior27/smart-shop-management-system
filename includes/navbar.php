<?php // includes/navbar.php ?>
<a href="<?= BASE_URL ?>user/cart.php" style="position: relative;" title="Cart">
    <i class="fas fa-shopping-cart"></i>
    <?php if (isset($cart_count) && $cart_count > 0): ?>
        <span class="cart-count"><?= $cart_count ?></span>
    <?php endif; ?>
</a>

<?php if (is_logged_in()): ?>
    <a href="<?= BASE_URL ?>user/profile.php" title="Profile"><i class="fas fa-user"></i></a>
    <a href="<?= BASE_URL ?>user/wishlist.php" title="Wishlist"><i class="fas fa-heart"></i></a>
    <a href="<?= BASE_URL ?>user/settings.php" title="Settings"><i class="fas fa-cog"></i></a>
    <a href="<?= BASE_URL ?>user/logout.php" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
<?php else: ?>
    <a href="<?= BASE_URL ?>user/login.php" title="Login"><i class="fas fa-sign-in-alt"></i></a>
<?php endif; ?>
