<?php
// user/google_login.php
require_once '../config/google.php';

$auth_url = 'https://accounts.google.com/o/oauth2/v2/auth' .
    '?response_type=code' .
    '&client_id=' . GOOGLE_CLIENT_ID .
    '&redirect_uri=' . urlencode(GOOGLE_REDIRECT_URI) .
    '&scope=' . urlencode('email profile') .
    '&access_type=online';

header('Location: ' . $auth_url);
exit;
