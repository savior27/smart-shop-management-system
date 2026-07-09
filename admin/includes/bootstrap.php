<?php
// admin/includes/bootstrap.php — standard entry point for all admin pages

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/admin_auth.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/helpers.php';

admin_session_start();

// Every admin script requires authentication except public entry points.
$admin_public_scripts = ['login.php', 'logout.php', 'index.php'];
$current_script = basename($_SERVER['SCRIPT_FILENAME'] ?? '');

if (!in_array($current_script, $admin_public_scripts, true)) {
    require_admin_auth($pdo);
}
