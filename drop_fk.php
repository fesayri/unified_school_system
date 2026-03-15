<?php
require 'attendance/config.php';
try {
    $pdo->query("ALTER TABLE votes DROP FOREIGN KEY votes_ibfk_4");
    echo "Constraint votes_ibfk_4 dropped successfully.\n";
} catch (Exception $e) {
    echo "Error dropping votes_ibfk_4: " . $e->getMessage() . "\n";
}

try {
    // Also check if there are other constraints on candidate_id
    $stmt = $pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_NAME = 'votes' AND COLUMN_NAME = 'candidate_id' AND TABLE_SCHEMA = 'school_mgmt_system_db'");
    while($row = $stmt->fetch()) {
        $cname = $row['CONSTRAINT_NAME'];
        if($cname !== 'PRIMARY') {
            $pdo->query("ALTER TABLE votes DROP FOREIGN KEY $cname");
            echo "Constraint $cname dropped successfully.\n";
        }
    }
} catch (Exception $e) {
    echo "Info check failed: " . $e->getMessage() . "\n";
}
