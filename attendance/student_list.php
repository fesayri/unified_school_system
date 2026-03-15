<?php
session_start();
require_once 'config.php';

// --- 1. SECURITY CHECK ---
if(!isset($_SESSION["loggedin"]) || strtolower($_SESSION["role"]) !== "admin") { 
    header("location: ../login"); 
    exit; 
}

$search = $_GET['search'] ?? '';
$search_param = "%$search%";

// Pagination Logic
$limit = 12;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

try {
    // Count total students for pagination
    $total_stmt = $pdo->prepare("SELECT COUNT(*) FROM students s JOIN users u ON s.user_id = u.id WHERE (u.full_name LIKE ? OR s.lrn LIKE ? OR u.username LIKE ?)");
    $total_stmt->execute([$search_param, $search_param, $search_param]);
    $total_students = $total_stmt->fetchColumn();
    $total_pages = ceil($total_students / $limit);

    // Fetch student data
    $stmt = $pdo->prepare("SELECT u.*, s.lrn, sec.grade_level, sec.section_name as section 
                           FROM students s 
                           JOIN users u ON s.user_id = u.id 
                           LEFT JOIN enrollments e ON s.student_id = e.student_id AND e.school_year_id = (SELECT school_year_id FROM school_year WHERE status = 'active' LIMIT 1)
                           LEFT JOIN sections sec ON e.section_id = sec.section_id 
                           WHERE (u.full_name LIKE ? OR s.lrn LIKE ? OR u.username LIKE ?) 
                           ORDER BY u.full_name ASC 
                           LIMIT $limit OFFSET $offset");
    $stmt->execute([$search_param, $search_param, $search_param]);
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Directory | Unified School System</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { 
            --primary: #2563eb; 
            --primary-bg: #eff6ff; 
            --bg-light: #f8fafc; 
            --card: #ffffff; 
            --border: rgba(148, 163, 184, 0.2); 
            --text-main: #0f172a; 
            --text-dim: #64748b;
            --sidebar-bg: #0f172a;
            --sidebar-text: #94a3b8;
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
            font-family: 'Outfit', sans-serif; 
            background: var(--bg-light); 
            margin: 0; 
            display: flex; 
            color: var(--text-main);
            min-height: 100vh;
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
        .nav-link i { font-size: 1.1rem; width: 20px; text-align: center; }

        .btn-logout { margin-top: auto; color: #ef4444 !important; background: rgba(239, 68, 68, 0.1); border-radius: 12px; display: flex; align-items: center; gap: 12px; padding: 12px 16px; text-decoration: none; font-weight: 600; font-size: 0.9rem; }
        .btn-logout:hover { background: #ef4444; color: white !important; }

        .main { margin-left: 260px; padding: 40px; width: calc(100% - 260px); box-sizing: border-box; }
        
        h1 { font-size: 2.25rem; font-weight: 800; letter-spacing: -0.03em; margin: 0; }

        /* Table & Card UI */
        .card { 
            background: var(--card); 
            border-radius: 20px; 
            border: 1px solid var(--border); 
            overflow: hidden; 
            margin-top: 32px;
        }

        .header-section { display: flex; justify-content: space-between; align-items: center; gap: 20px; flex-wrap: wrap; }
        
        .search-card { 
            background: var(--card); padding: 12px 20px; border-radius: 16px; border: 1px solid var(--border); 
            display: flex; gap: 12px; align-items: center; flex: 1; max-width: 450px;
        }

        .search-input { flex: 1; padding: 8px; border: 1px solid transparent; border-radius: 8px; outline: none; font-size: 0.95rem; font-family: inherit; background: transparent; color: inherit; }

        .btn-primary { 
            background: var(--primary); color: white; border: none; padding: 12px 24px; border-radius: 12px; 
            font-weight: 700; cursor: pointer; transition: all 0.2s; font-family: inherit;
        }
        .btn-primary:hover { background: #1d4ed8; transform: translateY(-1px); }

        table { width: 100%; border-collapse: separate; border-spacing: 0; }
        th { 
            padding: 16px 20px; background: #f8fafc; color: var(--text-dim); font-size: 0.75rem; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.05em; border-bottom: 1px solid var(--border); text-align: left;
        }

        td { padding: 16px 20px; border-bottom: 1px solid #f1f5f9; font-size: 0.95rem; font-weight: 500; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: rgba(241, 245, 249, 0.4); }

        /* Avatar UI */
        .student-info { display: flex; align-items: center; gap: 14px; }
        .avatar { 
            width: 42px; height: 42px; background: #eff6ff; border-radius: 12px; 
            display: flex; align-items: center; justify-content: center; 
            font-weight: 800; color: var(--primary); font-size: 1rem;
            border: 1.5px solid rgba(37, 99, 235, 0.1);
        }

        .badge { padding: 6px 12px; border-radius: 100px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; }
        .badge-active { background: #dcfce7; color: #166534; }
        .badge-pending { background: #fef3c7; color: #92400e; }

        /* Pagination */
        .pagination { padding: 24px; display: flex; gap: 8px; justify-content: center; background: #f8fafc; border-top: 1px solid var(--border); }
        .page-link { 
            padding: 10px 18px; border: 1px solid var(--border); text-decoration: none; border-radius: 12px; 
            color: var(--text-dim); background: white; font-size: 0.9rem; font-weight: 700; transition: all 0.2s;
        }
        .page-link:hover { border-color: var(--primary); color: var(--primary); }
        .page-link.active { background: var(--primary); color: white; border-color: var(--primary); box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2); }
        @media (max-width: 1024px) {
            .sidebar { transform: translateX(-100%); transition: transform 0.3s ease; }
            .sidebar.active { transform: translateX(0); }
            .main { margin-left: 0; width: 100%; padding: 20px; }
            .mobile-toggle { display: flex !important; }
        }

        @media (max-width: 768px) {
            .header-section { flex-direction: column; align-items: flex-start !important; gap: 15px; }
            .search-card { width: 100%; max-width: none; }
            .card { overflow-x: auto; }
            table { min-width: 800px; }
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
        <a href="admin" class="nav-link"><i class="bi bi-calendar-check"></i> Attendance Panel</a>
        <a href="student_list" class="nav-link active"><i class="bi bi-people-fill"></i> Student Directory</a>
        
        <a href="../logout" class="nav-link btn-logout"><i class="bi bi-box-arrow-right"></i> Sign Out</a>
    </div>

    <div class="main">
        <div class="header-section">
            <div style="display:flex; justify-content:space-between; align-items:center; width:100%; margin-bottom:10px;">
                <h1>Student Viewer</h1>
                <button id="darkModeToggle" style="background: var(--primary-bg); color: var(--primary); border: none; border-radius: 12px; width: 40px; height: 40px; cursor: pointer; display: flex; align-items: center; justify-content: center;">
                    <i class="bi bi-moon-fill"></i>
                </button>
            </div>
            <form method="GET" class="search-card">
                <i class="bi bi-search" style="color:var(--text-dim);"></i>
                <input type="text" name="search" class="search-input" placeholder="Search name or ID..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn-primary" style="padding: 10px 20px; font-size: 0.85rem;">Apply</button>
            </form>
        </div>

        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>Student Identity</th>
                        <th>LRN Number</th>
                        <th>Academic Placement</th>
                        <th>Account Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($students)): ?>
                    <tr><td colspan="4" style="text-align:center; padding:60px; color:var(--text-dim);">
                        <i class="bi bi-person-x-fill" style="font-size:3rem; display:block; margin-bottom:15px; opacity:0.3;"></i>
                        No student records discovered.
                    </td></tr>
                    <?php else: ?>
                        <?php foreach($students as $s): 
                            $words = explode(' ', $s['full_name']);
                            $initials = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                        ?>
                        <tr>
                            <td>
                                <div class="student-info">
                                    <div class="avatar"><?= $initials ?: 'S' ?></div>
                                    <div>
                                        <div style="font-weight: 800; color: var(--text-main);"><?= htmlspecialchars($s['full_name'] ?: 'Unregistered Student') ?></div>
                                        <div style="font-size: 0.8rem; color: var(--text-dim); font-weight:600;">ID: <?= htmlspecialchars($s['id_number'] ?: '---') ?> • @<?= htmlspecialchars($s['username']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td style="font-family: monospace; font-weight: 800; letter-spacing: 0.05em; color: #475569;">
                                <?= htmlspecialchars($s['lrn'] ?? '---') ?>
                            </td>
                            <td>
                                <div style="font-weight: 700; color: var(--text-main);">Grade <?= htmlspecialchars($s['grade_level'] ?: '?') ?></div>
                                <div style="font-size: 0.75rem; color: var(--text-dim); font-weight: 600;"><?= htmlspecialchars($s['section'] ?: 'Unassigned Section') ?></div>
                            </td>
                            <td>
                                <span class="badge <?= ($s['status'] == 'active') ? 'badge-active' : 'badge-pending' ?>">
                                    <i class="bi <?= ($s['status'] == 'active') ? 'bi-check-circle-fill' : 'bi-clock-fill' ?>" style="margin-right:5px;"></i>
                                    <?= ucfirst($s['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php if($page > 1): ?>
                    <a href="?page=<?= $page-1 ?>&search=<?= urlencode($search) ?>" class="page-link"><i class="bi bi-chevron-left"></i></a>
                <?php endif; ?>
                
                <?php for($i=1; $i<=$total_pages; $i++): ?>
                    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" class="page-link <?= ($i == $page) ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if($page < $total_pages): ?>
                    <a href="?page=<?= $page+1 ?>&search=<?= urlencode($search) ?>" class="page-link"><i class="bi bi-chevron-right"></i></a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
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
