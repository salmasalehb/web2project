<?php
// Prevent double session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration

// File upload configuration
define('UPLOAD_DIR', 'uploads/');
define('DEFAULT_PHOTO', 'default_avatar.jpg');

// Create database connection
$host = 'localhost';
$dbname = 'questify_full1';
$username = 'root';
$password = 'root'; // or '' for XAMPP
$port = '3306';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

// Check user type
function isEducator() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'educator';
}

function isLearner() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'learner';
}
?>