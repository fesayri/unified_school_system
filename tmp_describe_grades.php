<?php
require_once 'c:/xampp/htdocs/unified_school_system/config.php';
$stmt = $pdo->query("DESCRIBE grades");
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
