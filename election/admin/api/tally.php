<?php
header('Content-Type: application/json');
session_start();
require_once '../../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'teacher')) {
    echo json_encode(['error' => 'unauthorized']);
    exit();
}

$is_teacher = ($_SESSION['role'] === 'teacher');
$user_id = $_SESSION['user_id'];
$settings = $pdo->query("SELECT voting_mode, voting_status FROM settings WHERE id = 1")->fetch();

// Determine Mode and Section
$voting_mode = $is_teacher ? 'room-vote' : 'selected-vote';
$section_id = 0;

if ($is_teacher) {
    $stmt_sec = $pdo->prepare("SELECT section_id FROM sections WHERE adviser_id = (SELECT teacher_id FROM teachers WHERE user_id = ?)");
    $stmt_sec->execute([$user_id]);
    $section_id = $stmt_sec->fetchColumn() ?: 0;
}

// Fetch all positions correctly sorted by you original Case logic
$positions = $pdo->query("SELECT * FROM positions ORDER BY 
    CASE 
        WHEN description = 'President' THEN 1
        WHEN description = 'Vice President' THEN 2
        WHEN description = 'Secretary' THEN 3
        WHEN description = 'Treasurer' THEN 4
        WHEN description = 'Auditor' THEN 5
        WHEN description = 'Public Information Officer (PIO)' THEN 6
        WHEN description = 'Sergeant-at-Arms' THEN 7
        WHEN description = 'Peace Officer' THEN 8
        WHEN description LIKE '%Grade 7%' THEN 9
        WHEN description LIKE '%Grade 8%' THEN 10
        WHEN description LIKE '%Grade 9%' THEN 11
        WHEN description LIKE '%Grade 10%' THEN 12
        WHEN description LIKE '%Grade 11%' THEN 13
        WHEN description LIKE '%Grade 12%' THEN 14
        ELSE 15
    END ASC")->fetchAll(PDO::FETCH_ASSOC);

$data = [
    'status' => $settings['voting_status'],
    'mode' => $voting_mode,
    'total_voters' => $is_teacher ? $pdo->query("SELECT COUNT(*) FROM enrollments WHERE section_id = $section_id")->fetchColumn() : $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn(),
    'voted_count' => $is_teacher 
        ? $pdo->query("SELECT COUNT(DISTINCT v.voter_id) FROM votes v JOIN enrollments e ON v.voter_enrollment_id = e.enrollment_id WHERE v.voting_mode = 'room-vote' AND e.section_id = $section_id")->fetchColumn()
        : $pdo->query("SELECT COUNT(DISTINCT voter_id) FROM votes WHERE voting_mode = 'selected-vote'")->fetchColumn(),
    'tally' => []
];

foreach ($positions as $pos) {
        if (!$is_teacher) {
            // ADMIN: Official Ballot Tally
            $tally_stmt = $pdo->prepare("
                SELECT u.full_name, COUNT(v.vote_id) as vote_count 
                FROM candidates c
                JOIN students s ON c.student_id = s.student_id
                JOIN users u ON s.user_id = u.id
                LEFT JOIN votes v ON c.candidate_id = v.candidate_id AND v.is_abstain = 0 AND v.voting_mode = 'selected-vote' AND v.position_id = ?
                WHERE c.position_id = ?
                GROUP BY u.id 
                ORDER BY vote_count DESC
            ");
            $tally_stmt->execute([$pos['id'], $pos['id']]);
        } else {
            // TEACHER: Room Vote Tally
            $tally_stmt = $pdo->prepare("
                SELECT u.full_name, COUNT(v.vote_id) as vote_count 
                FROM votes v 
                JOIN students s ON v.candidate_id = s.student_id 
                JOIN users u ON s.user_id = u.id 
                LEFT JOIN enrollments e ON s.student_id = e.student_id 
                WHERE v.position_id = ? 
                  AND v.is_abstain = 0 
                  AND v.voting_mode = 'room-vote' 
                  AND e.section_id = ?
                GROUP BY u.id 
                ORDER BY vote_count DESC
            ");
            $tally_stmt->execute([$pos['id'], $section_id]);
        }
    $results = $tally_stmt->fetchAll(PDO::FETCH_ASSOC);

    $data['tally'][] = [
        'position' => $pos['description'],
        'max_vote' => $pos['max_vote'],
        'candidates' => $results
    ];
}

echo json_encode($data);
