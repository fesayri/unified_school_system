<?php
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=school_platform_db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $users = [
        ["id"=> 1, "username"=> "admin", "full_name"=> "admintasyo", "password_hash"=> "$2y$10$8p0yE9T6QK3erTAvhUQEvOwELiov7BZ7N4V4Tnl1Ec6Mlg7uX72Ju", "role"=> "admin", "sec_q1_ans"=> null, "sec_q2_ans"=> null, "status"=> "active", "id_number"=> null, "lrn_number"=> null, "grade_level"=> null, "section"=> null, "force_password_change"=> 0, "schedule_start"=> "07:30:00", "schedule_end"=> "16:30:00"],
        ["id"=> 5, "username"=> "test1", "full_name"=> "test", "password_hash"=> "$2y$10$XPytHfU7nFH/US/hn536M.MZHYiTUItxvB0ucQsnt.GvttdFjT47G", "role"=> "student", "sec_q1_ans"=> "test", "sec_q2_ans"=> "test", "status"=> "active", "id_number"=> null, "lrn_number"=> "12345", "grade_level"=> 7, "section"=> "tasyo", "force_password_change"=> 0, "schedule_start"=> "07:30:00", "schedule_end"=> "16:30:00"],
        ["id"=> 7, "username"=> "dvillamil", "full_name"=> "Dwynn Villamil", "password_hash"=> "$2y$10$Vv455HwDuhh6/osApIB7feo979clOquPKseNrbpPVZHPCAUs1RgNW", "role"=> "student", "sec_q1_ans"=> "test", "sec_q2_ans"=> "test", "status"=> "active", "id_number"=> null, "lrn_number"=> "14562", "grade_level"=> 7, "section"=> "Bato", "force_password_change"=> 0, "schedule_start"=> "07:30:00", "schedule_end"=> "16:00:00"],
        ["id"=> 8, "username"=> "ddupio", "full_name"=> "Dax Dupio", "password_hash"=> "$2y$10$B505Af0ndTaL5FhX87HWqeEAUv7I5oB02znpJrbvdhTF52aWgxVFG", "role"=> "student", "sec_q1_ans"=> "test", "sec_q2_ans"=> "test", "status"=> "active", "id_number"=> null, "lrn_number"=> "46852", "grade_level"=> 9, "section"=> "Bato", "force_password_change"=> 0, "schedule_start"=> "08:00:00", "schedule_end"=> "17:00:00"],
        ["id"=> 13, "username"=> "fsayri", "full_name"=> "Felex Sayri", "password_hash"=> "$2y$10$gEA1xg2pwmMFDZW9lK0pDuWjMypT86nau65Z4xskZ/8jDmw7kF8pS", "role"=> "admin", "sec_q1_ans"=> "vergara", "sec_q2_ans"=> "clint", "status"=> "active", "id_number"=> null, "lrn_number"=> "789524", "grade_level"=> 7, "section"=> "Bato", "force_password_change"=> 0, "schedule_start"=> "07:30:00", "schedule_end"=> "16:00:00"],
        ["id"=> 14, "username"=> "vneri", "full_name"=> "Victor", "password_hash"=> "$2y$10$.8BvBvXd7ckKuxyO0Z.GQ.e5dSswZNvgtGRDQVC84EpArVt6vvKZy", "role"=> "student", "sec_q1_ans"=> "test", "sec_q2_ans"=> "test", "status"=> "active", "id_number"=> "125", "lrn_number"=> "123456789111", "grade_level"=> 10, "section"=> "Bato", "force_password_change"=> 0, "schedule_start"=> "07:30:00", "schedule_end"=> "16:00:00"],
        ["id"=> 15, "username"=> "angel", "full_name"=> "Angelo Gwapo", "password_hash"=> "$2y$10$JxdxVrErKf6uG7InjA0DoOXTfqh1zBfA6UnBN7E.YB3g6rBznWxnC", "role"=> "student", "sec_q1_ans"=> "test", "sec_q2_ans"=> "test", "status"=> "active", "id_number"=> "126", "lrn_number"=> "54646464", "grade_level"=> null, "section"=> "123", "force_password_change"=> 0, "schedule_start"=> "07:30:00", "schedule_end"=> "17:00:00"],
        ["id"=> 16, "username"=> "aabella", "full_name"=> "Aaron Abella", "password_hash"=> "$2y$10$u79j8ylPoqO86SZ6IRnE5eBmbluodVnBdMSnGuwUvQL.G3oCyXtYG", "role"=> "student", "sec_q1_ans"=> "test", "sec_q2_ans"=> "test", "status"=> "active", "id_number"=> "127", "lrn_number"=> "5465666565656", "grade_level"=> null, "section"=> "12-A", "force_password_change"=> 0, "schedule_start"=> "07:30:00", "schedule_end"=> "17:00:00"],
        ["id"=> 17, "username"=> "tborsho", "full_name"=> "Tee Borsho", "password_hash"=> "$2y$10$fHe5nCVXuaaSNDLwsY8asu7sUkeXmlIYfSnVcwV.PrOznU0FhvrvO", "role"=> "student", "sec_q1_ans"=> "test", "sec_q2_ans"=> "test", "status"=> "active", "id_number"=> "128", "lrn_number"=> "6546464664646", "grade_level"=> null, "section"=> "12a", "force_password_change"=> 0, "schedule_start"=> "07:30:00", "schedule_end"=> "16:30:00"],
        ["id"=> 18, "username"=> "dcapulong", "full_name"=> "Dondon Capulong", "password_hash"=> "$2y$10$3r9CCRIWIqPaGQ1/cjO3guUHWlbI4Wd0/7QRzCwVyi1/sdmBn4Q.S", "role"=> "student", "sec_q1_ans"=> "test", "sec_q2_ans"=> "test", "status"=> "active", "id_number"=> "129", "lrn_number"=> "6464646464", "grade_level"=> null, "section"=> "Grade 12 - 1", "force_password_change"=> 0, "schedule_start"=> "07:30:00", "schedule_end"=> "16:30:00"],
        ["id"=> 19, "username"=> "ask", "full_name"=> "Tee Pak Long", "password_hash"=> "$2y$10$NkkPjwmmtSYw0GS6ykaX5.sg1PyBu6jiQRadmZQtOx3Rfo4nSYHyS", "role"=> "student", "sec_q1_ans"=> "test", "sec_q2_ans"=> "test", "status"=> "active", "id_number"=> "130", "lrn_number"=> "534534534534534", "grade_level"=> 11, "section"=> "Grade 11 - 1", "force_password_change"=> 0, "schedule_start"=> "07:45:00", "schedule_end"=> "16:30:00"],
        ["id"=> 20, "username"=> "tbak", "full_name"=> "Tee Bak", "password_hash"=> "$2y$10$i0L1PCKCgV0FBHpVdjQzWOfYqahm7dqg3PmjJD/CskFSIS5kicDky", "role"=> "student", "sec_q1_ans"=> "test", "sec_q2_ans"=> "test", "status"=> "active", "id_number"=> "131", "lrn_number"=> "644646463122", "grade_level"=> 11, "section"=> "Grade 11 - ba", "force_password_change"=> 0, "schedule_start"=> "08:00:00", "schedule_end"=> "16:30:00"]
    ];

    $attendance = [
        ["id"=> 3, "user_id"=> 5, "record_date"=> "2026-01-25", "time_in"=> "06:12:30", "time_out"=> "16:00:00", "status"=> "Present", "admin_comment"=> "Fever"],
        ["id"=> 4, "user_id"=> 7, "record_date"=> "2026-01-25", "time_in"=> "06:27:17", "time_out"=> "06:28:29", "status"=> "Present", "admin_comment"=> "fever [Force Logout by Admin]"],
        ["id"=> 5, "user_id"=> 8, "record_date"=> "2026-01-25", "time_in"=> "06:29:59", "time_out"=> "06:40:03", "status"=> "Present", "admin_comment"=> " [Force Logout by Admin]"],
        ["id"=> 7, "user_id"=> 13, "record_date"=> "2026-01-25", "time_in"=> "11:25:54", "time_out"=> "11:27:12", "status"=> "Late", "admin_comment"=> "LBM (Forced Out)"],
        ["id"=> 8, "user_id"=> 13, "record_date"=> "2026-01-26", "time_in"=> "04:29:21", "time_out"=> "16:00:00", "status"=> "Present", "admin_comment"=> "Force Logout by Admin"],
        ["id"=> 9, "user_id"=> 8, "record_date"=> "2026-01-26", "time_in"=> "04:44:56", "time_out"=> "17:00:00", "status"=> "Present", "admin_comment"=> "Force Logout by Admin"],
        ["id"=> 10, "user_id"=> 7, "record_date"=> "2026-01-26", "time_in"=> "06:11:16", "time_out"=> "16:00:00", "status"=> "Present", "admin_comment"=> "Force Logout by Admin"],
        ["id"=> 11, "user_id"=> 5, "record_date"=> "2026-01-26", "time_in"=> "07:45:20", "time_out"=> "07:46:15", "status"=> "Late", "admin_comment"=> "forgot to logout (Forced Out)"],
        ["id"=> 12, "user_id"=> 5, "record_date"=> "2026-02-16", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 13, "user_id"=> 7, "record_date"=> "2026-02-16", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 14, "user_id"=> 8, "record_date"=> "2026-02-16", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 15, "user_id"=> 14, "record_date"=> "2026-02-16", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 16, "user_id"=> 7, "record_date"=> "2026-02-17", "time_in"=> "05:53:29", "time_out"=> "05:54:49", "status"=> "Present", "admin_comment"=> "Force Logout by Admin"],
        ["id"=> 17, "user_id"=> 8, "record_date"=> "2026-02-17", "time_in"=> "06:01:12", "time_out"=> null, "status"=> "Present", "admin_comment"=> null],
        ["id"=> 18, "user_id"=> 15, "record_date"=> "2026-02-16", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 19, "user_id"=> 16, "record_date"=> "2026-02-16", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 20, "user_id"=> 16, "record_date"=> "2026-02-17", "time_in"=> "06:35:56", "time_out"=> null, "status"=> "Present", "admin_comment"=> null],
        ["id"=> 21, "user_id"=> 17, "record_date"=> "2026-02-16", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 22, "user_id"=> 18, "record_date"=> "2026-02-16", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 23, "user_id"=> 19, "record_date"=> "2026-02-16", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 24, "user_id"=> 20, "record_date"=> "2026-02-16", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 25, "user_id"=> 5, "record_date"=> "2026-02-17", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 26, "user_id"=> 14, "record_date"=> "2026-02-17", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 27, "user_id"=> 15, "record_date"=> "2026-02-17", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 28, "user_id"=> 17, "record_date"=> "2026-02-17", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 29, "user_id"=> 18, "record_date"=> "2026-02-17", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 30, "user_id"=> 19, "record_date"=> "2026-02-17", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 31, "user_id"=> 20, "record_date"=> "2026-02-17", "time_in"=> null, "time_out"=> null, "status"=> "Absent", "admin_comment"=> null],
        ["id"=> 32, "user_id"=> 20, "record_date"=> "2026-02-18", "time_in"=> "20:01:57", "time_out"=> "20:02:52", "status"=> "Late", "admin_comment"=> null]
    ];

    $questions = [
        "What is your mother’s maiden name?",
        "What is your favorite cousin's name?"
    ];

    $pdo->exec("CREATE TABLE IF NOT EXISTS `security_questions` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `question_text` varchar(255) NOT NULL,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    foreach($questions as $q) {
        $stmt = $pdo->prepare("SELECT id FROM security_questions WHERE question_text = ?");
        $stmt->execute([$q]);
        if(!$stmt->fetch()) {
            $pdo->prepare("INSERT INTO security_questions (question_text) VALUES (?)")->execute([$q]);
        }
    }

    $id_map = []; 
    
    foreach($users as $u) {
        // Find existing by username
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$u['username']]);
        if($row = $stmt->fetch()) {
            $id_map[$u['id']] = $row['id'];
        } else {
            // Find by LRN if provided
            if ($u['lrn_number']) {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE lrn_number = ?");
                $stmt->execute([$u['lrn_number']]);
                if($row = $stmt->fetch()) {
                    $id_map[$u['id']] = $row['id'];
                    continue;
                }
            }
            
            // Create a unique id_number if old one was null or already exists
            $id_number = $u['id_number'];
            if (!$id_number) {
                $id_number = 'ATT-NEW-' . rand(1000, 9999) . '-' . $u['id'];
            }
            
            // Just double check uniqueness of id_number
            $stmt = $pdo->prepare("SELECT id FROM users WHERE id_number = ?");
            $stmt->execute([$id_number]);
            if ($stmt->fetch()) {
                $id_number = 'ATT-NEW-' . rand(1000, 9999) . '-' . $u['id'];
            }

            $stmt = $pdo->prepare("INSERT INTO users (username, full_name, password_hash, role, status, id_number, lrn_number, grade_level, section, schedule_start, schedule_end) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $u['username'], $u['full_name'], $u['password_hash'], $u['role'],
                $u['status'], $id_number, $u['lrn_number'],
                $u['grade_level'], $u['section'],
                $u['schedule_start'], $u['schedule_end']
            ]);
            $id_map[$u['id']] = $pdo->lastInsertId();
        }
    }

    foreach($attendance as $a) {
        $real_user_id = $id_map[$a['user_id']] ?? null;
        if($real_user_id) {
            $stmt = $pdo->prepare("SELECT id FROM attendance WHERE user_id = ? AND record_date = ?");
            $stmt->execute([$real_user_id, $a['record_date']]);
            
            // Avoid inserting duplicates for the exact same date and user
            if (!$stmt->fetch()) {
                $stmt = $pdo->prepare("INSERT INTO attendance (user_id, record_date, time_in, time_out, status, admin_comment) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $real_user_id, $a['record_date'], $a['time_in'], $a['time_out'], $a['status'], $a['admin_comment']
                ]);
            }
        }
    }

    echo "SUCCESS: Attendance ID Map Translation and Merge Complete!\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>
