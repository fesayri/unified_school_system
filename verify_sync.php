<?php
require 'attendance/config.php';
$votes = $pdo->query("SELECT candidate_id, COUNT(*) as count FROM votes GROUP BY candidate_id")->fetchAll();
echo "--- VOTE DISTRIBUTION ---\n";
foreach($votes as $v) {
    echo "Candidate ID: " . $v['candidate_id'] . " | Votes: " . $v['count'] . "\n";
}

$cands = $pdo->query("SELECT * FROM candidates")->fetchAll();
echo "--- CANDIDATES TABLE ---\n";
foreach($cands as $c) {
    echo "ID: " . $c['candidate_id'] . " | Student: " . $c['student_id'] . " | Pos: " . $c['position_id'] . "\n";
}
