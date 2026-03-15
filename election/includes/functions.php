<?php

/**
 * Fetch total count from any table
 * Usage: $total = countRows($pdo, 'candidates');
 */
function countRows($pdo, $table) {
    $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
    return $stmt->fetchColumn();
}

/**
 * Fetch results for a specific position
 * Used in the admin dashboard to show winners
 */
function getVotesByPosition($pdo, $position_id) {
    $sql = "SELECT c.firstname, c.lastname, COUNT(v.id) as vote_count 
            FROM candidates c 
            LEFT JOIN votes v ON c.id = v.candidate_id 
            WHERE c.position_id = ? 
            GROUP BY c.id 
            ORDER BY vote_count DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$position_id]);
    return $stmt->fetchAll();
}

/**
 * Simple slugifier or string cleaner
 */
function cleanInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>
