<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit();
}

$voter_id = $_SESSION['user_id'];
$mode = $_SESSION['active_voting_mode'] ?? null;

if (!$mode) {
    // Basic check for global mode if active session not set
    $settings = $pdo->query("SELECT voting_mode FROM settings WHERE id = 1")->fetch();
    $mode = $settings['voting_mode'];
}

// Fetch user's current section status and if they have voted in THIS mode
$stmt = $pdo->prepare("
    SELECT sec.voting_status as section_status,
    (SELECT COUNT(*) FROM votes WHERE voter_id = ? AND voting_mode = ?) as has_voted
    FROM users u 
    LEFT JOIN students s ON u.id = s.user_id 
    LEFT JOIN enrollments e ON s.student_id = e.student_id 
    LEFT JOIN sections sec ON e.section_id = sec.section_id 
    WHERE u.id = ?
    ORDER BY e.enrollment_id DESC LIMIT 1
");
$stmt->execute([$voter_id, $mode, $voter_id]);
$res = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$res) {
    echo json_encode(['status' => 'error', 'message' => 'No active enrollment']);
    exit();
}

// Logic: If section is no longer 1 (Live) OR they somehow have votes now (Reset/Re-vote scenario check)
// Actually, if it was RESET, has_voted will be 0.
// If the section is CLOSED (0), they must stop.
$is_active = ($res['section_status'] == 1);
$already_voted = ($res['has_voted'] > 0);

echo json_encode([
    'status' => 'success',
    'live' => $is_active,
    'voted' => $already_voted,
    'mode' => $mode
]);
