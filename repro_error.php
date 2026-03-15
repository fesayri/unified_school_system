<?php
try {
    $pdo = new PDO("mysql:host=localhost;dbname=school_mgmt_system_db", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $active_sy = 1;
    $search_param = '%%';
    
    $sql = "SELECT u.*, s.lrn, sec.section_name, sec.grade_level,
            (SELECT COUNT(*) FROM votes 
              WHERE voter_enrollment_id = e.enrollment_id) as has_voted
            FROM users u
            LEFT JOIN students s ON u.id = s.user_id
            LEFT JOIN enrollments e ON s.student_id = e.student_id AND e.school_year_id = ?
            LEFT JOIN sections sec ON e.section_id = sec.section_id
            WHERE (u.full_name LIKE ? OR u.id_number LIKE ? OR u.username LIKE ?)
            ORDER BY CASE u.role WHEN 'admin' THEN 1 WHEN 'teacher' THEN 2 ELSE 3 END, u.full_name ASC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$active_sy, $search_param, $search_param, $search_param]);
    $res = $stmt->fetchAll();
    echo "SUCCESS: Fetched " . count($res) . " rows.\n";
    
} catch (PDOException $e) {
    echo "SQL ERROR: " . $e->getMessage() . "\n";
    echo "QUERY: " . $sql . "\n";
}
?>
