<?php
session_start();
require_once 'config.php';

// Security Check
if(!isset($_SESSION["loggedin"]) || strtolower($_SESSION["role"]) !== "admin") { 
    header("location: login"); exit; 
}

// Handle Academic Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_sy'])) {
        $sy = trim($_POST['school_year']);
        $pdo->prepare("INSERT INTO school_year (school_year, status) VALUES (?, 'active')")->execute([$sy]);
        $_SESSION['msg'] = "✅ School Year $sy created.";
    }

    if (isset($_POST['add_teacher'])) {
        $eid = trim($_POST['employee_id']);
        $fname = trim($_POST['first_name']);
        $lname = trim($_POST['last_name']);
        $email = trim($_POST['email']);
        $pos = trim($_POST['position']);
        
        // Check if ID exists first
        $check = $pdo->prepare("SELECT id FROM users WHERE id_number = ?");
        $check->execute([$eid]);
        if ($check->fetch()) {
            $_SESSION['msg'] = "❌ Error: Employee ID $eid is already in use.";
            $_SESSION['msg_type'] = "error";
        } else {
            $pdo->beginTransaction();
            try {
                $username = strtolower($fname . $lname);
                $password = password_hash('password123', PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (id_number, role, full_name, username, password_hash, status) VALUES (?, 'teacher', ?, ?, ?, 'active')")
                    ->execute([$eid, "$fname $lname", $username, $password]);
                $u_id = $pdo->lastInsertId();
                
                $pdo->prepare("INSERT INTO teachers (employee_id, first_name, last_name, email, position, user_id) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute([$eid, $fname, $lname, $email, $pos, $u_id]);
                $pdo->commit();
                $_SESSION['msg'] = "✅ Teacher $fname $lname added.";
            } catch (Exception $e) { 
                $pdo->rollBack(); 
                $_SESSION['msg'] = "❌ Error: " . $e->getMessage(); 
                $_SESSION['msg_type'] = "error"; 
            }
        }
    }

    if (isset($_POST['add_section'])) {
        $name = trim($_POST['section_name']);
        $grade = $_POST['grade_level'];
        $adv = $_POST['adviser_id'];
        $sy = $_POST['sy_id'];
        $start = $_POST['schedule_start'] ?? '07:30:00';
        $end = $_POST['schedule_end'] ?? '17:00:00';
        $pdo->prepare("INSERT INTO sections (section_name, grade_level, adviser_id, school_year_id, schedule_start, schedule_end) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$name, $grade, $adv, $sy, $start, $end]);
        $_SESSION['msg'] = "✅ Section $name added.";
    }

    if (isset($_POST['add_subject'])) {
        $name = trim($_POST['subject_name']);
        $grade = $_POST['grade_level'];
        $sem = $_POST['semester'] ?? 'Full Year';
        $pdo->prepare("INSERT INTO subjects (subject_name, grade_level, semester) VALUES (?, ?, ?)")->execute([$name, $grade, $sem]);
        $_SESSION['msg'] = "✅ Subject $name added.";
    }

    if (isset($_POST['update_subject'])) {
        $name = trim($_POST['subject_name']);
        $grade = $_POST['grade_level'];
        $sem = $_POST['semester'] ?? 'Full Year';
        $id = $_POST['subject_id'];
        $pdo->prepare("UPDATE subjects SET subject_name = ?, grade_level = ?, semester = ? WHERE subject_id = ?")->execute([$name, $grade, $sem, $id]);
        $_SESSION['msg'] = "✅ Subject $name updated.";
    }

    if (isset($_POST['delete_subject'])) {
        $id = $_POST['subject_id'];
        $pdo->prepare("DELETE FROM subjects WHERE subject_id = ?")->execute([$id]);
        $_SESSION['msg'] = "✅ Subject deleted.";
    }

    if (isset($_POST['assign_subject'])) {
        $sub_id = $_POST['subject_id'];
        $teacher_id = $_POST['teacher_id'];
        $section_id = $_POST['section_id'];
        $sy_id = $_POST['sy_id'];
        
        try {
            $pdo->prepare("INSERT INTO class_subjects (subject_id, teacher_id, section_id, school_year_id) VALUES (?, ?, ?, ?)")
                ->execute([$sub_id, $teacher_id, $section_id, $sy_id]);
            $_SESSION['msg'] = "✅ Subject assigned to teacher.";
        } catch (Exception $e) { 
            $_SESSION['msg'] = "❌ Error: This assignment already exists."; 
            $_SESSION['msg_type'] = "error"; 
        }
    }

    if (isset($_POST['delete_assignment'])) {
        $cs_id = $_POST['cs_id'];
        $pdo->prepare("DELETE FROM class_subjects WHERE class_subject_id = ?")->execute([$cs_id]);
        $_SESSION['msg'] = "✅ Subject assignment removed.";
    }

    header("Location: admin_academic");
    exit;
}

// Fetch messages from session
$msg = $_SESSION['msg'] ?? "";
$msg_type = $_SESSION['msg_type'] ?? "success";
unset($_SESSION['msg'], $_SESSION['msg_type']);

// Fetch Data for UI
$school_year = $pdo->query("SELECT * FROM school_year ORDER BY school_year DESC")->fetchAll();
$teachers = $pdo->query("SELECT * FROM teachers ORDER BY last_name ASC")->fetchAll();
$subjects = $pdo->query("SELECT * FROM subjects ORDER BY subject_id ASC")->fetchAll();
$sections = $pdo->query("SELECT s.*, t.first_name, t.last_name, sy.school_year as sy_name FROM sections s LEFT JOIN teachers t ON s.adviser_id = t.teacher_id LEFT JOIN school_year sy ON s.school_year_id = sy.school_year_id")->fetchAll();
$assignments = $pdo->query("SELECT cs.*, s.subject_name, t.first_name, t.last_name, sec.section_name, sec.grade_level, sy.school_year FROM class_subjects cs JOIN subjects s ON cs.subject_id = s.subject_id JOIN teachers t ON cs.teacher_id = t.teacher_id JOIN sections sec ON cs.section_id = sec.section_id JOIN school_year sy ON cs.school_year_id = sy.school_year_id ORDER BY sy.school_year DESC, sec.grade_level, sec.section_name")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Setup | Unified Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { 
            --primary: #2563eb; 
            --bg: #f8fafc; 
            --card: #ffffff; 
            --text: #0f172a; 
            --text-dim: #64748b;
            --border: rgba(148, 163, 184, 0.2); 
            --sidebar-bg: #0f172a;
            --sidebar-text: #94a3b8;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
        }
        
        body.dark-mode {
            --bg: #020617;
            --card: #1e293b;
            --text: #f1f5f9;
            --text-dim: #94a3b8;
            --border: rgba(255, 255, 255, 0.1);
            --sidebar-bg: #020617;
        }

        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); margin: 0; padding: 0; min-height: 100vh; display: flex; }
        .sidebar { width: 260px; background: var(--sidebar-bg); color: white; height: 100vh; position: fixed; padding: 24px 20px; box-sizing: border-box; display: flex; flex-direction: column; z-index: 1000; }
        .sidebar h2 { font-size: 1.25rem; font-weight: 800; color: white; margin-bottom: 30px; letter-spacing: -0.02em; display: flex; align-items: center; gap: 12px; }
        .sidebar-label { font-size: 0.65rem; font-weight: 800; color: #64748b; margin: 20px 0 10px 10px; text-transform: uppercase; letter-spacing: 1px; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 16px; color: #94a3b8; text-decoration: none; border-radius: 12px; margin-bottom: 4px; font-weight: 600; font-size: 0.9rem; transition: 0.2s; }
        .nav-link:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2); }
        .nav-link i { font-size: 1.1rem; width: 20px; text-align: center; }
        .btn-logout { margin-top: auto; color: #ef4444 !important; background: rgba(239, 68, 68, 0.1); border-radius: 12px; display: flex; align-items: center; gap: 12px; padding: 12px 16px; text-decoration: none; font-weight: 600; }
        .btn-logout:hover { background: #ef4444; color: white !important; }
        
        .main { margin-left: 260px; padding: 40px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .card { background: var(--card); border-radius: 12px; border: 1px solid var(--border); padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); color: var(--text); }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; }
        
        h3 { margin-top: 0; font-size: 1.1rem; border-bottom: 1px solid var(--border); padding-bottom: 12px; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 6px; color: #64748b; }
        input, select { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px; box-sizing: border-box; }
        .btn { padding: 10px 20px; border-radius: 8px; border: none; font-weight: 600; cursor: pointer; transition: 0.2s; }
        .btn-primary { background: var(--primary); color: white; width: 100%; }
        .btn-primary:hover { background: #1d4ed8; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { text-align: left; padding: 12px; background: #f1f5f9; font-size: 0.8rem; text-transform: uppercase; color: #64748b; }
        td { padding: 12px; border-bottom: 1px solid var(--border); font-size: 0.9rem; }
        .badge { padding: 4px 8px; border-radius: 100px; font-size: 0.7rem; font-weight: 700; }
        .badge-active { background: #dcfce7; color: #166534; }

        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; }
        .modal-content { background: var(--card); padding: 24px; border-radius: 12px; width: 100%; max-width: 400px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); color: var(--text); }
        
        #darkModeToggle {
            background: rgba(37, 99, 235, 0.1); 
            color: var(--primary); 
            border: none; 
            border-radius: 50%; 
            width: 40px; 
            height: 40px; 
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.3s ease; }
            .sidebar.active { transform: translateX(0); }
            .main { margin-left: 0; width: 100%; padding: 20px; }
            .mobile-toggle { display: flex !important; }
        }

        @media (max-width: 768px) {
            .header { flex-direction: column; align-items: flex-start !important; gap: 15px; }
            .grid { grid-template-columns: 1fr; }
            .card { overflow-x: auto; }
            table { min-width: 600px; }
        }

        .mobile-toggle {
            display: none;
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            align-items: center;
            justify-content: center;
            z-index: 2000;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.4);
        }
    </style>
</head>
<body>

<div class="mobile-toggle" onclick="document.querySelector('.sidebar').classList.toggle('active')">
    <i class="bi bi-list" style="font-size: 1.5rem;"></i>
</div>

<div class="sidebar">
    <h2><i class="bi bi-calendar-check-fill"></i> SCHOOL HUB</h2>
    
    <div class="sidebar-label">Admin</div>
    <a href="index" class="nav-link"><i class="bi bi-house-door-fill"></i> Home Hub</a>
    
    <div class="sidebar-label">Academic Setup</div>
    <a href="admin_academic" class="nav-link active"><i class="bi bi-book-fill"></i> Academic Setup</a>
    
    <a href="logout" class="nav-link btn-logout"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
</div>

<div class="main">
    <div class="header">
        <div>
            <h1 style="margin:0; font-size: 2.25rem; font-weight: 800; letter-spacing: -0.03em;">Academic Setup</h1>
            <p style="margin: 5px 0 0 0; color: var(--text-dim); font-weight: 500;">Configure school years, faculty, sections, and subjects.</p>
        </div>
        <div style="display:flex; align-items:center; gap:20px;">
            <div style="font-weight:700; color:var(--primary); font-size: 0.9rem;"><i class="bi bi-patch-check-fill"></i> Verified Structure</div>
            <button id="darkModeToggle" style="background: rgba(37, 99, 235, 0.1); color: var(--primary); border: none; border-radius: 12px; width: 40px; height: 40px; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                <i class="bi bi-moon-fill"></i>
            </button>
        </div>
    </div>

    <?php if($msg): ?>
        <div style="padding:15px; background:<?= $msg_type=='success'?'#dcfce7':'#fee2e2' ?>; color:<?= $msg_type=='success'?'#166534':'#991b1b' ?>; border-radius:10px; margin-bottom:20px;">
            <?= $msg ?>
        </div>
    <?php endif; ?>

    <div class="grid">
        <!-- Step 1: School Year -->
        <div class="card">
            <h3>Step 1: School Year</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Add New School Year</label>
                    <input type="text" name="school_year" placeholder="e.g. 2025-2026" required>
                </div>
                <button name="add_sy" class="btn btn-primary">Create Year</button>
            </form>
            <table>
                <thead><tr><th>Year</th><th>Status</th></tr></thead>
                <tbody>
                    <?php foreach($school_year as $sy): ?>
                    <tr>
                        <td><?= $sy['school_year'] ?></td>
                        <td><span class="badge badge-active"><?= $sy['status'] ?></span></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Step 2: Teachers -->
        <div class="card">
            <h3>Step 2: Add Faculty</h3>
            <form method="POST">
                <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div class="form-group">
                        <label>Employee ID</label>
                        <input type="text" name="employee_id" required>
                    </div>
                    <div class="form-group">
                        <label>Position</label>
                        <input type="text" name="position" placeholder="e.g. Teacher I">
                    </div>
                </div>
                <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email">
                </div>
                <button name="add_teacher" class="btn btn-primary">Register Teacher</button>
            </form>
            <div style="margin-top:20px; max-height:300px; overflow-y:auto; border-top:1px solid var(--border); padding-top:15px;">
                <h4 style="font-size:0.9rem; color:var(--text-dim); margin-bottom:10px;">Registered Faculty</h4>
                <table style="font-size:0.85rem;">
                    <thead><tr><th>Name</th><th>ID</th><th>Position</th></tr></thead>
                    <tbody>
                        <?php foreach($teachers as $t): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($t['first_name'] . ' ' . $t['last_name']) ?></strong></td>
                            <td><?= htmlspecialchars($t['employee_id']) ?></td>
                            <td><?= htmlspecialchars($t['position']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Step 3: Sections -->
        <div class="card">
            <h3>Step 3: Create Sections</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Section Name</label>
                    <input type="text" name="section_name" placeholder="e.g. Rizal" required>
                </div>
                <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div class="form-group">
                        <label>Grade Level</label>
                        <select name="grade_level">
                            <option value="7">Grade 7</option>
                            <option value="8">Grade 8</option>
                            <option value="9">Grade 9</option>
                            <option value="10">Grade 10</option>
                            <option value="11">Grade 11</option>
                            <option value="12">Grade 12</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Adviser</label>
                        <select name="adviser_id">
                            <?php foreach($teachers as $t): ?>
                                <option value="<?= $t['teacher_id'] ?>"><?= $t['first_name'] . ' ' . $t['last_name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div class="form-group">
                        <label>School Year</label>
                        <select name="sy_id">
                            <?php foreach($school_year as $sy): ?>
                                <option value="<?= $sy['school_year_id'] ?>"><?= $sy['school_year'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div class="form-group">
                        <label>Class Start Time</label>
                        <input type="time" name="schedule_start" value="07:30">
                    </div>
                    <div class="form-group">
                        <label>Class End Time</label>
                        <input type="time" name="schedule_end" value="17:00">
                    </div>
                </div>
                <button name="add_section" class="btn btn-primary">Create Section</button>
            </form>
        </div>

        <!-- Step 4: Subjects -->
        <div class="card">
            <h3>Step 4: Subjects</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Subject Name</label>
                    <input type="text" name="subject_name" placeholder="e.g. Mathematics" required>
                </div>
                <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div class="form-group">
                        <label>Grade Level</label>
                        <select name="grade_level" id="add_grade_level" onchange="toggleSemester(this.value, 'add_semester_group')" required>
                            <option value="7">Grade 7</option>
                            <option value="8">Grade 8</option>
                            <option value="9">Grade 9</option>
                            <option value="10">Grade 10</option>
                            <option value="11">Grade 11 (Senior High)</option>
                            <option value="12">Grade 12 (Senior High)</option>
                        </select>
                    </div>
                    <div class="form-group" id="add_semester_group" style="display:none;">
                        <label>Semester</label>
                        <select name="semester">
                            <option value="Full Year">Full Year</option>
                            <option value="1st Semester">1st Semester</option>
                            <option value="2nd Semester">2nd Semester</option>
                        </select>
                    </div>
                </div>
                <button name="add_subject" class="btn btn-primary">Add Subject</button>
            </form>
        </div>
        <!-- Step 5: Assign Subject to Teacher -->
        <div class="card">
            <h3>Step 5: Subject Assignment</h3>
            <form method="POST">
                <div class="form-group">
                    <label>Select Teacher</label>
                    <select name="teacher_id" required>
                        <option value="">-- Choose Teacher --</option>
                        <?php foreach($teachers as $t): ?>
                            <option value="<?= $t['teacher_id'] ?>"><?= $t['first_name'] . ' ' . $t['last_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Select Subject</label>
                    <select name="subject_id" required>
                        <option value="">-- Choose Subject --</option>
                        <?php foreach($subjects as $sub): ?>
                            <option value="<?= $sub['subject_id'] ?>"><?= $sub['subject_name'] ?> (Grade <?= $sub['grade_level'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                    <div class="form-group">
                        <label>Target Section</label>
                        <select name="section_id" required>
                            <option value="">-- Choose Section --</option>
                            <?php foreach($sections as $sec): ?>
                                <option value="<?= $sec['section_id'] ?>">Grade <?= $sec['grade_level'] ?> - <?= $sec['section_name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>School Year</label>
                        <select name="sy_id" required>
                            <?php foreach($school_year as $sy): ?>
                                <option value="<?= $sy['school_year_id'] ?>"><?= $sy['school_year'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <button name="assign_subject" class="btn btn-primary">Assign Subject</button>
            </form>
        </div>
    </div>

    <!-- Registered Subject Assignments -->
    <div class="card" style="margin-top:20px;">
        <h3>Registered Teacher Assignments</h3>
        <table style="width:100%;">
            <thead>
                <tr>
                    <th>Teacher</th>
                    <th>Subject</th>
                    <th>Section</th>
                    <th>S.Y.</th>
                    <th style="text-align:right;">Remove</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($assignments as $a): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($a['first_name'] . ' ' . $a['last_name']) ?></strong></td>
                    <td><?= htmlspecialchars($a['subject_name']) ?></td>
                    <td>Grade <?= htmlspecialchars($a['grade_level'] . ' - ' . $a['section_name']) ?></td>
                    <td><?= htmlspecialchars($a['school_year']) ?></td>
                    <td style="text-align:right;">
                        <form method="POST" style="display:inline;" onsubmit="return confirm('Remove this teaching assignment?');">
                            <input type="hidden" name="cs_id" value="<?= $a['class_subject_id'] ?>">
                            <button type="submit" name="delete_assignment" class="btn" style="padding:6px 12px; font-size:0.8rem; background:#fee2e2; color:#991b1b;"><i class="fa-solid fa-unlink"></i> Unlink</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Active Structure Summary -->
    <div class="card" style="margin-top:20px;">
        <h3>Academic Structure Catalog</h3>
        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px;">
            <div>
                <h4 style="margin-top:0; color:var(--text-dim);">Registered Sections</h4>
                <table>
                    <thead><tr><th>Section</th><th>Grade</th><th>Schedule</th><th>Adviser</th><th>SY</th></tr></thead>
                    <tbody>
                        <?php foreach($sections as $s): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($s['section_name']) ?></strong></td>
                            <td>Grade <?= $s['grade_level'] ?></td>
                            <td style="font-size:0.8rem;"><?= date("g:iA", strtotime($s['schedule_start'])) ?> - <?= date("g:iA", strtotime($s['schedule_end'])) ?></td>
                            <td><?= htmlspecialchars($s['first_name'] . ' ' . $s['last_name']) ?></td>
                            <td><?= htmlspecialchars($s['sy_name']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($sections)): ?>
                            <tr><td colspan="4" style="text-align:center; color:var(--text-dim);">No sections added yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div>
                <h4 style="margin-top:0; color:var(--text-dim);">Registered Subjects</h4>
                <?php 
                $grouped_subjects = [];
                foreach($subjects as $sub) {
                    $grade = (int)$sub['grade_level'];
                    $sem = ($grade >= 11) ? ($sub['semester'] ?: 'Full Year') : 'Full Year';
                    $grouped_subjects[$grade][$sem][] = $sub;
                }
                ksort($grouped_subjects);
                ?>
                <?php if(empty($grouped_subjects)): ?>
                    <p style="text-align:center; color:var(--text-dim);">No subjects added yet.</p>
                <?php else: ?>
                    <?php foreach($grouped_subjects as $grade => $sems): ?>
                        <div style="background:var(--bg); border:1px solid var(--border); padding:15px; border-radius:12px; margin-bottom:15px;">
                            <h5 style="margin:0 0 10px 0; color:var(--primary); font-size:1rem;">Grade <?= $grade ?></h5>
                            <?php 
                            $sem_order = ['Full Year', '1st Semester', '2nd Semester'];
                            $sorted_sems = [];
                            foreach($sem_order as $so) {
                                if(isset($sems[$so])) $sorted_sems[$so] = $sems[$so];
                            }
                            ?>
                            <?php foreach($sorted_sems as $sem_name => $subs): ?>
                                <?php if($grade >= 11 && $sem_name !== 'Full Year'): ?>
                                    <div style="font-size:0.8rem; font-weight:700; color:var(--text-dim); text-transform:uppercase; margin-top:10px; margin-bottom:5px; padding-bottom:4px; border-bottom:1px dashed var(--border);"><?= $sem_name ?></div>
                                <?php elseif($grade >= 11 && $sem_name === 'Full Year'): ?>
                                    <div style="font-size:0.8rem; font-weight:700; color:var(--text-dim); text-transform:uppercase; margin-top:10px; margin-bottom:5px; padding-bottom:4px; border-bottom:1px dashed var(--border);">Full Year Subjects</div>
                                <?php endif; ?>
                                <table style="margin:0; width:100%; border-collapse:collapse;">
                                    <tbody>
                                        <?php foreach($subs as $sub): ?>
                                        <tr>
                                            <td style="padding:8px; border-bottom:1px solid #e2e8f0; font-weight:500;">
                                                <?= htmlspecialchars($sub['subject_name']) ?>
                                            </td>
                                            <td style="padding:8px; border-bottom:1px solid #e2e8f0; text-align:right; white-space:nowrap;">
                                                <button type="button" class="btn" onclick='editSubject(<?= json_encode($sub) ?>)' style="padding:6px 10px; font-size:0.8rem; background:#e0f2fe; color:#0369a1; border-radius:8px; margin-right:4px;" title="Edit Name/Grade"><i class="fa-solid fa-pen"></i></button>
                                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this subject permanently?');">
                                                    <input type="hidden" name="subject_id" value="<?= $sub['subject_id'] ?>">
                                                    <button type="submit" name="delete_subject" class="btn" style="padding:6px 10px; font-size:0.8rem; background:#fee2e2; color:#991b1b; border-radius:8px;" title="Delete"><i class="fa-solid fa-trash"></i></button>
                                                </form>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Edit Subject Modal -->
<div id="editSubjectModal" class="modal">
    <div class="modal-content">
        <h3 style="border:none; margin-bottom:15px;"><i class="fa-solid fa-book text-primary" style="margin-right:8px;"></i> Edit Subject</h3>
        <form method="POST">
            <input type="hidden" name="subject_id" id="edit_subject_id">
            <div class="form-group">
                <label>Subject Name</label>
                <input type="text" name="subject_name" id="edit_subject_name" required>
            </div>
            <div class="form-row" style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div class="form-group">
                    <label>Target Grade Level</label>
                    <select name="grade_level" id="edit_subject_grade" onchange="toggleSemester(this.value, 'edit_semester_group')" required>
                        <option value="7">Grade 7</option>
                        <option value="8">Grade 8</option>
                        <option value="9">Grade 9</option>
                        <option value="10">Grade 10</option>
                        <option value="11">Grade 11</option>
                        <option value="12">Grade 12</option>
                    </select>
                </div>
                <div class="form-group" id="edit_semester_group" style="display:none;">
                    <label>Semester</label>
                    <select name="semester" id="edit_subject_semester">
                        <option value="Full Year">Full Year</option>
                        <option value="1st Semester">1st Semester</option>
                        <option value="2nd Semester">2nd Semester</option>
                    </select>
                </div>
            </div>
            <div style="display:flex; gap:10px; margin-top:24px;">
                <button type="submit" name="update_subject" class="btn btn-primary" style="flex:1;">Save Update</button>
                <button type="button" class="btn" onclick="closeSubModal()" style="flex:1; background:#e2e8f0; color:#475569;">Cancel</button>
            </div>
        </form>
    </div>
</div>

</script>
<script>
function toggleSemester(grade, groupId) {
    const group = document.getElementById(groupId);
    if (grade === '11' || grade === '12') {
        group.style.display = 'block';
    } else {
        group.style.display = 'none';
        // Reset to full year automatically
        const select = group.querySelector('select');
        if(select) select.value = 'Full Year';
    }
}

function editSubject(sub) {
    document.getElementById('edit_subject_id').value = sub.subject_id;
    document.getElementById('edit_subject_name').value = sub.subject_name;
    document.getElementById('edit_subject_grade').value = sub.grade_level;
    document.getElementById('edit_subject_semester').value = sub.semester || 'Full Year';
    
    toggleSemester(sub.grade_level, 'edit_semester_group');
    
    document.getElementById('editSubjectModal').style.display = 'flex';
}
function closeSubModal() {
    document.getElementById('editSubjectModal').style.display = 'none';
}
window.onclick = function(event) {
    if (event.target == document.getElementById('editSubjectModal')) {
        closeSubModal();
    }
}
</script>

    <script>
        const darkModeToggle = document.getElementById('darkModeToggle');
        const body = document.body;
        const icon = darkModeToggle.querySelector('i');

        if (localStorage.getItem('dark-mode') === 'enabled') {
            body.classList.add('dark-mode');
            icon.classList.replace('bi-moon-fill', 'bi-sun-fill');
        }

        darkModeToggle.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            if (body.classList.contains('dark-mode')) {
                localStorage.setItem('dark-mode', 'enabled');
                icon.classList.replace('bi-moon-fill', 'bi-sun-fill');
            } else {
                localStorage.setItem('dark-mode', 'disabled');
                icon.classList.replace('bi-sun-fill', 'bi-moon-fill');
            }
        });
    </script>
</body>
</html>
