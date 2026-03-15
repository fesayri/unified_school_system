<?php
session_start();
// Redirect directly to the unified root logout, which clears the session and redirects to unified login
header("location: ../logout.php");
exit;
?>
