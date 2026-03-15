<?php
$pdo = new PDO('mysql:host=localhost;dbname=school_mgmt_system_db', 'root', '');
$votes = $pdo->query("SELECT vote_id, voter_id, voter_enrollment_id, voting_mode FROM votes")->fetchAll(PDO::FETCH_ASSOC);
echo "=== VOTES TABLE ===\n";
print_r($votes);

$enrollments = $pdo->query("SELECT enrollment_id, student_id, section_id FROM enrollments")->fetchAll(PDO::FETCH_ASSOC);
echo "\n=== ENROLLMENTS TABLE ===\n";
print_r($enrollments);
