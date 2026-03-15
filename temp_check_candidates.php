<?php
require 'attendance/config.php';
$stmt = $pdo->query("SELECT * FROM candidates LIMIT 5");
while($row = $stmt->fetch(PDO::FETCH_ASSOC)) print_r($row);
