<?php
if(session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';

date_default_timezone_set('Asia/Manila');

// --- 1. SECURITY CHECK ---
if(!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== "teacher") { 
    header("location: ../login"); exit; 
}

$user_id = $_SESSION['id'];
$today = date("Y-m-d");

// Fetch Teacher Details
$stmt_t = $pdo->prepare("SELECT teacher_id, first_name, last_name FROM teachers WHERE user_id = ?");
$stmt_t->execute([$user_id]);
$teacher = $stmt_t->fetch();

if (!$teacher) {
    die("Teacher profile not found. Please contact administration.");
}

$teacher_id = $teacher['teacher_id'];

// --- 2. FETCH TEACHER'S SCOPE (Advisory + Subjects) ---
$stmt_adv = $pdo->prepare("SELECT section_id, section_name, grade_level FROM sections WHERE adviser_id = ?");
$stmt_adv->execute([$teacher_id]);
$advisory_sections = $stmt_adv->fetchAll();

$stmt_subj = $pdo->prepare("SELECT DISTINCT s.section_id, s.section_name, s.grade_level 
                            FROM class_subjects cs 
                            JOIN sections s ON cs.section_id = s.section_id 
                            WHERE cs.teacher_id = ?");
$stmt_subj->execute([$teacher_id]);
$subject_sections = $stmt_subj->fetchAll();

$all_section_ids = array_unique(array_merge(
    array_column($advisory_sections, 'section_id'),
    array_column($subject_sections, 'section_id')
));

if (empty($all_section_ids)) { $all_section_ids = [0]; }
$placeholders = implode(',', array_fill(0, count($all_section_ids), '?'));

// --- 3. FILTERING ---
$search = $_GET['search'] ?? '';
$search_param = "%$search%";

// --- 4. DATA FETCHING ---
$q_attendance = "SELECT a.*, s.first_name, s.last_name, sec.section_name, s.lrn, u.full_name,
                  CASE 
                    WHEN a.status IS NOT NULL THEN a.status
                    WHEN ? > sec.schedule_end THEN 'Absent'
                    ELSE 'Not Yet Logged In'
                  END as computed_status
                  FROM enrollments e
                  JOIN students s ON e.student_id = s.student_id
                  JOIN sections sec ON e.section_id = sec.section_id
                  JOIN users u ON s.user_id = u.id
                  LEFT JOIN attendance a ON e.enrollment_id = a.enrollment_id AND a.date = ?
                  WHERE e.section_id IN ($placeholders)
                  AND (u.full_name LIKE ? OR sec.section_name LIKE ?)
                  ORDER BY sec.section_name ASC, u.full_name ASC";

$stmt_att = $pdo->prepare($q_attendance);
$current_time_manila = date("H:i:s");
$stmt_att->execute(array_merge([$current_time_manila, $today], $all_section_ids, [$search_param, $search_param]));
$students_attendance = $stmt_att->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Attendance Dashboard | FixIT Hub</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #3b82f6;
            --accent-teal: #14b8a6;
            --accent-purple: #8b5cf6;
            --bg-dark: #0f172a;
            --bg-card: #1e293b;
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
            --border: rgba(255, 255, 255, 0.1);
            --glass: rgba(30, 41, 59, 0.7);
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
        }

        body.light-mode {
            --bg-dark: #f8fafc;
            --bg-card: #ffffff;
            --text-main: #0f172a;
            --text-dim: #64748b;
            --border: rgba(0, 0, 0, 0.1);
            --glass: rgba(255, 255, 255, 0.8);
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-dark);
            margin: 0;
            color: var(--text-main);
            min-height: 100vh;
            transition: background-color 0.3s ease;
        }

        /* Tech Background */
        .tech-bg { position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1; opacity: 0.4; overflow: hidden; }
        .tech-circle { position: absolute; width: 600px; height: 600px; border-radius: 50%; background: radial-gradient(circle, var(--primary), transparent 70%); filter: blur(80px); top: -200px; right: -100px; opacity: 0.2; }
        .tech-circle-2 { position: absolute; width: 400px; height: 400px; border-radius: 50%; background: radial-gradient(circle, var(--accent-purple), transparent 70%); filter: blur(60px); bottom: -100px; left: -100px; opacity: 0.15; }

        /* Navbar */
        nav {
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--glass);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        .logo { display:flex; align-items:center; gap:12px; font-weight:800; font-size:1.2rem; }
        .logo-box { width:32px; height:32px; background:linear-gradient(135deg, var(--primary), var(--accent-teal)); border-radius:8px; display:flex; align-items:center; justify-content:center; color:white; }
        .nav-right { display:flex; gap:20px; align-items:center; }
        .nav-link { color:var(--text-main); text-decoration:none; font-weight:700; font-size:0.9rem; transition:0.2s; }
        .nav-link:hover { color:var(--primary); }

        .container { max-width: 1200px; margin: 2rem auto; padding: 0 20px; }

        /* Welcome Header */
        .header-card {
            background: var(--glass);
            backdrop-filter: blur(16px);
            border: 1px solid var(--border);
            border-radius: 24px;
            padding: 2rem;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header-text h1 { margin: 0; font-size: 1.8rem; font-weight: 900; letter-spacing: -0.02em; }
        .header-text p { margin: 5px 0 0; color: var(--text-dim); }

        /* Search Actions */
        .actions-row {
            margin-bottom: 1.5rem;
            display: flex;
            gap: 15px;
        }
        .search-form {
            flex: 1;
            display: flex;
            gap: 10px;
            min-width: 300px;
            max-width: 450px;
            position: relative;
        }

        .search-container {
            flex: 1;
            position: relative;
            z-index: 1;
        }

        .search-container input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            color: var(--text-main);
            font-size: 1rem;
            outline: none;
            transition: all 0.2s;
            box-sizing: border-box;
        }

        .search-container input:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
            z-index: 10;
            position: relative;
        }

        /* Autocomplete Box */
        .suggestions-box {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            margin-top: 5px;
            max-height: 250px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }

        .suggestion-item {
            padding: 10px 15px;
            cursor: pointer;
            border-bottom: 1px solid var(--border);
            transition: 0.2s;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: var(--text-main);
        }

        .suggestion-item:last-child { border-bottom: none; }
        .suggestion-item:hover { background: rgba(59, 130, 246, 0.1); color: var(--primary); }
        .suggestion-item.selected-all { font-weight: 800; color: var(--accent-teal) !important; }

        .highlight-row {
            background: rgba(16, 185, 129, 0.08) !important;
            border-left: 4px solid var(--success) !important;
        }
        .highlight-text {
            color: var(--success);
            font-weight: 800;
        }

        .clickable-row {
            cursor: pointer;
            transition: 0.2s;
        }
        .clickable-row:hover {
            transform: scale(1.002);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            z-index: 5;
            position: relative;
        }

        .search-container i {
            position: absolute;
            left: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-dim);
            z-index: 2;
        }

        .btn-search {
            background: var(--primary);
            color: white;
            border: none;
            padding: 0 25px;
            border-radius: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            white-space: nowrap;
            flex-shrink: 0;
            z-index: 1;
        }

        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.25);
            z-index: 10;
            position: relative;
        }

        /* Status Board */
        .main-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }
        .card-header {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border);
            background: rgba(255, 255, 255, 0.02);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .card-header h2 { margin: 0; font-size: 1.25rem; font-weight: 800; }

        /* Table Styling */
        .table-responsive { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 1.25rem 2rem; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: var(--text-dim); background: rgba(0,0,0,0.05); }
        td { padding: 1.25rem 2rem; border-bottom: 1px solid var(--border); vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover { background: rgba(59, 130, 246, 0.03); }

        .student-name { font-weight: 700; font-size: 1rem; color: var(--text-main); }
        .student-lrn { font-family: 'JetBrains Mono', monospace; font-size: 0.8rem; color: var(--text-dim); }

        /* Badges */
        .badge {
            padding: 6px 14px;
            border-radius: 8px;
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .badge-present { background: rgba(16, 185, 129, 0.1); color: var(--success); border: 1px solid rgba(16, 185, 129, 0.2); }
        .badge-late { background: rgba(245, 158, 11, 0.1); color: var(--warning); border: 1px solid rgba(245, 158, 11, 0.2); }
        .badge-absent { background: rgba(239, 68, 68, 0.1); color: var(--danger); border: 1px solid rgba(239, 68, 68, 0.2); }
        .badge-none { background: rgba(148, 163, 184, 0.1); color: var(--text-dim); border: 1px solid var(--border); }

        /* Side Summary */
        .summary-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 2rem; }
        .summary-card { background: var(--glass); border: 1px solid var(--border); border-radius: 20px; padding: 1.5rem; }
        .summary-card h4 { margin: 0 0 1rem; font-size: 0.9rem; color: var(--text-dim); display:flex; align-items:center; gap:8px; }
        .section-tag { display: inline-block; padding: 4px 12px; background: var(--bg-card); border: 1px solid var(--border); border-radius: 8px; margin: 4px; font-size: 0.85rem; font-weight: 600; }

        /* Light Mode Overrides */
        body.light-mode .main-card { box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); }
        body.light-mode th { background: #f1f5f9; }
        
        .theme-btn { width:40px; height:40px; border-radius:12px; border:1px solid var(--border); background:var(--bg-card); color:var(--text-main); cursor:pointer; display:flex; align-items:center; justify-content:center; }
    </style>
</head>
<body>

    <div class="tech-bg">
        <div class="tech-circle"></div>
        <div class="tech-circle-2"></div>
    </div>

    <nav>
        <div class="logo">
            <div class="logo-box"><i class="bi bi-shield-check"></i></div>
            <span>FixIT School Hub</span>
        </div>
        <div class="nav-right">
            <button class="theme-btn" onclick="toggleTheme()" id="themeToggle"><i class="bi bi-moon-stars"></i></button>
            <a href="../election/" class="nav-link"><i class="bi bi-box-seam-fill"></i> Election Hub</a>
            <a href="../index" class="nav-link"><i class="bi bi-house-door-fill"></i> Home Hub</a>
        </div>
    </nav>

    <div class="container">
        <!-- Dashboard Header -->
        <div class="header-card">
            <div class="header-text">
                <h1>Welcome, Prof. <?= htmlspecialchars($teacher['last_name']) ?></h1>
                <p>Monitoring attendance for your assigned sections and subjects.</p>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 1.2rem; font-weight: 800;"><?= date("h:i A") ?></div>
                <div style="color: var(--text-dim); font-size: 0.9rem;"><?= date("l, F j") ?></div>
            </div>
        </div>

        <!-- Search and Export Controls -->
        <div class="actions-row" style="flex-wrap: wrap; align-items: stretch;">
            <form method="GET" class="search-form" id="searchForm" onsubmit="event.preventDefault();">
                <div class="search-container">
                    <i class="bi bi-search"></i>
                    <input type="text" name="search" id="liveSearch" placeholder="Search student..." value="<?= htmlspecialchars($search) ?>" autocomplete="off">
                    <!-- Suggestions Box -->
                    <div id="suggestions" class="suggestions-box"></div>
                </div>
                <button type="submit" class="btn-search">SEARCH</button>
            </form>

            <div class="header-card" style="flex: 1; padding: 1rem; margin-bottom: 0; min-width: 320px; gap: 15px; flex-direction: row; border-radius: 16px; align-items: center;">
                <div style="display: flex; flex-direction: column; gap: 5px; flex: 1;">
                    <label style="font-size: 0.7rem; font-weight: 800; color: var(--text-dim);">EXPORT RANGE</label>
                    <div style="display: flex; gap: 5px;">
                        <input type="date" id="export_start" value="<?= $today ?>" style="background: var(--bg-card); border: 1px solid var(--border); color: var(--text-main); font-size: 0.8rem; padding: 5px; border-radius: 6px; width: 50%;">
                        <input type="date" id="export_end" value="<?= $today ?>" style="background: var(--bg-card); border: 1px solid var(--border); color: var(--text-main); font-size: 0.8rem; padding: 5px; border-radius: 6px; width: 50%;">
                    </div>
                </div>
                <button onclick="downloadCSV()" class="btn-search" style="height: 40px; align-self: flex-end; font-size: 0.8rem; background: var(--accent-teal);">
                    <i class="bi bi-cloud-download-fill"></i> CSV
                </button>
            </div>
        </div>

        <!-- Attendance Board -->
        <div class="main-card">
            <div class="card-header">
                <h2><i class="bi bi-grid-3x3-gap-fill text-primary"></i> Daily Attendance Board</h2>
                <span style="font-size: 0.8rem; background: var(--primary); padding: 4px 12px; border-radius: 50px; font-weight: 700;">Live Feed</span>
            </div>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Student Information</th>
                            <th>Section</th>
                            <th>Time In</th>
                            <th>Time Out</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="attendanceBody">
                        <?php if (empty($students_attendance)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 4rem;">
                                <i class="bi bi-search" style="font-size: 2rem; color: var(--text-dim); opacity: 0.5;"></i>
                                <p style="color: var(--text-dim); margin-top: 1rem;">No matching attendance records found for today.</p>
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($students_attendance as $row): ?>
                            <tr>
                                <td>
                                    <div class="student-name"><?= htmlspecialchars($row['full_name']) ?></div>
                                    <div class="student-lrn">LRN: <?= htmlspecialchars($row['lrn']) ?></div>
                                </td>
                                <td>
                                    <span style="font-weight: 600;"><?= htmlspecialchars($row['section_name']) ?></span>
                                </td>
                                <td>
                                    <i class="bi bi-clock-fill text-primary" style="margin-right: 8px;"></i>
                                    <?= $row['time_in'] ? date("g:i A", strtotime($row['time_in'])) : '--:--' ?>
                                </td>
                                <td>
                                    <i class="bi bi-box-arrow-right text-dim" style="margin-right: 8px;"></i>
                                    <?= $row['time_out'] ? date("g:i A", strtotime($row['time_out'])) : 'Active' ?>
                                </td>
                                <td>
                                    <?php 
                                    $status = $row['computed_status'];
                                    $badgeClass = 'badge-' . strtolower(str_replace(' ', '-', $status));
                                    $statusLabel = $status;
                                    $icon = 'bi-dash-circle';
                                    if($status == 'Present') $icon = 'bi-check-circle-fill';
                                    if($status == 'Late') $icon = 'bi-exclamation-triangle-fill';
                                    if($status == 'Absent') $icon = 'bi-x-circle-fill';
                                    if($status == 'Not Yet Logged In') $badgeClass = 'badge-none';
                                    ?>
                                    <span class="badge <?= $badgeClass ?>">
                                        <i class="bi <?= $icon ?>"></i>
                                        <?= $statusLabel ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Summary Widgets -->
        <div class="summary-grid">
            <div class="summary-card">
                <h4><i class="bi bi-shield-check text-success"></i> Advisory Sections</h4>
                <?php if(empty($advisory_sections)): ?>
                    <p style="color:var(--text-dim); font-size:0.85rem;">No advisory sections assigned.</p>
                <?php else: ?>
                    <?php foreach($advisory_sections as $sec): ?>
                        <span class="section-tag"><?= htmlspecialchars($sec['section_name']) ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="summary-card">
                <h4><i class="bi bi-journal-bookmark text-primary"></i> Subject Load</h4>
                <?php if(empty($subject_sections)): ?>
                    <p style="color:var(--text-dim); font-size:0.85rem;">No subject sections assigned.</p>
                <?php else: ?>
                    <?php foreach($subject_sections as $sec): ?>
                        <span class="section-tag"><?= htmlspecialchars($sec['section_name']) ?></span>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        function toggleTheme() {
            const body = document.body;
            const toggle = document.getElementById('themeToggle');
            const icon = toggle.querySelector('i');
            
            body.classList.toggle('light-mode');
            
            if (body.classList.contains('light-mode')) {
                localStorage.setItem('teacher-theme', 'light');
                icon.classList.replace('bi-moon-stars', 'bi-sun-fill');
            } else {
                localStorage.setItem('teacher-theme', 'dark');
                icon.classList.replace('bi-sun-fill', 'bi-moon-stars');
            }
        }

        // Initialize Theme
        if (localStorage.getItem('teacher-theme') === 'light') {
            document.body.classList.add('light-mode');
            document.getElementById('themeToggle').querySelector('i').classList.replace('bi-moon-stars', 'bi-sun-fill');
        }

        // --- ENHANCED SEARCH & AUTOCOMPLETE ---
        const searchInput = document.getElementById('liveSearch');
        const suggestionsBox = document.getElementById('suggestions');
        const attendanceBody = document.getElementById('attendanceBody');
        let debounceTimer;
        let selectedStudentId = 'all';

        searchInput.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            const query = this.value.trim();
            
            if (query.length < 1) {
                suggestionsBox.style.display = 'none';
                return;
            }

            debounceTimer = setTimeout(() => {
                fetch(`ajax_teacher_search?search=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        showSuggestions(data, query);
                    })
                    .catch(err => console.error('Search error:', err));
            }, 300);
        });

        // Hide suggestions when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !suggestionsBox.contains(e.target)) {
                suggestionsBox.style.display = 'none';
            }
        });

        function showSuggestions(data, query) {
            let html = `<div class="suggestion-item selected-all" onclick="selectSuggestion('all', 'All Students')">
                            <span><i class="bi bi-people-fill"></i> Show All Students</span>
                            <small>Group</small>
                        </div>`;
            
            const seen = new Set();
            data.forEach(row => {
                if (!seen.has(row.student_id)) {
                    seen.add(row.student_id);
                    html += `
                        <div class="suggestion-item" onclick="selectSuggestion('${row.student_id}', '${row.full_name}')">
                            <span><i class="bi bi-person"></i> ${row.full_name}</span>
                            <small style="font-size:0.7rem; color:var(--text-dim);">${row.section_name}</small>
                        </div>`;
                }
            });

            suggestionsBox.innerHTML = html;
            suggestionsBox.style.display = 'block';
        }

        window.selectSuggestion = function(id, name) {
            selectedStudentId = id;
            searchInput.value = (id === 'all') ? '' : name;
            suggestionsBox.style.display = 'none';
            
            const query = (id === 'all') ? '' : name;
            fetch(`ajax_teacher_search?search=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    updateTable(data);
                });
        };

        function updateTable(data) {
            if (data.length === 0) {
                attendanceBody.innerHTML = `
                    <tr>
                        <td colspan="5" style="text-align: center; padding: 4rem;">
                            <i class="bi bi-search" style="font-size: 2rem; color: var(--text-dim); opacity: 0.5;"></i>
                            <p style="color: var(--text-dim); margin-top: 1rem;">No matching attendance records found for today.</p>
                        </td>
                    </tr>`;
                return;
            }

            let html = '';
            data.forEach(row => {
                const status = row.computed_status || 'Not Yet Logged In';
                let badgeClass = `badge-${status.toLowerCase().replace(/ /g, '-')}`;
                if (status === 'Not Yet Logged In') badgeClass = 'badge-none';
                const statusLabel = status;
                
                let icon = 'bi-dash-circle';
                if(status === 'Present') icon = 'bi-check-circle-fill';
                if(status === 'Late') icon = 'bi-exclamation-triangle-fill';
                if(status === 'Absent') icon = 'bi-x-circle-fill';

                const timeIn = row.time_in ? formatTime(row.time_in) : '--:--';
                const timeOut = row.time_out ? formatTime(row.time_out) : (row.time_in ? 'Active' : '--:--');

                const isHi = (selectedStudentId !== 'all' && row.student_id == selectedStudentId);
                const highlightClass = isHi ? 'highlight-row' : '';
                const textClass = isHi ? 'highlight-text' : '';

                html += `
                    <tr class="${highlightClass}">
                        <td>
                            <div class="student-name ${textClass}">${row.full_name}</div>
                            <div class="student-lrn">LRN: ${row.lrn}</div>
                        </td>
                        <td>
                            <span style="font-weight: 600;">${row.section_name}</span>
                        </td>
                        <td>
                            <i class="bi bi-clock-fill text-primary" style="margin-right: 8px;"></i>
                            ${timeIn}
                        </td>
                        <td>
                            <i class="bi bi-box-arrow-right text-dim" style="margin-right: 8px;"></i>
                            ${timeOut}
                        </td>
                        <td>
                            <span class="badge ${badgeClass}">
                                <i class="bi ${icon}"></i>
                                ${statusLabel}
                            </span>
                        </td>
                    </tr>`;
            });
            attendanceBody.innerHTML = html;
        }

        function formatTime(timeStr) {
            if (!timeStr) return '--:--';
            const parts = timeStr.split(':');
            if (parts.length < 2) return timeStr;
            let h = parseInt(parts[0]);
            const m = parts[1];
            const ampm = h >= 12 ? 'PM' : 'AM';
            h = h % 12 || 12;
            return `${h}:${m} ${ampm}`;
        }

        window.downloadCSV = function() {
            const start = document.getElementById('export_start').value;
            const end = document.getElementById('export_end').value;
            window.location.href = `export_attendance?start=${start}&end=${end}&student_id=${selectedStudentId}`;
        }
    </script>
</body>
</html>
