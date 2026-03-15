<?php
require_once 'c:/xampp/htdocs/unified_school_system/attendance/config.php';

function check($pdo, $sql, $label) {
    echo "--- $label ---\n";
    try {
        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo "Count: " . count($rows) . "\n";
        if (count($rows) > 0) {
            print_r($rows[0]);
        }
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
    }
    echo "\n";
}

check($pdo, "SELECT * FROM attendance WHERE time_out IS NULL AND status != 'Absent'", "Attendance (Active/Pending)");
check($pdo, "SELECT * FROM attendance WHERE date = '" . date('Y-m-d') . "'", "Attendance (Today)");
check($pdo, "SELECT a.* FROM attendance a JOIN enrollments e ON a.enrollment_id = e.enrollment_id", "Attendance JOIN Enrollments");
check($pdo, "SELECT e.* FROM enrollments e JOIN students s ON e.student_id = s.student_id", "Enrollments JOIN Students");
check($pdo, "SELECT s.* FROM students s JOIN users u ON s.user_id = u.id", "Students JOIN Users");
check($pdo, "SELECT e.* FROM enrollments e JOIN sections sec ON e.section_id = sec.section_id", "Enrollments JOIN Sections");
