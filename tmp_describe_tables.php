<?php
require_once 'c:/xampp/htdocs/unified_school_system/config.php';
$res = [];
$stmt = $pdo->query("DESCRIBE sections");
$res['sections'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
$stmt = $pdo->query("DESCRIBE class_subjects");
$res['class_subjects'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($res, JSON_PRETTY_PRINT);
