<?php
session_start();

// Simple check - remove complex conditions
if (!isset($_SESSION['user_id'])) {
    echo "Please login first";
    exit();
}

echo "<h1>Basic page is working</h1>";
echo "<p>User ID: " . $_SESSION['user_id'] . "</p>";
echo "<p>First Name: " . $_SESSION['first_name'] . "</p>";
?>