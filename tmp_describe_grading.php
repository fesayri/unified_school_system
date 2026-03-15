<?php
require_once 'c:/xampp/htdocs/unified_school_system/config.php';
$tables = ['class_subjects', 'sections', 'subjects', 'enrollments', 'students', 'grades', 'teachers'];
$res = [];
foreach ($tables as $table) {
    try {
        $stmt = $pdo->query("DESCRIBE $table");
        $res[$table] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $res[$table] = "Error: " . $e->getMessage();
    }
}
echo json_encode($res, JSON_PRETTY_PRINT);
