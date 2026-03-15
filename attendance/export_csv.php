<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION["loggedin"]) || strtolower($_SESSION["role"]) !== "admin") { exit("Unauthorized"); }

$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$search = $_GET['search'] ?? '';
$type = $_GET['type'] ?? 'all'; // 'all' or 'absent_late'

// Filename
$filename = ($type === 'absent_late' ? "Absence_Report_" : "Attendance_Report_") . date('Y-m-d') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
fputcsv($output, ['Student Name', 'Section', 'LRN', 'Date', 'Time In', 'Time Out', 'Status', 'Admin Remarks']);

// --- ABSENT/LATE LOGIC ---
if($type === 'absent_late') {
    $start_date = $start_date ?: date("Y-m-d");
    $end_date = $end_date ?: date("Y-m-d");

    // Fetch all students
    $student_query = "SELECT s.student_id, e.enrollment_id, u.full_name, sec.section_name as section, s.lrn as lrn_number 
                      FROM students s 
                      JOIN users u ON s.user_id = u.id
                      JOIN enrollments e ON s.student_id = e.student_id
                      JOIN sections sec ON e.section_id = sec.section_id
                      WHERE e.school_year_id = (SELECT school_year_id FROM school_year WHERE status = 'active' LIMIT 1)";
    if($search){
        $student_query .= " AND u.full_name LIKE ?";
        $stmt_students = $pdo->prepare($student_query);
        $stmt_students->execute(["%$search%"]);
    } else {
        $stmt_students = $pdo->query($student_query);
    }
    $students_list = $stmt_students->fetchAll(PDO::FETCH_ASSOC);

    $period = new DatePeriod(new DateTime($start_date), new DateInterval('P1D'), (new DateTime($end_date))->modify('+1 day'));

    foreach($period as $date){
        $curr_date = $date->format('Y-m-d');

        foreach($students_list as $stu){
            $stmt = $pdo->prepare("SELECT * FROM attendance WHERE enrollment_id=? AND date=?");
            $stmt->execute([$stu['enrollment_id'], $curr_date]);
            $att = $stmt->fetch(PDO::FETCH_ASSOC);

            // Status Calculation Logic
            if ($att && $att['status']) {
                $status = $att['status'];
            } else {
                // If checking today and cutoff hasn't been reached, mark as Not Yet Logged In
                $stmt_sch = $pdo->prepare("SELECT schedule_end FROM sections WHERE section_id = (SELECT section_id FROM enrollments WHERE enrollment_id = ?)");
                $stmt_sch->execute([$stu['enrollment_id']]);
                $schedule_end = $stmt_sch->fetchColumn() ?: '17:00:00';
                
                if ($curr_date === date('Y-m-d') && date('H:i:s') <= $schedule_end) {
                    $status = 'Not Yet Logged In';
                } else {
                    $status = 'Absent';
                }
            }

            $time_in = ($att && $att['time_in']) ? date("g:i A", strtotime($att['time_in'])) : '--';
            $time_out = ($att && $att['time_out']) ? date("g:i A", strtotime($att['time_out'])) : '--';
            $remarks = $att['admin_comment'] ?? '';

            fputcsv($output, [$stu['full_name'], $stu['section'], $stu['lrn_number'], $curr_date, $time_in, $time_out, $status, $remarks]);
        }
    }
} else {
    // --- ALL LOGS ---
    $query = "SELECT u.full_name, sec.section_name as section, s.lrn as lrn_number, a.date, a.time_in, a.time_out, a.status, a.admin_comment 
              FROM attendance a 
              JOIN enrollments e ON a.enrollment_id = e.enrollment_id
              JOIN students s ON e.student_id = s.student_id
              JOIN users u ON s.user_id = u.id
              LEFT JOIN sections sec ON e.section_id = sec.section_id
              WHERE 1=1";
    $params = [];

    if($start_date && $end_date){
        $query .= " AND a.date BETWEEN ? AND ?";
        $params[] = $start_date; $params[] = $end_date;
    }
    if($search){
        $query .= " AND u.full_name LIKE ?";
        $params[] = "%$search%";
    }
    $query .= " ORDER BY a.date DESC, u.full_name ASC";

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);

    while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
        $row['time_in'] = $row['time_in'] ? date("g:i A", strtotime($row['time_in'])) : '--';
        $row['time_out'] = $row['time_out'] ? date("g:i A", strtotime($row['time_out'])) : '--';
        fputcsv($output, $row);
    }
}

fclose($output);
exit;
