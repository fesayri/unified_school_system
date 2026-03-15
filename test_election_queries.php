<?php
require 'attendance/config.php';
$pos_id = 1;
try {
    $sql = "SELECT u.id, u.full_name, u.photo, sec.section_name as section FROM users u LEFT JOIN students s ON u.id = s.user_id LEFT JOIN enrollments e ON s.student_id = e.student_id LEFT JOIN sections sec ON e.section_id = sec.section_id WHERE u.role = 'student' GROUP BY u.id ORDER BY u.full_name ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    echo "Query 1 OK\n";
    
    $sql2 = "SELECT u.id, u.full_name, u.photo, sec.section_name as section FROM users u LEFT JOIN students s ON u.id = s.user_id LEFT JOIN enrollments e ON s.student_id = e.student_id LEFT JOIN sections sec ON e.section_id = sec.section_id WHERE u.role = 'student' AND u.is_qualified = 1 AND u.running_for_id = ? GROUP BY u.id ORDER BY u.full_name ASC";
    $stmt2 = $pdo->prepare($sql2);
    $stmt2->execute([$pos_id]);
    echo "Query 2 OK\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
