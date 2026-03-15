<?php
require 'config.php';
try {
    $pdo->exec("ALTER TABLE students ADD COLUMN IF NOT EXISTS date_of_birth DATE DEFAULT NULL AFTER gender");
    echo "Successfully added date_of_birth column to students table.\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
