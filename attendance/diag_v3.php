<?php
require_once 'c:/xampp/htdocs/unified_school_system/attendance/config.php';

$output = "";
function check($pdo, $sql, $label) {
    global $output;
    $output .= "--- $label ---\n";
    try {
        $stmt = $pdo->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $output .= "Count: " . count($rows) . "\n";
        if (count($rows) > 0) {
            $output .= print_r($rows[0], true);
        }
    } catch (Exception $e) {
        $output .= "Error: " . $e->getMessage() . "\n";
    }
    $output .= "\n";
}

check($pdo, "SELECT * FROM attendance WHERE time_out IS NULL AND status != 'Absent'", "Attendance (Active/Pending)");
check($pdo, "SELECT * FROM attendance WHERE date = '" . date('Y-m-d') . "'", "Attendance (Today)");
check($pdo, "SELECT a.* FROM attendance a JOIN enrollments e ON a.enrollment_id = e.enrollment_id", "Attendance JOIN Enrollments");
check($pdo, "SELECT e.* FROM enrollments e JOIN students s ON e.student_id = s.student_id", "Enrollments JOIN Students");
check($pdo, "SELECT s.* FROM students s JOIN users u ON s.user_id = u.id", "Students JOIN Users");
check($pdo, "SELECT e.* FROM enrollments e JOIN sections sec ON e.section_id = sec.section_id", "Enrollments JOIN Sections");

file_put_contents('diag_output.txt', $output);
echo "Done. See diag_output.txt\n";
