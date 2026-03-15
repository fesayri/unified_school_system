<?php
require_once 'c:/xampp/htdocs/unified_school_system/attendance/config.php';

$output = "Check Users Full Name:\n";
$stmt = $pdo->query("SELECT id, username, full_name, role FROM users");
$output .= print_r($stmt->fetchAll(PDO::FETCH_ASSOC), true);

file_put_contents('user_check.txt', $output);
echo "Done. See user_check.txt\n";
