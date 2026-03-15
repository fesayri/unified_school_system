<?php
header('Content-Type: application/json');
session_start();

$host = 'localhost';
$db   = 'school_mgmt_system_db';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(['error' => 'Connection failed: ' . $e->getMessage()]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = $_GET['path'] ?? ''; // From .htaccess

// --- API Router ---

// GET /api/classes?teacher=...
if ($method === 'GET' && strpos($path, 'api/classes') !== false) {
    $teacher_username = $_GET['teacher'] ?? '';
    if ($teacher_username === 'superadmin' || $teacher_username === 'admin') {
        $stmt = $pdo->query("SELECT gc.*, s.school_year as sy_display FROM grade_classes gc LEFT JOIN school_year s ON gc.school_year = s.school_year WHERE s.status = 'active' OR gc.school_year = (SELECT school_year FROM school_year WHERE status = 'active' LIMIT 1)");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    } else {
        $t_stmt = $pdo->prepare("SELECT t.teacher_id, u.id as user_id FROM users u JOIN teachers t ON u.id = t.user_id WHERE u.username = ? OR u.id_number = ? LIMIT 1");
        $t_stmt->execute([$teacher_username, $teacher_username]);
        $teacher_info = $t_stmt->fetch();
        
        if (!$teacher_info) {
            echo json_encode([]);
            exit;
        }
        
        $t_id = $teacher_info['teacher_id'];
        $u_id = $teacher_info['user_id'];

        // Fetch Sections either where the user is Adviser OR where they have assigned subjects
        $query = "
            SELECT DISTINCT
                CONCAT(REPLACE(sec.grade_level, ' ', '_'), '_', REPLACE(sec.section_name, ' ', '_')) as id,
                ? as teacher_id,
                sec.section_name as section,
                sec.grade_level,
                sy.school_year,
                COALESCE(gc.track, '') as track,
                COALESCE(gc.principal, '') as principal,
                COALESCE(gc.weights_ww, 0.25) as weights_ww,
                COALESCE(gc.weights_pt, 0.50) as weights_pt,
                COALESCE(gc.weights_qa, 0.25) as weights_qa
            FROM sections sec
            JOIN school_year sy ON sec.school_year_id = sy.school_year_id
            LEFT JOIN class_subjects cs ON cs.section_id = sec.section_id AND cs.teacher_id = ?
            LEFT JOIN grade_classes gc ON gc.section = sec.section_name AND gc.grade_level = sec.grade_level
            WHERE sy.status = 'Active'
              AND (sec.adviser_id = ? OR cs.teacher_id IS NOT NULL)
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute([$u_id, $t_id, $t_id]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    }
    exit;
}

// POST /api/classes
if ($method === 'POST' && $path === 'api/classes') {
    $data = json_decode(file_get_contents('php://input'), true);
    $teacher = $data['teacher'];
    $grade_level = $data['gradeLevel'];
    $section = $data['section'];
    $sy = $data['sy'] ?? '';

    $id = preg_replace('/\s+/', '_', $grade_level) . '_' . preg_replace('/\s+/', '_', $section);

    // Get teacher id
    $t_stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    $t_stmt->execute([$teacher]);
    $t_row = $t_stmt->fetch();
    $teacher_id = $t_row ? $t_row['id'] : null;

    $stmt = $pdo->prepare("INSERT INTO grade_classes (id, teacher_id, section, grade_level, school_year) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE teacher_id=VALUES(teacher_id)");
    $stmt->execute([$id, $teacher_id, $section, $grade_level, $sy]);

    echo json_encode(['success' => true, 'classId' => $id]);
    exit;
}

// GET /api/subjects
if ($method === 'GET' && strpos($path, 'api/subjects') !== false) {
    // Optionally take a gradeLevel param
    $grade = $_GET['gradeLevel'] ?? null;
    if ($grade) {
        $stmt = $pdo->prepare("SELECT subject_name, semester FROM subjects WHERE grade_level = ? ORDER BY subject_id ASC");
        $stmt->execute([$grade]);
    } else {
        $stmt = $pdo->query("SELECT subject_name, grade_level, semester FROM subjects ORDER BY grade_level, subject_id ASC");
    }
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

// GET /api/class/:id
if ($method === 'GET' && preg_match('/api\/class\/(.+)/', $path, $matches)) {
    $class_id = $matches[1];
    
    // Get class meta
    $stmt = $pdo->prepare("SELECT * FROM grade_classes WHERE id = ?");
    $stmt->execute([$class_id]);
    $class = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($class) {
        // Fetch all student records for this class
        // In the original system, everything is in one file. 
        // We'll simulate this by returning a combined object.
        $stmt = $pdo->prepare("SELECT grade_data_json FROM grade_records WHERE class_id = ? LIMIT 1");
        $stmt->execute([$class_id]);
        $record = $stmt->fetch();

        if ($record) {
            echo $record['grade_data_json'];
        } else {
            // Return empty structure
            echo json_encode([
                'meta' => $class,
                'settings' => ['weights' => ['ww' => 0.25, 'pt' => 0.5, 'qa' => 0.25]],
                'students' => []
            ]);
        }
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
    }
    exit;
}

// POST /api/class/:id/update
if ($method === 'POST' && preg_match('/api\/class\/(.+)\/update/', $path, $matches)) {
    $class_id = $matches[1];
    $data_json = file_get_contents('php://input');
    
    $stmt = $pdo->prepare("INSERT INTO grade_records (class_id, grade_data_json) VALUES (?, ?) ON DUPLICATE KEY UPDATE grade_data_json = VALUES(grade_data_json)");
    $stmt->execute([$class_id, $data_json]);

    echo json_encode(['success' => true]);
    exit;
}

// GET /api/users
if ($method === 'GET' && $path === 'api/users') {
    $stmt = $pdo->query("SELECT id, COALESCE(username, id_number) as userid, full_name as fullname, role, photo as profileImage FROM users WHERE role IN ('admin', 'teacher')");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

// POST /api/register
if ($method === 'POST' && $path === 'api/register') {
    $data = json_decode(file_get_contents('php://input'), true);
    $userid = $data['userid'];
    $fullname = $data['fullname'];
    $password = password_hash($data['password'], PASSWORD_DEFAULT);
    $profileImage = $data['profileImage'] ?? 'default.png';

    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, full_name, password_hash, id_number, role, photo, status) VALUES (?, ?, ?, ?, 'teacher', ?, 'active')");
        $stmt->execute([$userid, $fullname, $password, $userid, $profileImage]);
        echo json_encode(['message' => 'Teacher registered successfully']);
    } catch (PDOException $e) {
        echo json_encode(['message' => 'Failed to register: ' . $e->getMessage()]);
    }
    exit;
}

// POST /api/reset-password
if ($method === 'POST' && $path === 'api/reset-password') {
    $data = json_decode(file_get_contents('php://input'), true);
    $userid = $data['userid'];
    $newPassword = password_hash($data['newPassword'], PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE username = ? OR id_number = ?");
    $stmt->execute([$newPassword, $userid, $userid]);
    echo json_encode(['message' => 'Password reset successfully']);
    exit;
}

// POST /api/users/delete
if ($method === 'POST' && $path === 'api/users/delete') {
    $data = json_decode(file_get_contents('php://input'), true);
    $userid = $data['userid'];

    $stmt = $pdo->prepare("DELETE FROM users WHERE username = ? OR id_number = ?");
    $stmt->execute([$userid, $userid]);
    echo json_encode(['success' => true]);
    exit;
}

// GET /api/teacher-load?teacher=...
if ($method === 'GET' && strpos($path, 'api/teacher-load') !== false) {
    $teacher_username = $_GET['teacher'] ?? '';
    
    // Get Teacher Info
    $t_stmt = $pdo->prepare("SELECT t.teacher_id, u.id as user_id FROM users u JOIN teachers t ON u.id = t.user_id WHERE u.username = ? OR u.id_number = ? LIMIT 1");
    $t_stmt->execute([$teacher_username, $teacher_username]);
    $teacher_info = $t_stmt->fetch();
    
    // If user is Admin/Superadmin (or fundamentally not assigned to a teacher profile), they will have no teacher load.
    // We return an empty array instead of an error object so the frontend data.map() doesn't fail.
    if (!$teacher_info) {
        echo json_encode([]);
        exit;
    }
    
    $t_id = $teacher_info['teacher_id'];
    $u_id = $teacher_info['user_id'];

    // Subjects directly assigned to teacher
    // Plus subjects in sections they advise
    $query = "
        SELECT 
            cs.class_subject_id, sub.subject_name, sec.section_name, sec.grade_level,
            (SELECT COUNT(*) FROM enrollments e WHERE e.section_id = sec.section_id AND e.enrollment_status = 'Enrolled') as student_count,
            CASE WHEN sec.adviser_id = ? THEN 'Adviser' ELSE 'Subject Teacher' END as role,
            (SELECT COUNT(*) FROM grades g WHERE g.class_subject_id = cs.class_subject_id AND g.quarter = '1st Quarter' AND g.final_grade IS NOT NULL) as q1_count,
            (SELECT COUNT(*) FROM grades g WHERE g.class_subject_id = cs.class_subject_id AND g.quarter = '2nd Quarter' AND g.final_grade IS NOT NULL) as q2_count,
            (SELECT COUNT(*) FROM grades g WHERE g.class_subject_id = cs.class_subject_id AND g.quarter = '3rd Quarter' AND g.final_grade IS NOT NULL) as q3_count,
            (SELECT COUNT(*) FROM grades g WHERE g.class_subject_id = cs.class_subject_id AND g.quarter = '4th Quarter' AND g.final_grade IS NOT NULL) as q4_count
        FROM class_subjects cs
        JOIN subjects sub ON cs.subject_id = sub.subject_id
        JOIN sections sec ON cs.section_id = sec.section_id
        JOIN school_year sy ON cs.school_year_id = sy.school_year_id
        WHERE (cs.teacher_id = ? OR sec.adviser_id = ?)
          AND sy.status = 'Active'
        ORDER BY sec.grade_level, sec.section_name
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$t_id, $t_id, $t_id]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

// GET /api/grading-students?class_subject_id=...
if ($method === 'GET' && strpos($path, 'api/grading-students') !== false) {
    $cs_id = $_GET['class_subject_id'] ?? '';
    
    $stmt = $pdo->prepare("
        SELECT s.student_id, s.first_name, s.last_name, g.quarter, g.final_grade, g.ww, g.pt, g.qa
        FROM class_subjects cs
        JOIN sections sec ON cs.section_id = sec.section_id
        JOIN enrollments e ON e.section_id = sec.section_id
        JOIN students s ON e.student_id = s.student_id
        LEFT JOIN grades g ON g.student_id = s.student_id AND g.class_subject_id = cs.class_subject_id
        WHERE cs.class_subject_id = ?
          AND e.enrollment_status = 'Enrolled'
        ORDER BY s.last_name, s.first_name
    ");
    $stmt->execute([$cs_id]);
    $raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group grades by student
    $students = [];
    foreach($raw as $r) {
        $sid = $r['student_id'];
        if (!isset($students[$sid])) {
            $students[$sid] = [
                'student_id' => $sid,
                'name' => $r['last_name'] . ', ' . $r['first_name'],
                'grades' => [
                    '1st Quarter' => ['final' => '', 'ww' => '', 'pt' => '', 'qa' => ''],
                    '2nd Quarter' => ['final' => '', 'ww' => '', 'pt' => '', 'qa' => ''],
                    '3rd Quarter' => ['final' => '', 'ww' => '', 'pt' => '', 'qa' => ''],
                    '4th Quarter' => ['final' => '', 'ww' => '', 'pt' => '', 'qa' => '']
                ]
            ];
        }
        if ($r['quarter']) {
            $students[$sid]['grades'][$r['quarter']] = [
                'final' => $r['final_grade'],
                'ww' => $r['ww'],
                'pt' => $r['pt'],
                'qa' => $r['qa']
            ];
        }
    }
    
    echo json_encode(array_values($students));
    exit;
}

// POST /api/save-grades
if ($method === 'POST' && $path === 'api/save-grades') {
    $data = json_decode(file_get_contents('php://input'), true);
    $grades = isset($data[0]) ? $data : [$data];
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            INSERT INTO grades (student_id, class_subject_id, quarter, final_grade, ww, pt, qa) 
            VALUES (?, ?, ?, ?, ?, ?, ?) 
            ON DUPLICATE KEY UPDATE 
                final_grade = VALUES(final_grade),
                ww = VALUES(ww),
                pt = VALUES(pt),
                qa = VALUES(qa)
        ");
        foreach($grades as $g) {
            $stmt->execute([
                $g['student_id'], 
                $g['class_subject_id'], 
                $g['quarter'], 
                $g['grade'], // Mapping 'grade' parameter to final_grade
                $g['ww'] ?? null,
                $g['pt'] ?? null,
                $g['qa'] ?? null
            ]);
        }
        $pdo->commit();
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
    }
    exit;
}

// GET /api/enrolled-students
if ($method === 'GET' && strpos($path, 'api/enrolled-students') !== false) {
    $grade = $_GET['gradeLevel'] ?? '';
    $section = $_GET['section'] ?? '';

    if (!$grade || !$section) {
        http_response_code(400);
        echo json_encode(['error' => 'gradeLevel and section are required']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT s.student_id, s.lrn, s.first_name, s.last_name, s.gender, sec.grade_level, sec.section_name 
        FROM enrollments e
        JOIN students s ON e.student_id = s.student_id
        JOIN sections sec ON e.section_id = sec.section_id
        WHERE sec.grade_level = ? 
          AND sec.section_name = ? 
          AND e.enrollment_status = 'Enrolled'
          AND e.school_year_id = (SELECT school_year_id FROM school_year WHERE status = 'active' LIMIT 1)
        ORDER BY s.last_name ASC, s.first_name ASC
    ");
    $stmt->execute([$grade, $section]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

// Fallback
http_response_code(404);
echo json_encode(['error' => 'Endpoint not found: ' . $path]);
