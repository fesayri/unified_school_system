<?php
require_once 'c:/xampp/htdocs/unified_school_system/attendance/config.php';

echo "Today: " . date("Y-m-d") . "\n";

echo "Check attendance records where time_out is NULL:\n";
$stmt = $pdo->query("SELECT * FROM attendance WHERE time_out IS NULL");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);

echo "Check if enrollment_id exists in attendance:\n";
$stmt = $pdo->query("SELECT DISTINCT enrollment_id FROM attendance");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

echo "Check enrollments:\n";
$stmt = $pdo->query("SELECT * FROM enrollments LIMIT 5");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
