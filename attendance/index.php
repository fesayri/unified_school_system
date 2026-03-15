<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: ../login");
    exit;
}

// Unified Role-Based Dashboard
if ($_SESSION["role"] == "admin") {
    include 'admin.php';
} elseif ($_SESSION["role"] == "teacher") {
    include 'teacher_view.php';
} else {
    include 'user_dashboard.php';
}
exit;
?>

