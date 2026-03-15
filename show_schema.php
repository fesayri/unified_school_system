<?php
require_once 'c:\xampp\htdocs\unified_school_system\election\includes\db_connect.php';
$stmt = $pdo->query("SHOW CREATE TABLE votes");
$row = $stmt->fetch(PDO::FETCH_ASSOC);
echo $row['Create Table'];
