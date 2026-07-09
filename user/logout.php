<?php
// logout.php
require_once '../config/config.php';
require_once '../includes/auth.php';

customer_destroy_session();

header("Location: " . BASE_URL . "pages/home.php");
exit;




