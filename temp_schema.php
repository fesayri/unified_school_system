<?php
require 'attendance/config.php';
echo "--- sections ---\n";
$stmt = $pdo->query("DESCRIBE sections");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) echo $row['Field'] . "\n";
echo "--- enrollments ---\n";
$stmt = $pdo->query("DESCRIBE enrollments");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) echo $row['Field'] . "\n";
echo "--- students ---\n";
$stmt = $pdo->query("DESCRIBE students");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) echo $row['Field'] . "\n";
