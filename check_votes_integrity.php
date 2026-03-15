<?php
$pdo = new PDO('mysql:host=localhost;dbname=school_mgmt_system_db', 'root', '');
$res = $pdo->query("SELECT COUNT(*) FROM votes WHERE voter_enrollment_id IS NULL OR voter_enrollment_id = 0")->fetchColumn();
echo "Votes with NULL enrollment_id: $res\n";

$res2 = $pdo->query("SELECT COUNT(*) FROM votes WHERE voter_id IS NOT NULL")->fetchColumn();
echo "Total votes with voter_id: $res2\n";
