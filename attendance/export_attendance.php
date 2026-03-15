<?php
if(session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';

// Security Check
if(!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== "teacher") { 
    exit("Access Denied");
}

$user_id = $_SESSION['id'];
$student_id = $_GET['student_id'] ?? 'all';
$start_date = $_GET['start'] ?? date("Y-m-d");
$end_date = $_GET['end'] ?? date("Y-m-d");

// 1. Identify Teacher Scope
$stmt_t = $pdo->prepare("SELECT teacher_id FROM teachers WHERE user_id = ?");
$stmt_t->execute([$user_id]);
$teacher_id = $stmt_t->fetchColumn();

if (!$teacher_id) exit("Teacher Profile Not Found");

// Advisory sections
$stmt_adv = $pdo->prepare("SELECT section_id FROM sections WHERE adviser_id = ?");
$stmt_adv->execute([$teacher_id]);
$adv_ids = $stmt_adv->fetchAll(PDO::FETCH_COLUMN);

// Subject sections
$stmt_subj = $pdo->prepare("SELECT DISTINCT section_id FROM class_subjects WHERE teacher_id = ?");
$stmt_subj->execute([$teacher_id]);
$subj_ids = $stmt_subj->fetchAll(PDO::FETCH_COLUMN);

$all_section_ids = array_unique(array_merge($adv_ids, $subj_ids));
if (empty($all_section_ids)) $all_section_ids = [0];
$placeholders = implode(',', array_fill(0, count($all_section_ids), '?'));

// 2. Fetch Attendance Data in Range
$student_filter = ($student_id !== 'all') ? "AND s.student_id = ?" : "";

$query = "SELECT a.date, s.lrn, u.full_name, sec.section_name, a.time_in, a.time_out, a.status
          FROM attendance a
          JOIN enrollments e ON a.enrollment_id = e.enrollment_id
          JOIN students s ON e.student_id = s.student_id
          JOIN sections sec ON e.section_id = sec.section_id
          JOIN users u ON s.user_id = u.id
          WHERE e.section_id IN ($placeholders)
          $student_filter
          AND a.date BETWEEN ? AND ?
          ORDER BY a.date DESC, sec.section_name ASC, u.full_name ASC";

$stmt = $pdo->prepare($query);
$params = ($student_id !== 'all') 
    ? array_merge($all_section_ids, [$student_id, $start_date, $end_date])
    : array_merge($all_section_ids, [$start_date, $end_date]);

$stmt->execute($params);
$data = $stmt->fetchAll();

// 3. Generate CSV
$filename = "Attendance_Report_" . $start_date . "_to_" . $end_date . ".csv";
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$output = fopen('php://output', 'w');
// Header Row
fputcsv($output, ['Date', 'LRN', 'Full Name', 'Section', 'Time In', 'Time Out', 'Status']);

foreach ($data as $row) {
    fputcsv($output, [
        $row['date'],
        $row['lrn'],
        $row['full_name'],
        $row['section_name'],
        $row['time_in'] ? date("g:i A", strtotime($row['time_in'])) : '---',
        $row['time_out'] ? date("g:i A", strtotime($row['time_out'])) : 'Active',
        $row['status']
    ]);
}

fclose($output);
exit;
