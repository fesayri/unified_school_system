<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=school_mgmt_system_db;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "=== POSITIONS: Both id and position_id values ===\n";
    $rows = $pdo->query("SELECT position_id, id, description FROM positions ORDER BY position_id")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        echo "  position_id={$r['position_id']}  id={$r['id']}  desc={$r['description']}\n";
    }

    echo "\n=== CANDIDATES: position_id values ===\n";
    $rows = $pdo->query("SELECT candidate_id, student_id, position_id FROM candidates")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        echo "  candidate_id={$r['candidate_id']}  student_id={$r['student_id']}  position_id={$r['position_id']}\n";
    }

    echo "\n=== USERS: running_for_id values ===\n";
    $rows = $pdo->query("SELECT id, full_name, running_for_id, is_qualified FROM users WHERE is_qualified=1")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        echo "  user_id={$r['id']}  running_for_id={$r['running_for_id']}  name={$r['full_name']}\n";
    }

    echo "\n=== Does running_for_id match position_id or id? ===\n";
    foreach ($rows as $r) {
        $byPosId = $pdo->prepare("SELECT description FROM positions WHERE position_id=?");
        $byPosId->execute([$r['running_for_id']]);
        $byId = $pdo->prepare("SELECT description FROM positions WHERE id=?");
        $byId->execute([$r['running_for_id']]);
        echo "  {$r['full_name']} running_for_id={$r['running_for_id']}\n";
        echo "    -> matches position_id: " . ($byPosId->fetchColumn() ?: 'NOT FOUND') . "\n";
        echo "    -> matches id column:   " . ($byId->fetchColumn() ?: 'NOT FOUND') . "\n";
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
