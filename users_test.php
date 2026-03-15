<?php
session_start();
require_once 'config.php';

date_default_timezone_set('Asia/Manila');

// --- 1. SECURITY CHECK ---
if(!isset($_SESSION["loggedin"]) || strtolower($_SESSION["role"]) !== "admin") { 
    header("location: login"); 
    exit; 
}

$msg = "";
$msg_type = "success";

// --- 2. FETCH DATA FOR DROPDOWNS ---
$active_sy = $pdo->query("SELECT school_year_id FROM school_year WHERE status = 'active' LIMIT 1")->fetchColumn();
$all_sections = $pdo->query("SELECT * FROM sections WHERE school_year_id = '$active_sy' ORDER BY grade_level, section_name")->fetchAll();

// --- 3. SEARCH & FETCH USERS ---
$search = $_GET['search'] ?? '';
$search_param = "%$search%";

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
$users = $stmt->fetchAll();

// --- 4. HANDLE ACTIONS ---
if (isset($_GET['reset_vote'])) {
    $voter_id = $_GET['reset_vote'];
    $pdo->beginTransaction();
    try {
        $find_e = $pdo->prepare("SELECT e.enrollment_id FROM enrollments e JOIN students s ON e.student_id = s.student_id WHERE s.user_id = ? AND e.school_year_id = ?");
        $find_e->execute([$voter_id, $active_sy]);
        $eid = $find_e->fetchColumn();
        if ($eid) {
            $pdo->prepare("DELETE FROM votes WHERE voter_enrollment_id = ?")->execute([$eid]);
        }
        $pdo->commit();
        $msg = "✅ Election vote record cleared for User ID: $voter_id";
    } catch (Exception $e) { $pdo->rollBack(); $msg = "❌ Error resetting vote."; $msg_type = "error"; }
}

if (isset($_POST['reset_all_votes'])) {
    $pdo->beginTransaction();
    try {
        $pdo->query("DELETE FROM votes");
        $pdo->commit();
        $msg = "✅ ALL Election vote records have been permanently cleared.";
    } catch (Exception $e) { $pdo->rollBack(); $msg = "❌ Error resetting all votes."; $msg_type = "error"; }
}

if (isset($_POST['add_user_manual'])) {
    $id_num = trim($_POST['id_number']);
    $role = $_POST['role'];
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $status = 'active';

    try {
        $pdo->beginTransaction();
        
        // 1. Create User
        $stmt = $pdo->prepare("INSERT INTO users (id_number, role, full_name, username, password_hash, status, sec_q1_ans, sec_q2_ans) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $id_num, $role, $full_name, $username, $password, $status,
            strtolower(trim($_POST['sec_q1'])), strtolower(trim($_POST['sec_q2']))
        ]);
        $user_id = $pdo->lastInsertId();

        // 2. Specialized Tables
        $parts = explode(' ', $full_name);
        $last_name = array_pop($parts);
        $first_name = implode(' ', $parts) ?: $last_name;

        if ($role === 'student') {
            // Add Student
            $stmt_s = $pdo->prepare("INSERT INTO students (lrn, first_name, last_name, gender, user_id) VALUES (?, ?, ?, ?, ?)");
            $stmt_s->execute([$_POST['lrn'] ?: $id_num, $first_name, $last_name, $_POST['gender'], $user_id]);
            $stu_id = $pdo->lastInsertId();
            
            // Enroll Student
            $stmt_e = $pdo->prepare("INSERT INTO enrollments (student_id, section_id, school_year_id) VALUES (?, ?, ?)");
            $stmt_e->execute([$stu_id, $_POST['section_id'], $active_sy]);
        } else if ($role === 'teacher') {
            $stmt_t = $pdo->prepare("INSERT INTO teachers (employee_id, first_name, last_name, position, user_id) VALUES (?, ?, ?, ?, ?)");
            $stmt_t->execute([$id_num, $first_name, $last_name, $_POST['position'] ?? 'Faculty', $user_id]);
        }
        
        $pdo->commit();
        $msg = "✅ User successfully registered and enrolled.";
    } catch (Exception $e) { $pdo->rollBack(); $msg = "❌ Error: " . $e->getMessage(); $msg_type = "error"; }
}

if (isset($_GET['delete'])) {
    if($_GET['delete'] == $_SESSION['id']) {
        $msg = "❌ You cannot delete your own administrative account.";
        $msg_type = "error";
    } else {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt->execute([$_GET['delete']]);
        $msg = "✅ User removed successfully.";
    }
}

if (isset($_POST['update_user'])) {
    $pdo->beginTransaction();
    try {
        // 1. Update Core User Data
        $sql = "UPDATE users SET full_name = ?, username = ?, schedule_start = ?, schedule_end = ?, sec_q1_ans = ?, sec_q2_ans = ? WHERE id = ?";
        $pdo->prepare($sql)->execute([
            $_POST['full_name'], 
            $_POST['username'], 
            $_POST['s_start'], 
            $_POST['s_end'], 
            strtolower(trim($_POST['sec_q1'])), 
            strtolower(trim($_POST['sec_q2'])), 
            $_POST['user_id']
        ]);

        // 2. Update Role Specific Data (LRN for students)
        if (isset($_POST['lrn']) && !empty($_POST['lrn'])) {
            $pdo->prepare("UPDATE students SET lrn = ? WHERE user_id = ?")->execute([$_POST['lrn'], $_POST['user_id']]);
        }
        
        $pdo->commit();
        $msg = "✅ Profile updated for " . htmlspecialchars($_POST['full_name']);
    } catch (Exception $e) { $pdo->rollBack(); $msg = "❌ Update failed: " . $e->getMessage(); $msg_type = "error"; }
}

if (isset($_POST['reset_pw'])) {
    $new_pw = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$new_pw, $_POST['user_id']]);
    $msg = "✅ Password reset successful.";
}

// --- (Duplicate Fetch Block Removed) ---
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Directory | Unified School System</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { 
            --primary: #2563eb; 
            --primary-light: #eff6ff;
            --bg: #f8fafc; 
            --sidebar: #ffffff; 
            --border: rgba(148, 163, 184, 0.2); 
            --text-main: #0f172a; 
            --text-dim: #64748b;
            --success: #22c55e;
            --danger: #ef4444;
            --warning: #f59e0b;
        }

        body { 
            font-family: 'Outfit', sans-serif; 
            background: var(--bg); 
            margin: 0; 
            display: flex; 
            color: var(--text-main);
            background-image: 
                radial-gradient(circle at 15% 50%, rgba(37, 99, 235, 0.05), transparent 25%),
                radial-gradient(circle at 85% 30%, rgba(56, 189, 248, 0.05), transparent 25%);
            min-height: 100vh;
        }
        
        /* Sidebar */
        .sidebar { 
            width: 260px; 
            background: var(--sidebar); 
            height: 100vh; 
            position: fixed; 
            padding: 24px 20px; 
            box-sizing: border-box; 
            border-right: 1px solid var(--border);
            box-shadow: 4px 0 12px -8px rgba(0,0,0,0.05);
            display: flex;
            flex-direction: column;
        }

        .sidebar h2 { 
            font-size: 1.25rem;
            font-weight: 800;
            margin-bottom: 32px;
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 12px;
            color: var(--text-main);
        }

        .sidebar h2 i { color: var(--primary); }

        .nav-link { 
            display: flex; 
            align-items: center; 
            gap: 12px;
            padding: 14px 16px; 
            color: var(--text-dim); 
            text-decoration: none; 
            border-radius: 12px; 
            margin-bottom: 8px; 
            font-weight: 600;
            transition: all 0.2s; 
        }

        .nav-link:hover { background: var(--primary-light); color: var(--primary); }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2); }
        .nav-link.active i { color: white; }
        .nav-link i { font-size: 1.1rem; width: 20px; text-align: center; }

        .nav-logout { margin-top: auto; color: var(--danger); background: #fef2f2; }
        .nav-logout:hover { background: #fee2e2; color: #dc2626; }

        .main { margin-left: 260px; padding: 40px; width: calc(100% - 260px); box-sizing: border-box; }
        
        h1 { font-size: 2.25rem; font-weight: 800; letter-spacing: -0.03em; margin: 0; }

        /* Header & Search UI */
        .header-section { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; gap: 20px; flex-wrap: wrap; }
        
        .search-card { 
            background: white; 
            padding: 16px 20px; 
            border-radius: 16px; 
            border: 1px solid var(--border); 
            display: flex; 
            gap: 12px; 
            align-items: center; 
            flex: 1; 
            min-width: 300px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02);
        }

        .search-input { 
            flex: 1; 
            padding: 10px; 
            border: 1px solid transparent; 
            border-radius: 8px; 
            outline: none; 
            font-size: 0.95rem; 
            font-family: inherit;
        }

        /* Action Buttons */
        .btn { 
            padding: 12px 20px; 
            border-radius: 12px; 
            cursor: pointer; 
            font-size: 0.9rem; 
            font-weight: 600; 
            border: none; 
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1); 
            text-decoration: none; 
            display: inline-flex; 
            align-items: center; 
            justify-content: center; 
            gap: 8px;
            font-family: inherit;
        }

        .btn-primary { background: var(--primary); color: white; box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2); }
        .btn-primary:hover { background: #1d4ed8; transform: translateY(-1px); }

        .btn-success { background: var(--success); color: white; }
        .btn-success:hover { background: #16a34a; transform: translateY(-1px); }

        .btn-action { padding: 8px 12px; border-radius: 10px; font-size: 0.8rem; }
        .btn-edit { background: #eff6ff; color: var(--primary); }
        .btn-edit:hover { background: #dbeafe; }
        .btn-reset { background: #fef3c7; color: #92400e; }
        .btn-reset:hover { background: #fde68a; }
        .btn-del { background: #fff1f2; color: #ef4444; }
        .btn-del:hover { background: #ffe4e6; }

        /* Table UI */
        .card { 
            background: white; 
            border-radius: 20px; 
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.02); 
            border: 1px solid var(--border); 
            overflow: hidden; 
        }

        table { width: 100%; border-collapse: separate; border-spacing: 0; }
        th { 
            padding: 16px 20px; 
            background: #f8fafc; 
            color: var(--text-dim); 
            font-size: 0.75rem; 
            font-weight: 700;
            text-transform: uppercase; 
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--border); 
            text-align: left;
        }

        td { 
            padding: 16px 20px; 
            border-bottom: 1px solid #f1f5f9; 
            font-size: 0.95rem; 
            font-weight: 500;
            vertical-align: middle;
        }

        tr:last-child td { border-bottom: none; }
        tr:hover td { background: rgba(241, 245, 249, 0.4); }
        
        .badge { 
            padding: 6px 12px; 
            border-radius: 100px; 
            font-size: 0.7rem; 
            font-weight: 800; 
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .role-admin { background: #fee2e2; color: #991b1b; }
        .role-teacher { background: #e0f2fe; color: #0369a1; }
        .role-student { background: #dcfce7; color: #166534; }

        .status-dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; margin-right: 6px; }
        .status-active { background: var(--success); }
        .status-pending { background: var(--warning); }

        /* Modals */
        .modal { 
            display: none; 
            position: fixed; 
            top: 0; left: 0; 
            width: 100%; height: 100%; 
            background: rgba(15, 23, 42, 0.6); 
            backdrop-filter: blur(4px);
            align-items: center; 
            justify-content: center; 
            z-index: 1000; 
            padding: 20px;
            box-sizing: border-box;
        }

        .modal-content { 
            background: white; 
            padding: 32px; 
            border-radius: 24px; 
            width: 100%;
            max-width: 500px; 
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header { margin-bottom: 24px; }
        .modal-header h3 { margin: 0; font-size: 1.5rem; font-weight: 800; letter-spacing: -0.02em; }

        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-dim); margin-bottom: 6px; }
        
        input[type="text"], input[type="number"], input[type="password"], input[type="time"] {
            width: 100%;
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid var(--border);
            font-family: inherit;
            font-size: 0.95rem;
            box-sizing: border-box;
            transition: all 0.2s;
        }

        input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }
        
        .alert { 
            padding: 16px; 
            border-radius: 16px; 
            margin-bottom: 24px; 
            font-weight: 600; 
            display: flex; 
            align-items: center; 
            gap: 12px;
        }

        .alert-success { background: #dcfce7; color: #166534; border: 1px solid rgba(34, 197, 94, 0.2); }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid rgba(239, 68, 68, 0.2); }
    </style>
</head>
<body>

<div class="sidebar">
    <h2><i class="fa-solid fa-school"></i> Unified Hub</h2>
    <div style="margin-bottom: 24px;"></div>
    <a href="index" class="nav-link"><i class="fa-solid fa-house"></i> Home</a>
    <a href="users" class="nav-link active"><i class="fa-solid fa-address-book"></i>Directory</a>
    <a href="admin_pre_reg" class="nav-link"><i class="fa-solid fa-user-plus"></i>Pre-Registration</a>
    <a href="logout" class="nav-link nav-logout"><i class="fa-solid fa-arrow-right-from-bracket"></i>Sign Out</a>
</div>

<div class="main">
    <div style="margin-bottom: 32px;">
        <h1>System Directory</h1>
        <p style="color:var(--text-dim); margin:8px 0 0 0; font-weight: 500;">Centralized user management for all school modules.</p>
    </div>

    <div class="header-section">
        <form method="GET" class="search-card">
            <i class="fa-solid fa-magnifying-glass" style="color: var(--text-dim);"></i>
            <input type="text" name="search" class="search-input" placeholder="Search by name, ID, or username..." value="<?= htmlspecialchars($search) ?>">
            <button type="submit" class="btn btn-primary btn-sm" style="padding: 8px 16px;">Filter</button>
        </form>
        <div style="display:flex; gap:12px;">
            <button onclick="openAddModal()" class="btn btn-success"><i class="fa-solid fa-user-plus"></i> Manual Add</button>
            <button onclick="toggleElectionTools()" class="btn" style="background:#0f172a; color:white;"><i class="fa-solid fa-check-to-slot"></i> Election Tools</button>
        </div>
    </div>

    <div id="election_tools" style="display:none; background:#fff; border:1px solid var(--border); border-radius:16px; padding:20px; margin-bottom:24px; animation: slideDown 0.3s forwards;">
        <h4 style="margin:0 0 16px 0; font-weight:800; color:var(--text-main);">Election Management Tools</h4>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:20px;">
            <div style="padding:16px; background:#f8fafc; border-radius:12px; border:1px solid var(--border);">
                <div style="font-weight:700; margin-bottom:8px;">Reset Election Data</div>
                <p style="font-size:0.8rem; color:var(--text-dim); margin-bottom:16px;">This will erase all cast ballots and reset student voter statuses to "Not Voted".</p>
                <form method="POST" onsubmit="return confirm('EXTREME DANGER: Erase all election participation data? This cannot be undone.')">
                    <button type="submit" name="reset_all_votes" class="btn btn-del" style="font-size:0.75rem; padding:8px 16px;">WIPE ALL VOTES</button>
                </form>
            </div>
            <div style="padding:16px; background:#f8fafc; border-radius:12px; border:1px solid var(--border);">
                <div style="font-weight:700; margin-bottom:8px;">System Configuration</div>
                <p style="font-size:0.8rem; color:var(--text-dim); margin-bottom:16px;">Redirect to Election Settings to toggle modes or proclamation status.</p>
                <a href="election/admin/dashboard" class="btn btn-edit" style="font-size:0.75rem; padding:8px 16px;">OPEN ELECTION DASHBOARD</a>
            </div>
        </div>
    </div>

    <style>
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    </style>

    <?php if($msg): ?>
        <div class="alert alert-<?= $msg_type ?>">
            <i class="fa-solid <?= $msg_type == 'success' ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i>
            <?= $msg ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Identity & System Role</th>
                    <th>LRN / Section / Grade</th>
                    <th>Election Status</th>
                    <th>Access Status</th>
                    <th style="text-align:right;">Operations</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <tr>
                    <td>
                        <div style="font-weight:800; color:var(--text-main);"><?= htmlspecialchars($u['full_name'] ?: 'Unregistered') ?></div>
                        <div style="font-size:0.8rem; color:var(--text-dim); font-weight:600;">
                            ID: <?= $u['id_number'] ?: '---' ?> • @<?= htmlspecialchars($u['username']) ?>
                        </div>
                        <div style="margin-top:4px;">
                            <span class="badge role-<?= strtolower($u['role']) ?>"><?= $u['role'] ?></span>
                        </div>
                    </td>
                    <td>
                        <?php if($u['role'] == 'student'): ?>
                            <div style="font-weight:700;"><?= htmlspecialchars($u['section_name'] ?: 'Not Enrolled') ?></div>
                            <div style="font-size:0.75rem; color:var(--text-dim);">G<?= $u['grade_level'] ?: '--' ?> • LRN: <?= $u['lrn'] ?: 'N/A' ?></div>
                        <?php else: ?>
                            <span style="color:var(--text-dim);">--</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($u['role'] == 'student'): ?>
                            <?php if($u['has_voted']): ?>
                                <span class="badge" style="background:#dcfce7; color:#166534;"><i class="fa-solid fa-check"></i> Voted</span>
                            <?php else: ?>
                                <span class="badge" style="background:#fef3c7; color:#92400e;"><i class="fa-solid fa-clock"></i> Not Voted</span>
                            <?php endif; ?>
                        <?php else: ?>
                            --
                        <?php endif; ?>
                    </td>
                    <td>
                        <div style="display:flex; align-items:center; font-weight:700; font-size:0.85rem;">
                            <span class="status-dot status-<?= $u['status'] == 'active' ? 'active' : 'pending' ?>"></span>
                            <?= ucfirst($u['status']) ?>
                        </div>
                    </td>
                    <td style="text-align:right;">
                        <button onclick='editUser(<?= json_encode($u) ?>)' class="btn btn-action btn-edit" title="Edit Profile"><i class="fa-solid fa-pen-to-square"></i></button>
                        <button onclick='resetPrompt(<?= $u["id"] ?>)' class="btn btn-action btn-reset" title="Reset Password"><i class="fa-solid fa-key"></i></button>
                        <?php if($u['role'] == 'student' && $u['has_voted']): ?>
                            <a href="?reset_vote=<?= $u['id'] ?>" class="btn btn-action" style="background:#f1f5f9; color:#64748b;" onclick="return confirm('Erase election vote record?')" title="Reset Vote"><i class="fa-solid fa-undo"></i></a>
                        <?php endif; ?>
                        <?php if($u['role'] !== 'admin'): ?>
                            <a href="?delete=<?= $u['id'] ?>" class="btn btn-action btn-del" onclick="return confirm('Permanently remove this user record?')" title="Delete User"><i class="fa-solid fa-trash"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($users)): ?>
                <tr>
                    <td colspan="5" style="text-align:center; padding:40px; color:var(--text-dim);">
                        <i class="fa-solid fa-user-slash" style="font-size:2rem; display:block; margin-bottom:12px; opacity:0.3;"></i>
                        No users found matching your search.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Edit User Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fa-solid fa-user-gear text-primary" style="margin-right:10px;"></i> Edit Profile</h3>
        </div>
        <form method="POST">
            <input type="hidden" name="user_id" id="edit_id">
            
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" id="edit_name" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" name="username" id="edit_user" required>
            </div>
            
            <div id="student_fields">
                <div class="form-group">
                    <label class="form-label">LRN Number</label>
                    <input type="text" name="lrn" id="edit_lrn">
                </div>
                
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Section</label>
                        <input type="text" name="section" id="edit_sec">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Grade Level</label>
                        <input type="number" name="grade" id="edit_grade">
                    </div>
                </div>

                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px;">
                    <div class="form-group">
                        <label class="form-label">Time In (Schedule)</label>
                        <input type="time" name="s_start" id="edit_start">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Time Out (Schedule)</label>
                        <input type="time" name="s_end" id="edit_end">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Security Question 1: What is your mother’s maiden name?</label>
                    <input type="text" name="sec_q1" id="edit_q1" placeholder="Answer 1">
                </div>
                <div class="form-group">
                    <label class="form-label">Security Question 2: What is your favorite cousin's name?</label>
                    <input type="text" name="sec_q2" id="edit_q2" placeholder="Answer 2">
                </div>
            </div>
            
            <div style="margin-top:32px; display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
                <button type="submit" name="update_user" class="btn btn-primary">Save Changes</button>
                <button type="button" onclick="closeModal()" class="btn" style="background:#f1f5f9; color:var(--text-dim);">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Password Reset Modal -->
<div id="pwModal" class="modal">
    <div class="modal-content" style="max-width: 350px;">
        <div class="modal-header" style="text-align:center;">
            <div style="width:60px; height:60px; background:var(--primary-light); border-radius:50%; display:flex; align-items:center; justify-content:center; margin: 0 auto 16px;">
                <i class="fa-solid fa-shield-halved" style="font-size:1.5rem; color:var(--primary);"></i>
            </div>
            <h3>Reset Password</h3>
        </div>
        <form method="POST">
            <input type="hidden" name="user_id" id="pw_user_id">
            <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="password" name="new_password" placeholder="••••••••" required autofocus>
            </div>
            <button type="submit" name="reset_pw" class="btn btn-primary" style="width:100%; margin-top:8px;">Update Credentials</button>
            <button type="button" onclick="closeModal()" class="btn" style="width:100%; margin-top:12px; background:transparent; color:var(--text-dim);">Cancel</button>
        </form>
    </div>
</div>

<script>
    function editUser(user) {
        document.getElementById('edit_id').value = user.id;
        document.getElementById('edit_name').value = user.full_name;
        document.getElementById('edit_user').value = user.username;
        document.getElementById('edit_lrn').value = user.lrn || '';
        document.getElementById('edit_sec').value = user.section_name || '';
        document.getElementById('edit_grade').value = user.grade_level || '';
        document.getElementById('edit_start').value = user.schedule_start;
        document.getElementById('edit_end').value = user.schedule_end;
        document.getElementById('edit_q1').value = user.sec_q1_ans;
        document.getElementById('edit_q2').value = user.sec_q2_ans;
        
        document.getElementById('student_fields').style.display = (user.role === 'student') ? 'block' : 'none';
        document.getElementById('editModal').style.display = 'flex';
    }

    function resetPrompt(id) {
        document.getElementById('pw_user_id').value = id;
        document.getElementById('pwModal').style.display = 'flex';
    }

    function closeModal() {
        document.querySelectorAll('.modal').forEach(m => m.style.display = 'none');
    }

    // Close on background click
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            closeModal();
        }
    }

    function toggleElectionTools() {
        const div = document.getElementById('election_tools');
        div.style.display = (div.style.display === 'none') ? 'block' : 'none';
    }

    // Auto-open if linked from dashboard
    window.onload = function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('show') === 'election_tools') {
            document.getElementById('election_tools').style.display = 'block';
        }
    }

    function openAddModal() {
        document.getElementById('addModal').style.display = 'flex';
    }

    function updateRoleFields(role) {
        document.getElementById('add_student_fields').style.display = (role === 'student') ? 'block' : 'none';
    }
</script>

<!-- Add User Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fa-solid fa-user-plus text-success" style="margin-right:10px;"></i> Add New User</h3>
        </div>
        <form method="POST">
            <div class="form-group">
                <label class="form-label">System Role</label>
                <select name="role" onchange="updateRoleFields(this.value)" style="width:100%; padding:12px; border-radius:12px; border:1px solid var(--border); font-family:inherit;">
                    <option value="student">Student Account</option>
                    <option value="teacher">Teacher Account</option>
                    <option value="admin">Administrator Account</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Institutional ID Number</label>
                <input type="text" name="id_number" placeholder="e.g. 2024-001" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" placeholder="Last Name, First Name" required>
            </div>
            
            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px;">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" placeholder="jsmith" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Manual Password</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
            </div>
            
            <div id="add_student_fields">
                <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px;">
                    <div class="form-group">
                        <label class="form-label">LRN Number</label>
                        <input type="text" name="lrn" placeholder="12-digit number">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Gender</label>
                        <select name="gender" style="width:100%; padding:12px; border-radius:12px; border:1px solid var(--border);">
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Enroll in Section</label>
                    <select name="section_id" style="width:100%; padding:12px; border-radius:12px; border:1px solid var(--border);">
                        <?php foreach($all_sections as $sec): ?>
                            <option value="<?= $sec['section_id'] ?>">Grade <?= $sec['grade_level'] ?> - <?= $sec['section_name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Security Answer 1 (Maiden Name)</label>
                <input type="text" name="sec_q1" required>
            </div>
            <div class="form-group">
                <label class="form-label">Security Answer 2 (Cousin Name)</label>
                <input type="text" name="sec_q2" required>
            </div>
            
            <div style="margin-top:24px; display:grid; grid-template-columns: 1fr 1fr; gap:12px;">
                <button type="submit" name="add_user_manual" class="btn btn-success">Initialize Account</button>
                <button type="button" onclick="closeModal()" class="btn" style="background:#f1f5f9; color:var(--text-dim);">Discard</button>
            </div>
        </form>
    </div>
</div>

</body>
</html>
