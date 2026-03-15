<?php
session_start();
require_once 'includes/db_connect.php';

// 1. Security Check
if (!isset($_SESSION['user_id'])) {
    header("Location: index");
    exit();
}

// 2. Check current Voting Status and Mode
$settings = $pdo->query("SELECT voting_status, voting_mode FROM settings WHERE id = 1")->fetch();
$global_voting_status = $settings['voting_status'];
$voting_mode = $settings['voting_mode'] ?? 'room-vote';

// Fetch user's section status
$stmt = $pdo->prepare("
    SELECT sec.voting_status as section_voting_status, sec.section_name, sec.grade_level
    FROM users u 
    LEFT JOIN students s ON u.id = s.user_id 
    LEFT JOIN enrollments e ON s.student_id = e.student_id 
    LEFT JOIN sections sec ON e.section_id = sec.section_id 
    WHERE u.id = ?
    ORDER BY e.enrollment_id DESC LIMIT 1
");
$stmt->execute([$_SESSION['user_id']]);
$user_sec = $stmt->fetch();
$section_voting_status = $user_sec['section_voting_status'] ?? 0;
$section_name = $user_sec['section_name'] ?? 'your section';

// Check if user has already voted in ANY mode
$voted_check = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE voter_id = ?");
$voted_check->execute([$_SESSION['user_id']]);
$has_voted_at_all = $voted_check->fetchColumn() > 0;

// 3. Redirect Logic
if ($section_voting_status == 1 || $has_voted_at_all) {
    // If live OR already voted (to see recorded screen)
    header("Location: home");
    exit();
}

if ($global_voting_status == 1 && $voting_mode === 'selected-vote') {
    // Official Ballot mode with global switch on: let them in
    header("Location: home");
    exit();
}

$wait_reason = "The voting session for your section ($section_name) is currently closed.";
$wait_title = "Polls are Closed";

if ($global_voting_status == 0) {
    $wait_reason = "The general election hasn't started yet.";
} 

if ($section_voting_status == 2) {
    $wait_title = "Awaiting Approval";
    $wait_reason = "Your teacher has requested to start the voting for $section_name. We are currently waiting for the Administrator to approve the request.";
} elseif ($global_voting_status == 1) {
    $wait_title = "Section Waiting";
    $wait_reason = "The system is ready, but your teacher hasn't initiated the voting session for $section_name yet.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Waiting Room | E-Vote</title>
    <meta http-equiv="refresh" content="5"> 
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: #f0f2f5; height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Inter', sans-serif; }
        .wait-card { max-width: 450px; width: 100%; border: none; border-radius: 20px; text-align: center; background: white; }
        .spinner-container { position: relative; display: inline-block; margin-bottom: 20px; }
        .pulse { width: 80px; height: 80px; background: #0d6efd; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; animation: pulse-animation 2s infinite; }
        @keyframes pulse-animation {
            0% { box-shadow: 0 0 0 0px rgba(13, 110, 253, 0.4); }
            100% { box-shadow: 0 0 0 20px rgba(13, 110, 253, 0); }
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card wait-card shadow-lg p-5 mx-auto">
        <div class="spinner-container">
            <div class="pulse mx-auto">
                <i class="bi bi-hourglass-split fs-2"></i>
            </div>
        </div>
        
        <h3 class="fw-bold text-dark"><?php echo $wait_title; ?></h3>
        <p class="text-muted mb-4">
            <?php echo $wait_reason; ?>
            <br><strong>Please stay on this page.</strong> It will automatically take you to the ballot once your teacher or the administrator opens the voting session.
        </p>

        <div class="alert alert-warning border-0 small py-2 rounded-pill">
            <i class="bi bi-info-circle me-2"></i> Checking status every 5 seconds...
        </div>

        <div class="d-grid mt-3">
            <a href="logout" class="btn btn-outline-secondary rounded-pill btn-sm">Exit and Logout</a>
        </div>
    </div>
</div>

</body>
</html>
