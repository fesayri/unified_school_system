<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=school_mgmt_system_db;charset=utf8mb4', 'root', '');
    $pdo->query("DESCRIBE candidates");
    echo "EXISTS";
} catch (Exception $e) {
    echo "NOT_EXISTS: " . $e->getMessage();
}
?>
