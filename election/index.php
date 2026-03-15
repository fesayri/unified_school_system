<?php
session_start();
require_once 'includes/db_connect.php';

/* --------------------------------------------------------------------------
   SECURITY CHECK: Redirect to Unified Login if not authenticated
-------------------------------------------------------------------------- */
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: ../login");
    exit();
}

/* --------------------------------------------------------------------------
   ROLE-BASED REDIRECTION
   (Staying on this page and including the view ensures a unified URL experience)
-------------------------------------------------------------------------- */
if ($_SESSION['role'] === 'admin') {
    // Note: Admin dashboard uses relative paths assuming it sits in admin/
    // To avoid path breaking, we use a redirect OR we could update the admin file.
    // For now, we redirect to the established admin dashboard.
    header("Location: admin/dashboard");
} elseif ($_SESSION['role'] === 'student') {
    // Registered students go to the voting home
    header("Location: home");
} elseif ($_SESSION['role'] === 'teacher') {
    // Teachers go to their management dashboard
    header("Location: teacher_dashboard");
} else {
    // Other roles are not authorized to vote
    session_destroy();
    header("Location: ../login?error=not_authorized");
}
exit();
?>

