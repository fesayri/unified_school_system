<?php
// MIGRATION SCRIPT: JSON -> MySQL
// Run this once in XAMPP

require_once 'api.php'; // For database connection

$data_dir = 'data';

// 1. Migrate Users (Teachers)
if (file_exists("$data_dir/users.json")) {
    $users = json_decode(file_get_contents("$data_dir/users.json"), true);
    foreach ($users as $user) {
        $stmt = $pdo->prepare("INSERT INTO users (username, full_name, password_hash, role) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE role=VALUES(role)");
        $stmt->execute([
            $user['userid'] ?? $user['username'],
            $user['fullname'] ?? $user['username'],
            $user['password'], // Assuming already hashed or keep as is
            $user['role'] ?? 'teacher'
        ]);
    }
    echo "Users migrated.\n";
}

// 2. Migrate Classes and Grade Records
if (is_dir($data_dir)) {
    $files = scandir($data_dir);
    foreach ($files as $file) {
        if (strpos($file, 'grade_') === 0 && strpos($file, '.json') !== false) {
            $class_id = str_replace(['grade_', '.json'], '', $file);
            $content = file_get_contents("$data_dir/$file");
            $data = json_decode($content, true);
            
            // Extract meta for grade_classes table
            if (isset($data['meta'])) {
                $meta = $data['meta'];
                $stmt = $pdo->prepare("INSERT INTO grade_classes (id, section, grade_level, teacher_id, subject_name, school_year, track, principal) VALUES (?, ?, ?, (SELECT id FROM users WHERE username = ? LIMIT 1), ?, ?, ?, ?) ON DUPLICATE KEY UPDATE section=VALUES(section)");
                $stmt->execute([
                    $class_id,
                    $meta['section'] ?? '',
                    $meta['gradeLevel'] ?? '',
                    $meta['teacher'] ?? 'admin',
                    $meta['subjectName'] ?? '',
                    $meta['sy'] ?? '',
                    $meta['track'] ?? '',
                    $meta['principal'] ?? ''
                ]);
            }

            // Save the data blob
            $stmt = $pdo->prepare("INSERT INTO grade_records (class_id, grade_data_json) VALUES (?, ?) ON DUPLICATE KEY UPDATE grade_data_json = VALUES(grade_data_json)");
            $stmt->execute([$class_id, $content]);
            
            echo "Migrated class: $class_id\n";
        }
    }
}

echo "Migration complete.";
