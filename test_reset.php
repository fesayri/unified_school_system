<?php
$pdo = new PDO('mysql:host=localhost;dbname=school_mgmt_system_db', 'root', '');
$section_id = 1;
$target_mode = 'room-vote';

$reset_stmt = $pdo->prepare("
    SELECT COUNT(*) FROM votes v
    JOIN enrollments e ON v.voter_enrollment_id = e.enrollment_id
    WHERE e.section_id = ? AND v.voting_mode = ?
");
$reset_stmt->execute([$section_id, $target_mode]);
echo "Votes to be deleted for section $section_id: " . $reset_stmt->fetchColumn() . "\n";

$all_rv_votes = $pdo->query("SELECT COUNT(*) FROM votes WHERE voting_mode = 'room-vote'")->fetchColumn();
echo "Total room-vote votes: $all_rv_votes\n";
