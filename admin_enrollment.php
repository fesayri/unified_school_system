<?php
session_start();
require 'config.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== "admin") {
    header("location: login.php");
    exit;
}

$msg = "";
$msg_type = "success";

// 1. Check Active School Year
$sy_query = $pdo->query("SELECT school_year_id, school_year FROM school_year WHERE status = 'Active' LIMIT 1");
$active_sy = $sy_query->fetch();

// Fetch Data for UI
$students = [];
$sections = [];

if ($active_sy) {
    // Registered students who are not yet enrolled in the active SY, or who are enrolled so we can view them
    $students = $pdo->query("
        SELECT s.student_id, u.id as user_id, s.lrn, s.first_name, s.last_name, 
               e.enrollment_status, sec.section_name, sec.grade_level
        FROM students s
        LEFT JOIN users u ON s.user_id = u.id
        LEFT JOIN enrollments e ON s.student_id = e.student_id AND e.school_year_id = {$active_sy['school_year_id']}
        LEFT JOIN sections sec ON e.section_id = sec.section_id
        ORDER BY s.last_name ASC
    ")->fetchAll();

    $sections = $pdo->query("SELECT * FROM sections WHERE school_year_id = {$active_sy['school_year_id']} ORDER BY grade_level ASC, section_name ASC")->fetchAll();
}

// Handle Form Submission: Enrollment processing
if (isset($_POST['enroll_student'])) {
    $student_id = $_POST['student_id'];
    $section_id = $_POST['section_id'];
    $status = $_POST['enrollment_status'];
    $sy_id = $active_sy['school_year_id'];

    try {
        $check = $pdo->prepare("SELECT enrollment_id FROM enrollments WHERE student_id = ? AND school_year_id = ?");
        $check->execute([$student_id, $sy_id]);
        
        if ($check->rowCount() > 0) {
            $pdo->prepare("UPDATE enrollments SET section_id = ?, enrollment_status = ? WHERE student_id = ? AND school_year_id = ?")
                ->execute([$section_id, $status, $student_id, $sy_id]);
            $msg = "✅ Enrollment updated successfully.";
        } else {
            $pdo->prepare("INSERT INTO enrollments (student_id, section_id, school_year_id, enrollment_status) VALUES (?, ?, ?, ?)")
                ->execute([$student_id, $section_id, $sy_id, $status]);
            $msg = "✅ Student enrolled successfully. Ready for Attendance, Grading, and Election.";
        }
        
        // Ensure role is student and activated
        $pdo->prepare("UPDATE users SET role = 'student', status = 'active' WHERE id = (SELECT user_id FROM students WHERE student_id = ? LIMIT 1)")->execute([$student_id]);
        
        // Refresh data
        header("Location: admin_enrollment.php?success=" . urlencode($msg));
        exit;
    } catch (PDOException $e) {
        $msg = "❌ Error: " . $e->getMessage();
        $msg_type = "error";
    }
}

if (isset($_POST['register_enroll_student'])) {
    $lrn = trim($_POST['new_lrn']);
    $user_id_num = trim($_POST['new_user_id']);
    $first_name = trim($_POST['new_first_name']);
    $last_name = trim($_POST['new_last_name']);
    $dob = $_POST['new_dob'] ?? null;
    $gender = $_POST['new_gender'];
    $section_id = $_POST['new_section_id'];
    $sy_id = $active_sy['school_year_id'];
    $status = 'Enrolled';

    try {
        $pdo->beginTransaction();
        
        $stmt_u = $pdo->prepare("INSERT INTO users (id_number, role, full_name, username, password_hash, status) VALUES (?, 'student', ?, ?, ?, 'active')");
        $pwd = password_hash($user_id_num, PASSWORD_DEFAULT);
        $full = "$first_name $last_name";
        $stmt_u->execute([$user_id_num, $full, $user_id_num, $pwd]);
        $user_id = $pdo->lastInsertId();

        $stmt_s = $pdo->prepare("INSERT INTO students (lrn, first_name, last_name, gender, date_of_birth, user_id) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt_s->execute([$lrn, $first_name, $last_name, $gender, $dob, $user_id]);
        $stu_id = $pdo->lastInsertId();

        $stmt_e = $pdo->prepare("INSERT INTO enrollments (student_id, section_id, school_year_id, enrollment_status) VALUES (?, ?, ?, ?)");
        $stmt_e->execute([$stu_id, $section_id, $sy_id, $status]);

        $pdo->commit();
        $msg = "✅ Student '$full' successfully Registered and Enrolled!";
        header("Location: admin_enrollment.php?success=" . urlencode($msg));
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $msg = "❌ Error: " . $e->getMessage();
        $msg_type = "error";
    }
}

if (isset($_GET['success'])) {
    $msg = $_GET['success'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enrollment Module | Unified System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { 
            --primary: #0284c7; 
            --bg: #f8fafc; 
            --card: #ffffff; 
            --text: #0f172a; 
            --text-dim: #64748b;
            --border: rgba(148, 163, 184, 0.2); 
            --sidebar-bg: #0f172a;
            --sidebar-text: #94a3b8;
            --success: #16a34a; 
            --warning: #d97706; 
            --danger: #ef4444;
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
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 4px 6px -1px rgba(2, 132, 199, 0.2); }
        .nav-link i { font-size: 1.1rem; width: 20px; text-align: center; }
        .btn-logout { margin-top: auto; color: #ef4444 !important; background: rgba(239, 68, 68, 0.1); border-radius: 12px; display: flex; align-items: center; gap: 12px; padding: 12px 16px; text-decoration: none; font-weight: 600; }
        .btn-logout:hover { background: #ef4444; color: white !important; }
        
        .main { margin-left: 260px; padding: 40px; }
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .card { background: var(--card); border-radius: 12px; border: 1px solid var(--border); padding: 24px; margin-bottom: 24px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); color: var(--text); }
        
        .alert { padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: 500; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-warning { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }

        .btn { padding: 10px 18px; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 0.9rem; transition: 0.2s; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-primary:hover { background: #0369a1; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { padding: 12px; border-bottom: 1px solid var(--border); text-align: left; font-size: 0.9rem; }
        th { background: rgba(0,0,0,0.02); font-weight: 600; color: var(--text-dim); }
        body.dark-mode th { background: rgba(255,255,255,0.05); }
        
        .badge { padding: 4px 10px; border-radius: 100px; font-size: 0.75rem; font-weight: 700; }
        .badge-enrolled { background: #dcfce7; color: #166534; }
        .badge-pending { background: #f1f5f9; color: #475569; }

        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: #475569; margin-bottom: 5px; }
        .form-control { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px; font-family: 'Inter'; font-size: 0.9rem; }
        
        .workflow-box { border-left: 4px solid var(--primary); padding-left: 15px; background: #f8fafc; padding: 15px; border-radius: 0 8px 8px 0; margin-bottom: 20px; }
        
        /* Modal */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; }
        .modal-content { background: var(--card); padding: 24px; border-radius: 12px; width: 100%; max-width: 450px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); color: var(--text); }
        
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
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.4);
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
    
    <div class="sidebar-label">Enrollment System</div>
    <a href="admin_enrollment" class="nav-link active"><i class="bi bi-person-plus-fill"></i> Enrollment Hub</a>
    
    <a href="logout" class="nav-link btn-logout"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
</div>

<div class="main">
    <div class="header">
        <div>
            <h1 style="margin: 0; font-size: 2.25rem; font-weight: 800; letter-spacing: -0.03em;">Enrollment Hub</h1>
            <p style="margin: 5px 0 0 0; color: var(--text-dim); font-weight: 500;">Manage official student enrollments and dispatch them to the ecosystem.</p>
        </div>
        <div style="display:flex; align-items:center; gap:20px;">
             <?php if($active_sy): ?>
                <span class="badge badge-enrolled" style="font-size:0.9rem; padding:8px 15px; background: rgba(22, 163, 74, 0.1); color: var(--success);"><i class="bi bi-calendar-check-fill"></i> Active SY: <?= $active_sy['school_year'] ?></span>
            <?php else: ?>
                <span class="badge" style="background:rgba(239, 68, 68, 0.1); color:var(--danger); font-size:0.9rem; padding:8px 15px;"><i class="bi bi-exclamation-triangle-fill"></i> No Active SY</span>
            <?php endif; ?>
            <button id="darkModeToggle" style="background: rgba(37, 99, 235, 0.1); color: #0284c7; border: none; border-radius: 12px; width: 40px; height: 40px; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                <i class="bi bi-moon-fill"></i>
            </button>
        </div>
    </div>

    <?php if($msg): ?>
        <div class="alert alert-<?= $msg_type ?>"><?= $msg ?></div>
    <?php endif; ?>

    <?php if(!$active_sy): ?>
        <div class="card">
            <div class="alert alert-warning" style="margin: 0; background: rgba(217, 119, 6, 0.1); color: var(--warning); border: 1px solid rgba(217, 119, 6, 0.2); border-radius: 12px; padding: 20px;">
                <h3 style="margin-top:0; display: flex; align-items: center; gap: 10px;"><i class="bi bi-exclamation-triangle-fill"></i> Action Required</h3>
                <p>You cannot process enrollments because there is no Active School Year.</p>
                <a href="admin_academic" class="btn btn-primary" style="display:inline-block; margin-top:10px; text-decoration:none;"><i class="bi bi-gear-fill"></i> Go to Academic Setup</a>
            </div>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="workflow-box" style="border-left: 4px solid var(--primary); background: rgba(2, 132, 199, 0.05); padding: 20px; border-radius: 0 12px 12px 0; margin-bottom: 25px;">
                <h4 style="margin-top:0; color:var(--primary); display: flex; align-items: center; gap: 8px;"><i class="bi bi-diagram-3-fill"></i> Enrollment Flow Process</h4>
                <p style="margin-bottom:0; font-size:0.9rem; color: var(--text-dim); line-height: 1.6;">
                    Step 1: Check Active School Year &rarr; Step 2: Select Registered Student &rarr; Step 3: Assign Grade & Section &rarr; Step 4: Save Record.<br>
                    <strong>Result:</strong> Student is instantly available for <em>Attendance Tracking</em>, <em>Class Grading</em>, and <em>School Elections</em>.
                </p>
            </div>

            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <h3 style="margin:0; font-size: 1.1rem; font-weight: 700; color: var(--text-main);">Registered Students Tracking</h3>
                <button onclick="document.getElementById('registerModal').style.display='flex'" class="btn" style="background: var(--bg); color: var(--text-main); border: 1px solid var(--border); border-radius: 12px;"><i class="bi bi-person-plus-fill"></i> Register & Enroll New Student</button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>LRN</th>
                        <th>Student Name</th>
                        <th>Grade Level</th>
                        <th>Section</th>
                        <th>Enrollment Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($students as $s): ?>
                        <tr>
                            <td><?= htmlspecialchars($s['lrn']) ?></td>
                            <td style="font-weight:600;"><?= htmlspecialchars($s['last_name'] . ', ' . $s['first_name']) ?></td>
                            <td><?= $s['grade_level'] ? 'Grade ' . htmlspecialchars($s['grade_level']) : '<span style="color:#94a3b8;">Not assigned</span>' ?></td>
                            <td><?= $s['section_name'] ? htmlspecialchars($s['section_name']) : '<span style="color:#94a3b8;">Not assigned</span>' ?></td>
                            <td>
                                <?php if($s['enrollment_status'] === 'Enrolled'): ?>
                                    <span class="badge badge-enrolled">Enrolled</span>
                                <?php else: ?>
                                    <span class="badge badge-pending">Unenrolled</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <button onclick='openEnrollModal(<?= json_encode($s) ?>)' class="btn btn-primary" style="padding:6px 12px; font-size:0.8rem;">
                                    <?= $s['enrollment_status'] === 'Enrolled' ? '<i class="fa-solid fa-pen"></i> Edit' : '<i class="fa-solid fa-check"></i> Enroll' ?>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if(empty($students)): ?>
                        <tr><td colspan="6" style="text-align:center; color:#64748b;">No registered students found. Please register students first.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

</div>

<!-- Enrollment Modal -->
<div id="enrollModal" class="modal">
    <div class="modal-content">
        <h3 style="margin-top:0; border-bottom:1px solid var(--border); padding-bottom:15px;"><i class="fa-solid fa-address-card text-primary"></i> Process Enrollment</h3>
        <form method="POST">
            <input type="hidden" name="student_id" id="en_student_id">
            
            <div class="form-group">
                <label style="color: var(--text-dim);">Student Name</label>
                <input type="text" id="en_student_name" class="form-control" readonly style="background: var(--bg); font-weight:600; color:var(--primary); border-radius: 10px; border: 1px solid var(--border);">
            </div>

            <div class="form-group">
                <label>Grade Level & Section <span style="color:red;">*</span></label>
                <select name="section_id" id="en_section_id" class="form-control" required>
                    <option value="">Select a Section to Assign...</option>
                    <?php foreach($sections as $sec): ?>
                        <option value="<?= $sec['section_id'] ?>">Grade <?= $sec['grade_level'] ?> - <?= htmlspecialchars($sec['section_name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <small style="color:#64748b; font-size:0.75rem;">This will map the student to the defined academic structure.</small>
            </div>

            <div class="form-group">
                <label style="color: var(--text-dim);">Enrollment Status <span style="color:var(--danger);">*</span></label>
                <select name="enrollment_status" id="en_status" class="form-control" required style="background: var(--card); color: var(--text-main); border-radius: 10px; border: 1px solid var(--border);">
                    <option value="Enrolled">Enrolled (Active)</option>
                    <option value="Dropped">Dropped</option>
                    <option value="Transferred">Transferred</option>
                </select>
            </div>

            <div style="display:flex; gap:10px; margin-top:25px;">
                <button type="submit" name="enroll_student" class="btn btn-primary" style="flex:1;">Save Enrollment Record</button>
                <button type="button" class="btn" onclick="document.getElementById('enrollModal').style.display='none'" style="flex:1; background:#e2e8f0; color:#475569;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Register & Enroll Modal -->
<div id="registerModal" class="modal">
    <div class="modal-content" style="max-width: 500px;">
        <h3 style="margin-top:0; border-bottom:1px solid var(--border); padding-bottom:15px;"><i class="fa-solid fa-user-plus text-primary"></i> Register & Enroll Student</h3>
        <form method="POST">
            <div style="display:flex; gap:10px;">
                <div class="form-group" style="flex:1;">
                    <label>First Name <span style="color:red;">*</span></label>
                    <input type="text" name="new_first_name" class="form-control" required>
                </div>
                <div class="form-group" style="flex:1;">
                    <label>Last Name <span style="color:red;">*</span></label>
                    <input type="text" name="new_last_name" class="form-control" required>
                </div>
            </div>

            <div style="display:flex; gap:10px;">
                <div class="form-group" style="flex:1;">
                    <label>Student ID (Login ID) <span style="color:red;">*</span></label>
                    <input type="text" name="new_user_id" class="form-control" required placeholder="e.g. 2026-001">
                    <small style="color:#64748b; font-size:0.7rem;">Default Username & Password</small>
                </div>
                <div class="form-group" style="flex:1;">
                    <label>LRN (Learner Ref. Number) <span style="color:red;">*</span></label>
                    <input type="text" name="new_lrn" class="form-control" required>
                </div>
            </div>

            <div style="display:flex; gap:10px;">
                <div class="form-group" style="flex:1;">
                    <label>Date of Birth</label>
                    <input type="date" name="new_dob" class="form-control">
                </div>
                <div class="form-group" style="flex:1;">
                    <label>Gender <span style="color:red;">*</span></label>
                    <select name="new_gender" class="form-control" required>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Assign to Grade & Section <span style="color:red;">*</span></label>
                <select name="new_section_id" class="form-control" required>
                    <option value="">Select a Section to Assign...</option>
                    <?php foreach($sections as $sec): ?>
                        <option value="<?= $sec['section_id'] ?>">Grade <?= $sec['grade_level'] ?> - <?= htmlspecialchars($sec['section_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="display:flex; gap:10px; margin-top:25px;">
                <button type="submit" name="register_enroll_student" class="btn btn-primary" style="flex:1;"><i class="fa-solid fa-check-circle"></i> Complete Registration</button>
                <button type="button" class="btn" onclick="document.getElementById('registerModal').style.display='none'" style="flex:1; background:#e2e8f0; color:#475569;">Cancel</button>
            </div>
        </form>
    </div>
</div>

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

        function openEnrollModal(student) {
    document.getElementById('en_student_id').value = student.student_id;
    document.getElementById('en_student_name').value = student.last_name + ', ' + student.first_name + ' (LRN: ' + student.lrn + ')';
    
    // Auto-select if already enrolled
    let secSelect = document.getElementById('en_section_id');
    for(let i = 0; i < secSelect.options.length; i++) {
        if(secSelect.options[i].text.includes('Grade ' + student.grade_level + ' - ' + student.section_name)) {
            secSelect.selectedIndex = i;
            break;
        } else {
            secSelect.selectedIndex = 0;
        }
    }
    
    if(student.enrollment_status) {
        document.getElementById('en_status').value = student.enrollment_status;
    } else {
        document.getElementById('en_status').value = 'Enrolled';
    }
    
    document.getElementById('enrollModal').style.display = 'flex';
}
</script>

</body>
</html>
