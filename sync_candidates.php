<?php
require 'attendance/config.php';
try {
    // 1. Get active school year
    $sy_stmt = $pdo->query("SELECT school_year_id FROM school_year WHERE status = 'active' LIMIT 1");
    $sy = $sy_stmt->fetch();
    $sy_id = $sy ? $sy['school_year_id'] : null;

    if (!$sy_id) {
        // Fallback to latest
        $sy_id = $pdo->query("SELECT school_year_id FROM school_year ORDER BY school_year_id DESC LIMIT 1")->fetchColumn();
    }

    // 2. Get all qualified students from users table
    $stmt = $pdo->query("SELECT u.id as user_id, s.student_id, u.running_for_id 
                         FROM users u 
                         JOIN students s ON u.id = s.user_id 
                         WHERE u.is_qualified = 1 AND u.running_for_id IS NOT NULL");
    $qualified = $stmt->fetchAll();
    
    echo "Found " . count($qualified) . " qualified students.\n";
    
    foreach ($qualified as $q) {
        $check = $pdo->prepare("SELECT candidate_id FROM candidates WHERE student_id = ? AND position_id = ? AND school_year_id = ?");
        $check->execute([$q['student_id'], $q['running_for_id'], $sy_id]);
        if (!$check->fetch()) {
            $ins = $pdo->prepare("INSERT INTO candidates (student_id, position_id, school_year_id) VALUES (?, ?, ?)");
            $ins->execute([$q['student_id'], $q['running_for_id'], $sy_id]);
            echo "Added candidate: Student " . $q['student_id'] . " for Position " . $q['running_for_id'] . "\n";
        } else {
            echo "Candidate already exists: " . $q['student_id'] . "\n";
        }
    }
    
    echo "Sync complete.\n";
} catch (Exception $e) {
    echo "Sync Error: " . $e->getMessage() . "\n";
}
