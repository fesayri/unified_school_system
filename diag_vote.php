<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=school_mgmt_system_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "=== POSITIONS TABLE ===\n";
    $rows = $pdo->query("DESCRIBE positions")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) echo "  " . $r['Field'] . " (" . $r['Type'] . ")" . ($r['Key'] ? " [{$r['Key']}]" : "") . "\n";

    echo "\n=== CANDIDATES TABLE ===\n";
    $rows = $pdo->query("DESCRIBE candidates")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) echo "  " . $r['Field'] . " (" . $r['Type'] . ")" . ($r['Key'] ? " [{$r['Key']}]" : "") . "\n";

    echo "\n=== USERS TABLE (relevant columns) ===\n";
    $rows = $pdo->query("DESCRIBE users")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) echo "  " . $r['Field'] . " (" . $r['Type'] . ")" . ($r['Key'] ? " [{$r['Key']}]" : "") . "\n";

    echo "\n=== SETTINGS ===\n";
    $rows = $pdo->query("SELECT * FROM settings WHERE id = 1")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        foreach ($r as $k => $v) echo "  $k: $v\n";
    }

    echo "\n=== POSITIONS & CANDIDATE COUNTS ===\n";
    $positions = $pdo->query("SELECT id, description, max_vote FROM positions ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($positions as $pos) {
        $cnt = $pdo->prepare("SELECT COUNT(*) FROM candidates WHERE position_id = ?");
        $cnt->execute([$pos['id']]);
        $count = $cnt->fetchColumn();
        echo "  [{$pos['id']}] {$pos['description']} (max:{$pos['max_vote']}) => {$count} candidate(s)\n";
    }

    echo "\n=== QUALIFIED CANDIDATES (is_qualified=1) ===\n";
    $rows = $pdo->query("
        SELECT u.id, u.full_name, u.is_qualified, u.running_for_id, c.position_id, c.candidate_id
        FROM users u
        LEFT JOIN students s ON u.id = s.user_id
        LEFT JOIN candidates c ON s.student_id = c.student_id
        WHERE u.is_qualified = 1
    ")->fetchAll(PDO::FETCH_ASSOC);
    if (empty($rows)) {
        echo "  WARNING: No qualified candidates found!\n";
    } else {
        foreach ($rows as $r) {
            echo "  User#{$r['id']} {$r['full_name']} | running_for_id={$r['running_for_id']} | position_id={$r['position_id']} | candidate_id={$r['candidate_id']}\n";
        }
    }

    echo "\n=== SELECTED-VOTE QUERY TEST (position_id=2, Vice President) ===\n";
    $vpPos = $pdo->query("SELECT id FROM positions WHERE description='Vice President'")->fetchColumn();
    if ($vpPos) {
        $stmt = $pdo->prepare("
            SELECT c.candidate_id, u.full_name, u.is_qualified, u.running_for_id, c.position_id
            FROM users u 
            JOIN students s ON u.id = s.user_id 
            JOIN candidates c ON s.student_id = c.student_id 
            WHERE u.role = 'student' AND u.is_qualified = 1 AND u.running_for_id = ? AND c.position_id = ?
            GROUP BY c.candidate_id
        ");
        $stmt->execute([$vpPos, $vpPos]);
        $vpCands = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (empty($vpCands)) {
            echo "  WARNING: No candidates found for Vice President (selected-vote mode)!\n";
            echo "  running_for_id should match position id=$vpPos\n";
        } else {
            foreach ($vpCands as $c) echo "  " . print_r($c, true) . "\n";
        }
    } else {
        echo "  Vice President position not found.\n";
    }

    echo "\n=== ROOM-VOTE QUERY TEST (all students with candidates entry) ===\n";
    $stmt = $pdo->query("
        SELECT c.candidate_id, u.full_name, c.position_id
        FROM users u 
        JOIN students s ON u.id = s.user_id 
        JOIN candidates c ON s.student_id = c.student_id 
        WHERE u.role = 'student'
        GROUP BY c.candidate_id
        ORDER BY u.full_name ASC
        LIMIT 10
    ");
    $all = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($all)) {
        echo "  WARNING: No candidates found at all in room-vote mode!\n";
    } else {
        foreach ($all as $c) echo "  candidate_id={$c['candidate_id']} name={$c['full_name']} position_id={$c['position_id']}\n";
    }

    echo "\n=== VOTES TABLE ===\n";
    $rows = $pdo->query("DESCRIBE votes")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) echo "  " . $r['Field'] . " (" . $r['Type'] . ")\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
