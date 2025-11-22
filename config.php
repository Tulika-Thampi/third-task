<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');  // Change if needed
define('DB_PASS', 'mysqlpass');
define('DB_NAME', 'advanced_blog');

// Pagination settings
define('POSTS_PER_PAGE', 5);

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to UTF-8
$conn->set_charset("utf8mb4");

// Helper function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Helper function to redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Helper function to sanitize search query
function sanitizeSearch($search) {
    return htmlspecialchars(trim($search), ENT_QUOTES, 'UTF-8');
}
?>