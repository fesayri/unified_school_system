<?php
require 'attendance/config.php';
$stmt = $pdo->query("SHOW TABLES LIKE 'settings'");
if($stmt->rowCount() > 0) {
    echo "Settings table exists\n";
    $s = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    print_r($s);
} else {
    echo "Settings table MISSING\n";
}
