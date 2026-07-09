<?php
require_once __DIR__ . '/includes/bootstrap.php';

admin_destroy_session();

header('Location: ' . BASE_URL . 'admin/login.php');
exit;
