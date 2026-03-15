<?php
$pdo = new PDO('mysql:host=localhost;dbname=school_mgmt_system_db', 'root', '');
$voter_id = 5; // Carl
$votes = $pdo->prepare("SELECT vote_id, voter_enrollment_id, voting_mode FROM votes WHERE voter_id = ?");
$votes->execute([$voter_id]);
echo "=== CARL'S VOTES ===\n";
print_r($votes->fetchAll(PDO::FETCH_ASSOC));

$enrollment = $pdo->prepare("SELECT enrollment_id FROM enrollments e JOIN students s ON e.student_id = s.student_id WHERE s.user_id = ?");
$enrollment->execute([$voter_id]);
echo "CARL'S ENROLLMENT ID: " . $enrollment->fetchColumn() . "\n";
