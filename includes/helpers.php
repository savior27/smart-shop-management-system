<?php
// includes/helpers.php

// Flash messages
function set_flash_message($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function get_flash_messages() {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// Helper: render star rating
function render_stars($rating) {
    $html = '';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) {
            $html .= '<i class="fas fa-star"></i>';
        } elseif ($rating >= $i - 0.5) {
            $html .= '<i class="fas fa-star-half-alt"></i>';
        } else {
            $html .= '<i class="far fa-star"></i>';
        }
    }
    return $html;
}

// Helper: Get cart count
function get_cart_count($pdo) {
    $count = 0;
    if (is_logged_in()) {
        $stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart_items WHERE user_id = :user_id");
        $stmt->execute(['user_id' => get_logged_in_user_id()]);
        $count = $stmt->fetchColumn();
    } else {
        $stmt = $pdo->prepare("SELECT SUM(quantity) FROM cart_items WHERE session_id = :session_id AND user_id IS NULL");
        $stmt->execute(['session_id' => get_session_token()]);
        $count = $stmt->fetchColumn();
    }
    return $count ? (int)$count : 0;
}
?>
