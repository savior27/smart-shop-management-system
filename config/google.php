<?php
// config/google.php
require_once __DIR__ . '/config.php';

// Google OAuth 2.0 Settings
// Replace these with your actual Client ID and Secret from the Google Cloud Console
define('GOOGLE_CLIENT_ID', 'YOUR_GOOGLE_CLIENT_ID');
define('GOOGLE_CLIENT_SECRET', 'YOUR_GOOGLE_CLIENT_SECRET');
define('GOOGLE_REDIRECT_URI', 'http://localhost/shop/user/google_callback.php');
