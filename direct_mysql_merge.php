<?php
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // 1. Check if the old database exists
    $stmt = $pdo->query("SHOW DATABASES LIKE 'school-election-system'");
    if($stmt->rowCount() == 0) {
         die("ERROR: 'school-election-system' database not found in MySQL. Did you already delete it?\n");
    }

    $pdo->exec("USE `school_platform_db`");
    $pdo->exec("SET FOREIGN_KEY_CHECKS=0");

    // 2. Safely merge users, mapping old schema to new schema constraints!
    // We use REPLACE so we respect exact 'id's needed for the 'votes' table foreign keys!
    $pdo->exec("
        REPLACE INTO users (
            id, id_number, full_name, username, password_hash, 
            lrn_number, section, grade_level, photo, role, 
            voted, is_qualified, running_for_id, reset_required, status
        ) 
        SELECT 
            id, student_id, fullname, username, password, 
            lrn_number, section, grade_level, photo, 
            IF(role='voter', 'student', role), 
            voted, is_qualified, running_for_id, reset_required, status
        FROM `school-election-system`.users
    ");
    
    // 3. Clear target tables and bring in the exact data from old database
    $pdo->exec("TRUNCATE TABLE positions");
    $pdo->exec("REPLACE INTO positions SELECT * FROM `school-election-system`.positions");

    $pdo->exec("CREATE TABLE IF NOT EXISTS candidates (
        id int(11) NOT NULL AUTO_INCREMENT,
        student_id varchar(50) NOT NULL,
        position_id int(11) NOT NULL,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("TRUNCATE TABLE candidates");
    $pdo->exec("REPLACE INTO candidates (id, student_id, position_id) SELECT id, student_id, position_id FROM `school-election-system`.candidates");

    // 4. Align 'votes' to the targeted database mapping
    $pdo->exec("TRUNCATE TABLE votes");
    $pdo->exec("
        REPLACE INTO votes (id, voter_id, position_id, candidate_id, is_abstain, voted_at, voting_mode)
        SELECT id, voter_id, position_id, candidate_id, is_abstain, voted_at, voting_mode
        FROM `school-election-system`.votes
    ");

    $pdo->exec("TRUNCATE TABLE settings");
    $pdo->exec("
        REPLACE INTO settings (id, voting_status, is_proclaimed, voting_mode)
        SELECT id, voting_status, is_proclaimed, voting_mode
        FROM `school-election-system`.settings
    ");

    $pdo->exec("CREATE TABLE IF NOT EXISTS tied_resolutions (
        position_id int(11) NOT NULL,
        winner_id int(11) NOT NULL,
        PRIMARY KEY (position_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("TRUNCATE TABLE tied_resolutions");
    $pdo->exec("REPLACE INTO tied_resolutions (position_id, winner_id) SELECT position_id, winner_id FROM `school-election-system`.tied_resolutions");

    $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
    echo "SUCCESS: Direct Migration Complete!\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
