<?php
require 'attendance/config.php';
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach($tables as $t) {
    echo "--- $t ---\n";
    $stmt = $pdo->query("DESCRIBE $t");
    while($row = $stmt->fetch()) echo "  " . $row['Field'] . "\n";
}
