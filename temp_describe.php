<?php
require 'attendance/config.php';
$stmt = $pdo->query("DESCRIBE users");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)){
    echo $row['Field'] . "\n";
}
