<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=school_mgmt_system_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "=== RAW positions table dump ===\n";
    $rows = $pdo->query("SELECT * FROM positions ORDER BY position_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        print_r($r);
    }

    echo "\n=== candidates table dump ===\n";
    $rows = $pdo->query("SELECT * FROM candidates")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        print_r($r);
    }

    echo "\n=== EXACT selected-vote query for VP using \$pos['id'] ===\n";
    // Simulate what PHP does: SELECT * gives both position_id and id
    $vpPos = $pdo->query("SELECT * FROM positions WHERE description='Vice President'")->fetch(PDO::FETCH_ASSOC);
    echo "VP row: "; print_r($vpPos);
    
    $pos_id_value = $vpPos['id'] ?? null;
    $pos_position_id_value = $vpPos['position_id'] ?? null;
    echo "Using \$pos['id'] = $pos_id_value\n";
    echo "Using \$pos['position_id'] = $pos_position_id_value\n\n";

    // Test 1: using $pos['id']
    $stmt = $pdo->prepare("SELECT c.candidate_id, u.full_name FROM users u 
        JOIN students s ON u.id = s.user_id 
        JOIN candidates c ON s.student_id = c.student_id 
        WHERE u.role = 'student' AND u.is_qualified = 1 AND u.running_for_id = ? AND c.position_id = ?
        GROUP BY c.candidate_id");
    $stmt->execute([$pos_id_value, $pos_id_value]);
    $res = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Query with \$pos['id'] ($pos_id_value, $pos_id_value) => " . count($res) . " results\n";
    foreach ($res as $r) echo "  " . print_r($r, true);

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
