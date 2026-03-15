<?php
// Database configuration
$host = "localhost";       // Usually localhost for XAMPP
$db = 'school_mgmt_system_db'; // Unified Database
$user = "root";            // Default XAMPP MySQL user
$pass = "";                // Default XAMPP MySQL password (empty string)

// Create PDO connection
try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Uncomment below for debugging
    // echo "Database connected successfully!";
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>
