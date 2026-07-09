<?php
// user/google_callback.php
require_once '../config/db.php';
require_once '../config/google.php';
require_once '../includes/auth.php';

if (isset($_GET['code'])) {
    $code = $_GET['code'];
    
    // Exchange code for access token
    $token_url = 'https://oauth2.googleapis.com/token';
    $post_fields = http_build_query([
        'code' => $code,
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code'
    ]);
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $token_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post_fields);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    // Ignore SSL certificate verification for local development
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);
    
    $token_data = json_decode($response, true);
    
    if (isset($token_data['access_token'])) {
        // Fetch user profile
        $access_token = $token_data['access_token'];
        $userinfo_url = 'https://www.googleapis.com/oauth2/v2/userinfo';
        
        $ch2 = curl_init();
        curl_setopt($ch2, CURLOPT_URL, $userinfo_url);
        curl_setopt($ch2, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $access_token]);
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        // Ignore SSL certificate verification for local development
        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, false);
        $user_response = curl_exec($ch2);
        curl_close($ch2);
        
        $user_info = json_decode($user_response, true);
        
        if (isset($user_info['id'])) {
            $google_id = $user_info['id'];
            $email = $user_info['email'] ?? '';
            $full_name = $user_info['name'] ?? 'Google User';
            
            // Check if user exists
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();
            
            if ($user) {
                // Update google_id if missing
                if (empty($user['google_id'])) {
                    $upd = $pdo->prepare("UPDATE users SET google_id = :google_id WHERE id = :id");
                    $upd->execute(['google_id' => $google_id, 'id' => $user['id']]);
                }
            } else {
                // Register new user
                $ins = $pdo->prepare("INSERT INTO users (full_name, email, google_id) VALUES (:full_name, :email, :google_id)");
                $ins->execute(['full_name' => $full_name, 'email' => $email, 'google_id' => $google_id]);
                $new_id = $pdo->lastInsertId();
                
                $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id");
                $stmt->execute(['id' => $new_id]);
                $user = $stmt->fetch();
            }
            
            if (!empty($user['is_admin'])) {
                set_flash_message('error', 'Administrator accounts cannot sign in through the customer portal.');
                header('Location: ' . BASE_URL . 'user/login.php');
                exit;
            }

            customer_login_user($user);
            
            // Migrate guest cart if needed
            if (isset($_SESSION['session_token'])) {
                $session_token = $_SESSION['session_token'];
                $user_id = $user['id'];
                
                $stmt = $pdo->prepare("SELECT product_id, quantity FROM cart_items WHERE session_id = :session_token AND user_id IS NULL");
                $stmt->execute(['session_token' => $session_token]);
                $guest_items = $stmt->fetchAll();
                
                foreach ($guest_items as $g_item) {
                    $check_stmt = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE user_id = :user_id AND product_id = :product_id");
                    $check_stmt->execute(['user_id' => $user_id, 'product_id' => $g_item['product_id']]);
                    $existing = $check_stmt->fetch();
                    
                    if ($existing) {
                        $upd = $pdo->prepare("UPDATE cart_items SET quantity = quantity + :qty WHERE id = :id");
                        $upd->execute(['qty' => $g_item['quantity'], 'id' => $existing['id']]);
                    } else {
                        $ins = $pdo->prepare("INSERT INTO cart_items (user_id, product_id, quantity) VALUES (:user_id, :product_id, :qty)");
                        $ins->execute(['user_id' => $user_id, 'product_id' => $g_item['product_id'], 'qty' => $g_item['quantity']]);
                    }
                }
                
                $del = $pdo->prepare("DELETE FROM cart_items WHERE session_id = :session_token AND user_id IS NULL");
                $del->execute(['session_token' => $session_token]);
            }
            
            set_flash_message('success', 'Logged in via Google successfully!');
            header("Location: " . BASE_URL . "pages/shop.php");
            exit;
        }
    }
}

// Redirect back with error if something fails
set_flash_message('error', 'Google login failed. Please try again.');
header("Location: " . BASE_URL . "user/login.php");
exit;
