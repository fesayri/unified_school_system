<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=school_mgmt_system_db;charset=utf8mb4', 'root', '');
    $pdo->exec("ALTER TABLE candidates ADD COLUMN platform TEXT");
    echo "Column added successfully";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
