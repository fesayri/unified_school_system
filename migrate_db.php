<?php
require_once 'config.php';
try {
    $pdo->exec("USE school_platform_db;");
    
    // Add columns if they don't exist
    $cols = $pdo->query("SHOW COLUMNS FROM users LIKE 'sec_q1_ans'")->fetch();
    if (!$cols) {
        $pdo->exec("ALTER TABLE users ADD COLUMN sec_q1_ans VARCHAR(255) DEFAULT NULL;");
    }
    
    $cols2 = $pdo->query("SHOW COLUMNS FROM users LIKE 'sec_q2_ans'")->fetch();
    if (!$cols2) {
        $pdo->exec("ALTER TABLE users ADD COLUMN sec_q2_ans VARCHAR(255) DEFAULT NULL;");
    }
    
    echo "Database columns added successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
