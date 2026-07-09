<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $page_title ?? 'Admin Panel' ?> - E-Shop</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="assets/css/admin-base.css?v=1">
<link rel="stylesheet" href="assets/css/admin.css?v=1">
</head>
<body class="admin-body">

<div class="sidebar-overlay" id="admin-overlay"></div>
<?php include __DIR__ . '/admin_sidebar.php'; ?>

<div class="admin-content">
    <div class="admin-topbar">
        <div class="admin-topbar-left">
            <button class="admin-menu-toggle" id="admin-menu-toggle">
                <i class="fas fa-bars"></i>
            </button>
            <div class="page-title-block">
                <h2><?= $page_title ?? 'Dashboard' ?></h2>
                <div class="page-breadcrumbs">
                    Dashboard <span>></span> <?= $page_title ?? 'Overview' ?>
                </div>
            </div>
        </div>
        <div class="admin-topbar-right">
            <a href="logout.php" title="Sign Out" class="topbar-icon-btn"><i class="fas fa-sign-out-alt"></i></a>
            <div class="topbar-profile">
                <div class="admin-avatar blue" style="width: 36px; height: 36px; font-size: 14px;">
                    <?= strtoupper(substr(get_admin_user_name(), 0, 1)) ?>
                </div>
                <div class="topbar-profile-info">
                    <span class="name"><?= htmlspecialchars(get_admin_user_name()) ?></span>
                    <span class="role">Administrator</span>
                </div>
            </div>
        </div>
    </div>

    <div class="admin-main">
        <?php
        $flashes = get_flash_messages();
        if (!empty($flashes)): ?>
            <div class="flash-messages">
                <?php foreach ($flashes as $type => $message): ?>
                    <div class="flash flash-<?= $type ?>">
                        <?= htmlspecialchars($message) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

<script>
    var toggleBtn = document.getElementById('admin-menu-toggle');
    var closeBtn = document.getElementById('admin-sidebar-close');
    var sidebar = document.getElementById('admin-sidebar');
    var overlay = document.getElementById('admin-overlay');

    function openAdminSidebar() {
        sidebar.classList.add('open');
        overlay.classList.add('active');
    }

    function closeAdminSidebar() {
        sidebar.classList.remove('open');
        overlay.classList.remove('active');
    }

    if(toggleBtn) toggleBtn.addEventListener('click', openAdminSidebar);
    if(closeBtn) closeBtn.addEventListener('click', closeAdminSidebar);
    if(overlay) overlay.addEventListener('click', closeAdminSidebar);
</script>
