<?php
session_start();
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true || ($_SESSION["role"] !== "admin" && $_SESSION["role"] !== "teacher" && $_SESSION["role"] !== "student")) {
    header("location: ../index");
    exit;
}
echo "<script>
    sessionStorage.setItem('loggedInUser', '" . $_SESSION['username'] . "');
    sessionStorage.setItem('loggedInFullname', '" . $_SESSION['full_name'] . "');
    sessionStorage.setItem('loggedInRole', '" . $_SESSION['role'] . "');
</script>";
// Serve the dashboard
require_once 'public/dashboard.html';
?>
