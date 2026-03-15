<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=school_mgmt_system_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $settings = $pdo->query("SELECT voting_mode FROM settings WHERE id = 1")->fetch();
    $voting_mode = $settings['voting_mode'];
    echo "Voting mode: $voting_mode\n\n";

    // Simulate what home.php does for each position
    $positions = $pdo->query("SELECT * FROM positions ORDER BY 
        CASE 
            WHEN description = 'President' THEN 1
            WHEN description = 'Vice President' THEN 2
            WHEN description = 'Secretary' THEN 3
            WHEN description = 'Treasurer' THEN 4
            WHEN description = 'Auditor' THEN 5
            WHEN description = 'Public Information Officer (PIO)' THEN 6
            WHEN description = 'Sergeant-at-Arms' THEN 7
            WHEN description = 'Peace Officer' THEN 8
            WHEN description LIKE '%Grade 7 Representative%' THEN 9
            WHEN description LIKE '%Grade 8 Representative%' THEN 10
            WHEN description LIKE '%Grade 9 Representative%' THEN 11
            WHEN description LIKE '%Grade 10 Representative%' THEN 12
            WHEN description LIKE '%Grade 11 Representative%' THEN 13
            WHEN description LIKE '%Grade 12 Representative%' THEN 14
            ELSE 15
        END ASC")->fetchAll();

    // Simulate a Grade 10 voter
    $voter_grade_num = 10;
    echo "Simulating voter grade: $voter_grade_num\n\n";
    echo str_pad("INDEX", 6) . str_pad("ID", 5) . str_pad("RESTRICTED?", 12) . str_pad("CANDIDATES", 12) . "POSITION\n";
    echo str_repeat("-", 70) . "\n";

    foreach ($positions as $index => $pos) {
        $is_rep_pos = (stripos($pos['description'], 'Representative') !== false);
        preg_match('/\d+/', $pos['description'], $pos_grade_matches);
        $pos_grade_num = isset($pos_grade_matches[0]) ? (int)$pos_grade_matches[0] : null;
        $is_restricted = ($is_rep_pos && $pos_grade_num !== null && $pos_grade_num !== $voter_grade_num);

        $candidate_count = 0;
        if (!$is_restricted) {
            if ($voting_mode === 'selected-vote') {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users u 
                    JOIN students s ON u.id = s.user_id 
                    JOIN candidates c ON s.student_id = c.student_id 
                    WHERE u.role = 'student' AND u.is_qualified = 1 AND u.running_for_id = ? AND c.position_id = ?
                    GROUP BY c.candidate_id");
                $stmt->execute([$pos['id'], $pos['id']]);
            } else {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users u 
                    JOIN students s ON u.id = s.user_id 
                    JOIN candidates c ON s.student_id = c.student_id 
                    WHERE u.role = 'student' GROUP BY c.candidate_id");
                $stmt->execute();
            }
            $candidate_count = $stmt->rowCount();
        }

        $restricted_label = $is_restricted ? "YES" : "NO";
        echo str_pad($index, 6) . str_pad($pos['id'], 5) . str_pad($restricted_label, 12) . str_pad($candidate_count, 12) . $pos['description'] . "\n";
    }

    echo "\n\nNOTE: The JS checks 'data-restricted' for future steps to decide Next vs Submit.\n";
    echo "If all positions after VP are restricted=true (no candidates in selected-vote mode),\n";
    echo "the ballot may show SUBMIT at step 2 instead of continuing.\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
