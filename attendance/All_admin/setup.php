<?php
session_start();
require_once 'config.php';

// 1. Security Check: Only Admin can access
if(!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== "admin") { 
    header("location: login.php"); 
    exit; 
}

$msg = "";
$msg_type = "";

// 2. Form Submission Handling
if (isset($_POST['create_user'])) {
    $un = trim($_POST["username"]);
    $id_num = trim($_POST["id_number"]); 
    $fn = trim($_POST["fullname"]);
    $pw = password_hash($_POST["password"], PASSWORD_DEFAULT);
    $role = $_POST["role"];
    $lrn = ($role == 'student') ? trim($_POST["lrn"]) : null;
    $grade = ($role == 'student') ? $_POST["grade"] : null;
    $sec = ($role == 'student') ? trim($_POST["section"]) : null;
    $s_start = $_POST["schedule_start"] ?? '07:30:00';
    $s_end = $_POST["schedule_end"] ?? '16:00:00';

    // 3. DIAGNOSTIC VALIDATION
    $check_un = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check_un->execute([$un]);

    $check_id = $pdo->prepare("SELECT id FROM users WHERE id_number = ?");
    $check_id->execute([$id_num]);
    
    $check_lrn = $pdo->prepare("SELECT id FROM users WHERE lrn_number = ? AND lrn_number IS NOT NULL AND lrn_number != ''");
    $check_lrn->execute([$lrn]);

    if ($check_un->fetch()) {
        $msg = "❌ Error: The Username '$un' is already taken.";
        $msg_type = "error";
    } elseif ($check_id->fetch()) {
        $msg = "❌ Error: The ID Number '$id_num' is already registered.";
        $msg_type = "error";
    } elseif ($role == 'student' && !empty($lrn) && $check_lrn->fetch()) {
        $msg = "❌ Error: The LRN '$lrn' is already registered to another student.";
        $msg_type = "error";
    } else {
        // 4. Execution if all checks pass
        try {
            $sql = "INSERT INTO users (username, id_number, full_name, password_hash, role, lrn_number, grade_level, section, schedule_start, schedule_end) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$un, $id_num, $fn, $pw, $role, $lrn, $grade, $sec, $s_start, $s_end]);
            $msg = "✅ Success! Account created for " . htmlspecialchars($fn);
            $msg_type = "success";
        } catch (PDOException $e) {
            $msg = "❌ System Error: " . $e->getMessage();
            $msg_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Management | School System</title>
    <style>
        :root { 
            --primary: #2563eb; 
            --primary-dark: #1e40af;
            --sidebar: #0f172a; 
            --bg: #f8fafc; 
            --text: #1e293b; 
            --text-light: #64748b;
            --danger: #ef4444; 
            --success: #10b981; 
            --border: #e2e8f0;
        }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; background: var(--bg); display: flex; margin: 0; color: var(--text); }
        
        /* Sidebar Styling */
        .sidebar { width: 260px; background: var(--sidebar); height: 100vh; color: white; position: fixed; padding: 25px; box-sizing: border-box; }
        .sidebar h2 { color: #38bdf8; font-size: 1.25rem; font-weight: 700; margin-bottom: 35px; border-bottom: 1px solid #1e293b; padding-bottom: 15px; }
        .nav-link { display: flex; align-items: center; padding: 12px 15px; color: #94a3b8; text-decoration: none; border-radius: 8px; margin-bottom: 8px; transition: all 0.2s; }
        .nav-link:hover { background: #1e293b; color: white; }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        
        .main { margin-left: 260px; padding: 50px; width: calc(100% - 260px); max-width: 1000px; }
        h1 { font-size: 1.875rem; font-weight: 800; color: #0f172a; margin-bottom: 8px; }
        .subtitle { color: var(--text-light); margin-bottom: 30px; }

        /* Form Card */
        .card { background: white; padding: 35px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06); border: 1px solid var(--border); }
        .section-title { font-size: 1rem; font-weight: 700; color: var(--primary); margin: 0 0 20px 0; display: flex; align-items: center; gap: 8px; }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .form-group { display: flex; flex-direction: column; }
        label { font-size: 0.875rem; font-weight: 600; color: #475569; margin-bottom: 6px; }
        
        input, select { 
            padding: 12px 14px; 
            border: 1px solid var(--border); 
            border-radius: 10px; 
            font-size: 0.95rem;
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
        }
        input:focus, select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        
        .btn-submit { 
            background: var(--primary); 
            color: white; 
            border: none; 
            padding: 16px; 
            width: 100%; 
            border-radius: 10px; 
            font-size: 1rem;
            font-weight: 700; 
            cursor: pointer; 
            margin-top: 30px; 
            transition: background 0.2s;
        }
        .btn-submit:hover { background: var(--primary-dark); }

        /* Alerts */
        .alert { padding: 16px; border-radius: 10px; margin-bottom: 25px; font-size: 0.95rem; border-left: 5px solid transparent; }
        .alert-success { background: #ecfdf5; color: #065f46; border-left-color: var(--success); }
        .alert-error { background: #fef2f2; color: #991b1b; border-left-color: var(--danger); }
        
        /* Student Fields Container */
        #student_only { 
            margin-top: 30px; 
            padding-top: 30px; 
            border-top: 1px dashed var(--border);
            animation: fadeIn 0.4s ease-out;
        }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }
        
        .full-width { grid-column: span 2; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>School System</h2>
        <a href="admin.php" class="nav-link">Dashboard</a>
        <a href="setup.php" class="nav-link active">User Management</a>
        <a href="logout.php" class="nav-link" style="margin-top: auto; color: #f87171;">Sign Out</a>
    </div>

    <div class="main">
        <h1>Register New User</h1>
        <p class="subtitle">Create administrative or student accounts for the system.</p>
        
        <?php if($msg): ?>
            <div class="alert alert-<?= ($msg_type == 'success') ? 'success' : 'error' ?>">
                <?= $msg ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <p class="section-title">Account Information</p>
                <div class="form-grid">
                    <div class="form-group"><label>Full Name</label><input type="text" name="fullname" placeholder="John Doe" required></div>
                    <div class="form-group"><label>ID Number</label><input type="text" name="id_number" placeholder="2024-XXXX" required></div>
                    <div class="form-group"><label>Username</label><input type="text" name="username" placeholder="jdoe_24" required></div>
                    <div class="form-group"><label>Password</label><input type="password" name="password" placeholder="••••••••" required></div>
                    <div class="form-group full-width">
                        <label>Role</label>
                        <select name="role" id="role_select" onchange="toggleFields()">
                            <option value="student">Student</option>
                            <option value="admin">Administrator</option>
                        </select>
                    </div>
                </div>
                
                <div id="student_only">
                    <p class="section-title">Student Profile Details</p>
                    <div class="form-grid">
                        <div class="form-group"><label>LRN Number</label><input type="text" name="lrn" placeholder="12-digit LRN"></div>
                        <div class="form-group"><label>Section</label><input type="text" name="section" placeholder="e.g. Diamond"></div>
                        <div class="form-group"><label>Grade Level</label><input type="number" name="grade" placeholder="e.g. 10"></div>
                        <div class="form-group">
                            <label>Default School Schedule</label>
                            <div style="display:flex; gap:10px;">
                                <select name="schedule_start" style="flex:1;">
                                    <option value="07:30:00">07:30 AM</option>
                                    <option value="07:45:00">07:45 AM</option>
                                    <option value="08:00:00">08:00 AM</option>
                                    <option value="09:00:00">09:00 AM</option>
                                </select>
                                <select name="schedule_end" style="flex:1;">
                                    <option value="16:00:00">04:00 PM</option>
                                    <option value="17:00:00">05:00 PM</option>
                                    <option value="17:30:00">05:30 PM</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="submit" name="create_user" class="btn-submit">Register Account</button>
            </form>
        </div>
    </div>

    <script>
        function toggleFields() {
            var role = document.getElementById("role_select").value;
            var studentSection = document.getElementById("student_only");
            if (role === "student") {
                studentSection.style.display = "block";
            } else {
                studentSection.style.display = "none";
            }
        }
    </script>
</body>
</html>
