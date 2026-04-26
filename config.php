<?php
session_start();

// ====================================================
// SPERO BROWSER - Database Configuration
// ====================================================
// FOR XAMPP (Local Testing):
$conn = mysqli_connect("localhost", "root", "", "spero_db");

// FOR INFINITYFREE (Deployment) - Replace with your credentials:
// $conn = mysqli_connect("YOUR_HOST", "YOUR_USER", "YOUR_PASSWORD", "YOUR_DB_NAME");

if (!$conn) {
    // Return JSON error if called from API
    if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        header('Content-Type: application/json');
        die(json_encode(["error" => "DB connection failed"]));
    }
    die("Database connection failed: " . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

// Helper: Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// Helper: Get current user info
function getCurrentUser() {
    global $conn;
    if (!isLoggedIn()) return null;
    $id = (int)$_SESSION['user_id'];
    $res = mysqli_query($conn, "SELECT * FROM users WHERE id = $id LIMIT 1");
    return mysqli_fetch_assoc($res);
}
?>
