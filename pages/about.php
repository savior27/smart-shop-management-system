<?php
// about.php
require_once '../config/db.php';
require_once '../includes/auth.php';

$stats = [
    ['label' => 'Products', 'value' => '10,000+'],
    ['label' => 'Happy Customers', 'value' => '25,000+'],
    ['label' => 'Countries Served', 'value' => '15+'],
    ['label' => 'Years in Business', 'value' => '8'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>About Us - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/base.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/index.css?v=3">
<link rel="stylesheet" href="<?= BASE_URL ?>assets/css/about.css?v=3">
</head>
<body>

<?php include '../includes/header.php'; ?>

<main class="about-page">

    <section class="about-hero">
        <h1>About E-Shop</h1>
        <p>Your trusted online store for quality products at great prices, delivered right to your door.</p>
    </section>

    <section class="about-story">
        <h2>Our Story</h2>
        <p>
            E-Shop started with a simple idea: make online shopping easy, affordable, and reliable.
            Since then we've grown into a platform serving thousands of customers across the region,
            offering everything from electronics to fashion, home goods, and beauty products.
        </p>
    </section>

    <section class="about-stats">
        <?php foreach ($stats as $s): ?>
            <div class="stat-box">
                <h3><?= htmlspecialchars($s['value']) ?></h3>
                <p><?= htmlspecialchars($s['label']) ?></p>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="about-values">
        <h2>Why Choose Us</h2>
        <div class="values-grid">
            <div class="value-card">
                <div class="value-icon">🚚</div>
                <h3>Fast Delivery</h3>
                <p>Quick and reliable shipping to your doorstep.</p>
            </div>
            <div class="value-card">
                <div class="value-icon">🔒</div>
                <h3>Secure Payments</h3>
                <p>Your transactions are safe and protected.</p>
            </div>
            <div class="value-card">
                <div class="value-icon">💬</div>
                <h3>24/7 Support</h3>
                <p>We're here to help whenever you need us.</p>
            </div>
        </div>
    </section>

</main>

<?php include '../includes/footer.php'; ?>



