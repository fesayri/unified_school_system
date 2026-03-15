<?php
if(session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';

date_default_timezone_set('Asia/Manila');

// --- 1. SECURITY CHECK ---
// Handled by index.php, but keeping basic check for direct path access
if(!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== "admin") { 
    header("location: ../login"); exit; 
}

$today = date("Y-m-d");
$search = $_GET['search'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$log_limit = $_GET['limit'] ?? 5; 
$log_page = isset($_GET['log_page']) ? (int)$_GET['log_page'] : 1;
$msg = "";

// --- 2. ENHANCED: RECORD RECENT MISSED ABSENCES (Friday/Monday Catch-up) ---
$active_sy = $pdo->query("SELECT school_year_id FROM school_year WHERE status = 'active' LIMIT 1")->fetchColumn();
for ($i = 1; $i <= 3; $i++) {
    $check_date = date("Y-m-d", strtotime("-$i day"));
    $day_of_week = date('N', strtotime($check_date));

    if ($day_of_week <= 5) {
        $q_missed = "SELECT e.enrollment_id FROM enrollments e 
                     WHERE e.school_year_id = ? AND e.enrollment_status = 'Enrolled'
                     AND e.enrollment_id NOT IN (SELECT enrollment_id FROM attendance WHERE date = ?)";
        $stmt_missed = $pdo->prepare($q_missed);
        $stmt_missed->execute([$active_sy, $check_date]);
        $missing = $stmt_missed->fetchAll();

        if ($missing) {
            $insert_absent = $pdo->prepare("INSERT INTO attendance (enrollment_id, student_id, section_id, date, status) 
                                            SELECT enrollment_id, student_id, section_id, ?, 'Absent' 
                                            FROM enrollments WHERE enrollment_id = ?");
            foreach ($missing as $row) {
                $insert_absent->execute([$check_date, $row['enrollment_id']]);
            }
        }
    }
}

// --- 3. FORCE LOGOUT ---
if(isset($_POST['force_logout'], $_POST['attendance_id'])){
    $stmt_sch = $pdo->prepare("SELECT u.schedule_end FROM users u JOIN students s ON u.id = s.user_id JOIN attendance a ON s.student_id = a.student_id WHERE a.attendance_id = ?");
    $stmt_sch->execute([$_POST['attendance_id']]);
    $sch_data = $stmt_sch->fetch();
    $user_end = $sch_data['schedule_end'] ?? "16:00:00";
    $current_time_now = date("H:i:s");
    $logout_time = $_POST['is_record_today'] === '1' ? $current_time_now : $user_end; 
    $note = trim($_POST['force_comment'] ?? '');
    $final_note = $note ? "$note (Forced Out)" : "Force Logout by Admin";
    $stmt = $pdo->prepare("UPDATE attendance SET time_out = ?, admin_comment = ? WHERE attendance_id = ?");
    $stmt->execute([$logout_time, $final_note, $_POST['attendance_id']]);
    $msg = "✅ Session closed successfully at $logout_time.";
}

// --- 4. SAVE REMARKS ---
if(isset($_POST['save_comment'], $_POST['attendance_id'])){
    $stmt = $pdo->prepare("UPDATE attendance SET admin_comment = ? WHERE attendance_id = ?");
    $stmt->execute([trim($_POST['comment']), $_POST['attendance_id']]);
    $msg = "✅ Remarks updated.";
}

// --- 5. DYNAMIC SEARCH & DATE PARAMS ---
$search_param = "%$search%";
$sql_limit = ($log_limit !== 'All') ? " LIMIT ".((int)$log_limit*($log_page-1)).", ".(int)$log_limit : "";

$date_filter = "";
$date_params = [];
if($start_date && $end_date){
    $date_filter = " AND a.date BETWEEN ? AND ?";
    $date_params = [$start_date, $end_date];
}

// --- 6. ACTIVE SESSIONS (Corrected Search) ---
$q_active = "SELECT a.*, s.first_name, s.last_name, u.full_name, sec.section_name, s.lrn
             FROM attendance a 
             JOIN enrollments e ON a.enrollment_id = e.enrollment_id
             JOIN students s ON e.student_id = s.student_id
             JOIN sections sec ON e.section_id = sec.section_id
             JOIN users u ON s.user_id = u.id
             WHERE a.time_out IS NULL AND a.status != 'Absent'
             AND (u.full_name LIKE ? OR sec.section_name LIKE ?) 
             ORDER BY a.date DESC, a.time_in DESC";
$active_stmt = $pdo->prepare($q_active);
$active_stmt->execute([$search_param, $search_param]);
$actives = $active_stmt->fetchAll();

// --- 7. TODAY'S ATTENDANCE STATUS (Enhanced Logic) ---
$today_status_list = [];
if(date('N') <= 5){ 
    $q_today_status = "
        /* 1. Students without logs today */
        SELECT e.enrollment_id as id, s.first_name, s.last_name, sec.section_name, s.lrn,
               CASE 
                 WHEN ? > sec.schedule_end THEN 'Absent'
                 ELSE 'Not Yet Logged In' 
               END AS status,
               u.full_name
        FROM enrollments e
        JOIN students s ON e.student_id = s.student_id
        JOIN sections sec ON e.section_id = sec.section_id
        JOIN users u ON s.user_id = u.id
        WHERE e.school_year_id = ? AND e.enrollment_status = 'Enrolled'
        AND NOT EXISTS (
            SELECT 1 FROM attendance a 
            WHERE a.enrollment_id = e.enrollment_id AND a.date = ?
        )
        AND (u.full_name LIKE ? OR sec.section_name LIKE ?)
        
        UNION ALL

        /* 2. Students with logs today */
        SELECT e.enrollment_id as id, s.first_name, s.last_name, sec.section_name, s.lrn, a.status, u.full_name
        FROM attendance a
        JOIN enrollments e ON a.enrollment_id = e.enrollment_id
        JOIN students s ON e.student_id = s.student_id
        JOIN sections sec ON e.section_id = sec.section_id
        JOIN users u ON s.user_id = u.id
        WHERE a.date = ? 
        AND (u.full_name LIKE ? OR sec.section_name LIKE ?)
        
        ORDER BY status DESC, full_name ASC
    ";
    $stmt = $pdo->prepare($q_today_status);
    $current_time_manila = date("H:i:s");
    $stmt->execute([$current_time_manila, $active_sy, $today, $search_param, $search_param, $today, $search_param, $search_param]);
    $today_status_list = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Calculate Today's Stats
$t_present = 0; $t_late = 0; $t_not_logged = 0; $t_absent = 0;
foreach($today_status_list as $r) {
    if($r['status'] == 'Present') $t_present++;
    elseif($r['status'] == 'Late') $t_late++;
    elseif($r['status'] == 'Not Yet Logged In') $t_not_logged++;
    elseif($r['status'] == 'Absent') $t_absent++;
}

// --- 8. ANALYTICS ---
$stats_query = "SELECT 
    COUNT(CASE WHEN a.status IN ('Present','Late') THEN 1 END) AS total_present,
    COUNT(CASE WHEN a.status = 'Absent' THEN 1 END) AS total_absent,
    COUNT(DISTINCT a.date) AS school_days_passed
    FROM attendance a 
    JOIN enrollments e ON a.enrollment_id = e.enrollment_id
    JOIN students s ON e.student_id = s.student_id
    JOIN sections sec ON e.section_id = sec.section_id
    JOIN users u ON s.user_id = u.id
    WHERE (u.full_name LIKE ? OR sec.section_name LIKE ?) $date_filter";
$stmt_stats = $pdo->prepare($stats_query);
$stmt_stats->execute(array_merge([$search_param, $search_param], $date_params));
$stats = $stmt_stats->fetch();

$total_present = $stats['total_present'] ?? 0;
$total_absent = $stats['total_absent'] ?? 0;
$avg_daily = $total_present / ($stats['school_days_passed'] ?: 1);
$attendance_percentage = (($total_present+$total_absent) > 0) ? ($total_present/($total_present+$total_absent))*100 : 0;

// --- 9. COMPLETED LOGS ---
$q_completed = "SELECT a.*, s.first_name, s.last_name, u.full_name, sec.section_name 
                FROM attendance a 
                JOIN enrollments e ON a.enrollment_id = e.enrollment_id
                JOIN students s ON e.student_id = s.student_id
                JOIN sections sec ON e.section_id = sec.section_id
                JOIN users u ON s.user_id = u.id
                WHERE (u.full_name LIKE ? OR sec.section_name LIKE ?) $date_filter 
                ORDER BY a.date DESC, a.time_in DESC $sql_limit";
$comp_stmt = $pdo->prepare($q_completed);
$comp_stmt->execute(array_merge([$search_param, $search_param], $date_params));
$completed = $comp_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Unified School System</title>
    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #2563eb;
            --primary-bg: #eff6ff;
            --primary-hover: #1d4ed8;
            --text-main: #0f172a;
            --text-dim: #64748b;
            --bg-light: #f8fafc;
            --card: #ffffff;
            --border: rgba(148, 163, 184, 0.2);
            --sidebar-bg: #0f172a;
            --sidebar-text: #94a3b8;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
        }

        body.dark-mode {
            --text-main: #f1f5f9;
            --text-dim: #94a3b8;
            --bg-light: #020617;
            --card: #1e293b;
            --border: rgba(255, 255, 255, 0.1);
            --primary-bg: rgba(37, 99, 235, 0.15);
        }

        body {
            font-family: 'Outfit', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--bg-light);
            margin: 0;
            display: flex;
            color: var(--text-main);
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }

        /* Sidebar Styling */
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            height: 100vh;
            position: fixed;
            padding: 24px 20px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            z-index: 1000;
        }

        .sidebar h2 {
            font-size: 1.2rem;
            font-weight: 800;
            color: white;
            margin-bottom: 32px;
            letter-spacing: -0.02em;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 10px;
        }

        .sidebar-label { font-size: 0.65rem; font-weight: 800; color: #64748b; margin: 20px 0 10px 10px; text-transform: uppercase; letter-spacing: 1px; }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px; 
            color: #94a3b8; 
            text-decoration: none;
            border-radius: 12px;
            margin-bottom: 4px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .nav-link:hover { background: rgba(255,255,255,0.05); color: white; }
        .nav-link.active { background: var(--primary); color: white; box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2); }
        .nav-link.active i { color: white; }
        .nav-link i { font-size: 1.1rem; width: 20px; text-align: center; transition: color 0.2s;}

        .btn-logout { margin-top: auto; color: #ef4444 !important; background: rgba(239, 68, 68, 0.1); border-radius: 12px; display: flex; align-items: center; gap: 12px; padding: 12px 16px; text-decoration: none; font-weight: 600; font-size: 0.9rem; }
        .btn-logout:hover { background: #ef4444; color: white !important; }

        @keyframes slideUpFade {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Main Content Styling */
        .main {
            margin-left: 260px;
            padding: 40px;
            width: calc(100% - 260px);
            box-sizing: border-box;
            animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            transform: translateY(15px);
        }

        .stat-card {
            background: var(--card);
            padding: 24px;
            border-radius: 20px;
            border: 1px solid var(--border);
            transition: transform 0.2s;
            position: relative;
            overflow: hidden;
        }
        
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card::before {
            content: ''; position: absolute; top:0; left:0; right:0; height:4px;
            background: var(--primary);
            opacity: 0.8;
        }
        
        .stat-card:nth-child(2)::before { background: var(--danger); }
        .stat-card:nth-child(3)::before { background: var(--success); }
        .stat-card:nth-child(4)::before { background: var(--warning); }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
        }

        .stat-card h3 {
            margin: 0;
            font-size: 0.8rem;
            color: var(--text-dim);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.05em;
        }

        .stat-card p {
            margin: 12px 0 0 0;
            font-size: 2rem;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.02em;
        }

        /* Card Component */
        .card {
            background: var(--card);
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 32px;
            border: 1px solid var(--border);
        }

        /* Tables */
        .table-responsive {
            overflow-x: auto;
        }
        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        th {
            text-align: left;
            padding: 14px 16px;
            color: var(--text-dim);
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1px solid var(--border-light);
            background: rgba(248, 250, 252, 0.5);
        }
        td {
            padding: 16px;
            border-bottom: 1px solid var(--border-light);
            font-size: 0.95rem;
            color: var(--text-main);
            font-weight: 500;
            vertical-align: middle;
        }
        
        tr:hover td {
            background: rgba(241, 245, 249, 0.4);
        }

        /* Badges */
        .badge {
            padding: 6px 12px;
            border-radius: 100px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            display: inline-block;
        }
        .late { background: #fef3c7; color: #92400e; border: 1px solid rgba(245, 158, 11, 0.2); } 
        .present { background: #dcfce7; color: #166534; border: 1px solid rgba(34, 197, 94, 0.2); } 
        .absent { background: #fef2f2; color: #991b1b; border: 1px solid rgba(239, 68, 68, 0.2); } 
        .not-logged { background: #f1f5f9; color: #475569; border: 1px solid rgba(148, 163, 184, 0.2); }

        /* Forms and Buttons */
        .btn {
            padding: 10px 18px;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            font-family: inherit;
        }
        
        .btn-primary { background: var(--primary); color: white; box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2); }
        .btn-primary:hover { background: var(--primary-hover); transform: translateY(-1px); }
        
        .btn-warn { background: var(--warning); color: white; }
        .btn-warn:hover { background: #d97706; transform: translateY(-1px); }
        
        .btn-success { background: var(--success); color: white; }
        .btn-success:hover { background: #059669; transform: translateY(-1px); }

        .btn-sm { padding: 6px 12px; font-size: 0.8rem; border-radius: 8px; }
        
        input[type="text"], input[type="date"] {
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid var(--border-light);
            font-family: inherit;
            font-size: 0.95rem;
            color: var(--text-main);
            background: #ffffff;
            transition: all 0.2s;
        }

        input[type="text"]:focus, input[type="date"]:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }
        
        .form-label {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--text-dim);
            margin-bottom: 6px;
            display: block;
        }

        .btn-logout {
            margin-top: auto;
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }
        .btn-logout:hover {
            background: var(--danger);
            color: white;
        }

        #darkModeToggle {
            margin-left: auto;
            background: var(--primary-bg);
            color: var(--primary);
            border: none;
            border-radius: 12px;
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
            .header-flex { flex-direction: column; gap: 20px; }
            .analytics-grid { grid-template-columns: 1fr !important; }
            .card { overflow-x: auto; }
            table { min-width: 800px; }
            .search-bar { width: 100%; flex-direction: column; }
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
    <a href="../index" class="nav-link"><i class="bi bi-house-door-fill"></i> Home Hub</a>
    
    <div class="sidebar-label">Attendance System</div>
    <a href="admin" class="nav-link active"><i class="bi bi-calendar-check"></i> Attendance Panel</a>
    <a href="student_list" class="nav-link"><i class="bi bi-people-fill"></i> Student Directory</a>
    
    <a href="../logout" class="nav-link btn-logout"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
</div>

<div class="main">
    <div class="header" style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:32px;">
        <div>
            <h1 style="margin: 0; font-size: 2.25rem; font-weight: 800; letter-spacing: -0.03em;">Attendance Analytics</h1>
            <p style="margin: 5px 0 0 0; color: var(--text-dim); font-weight: 500;">Real-time monitoring and historical attendance data.</p>
        </div>
        <button id="darkModeToggle" style="background: rgba(37, 99, 235, 0.1); color: var(--primary); border: none; border-radius: 12px; width: 40px; height: 40px; cursor: pointer; display: flex; align-items: center; justify-content: center;">
            <i class="bi bi-moon-fill"></i>
        </button>
    </div>
    
    <?php if($msg): ?>
        <div class="alert" style="padding:15px;background:#dcfce7;color:#166534;border-radius:12px;margin-bottom:20px;display:flex;align-items:center;gap:10px;">
            <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h3 style="display:flex; align-items:center; gap:10px; font-size:1.1rem; margin-top:0;"><i class="bi bi-funnel-fill" style="color:var(--primary);"></i> Filter & Report Console</h3>
        <form method="GET" style="display:flex; gap:20px; align-items:flex-end; flex-wrap: wrap;">
            
            <div style="display:flex; flex-direction:column; gap:6px; flex:1; min-width:200px;">
                <label class="form-label">Search Identity</label>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name or Section...">
            </div>
            
            <div style="display:flex; flex-direction:column; gap:6px;">
                <label class="form-label">Start Date</label>
                <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
            </div>
            
            <div style="display:flex; flex-direction:column; gap:6px;">
                <label class="form-label">End Date</label>
                <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
            </div>
            
            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Filter Data</button>
            <a href="export_csv?search=<?= urlencode($search) ?>&start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>" class="btn btn-success" download><i class="bi bi-file-earmark-spreadsheet"></i> Save CSV</a>
        </form>
    </div>

<div class="analytics-grid">
    <div class="stat-card" style="border-color: var(--success);">
        <h3><i class="bi bi-check-circle-fill" style="color:var(--success);"></i> Present (Today)</h3>
        <p><?= $t_present ?></p>
    </div>
    <div class="stat-card" style="border-color: var(--warning);">
        <h3><i class="bi bi-exclamation-triangle-fill" style="color:var(--warning);"></i> Late (Today)</h3>
        <p><?= $t_late ?></p>
    </div>
    <div class="stat-card" style="border-color: var(--text-dim);">
        <h3><i class="bi bi-hourglass-split" style="color:var(--text-dim);"></i> Not Yet Logged In</h3>
        <p><?= $t_not_logged ?></p>
    </div>
    <div class="stat-card" style="border-color: var(--danger);">
        <h3><i class="bi bi-x-circle-fill" style="color:var(--danger);"></i> Absent (Today)</h3>
        <p><?= $t_absent ?></p>
    </div>
</div>

<div class="card" style="border-top:4px solid var(--warning);">
<h3 style="display:flex; align-items:center; gap:10px; font-size:1.1rem; margin-top:0;"><i class="bi bi-exclamation-triangle-fill" style="color:var(--warning);"></i> Today's Pending & Exceptions</h3>
<div style="max-height:400px; overflow-y:auto;">
<table>
<thead><tr><th>STUDENT NAME</th><th>SECTION</th><th>STATUS</th></tr></thead>
<tbody>
<?php 
$exceptions = array_filter($today_status_list, function($r) { return $r['status'] !== 'Present'; });
if(empty($exceptions)): ?>
<tr><td colspan="3" style="text-align:center; color:#64748b;">No exceptions found matching your search.</td></tr>
<?php else: ?>
    <?php foreach($exceptions as $row): ?>
    <tr>
    <td><strong><?= htmlspecialchars($row['full_name']) ?></strong></td>
    <td><?= htmlspecialchars($row['section_name']) ?></td>
    <td><span class="badge <?= ($row['status']=='Late')?'late':(($row['status']=='Absent')?'absent':'not-logged') ?>"><?= $row['status'] ?></span></td>
    </tr>
    <?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>
</div>

<div class="card">
<h3 style="display:flex; align-items:center; gap:10px; font-size:1.1rem; margin-top:0;"><i class="bi bi-person-check-fill" style="color:var(--success);"></i> Active & Pending Logouts</h3>
<table>
<thead><tr><th>DATE</th><th>STUDENT</th><th>IN TIME</th><th>FORCE REMARK</th><th>ACTION</th></tr></thead>
<tbody>
<?php foreach($actives as $s): ?>
<tr>
<td><?= date("M d, Y",strtotime($s['date'])) ?></td>
<td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
<td><?= date("g:i A",strtotime($s['time_in'])) ?></td>
<td>
<form method="POST" style="display:flex;gap:5px;">
<input type="hidden" name="attendance_id" value="<?= $s['attendance_id'] ?>">
<input type="hidden" name="is_record_today" value="<?= $s['date']==$today?'1':'0' ?>">
<input type="text" name="force_comment" placeholder="Add remark..." style="flex:1;padding:8px 12px;border:1px solid var(--border);border-radius:8px;background:transparent;color:inherit;font-size:0.85rem;">
</td>
<td><button name="force_logout" class="btn btn-warn">Force Out</button></td>
</form>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<div class="card">
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:20px;">
<h3 style="display:flex; align-items:center; gap:10px; font-size:1.1rem; margin:0;"><i class="bi bi-journal-text" style="color:var(--danger);"></i> Logs Summary (Recorded)</h3>
<form method="GET" style="display:flex;align-items:center;gap:10px;">
<input type="hidden" name="start_date" value="<?= $start_date ?>">
<input type="hidden" name="end_date" value="<?= $end_date ?>">
<input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
<label>View Rows:</label>
<select name="limit" onchange="this.form.submit()" style="padding:5px;border-radius:4px;border:1px solid #ccc;">
<option value="5" <?= $log_limit==5?'selected':'' ?>>5</option>
<option value="10" <?= $log_limit==10?'selected':'' ?>>10</option>
<option value="50" <?= $log_limit==50?'selected':'' ?>>50</option>
<option value="100" <?= $log_limit==100?'selected':'' ?>>100</option>
<option value="All" <?= $log_limit=='All'?'selected':'' ?>>All Logs</option>
</select>
</form>
</div>
<table>
<thead><tr><th>STUDENT</th><th>DATE</th><th>IN / OUT</th><th>STATUS</th><th>REMARKS</th></tr></thead>
<tbody>
<?php foreach($completed as $s): ?>
<tr>
<td><strong><?= htmlspecialchars($s['full_name']) ?></strong><br><small><?= htmlspecialchars($s['section_name']) ?></small></td>
<td><?= date("M d, Y",strtotime($s['date'])) ?></td>
<td><?= $s['time_in']?date("g:i A",strtotime($s['time_in'])):'--' ?> / <?= $s['time_out']?date("g:i A",strtotime($s['time_out'])):'--' ?></td>
<td><span class="badge <?= strtolower($s['status']) ?>"><?= $s['status'] ?></span></td>
<td>
<form method="POST" style="display:flex;gap:5px;">
<input type="hidden" name="attendance_id" value="<?= $s['attendance_id'] ?>">
<input type="text" name="comment" value="<?= htmlspecialchars($s['admin_comment'] ?? '') ?>" style="flex:1;padding:8px 12px;border:1px solid var(--border);border-radius:8px;background:transparent;color:inherit;font-size:0.85rem;">
<button name="save_comment" class="btn btn-primary" style="padding:5px 10px;">✓</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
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
    </script>
</body>
</html>
