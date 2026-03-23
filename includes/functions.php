<?php
// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Redirect to a specific page
function redirect($url) {
    header("Location: " . SITE_URL . $url);
    exit();
}

// Clean input data (prevent XSS attacks)
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

// Get current user's name
function getUserName() {
    return $_SESSION['user_name'] ?? 'Guest';
}

// Get current user's type
function getUserType() {
    return $_SESSION['user_type'] ?? '';
}
?>