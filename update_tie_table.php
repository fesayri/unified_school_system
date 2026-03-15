<?php
$pdo = new PDO('mysql:host=localhost;dbname=school_mgmt_system_db', 'root', '');

// 1. Drop old table and create new version
$pdo->exec("DROP TABLE IF EXISTS tied_resolutions");
$pdo->exec("CREATE TABLE tied_resolutions (
    position_id INT NOT NULL,
    voting_mode VARCHAR(50) NOT NULL,
    section_id INT DEFAULT 0,
    winner_id INT NOT NULL,
    PRIMARY KEY (position_id, voting_mode, section_id)
)");

echo "Tied Resolutions table updated successfully.\n";
