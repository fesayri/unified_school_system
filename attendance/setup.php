<?php
session_start();
require_once 'config.php';

// 1. Security Check: Only Admin can access
if(!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== "admin") { 
    header("location: ../login.php"); 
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
    $role = "admin"; // Forced to admin

    // 3. DIAGNOSTIC VALIDATION
    $check_un = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check_un->execute([$un]);

    $check_id = $pdo->prepare("SELECT id FROM users WHERE id_number = ?");
    $check_id->execute([$id_num]);
    
    if ($check_un->fetch()) {
        $msg = "❌ Error: The Username '$un' is already taken.";
        $msg_type = "error";
    } elseif ($check_id->fetch()) {
        $msg = "❌ Error: The ID Number '$id_num' is already registered.";
        $msg_type = "error";
    } else {
        // 4. Execution
        try {
            // Simplified query removing student-specific columns
            $sql = "INSERT INTO users (username, id_number, full_name, password_hash, role) 
                    VALUES (?, ?, ?, ?, ?)";
            $pdo->prepare($sql)->execute([$un, $id_num, $fn, $pw, $role]);
            $msg = "✅ Success! Admin account created for " . htmlspecialchars($fn);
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
    <title>Admin Management | School System</title>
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
        .sidebar { width: 260px; background: var(--sidebar); height: 100vh; color: white; position: fixed; padding: 25px; box-sizing: border-box; }
        .sidebar h2 { color: #38bdf8; font-size: 1.25rem; font-weight: 700; margin-bottom: 35px; border-bottom: 1px solid #1e293b; padding-bottom: 15px; }
        .nav-link { display: flex; align-items: center; padding: 12px 15px; color: #94a3b8; text-decoration: none; border-radius: 8px; margin-bottom: 8px; transition: all 0.2s; }
        .nav-link:hover { background: #1e293b; color: white; }
        .nav-link.active { background: var(--primary); color: white; }
        
        .main { margin-left: 260px; padding: 50px; width: calc(100% - 260px); max-width: 800px; }
        h1 { font-size: 1.875rem; font-weight: 800; color: #0f172a; margin-bottom: 8px; }
        .subtitle { color: var(--text-light); margin-bottom: 30px; }

        .card { background: white; padding: 35px; border-radius: 16px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); border: 1px solid var(--border); }
        .section-title { font-size: 1rem; font-weight: 700; color: var(--primary); margin: 0 0 20px 0; }
        
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
        .form-group { display: flex; flex-direction: column; }
        .full-width { grid-column: span 2; }
        
        label { font-size: 0.875rem; font-weight: 600; color: #475569; margin-bottom: 6px; }
        input { padding: 12px 14px; border: 1px solid var(--border); border-radius: 10px; outline: none; }
        input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        
        .btn-submit { 
            background: var(--primary); color: white; border: none; padding: 16px; width: 100%; 
            border-radius: 10px; font-size: 1rem; font-weight: 700; cursor: pointer; margin-top: 30px; 
        }
        .btn-submit:hover { background: var(--primary-dark); }

        .alert { padding: 16px; border-radius: 10px; margin-bottom: 25px; border-left: 5px solid transparent; }
        .alert-success { background: #ecfdf5; color: #065f46; border-left-color: var(--success); }
        .alert-error { background: #fef2f2; color: #991b1b; border-left-color: var(--danger); }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>School System</h2>
        <a href="admin.php" class="nav-link">Dashboard</a>
        <a href="setup.php" class="nav-link active">Admin Management</a>
        <a href="logout.php" class="nav-link" style="margin-top: auto; color: #f87171;">Sign Out</a>
    </div>

    <div class="main">
        <h1>Register New Admin</h1>
        <p class="subtitle">Create secondary administrative accounts for system management.</p>
        
        <?php if($msg): ?>
            <div class="alert alert-<?= ($msg_type == 'success') ? 'success' : 'error' ?>">
                <?= $msg ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <form method="POST">
                <p class="section-title">Administrative Credentials</p>
                <div class="form-grid">
                    <div class="form-group"><label>Full Name</label><input type="text" name="fullname" placeholder="Jane Smith" required></div>
                    <div class="form-group"><label>Employee ID</label><input type="text" name="id_number" placeholder="ADM-2026-001" required></div>
                    <div class="form-group"><label>Username</label><input type="text" name="username" placeholder="jsmith_admin" required></div>
                    <div class="form-group"><label>Password</label><input type="password" name="password" placeholder="••••••••" required></div>
                </div>
                <button type="submit" name="create_user" class="btn-submit">Create Admin Account</button>
            </form>
        </div>
    </div>
</body>
</html>
