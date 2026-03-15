<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=school_mgmt_system_db;charset=utf8mb4', 'root', '');
    echo "POSITIONS:\n";
    $stmt = $pdo->query('SELECT id, description, max_vote FROM positions');
    while($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "- " . $row['id'] . ": " . $row['description'] . " (max: " . $row['max_vote'] . ")\n";
        $candStmt = $pdo->prepare('SELECT COUNT(*) FROM candidates WHERE position_id = ?');
        $candStmt->execute([$row['id']]);
        echo "  Candidates: " . $candStmt->fetchColumn() . "\n";
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
?>
