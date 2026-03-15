<?php
session_start();
require_once 'config.php';
date_default_timezone_set('Asia/Manila');

// --- 1. SECURITY CHECK ---
if(!isset($_SESSION["loggedin"]) || strtolower($_SESSION["role"]) !== "admin") { 
    header("location: login.php"); 
    exit; 
}

$today = date("Y-m-d");
$msg = "";
$search = $_GET['search'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';

// --- 2. ACTION: FORCE LOGOUT ---
if (isset($_POST['force_logout'], $_POST['attendance_id'])) {
    $current_time = date("H:i:s");
    $admin_note = trim($_POST['force_comment']);
    $final_note = !empty($admin_note) ? $admin_note . " (Forced Out)" : "Force Logout by Admin";
    
    $stmt = $pdo->prepare("UPDATE attendance SET time_out = ?, admin_comment = ? WHERE id = ?");
    $stmt->execute([$current_time, $final_note, $_POST['attendance_id']]);
    $msg = "✅ Student forced out successfully at " . date("g:i A", strtotime($current_time));
}

// --- 3. ACTION: SAVE REMARKS ---
if (isset($_POST['save_comment'], $_POST['attendance_id'])) {
    $stmt = $pdo->prepare("UPDATE attendance SET admin_comment = ? WHERE id = ?");
    $stmt->execute([trim($_POST['comment']), $_POST['attendance_id']]);
    $msg = "✅ Remarks updated.";
}

// --- 4. DYNAMIC LOG LIMIT & PAGINATION ---
$log_limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 10; 
$log_page = isset($_GET['log_page']) ? (int)$_GET['log_page'] : 1;
$log_offset = ($log_page - 1) * $log_limit;

$search_param = "%$search%";
$date_filter = "";
$date_params = [];
if ($start_date && $end_date) {
    $date_filter = " AND a.record_date BETWEEN ? AND ?";
    $date_params = [$start_date, $end_date];
}

// Fetch total count for pagination
$count_query = "SELECT COUNT(*) FROM attendance a JOIN users u ON a.user_id = u.id 
                WHERE (a.time_out IS NOT NULL OR a.status = 'Absent') $date_filter 
                AND (u.full_name LIKE ? OR u.section LIKE ?)";
$stmt_count = $pdo->prepare($count_query);
$stmt_count->execute(array_merge($date_params, [$search_param, $search_param]));
$total_logs = $stmt_count->fetchColumn();
$total_log_pages = ceil($total_logs / $log_limit);

// Fetch paginated logs
$q_completed = "SELECT a.*, u.full_name, u.section FROM attendance a JOIN users u ON a.user_id = u.id 
                WHERE (a.time_out IS NOT NULL OR a.status = 'Absent') $date_filter 
                AND (u.full_name LIKE ? OR u.section LIKE ?)
                ORDER BY a.record_date DESC, a.time_in DESC LIMIT $log_limit OFFSET $log_offset";
$comp_stmt = $pdo->prepare($q_completed);
$comp_stmt->execute(array_merge($date_params, [$search_param, $search_param]));
$completed = $comp_stmt->fetchAll();

// --- 5. ACTIVE SESSIONS TODAY ---
$q_active = "SELECT a.*, u.full_name, u.section, u.lrn_number FROM attendance a JOIN users u ON a.user_id = u.id 
             WHERE a.time_out IS NULL AND a.record_date = ? AND a.status != 'Absent' 
             AND (u.full_name LIKE ? OR u.section LIKE ?)";
$active_stmt = $pdo->prepare($q_active);
$active_stmt->execute([$today, $search_param, $search_param]);
$actives = $active_stmt->fetchAll();

// --- 6. ANALYTICS ---
$current_month = date('m');
$current_year = date('Y');
$stats_query = "SELECT 
    COUNT(CASE WHEN status IN ('Present', 'Late') THEN 1 END) as total_present,
    COUNT(CASE WHEN status = 'Absent' THEN 1 END) as total_absent,
    COUNT(DISTINCT record_date) as school_days_passed
    FROM attendance WHERE MONTH(record_date) = ? AND YEAR(record_date) = ?";
$stmt_stats = $pdo->prepare($stats_query);
$stmt_stats->execute([$current_month, $current_year]);
$stats = $stmt_stats->fetch();

$total_present = $stats['total_present'] ?? 0;
$total_absent = $stats['total_absent'] ?? 0;
$avg_daily = $total_present / ($stats['school_days_passed'] ?: 1);
$attendance_percentage = (($total_present + $total_absent) > 0) ? ($total_present / ($total_present + $total_absent)) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Attendance System</title>
    <style>
        :root { --primary: #2563eb; --bg: #f8fafc; --sidebar: #0f172a; --danger: #ef4444; --success: #22c55e; --csv: #059669; }
        body { font-family: 'Inter', system-ui, sans-serif; background: var(--bg); margin: 0; display: flex; color: #1e293b; }
        .sidebar { width: 260px; background: var(--sidebar); height: 100vh; color: white; position: fixed; padding: 20px; box-sizing: border-box; }
        .sidebar h2 { color: #38bdf8; font-size: 1.2rem; margin-bottom: 30px; }
        .nav-link { display: block; padding: 12px; color: #94a3b8; text-decoration: none; border-radius: 8px; margin-bottom: 5px; }
        .nav-link.active { background: var(--primary); color: white; }
        .main { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        .analytics-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 12px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-top: 4px solid var(--primary); }
        .stat-card h3 { margin: 0; font-size: 0.75rem; color: #64748b; text-transform: uppercase; }
        .stat-card p { margin: 10px 0 0 0; font-size: 1.5rem; font-weight: bold; }
        .card { background: white; border-radius: 12px; padding: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 30px; }
        
        /* Updated Filter Styling to prevent overlapping */
        .filter-container { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; width: 100%; }
        .filter-group { flex: 1; min-width: 180px; display: flex; flex-direction: column; gap: 5px; }
        .filter-group label { font-size: 0.75rem; font-weight: bold; color: #64748b; text-transform: uppercase; }
        .filter-actions { display: flex; gap: 10px; align-items: flex-end; }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; color: #64748b; font-size: 0.8rem; border-bottom: 2px solid #f1f5f9; }
        td { padding: 14px 12px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; }
        .badge { padding: 4px 8px; border-radius: 6px; font-size: 0.7rem; font-weight: bold; text-transform: uppercase; }
        .late { background: #fef3c7; color: #92400e; } .present { background: #dcfce7; color: #166534; } .absent { background: #fee2e2; color: #991b1b; }
        
        .btn { padding: 10px 16px; border-radius: 8px; border: none; cursor: pointer; font-weight: 600; font-size: 0.85rem; text-decoration: none; display: inline-block; }
        .btn-primary { background: var(--primary); color: white; }
        .btn-warn { background: #f59e0b; color: white; }
        .pagination { margin-top: 20px; display: flex; gap: 5px; justify-content: center; align-items: center; }
        .page-link { padding: 8px 12px; border: 1px solid #ddd; text-decoration: none; color: #1e293b; border-radius: 4px; font-size: 0.85rem; }
        .page-link.active { background: var(--primary); color: white; border-color: var(--primary); }
        select { padding: 8px; border-radius: 6px; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>School System</h2>
    <a href="admin.php" class="nav-link active">Dashboard</a>
    <a href="student_list.php" class="nav-link">Student Viewer</a>
    <a href="logout.php" class="nav-link" style="margin-top: 50px; color: #f87171;">Sign Out</a>
</div>

<div class="main">
    <h1>Dashboard Overview</h1>

    <div class="analytics-grid">
        <div class="stat-card" style="border-color: var(--success);"><h3>Total Present (Mo)</h3><p><?= $total_present ?></p></div>
        <div class="stat-card" style="border-color: var(--danger);"><h3>Total Absent (Mo)</h3><p><?= $total_absent ?></p></div>
        <div class="stat-card"><h3>Avg Daily</h3><p><?= number_format($avg_daily, 1) ?></p></div>
        <div class="stat-card" style="border-color: var(--primary);"><h3>Rate</h3><p><?= number_format($attendance_percentage, 1) ?>%</p></div>
    </div>

    <?php if($msg): ?><div style="padding:15px; background:#dcfce7; color:#166534; border-radius:8px; margin-bottom:20px;"><?= $msg ?></div><?php endif; ?>

    <div class="card">
        <form method="GET" class="filter-container">
            <input type="hidden" name="limit" value="<?= $log_limit ?>">
            
            <div class="filter-group">
                <label>Search</label>
                <input type="text" name="search" placeholder="Name or Section..." value="<?= htmlspecialchars($search) ?>">
            </div>

            <div class="filter-group">
                <label>Start Date</label>
                <input type="date" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
            </div>

            <div class="filter-group">
                <label>End Date</label>
                <input type="date" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-primary">Filter View</button>
                <a href="export_csv.php?<?= http_build_query(['start_date' => $start_date, 'end_date' => $end_date, 'search' => $search]) ?>" 
                   class="btn" style="background:var(--csv); color:white;">📊 Export CSV</a>
                <a href="admin.php" class="btn" style="background:#e2e8f0; color:#475569;">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h3>🟢 Active Sessions Today</h3>
        <table>
            <thead><tr><th>STUDENT</th><th>LRN</th><th>IN TIME</th><th>STATUS</th><th>FORCE LOGOUT</th></tr></thead>
            <tbody>
                <?php foreach($actives as $s): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($s['full_name']) ?></strong><br><small><?= htmlspecialchars($s['section']) ?></small></td>
                    <td><?= htmlspecialchars($s['lrn_number']) ?></td>
                    <td><?= date("g:i A", strtotime($s['time_in'])) ?></td>
                    <td><span class="badge <?= strtolower($s['status']) ?>"><?= $s['status'] ?></span></td>
                    <td>
                        <form method="POST" style="display:flex; gap:5px;" onsubmit="return confirm('Force Out?')">
                            <input type="hidden" name="attendance_id" value="<?= $s['id'] ?>">
                            <input type="text" name="force_comment" style="padding:5px; flex:1; border:1px solid #e2e8f0; border-radius:6px;" placeholder="Reason...">
                            <button name="force_logout" class="btn btn-warn" style="padding:5px 10px;">Out</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($actives)): ?>
                <tr><td colspan="5" style="text-align:center; padding:20px; color:#94a3b8;">No active sessions currently.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center;">
            <h3>🔴 Logs Summary</h3>
            <form method="GET" style="display:flex; align-items:center; gap:8px; font-size:0.85rem; color:#64748b;">
                <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                <input type="hidden" name="start_date" value="<?= htmlspecialchars($start_date) ?>">
                <input type="hidden" name="end_date" value="<?= htmlspecialchars($end_date) ?>">
                <label>View Rows:</label>
                <select name="limit" onchange="this.form.submit()">
                    <option value="10" <?= $log_limit == 10 ? 'selected' : '' ?>>10</option>
                    <option value="50" <?= $log_limit == 50 ? 'selected' : '' ?>>50</option>
                    <option value="100" <?= $log_limit == 100 ? 'selected' : '' ?>>100</option>
                </select>
            </form>
        </div>
        <table>
            <thead><tr><th>STUDENT</th><th>DATE</th><th>IN / OUT</th><th>STATUS</th><th>REMARKS</th></tr></thead>
            <tbody>
                <?php foreach($completed as $s): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($s['full_name']) ?></strong><br><small><?= htmlspecialchars($s['section']) ?></small></td>
                    <td><?= date("M d, Y", strtotime($s['record_date'])) ?></td>
                    <td><?= $s['time_in'] ? date("g:i A", strtotime($s['time_in'])) : '--' ?> / <?= $s['time_out'] ? date("g:i A", strtotime($s['time_out'])) : '--' ?></td>
                    <td><span class="badge <?= strtolower($s['status']) ?>"><?= $s['status'] ?></span></td>
                    <td>
                        <form method="POST" style="display:flex; gap:5px;">
                            <input type="hidden" name="attendance_id" value="<?= $s['id'] ?>">
                            <input type="text" name="comment" value="<?= htmlspecialchars($s['admin_comment'] ?? '') ?>" style="padding:5px; flex:1; border:1px solid #e2e8f0; border-radius:6px;">
                            <button name="save_comment" class="btn btn-primary" style="padding:5px 10px;">✓</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <?php if($total_log_pages > 1): ?>
        <div class="pagination">
            <?php for($i = 1; $i <= $total_log_pages; $i++): ?>
                <a href="?log_page=<?= $i ?>&limit=<?= $log_limit ?>&search=<?= urlencode($search) ?>&start_date=<?= $start_date ?>&end_date=<?= $end_date ?>" 
                   class="page-link <?= $i == $log_page ? 'active-page' : '' ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
