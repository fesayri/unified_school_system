<?php
require_once 'c:/xampp/htdocs/unified_school_system/config.php';
try {
    $pdo->exec("ALTER TABLE grades ADD COLUMN IF NOT EXISTS ww DECIMAL(5,2) DEFAULT NULL");
    $pdo->exec("ALTER TABLE grades ADD COLUMN IF NOT EXISTS pt DECIMAL(5,2) DEFAULT NULL");
    $pdo->exec("ALTER TABLE grades ADD COLUMN IF NOT EXISTS qa DECIMAL(5,2) DEFAULT NULL");
    $pdo->exec("ALTER TABLE grades CHANGE COLUMN grade final_grade DECIMAL(5,2)");
    echo "Grades table updated successfully.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
