<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if the user is logged in as an Admin
 */
function checkAdmin() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header("Location: ../index.php"); // Redirect to login
        exit();
    }
}

/**
 * Check if the user is logged in as a Voter
 */
function checkVoter() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'voter') {
        header("Location: index.php"); // Redirect to login
        exit();
    }
}
?>
