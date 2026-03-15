<?php
if(session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';

// Security Check
if(!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== "teacher") { 
    exit(json_encode(['error' => 'Unauthorized']));
}

$user_id = $_SESSION['id'];
$search = $_GET['search'] ?? '';
$search_param = "%$search%";
$today = date("Y-m-d");

// 1. Identify Teacher Scope
$stmt_t = $pdo->prepare("SELECT teacher_id FROM teachers WHERE user_id = ?");
$stmt_t->execute([$user_id]);
$teacher_id = $stmt_t->fetchColumn();

if (!$teacher_id) exit(json_encode(['error' => 'Profile not found']));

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

// 2. Fetch Matching Attendance
$q_attendance = "SELECT a.*, s.student_id, s.first_name, s.last_name, sec.section_name, s.lrn, u.full_name,
                  CASE 
                    WHEN a.status IS NOT NULL THEN a.status
                    WHEN ? > sec.schedule_end THEN 'Absent'
                    ELSE 'Not Yet Logged In'
                  END as computed_status
                  FROM enrollments e
                  JOIN students s ON e.student_id = s.student_id
                  JOIN sections sec ON e.section_id = sec.section_id
                  JOIN users u ON s.user_id = u.id
                  LEFT JOIN attendance a ON e.enrollment_id = a.enrollment_id AND a.date = ?
                  WHERE e.section_id IN ($placeholders)
                  AND (u.full_name LIKE ? OR sec.section_name LIKE ? OR s.lrn LIKE ?)
                  ORDER BY sec.section_name ASC, u.full_name ASC";

$stmt_att = $pdo->prepare($q_attendance);
$current_time_manila = date("H:i:s");
$params = array_merge([$current_time_manila, $today], $all_section_ids, [$search_param, $search_param, $search_param]);
$stmt_att->execute($params);
$results = $stmt_att->fetchAll();

// 3. Return JSON
header('Content-Type: application/json');
echo json_encode($results);
