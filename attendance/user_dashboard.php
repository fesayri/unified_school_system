<?php
if(session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';
date_default_timezone_set('Asia/Manila');

// --- 1. SECURITY CHECK ---
if(!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== 'student') { 
    header("location: ../login"); exit; 
}

$user_id = $_SESSION["id"];
$today = date("Y-m-d");
$current_time = date("H:i:s");
$day_of_week = date('N'); // 1 (Mon) through 7 (Sun)
$msg = "";
$show_success = false;

// --- 2. GLOBAL SETTINGS ---
$global_start = "06:00:00"; // No login before 6 AM
$is_weekend = ($day_of_week > 5); 
$is_too_early = ($current_time < $global_start);

// --- 2. FETCH STUDENT DATA ---
$stmt = $pdo->prepare("SELECT 
                            COALESCE(u.schedule_start, sec.schedule_start, '07:30:00') as schedule_start, 
                            COALESCE(u.schedule_end, sec.schedule_end, '17:00:00') as schedule_end, 
                            e.enrollment_id, e.student_id, e.section_id 
                        FROM users u 
                        JOIN students s ON u.id = s.user_id 
                        JOIN enrollments e ON s.student_id = e.student_id 
                        JOIN sections sec ON e.section_id = sec.section_id
                        WHERE u.id = ? AND e.school_year_id = (SELECT school_year_id FROM school_year WHERE status = 'active' LIMIT 1)");
$stmt->execute([$user_id]);
$user_data = $stmt->fetch();
$start_threshold = $user_data['schedule_start'] ?? '08:00:00';
$end_threshold = $user_data['schedule_end'] ?? '16:30:00';
$enrollment_id = $user_data['enrollment_id'] ?? 0;
$student_id = $user_data['student_id'] ?? 0;
$section_id = $user_data['section_id'] ?? 0;

// --- 3. LOGIC CONDITIONS ---
$is_past_end = ($current_time >= $end_threshold);

// HARD CUTOFF: Hide buttons 1 hour after the scheduled end time
$closure_time = date("H:i:s", strtotime($end_threshold . " +1 hour"));
$is_too_late = ($current_time > $closure_time);

// Overall availability check
$is_closed = ($is_weekend || $is_too_early || $is_too_late);

// --- 4. FETCH TODAY'S RECORD ---
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE enrollment_id = ? AND date = ?");
$stmt->execute([$enrollment_id, $today]);
$att = $stmt->fetch();

$has_in = (!empty($att) && $att['status'] !== 'Absent');
$has_out = (!empty($att) && !empty($att['time_out']));

// --- 5. CLOCK IN ---
if(isset($_POST['clock_in']) && !$is_weekend && !$has_in) {
    // NEW POLICY: Absent if after end. Late if 30+ mins after start. Otherwise Present.
    $late_cutoff = date("H:i:s", strtotime($start_threshold . " +30 minutes"));
    
    if ($current_time > $end_threshold) {
        $status = "Absent";
    } else {
        $status = ($current_time >= $late_cutoff) ? "Late" : "Present";
    }

    if(!$att) {
        $stmt = $pdo->prepare("INSERT INTO attendance (enrollment_id, student_id, section_id, date, time_in, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$enrollment_id, $student_id, $section_id, $today, $current_time, $status]);
        $show_success = true;
    } elseif($att['status'] === 'Absent') {
        $stmt = $pdo->prepare("UPDATE attendance SET time_in = ?, status = ? WHERE attendance_id = ?");
        $stmt->execute([$current_time, $status, $att['attendance_id']]);
        $show_success = true;
    }
}

// --- 6. CLOCK OUT ---
if(isset($_POST['clock_out']) && $has_in && !$has_out && !$is_weekend && $is_past_end) {
    $stmt = $pdo->prepare("UPDATE attendance SET time_out = ? WHERE enrollment_id = ? AND date = ?");
    $stmt->execute([$current_time, $enrollment_id, $today]);
    $show_success = true;
}

// --- 7. FETCH HISTORY (Full) ---
$stmt = $pdo->prepare("SELECT date, time_in, time_out, status FROM attendance WHERE enrollment_id = ? ORDER BY date DESC");
$stmt->execute([$enrollment_id]);
$full_history = $stmt->fetchAll();

// --- 8. BUTTON STATES ---
$in_dis = ($has_in || $is_weekend) ? "disabled" : "";
// Logout is disabled if: No login, Already logged out, Weekend, OR Before schedule end
$out_dis = (!$has_in || $has_out || $is_weekend || !$is_past_end) ? "disabled" : "";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Student Portal | Attendance</title>
<style>
    :root {
        --primary: #2563eb;
        --success: #10b981;
        --danger: #ef4444;
        --warning: #f59e0b;
        --bg-light: #f8fafc;
        --card-bg: rgba(255, 255, 255, 0.95);
        --text-main: #0f172a;
        --text-dim: #64748b;
        --border-light: rgba(148, 163, 184, 0.2);
    }

    body.dark-mode {
        --bg-light: #020617;
        --card-bg: rgba(30, 41, 59, 0.8);
        --text-main: #f1f5f9;
        --text-dim: #94a3b8;
        --border-light: rgba(255, 255, 255, 0.1);
    }

    body { 
        font-family: 'Outfit', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; 
        background-color: var(--bg-light); 
        background-image: 
            radial-gradient(circle at 15% 50%, rgba(37, 99, 235, 0.05), transparent 25%),
            radial-gradient(circle at 85% 30%, rgba(56, 189, 248, 0.05), transparent 25%);
        display: flex; justify-content: center; align-items: center; 
        min-height: 100vh; margin: 0; padding: 20px; 
        color: var(--text-main);
        -webkit-font-smoothing: antialiased;
    }

    .card { 
        background: var(--card-bg); 
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
        padding: 40px 30px; 
        border-radius: 24px; 
        box-shadow: 0 20px 25px -5px rgba(0,0,0,0.05), 0 8px 10px -6px rgba(0,0,0,0.01); 
        text-align: center; width: 100%; max-width: 440px; 
        border: 1px solid var(--border-light); 
        animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes slideUpFade { 
        from { opacity: 0; transform: translateY(20px); } 
        to { opacity: 1; transform: translateY(0); } 
    }

    .user-name { font-size: 1.5rem; font-weight: 800; color: var(--text-main); margin-bottom: 24px; letter-spacing: -0.02em; }
    .time-display { font-size: 3rem; font-weight: 800; color: var(--primary); margin-bottom: 5px; letter-spacing: -0.03em; }
    
    .btn-group { display: flex; gap: 12px; margin-bottom: 30px; }
    .btn { 
        flex: 1; padding: 16px; border-radius: 16px; border: none; font-weight: 700; 
        cursor: pointer; transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1); 
        font-size: 0.95rem; letter-spacing: 0.02em;
        box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
    }
    
    .btn-in { background: var(--success); color: white; }
    .btn-in:hover:not(:disabled) { background: #059669; transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(16, 185, 129, 0.2); }
    
    .btn-out { background: var(--danger); color: white; }
    .btn-out:hover:not(:disabled) { background: #dc2626; transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(239, 68, 68, 0.2); }
    
    .btn:active:not(:disabled) { transform: scale(0.98); }
    .btn:disabled { background: #e2e8f0; color: #94a3b8; cursor: not-allowed; box-shadow: none; }
    
    .schedule-warning { 
        background: #fef2f2; color: #dc2626; padding: 12px; border-radius: 12px; 
        font-size: 0.85rem; font-weight: 600; margin-bottom: 24px; 
        border: 1px solid rgba(239, 68, 68, 0.2); 
    }
    
    .history-section { margin-top: 30px; text-align: left; }
    
    .history-title { 
        font-size: 0.8rem; font-weight: 800; color: var(--text-dim); 
        text-transform: uppercase; margin-bottom: 16px; 
        display: flex; align-items: center; gap: 12px; letter-spacing: 0.05em;
    }
    .history-title::after { content: ""; flex: 1; height: 1px; background: #e2e8f0; }

    .history-card { 
        background: var(--card-bg); border: 1.5px solid var(--border-light); border-radius: 16px; 
        padding: 14px; margin-bottom: 12px; display: flex; align-items: center; 
        justify-content: space-between; transition: all 0.2s;
        color: var(--text-main);
    }
    .history-card:hover { border-color: #cbd5e1; transform: translateX(2px); }
    
    .date-box { text-align: center; padding-right: 16px; border-right: 2px solid #f1f5f9; min-width: 50px; }
    .date-box .day { font-size: 1.2rem; font-weight: 800; color: var(--text-main); display: block; }
    .date-box .month { font-size: 0.75rem; color: var(--text-dim); text-transform: uppercase; font-weight: 600; }
    
    .time-info { flex: 1; padding-left: 16px; }
    .time-row { display: flex; align-items: center; gap: 8px; margin: 4px 0; }
    .label-in { color: var(--success); font-weight: 800; font-size: 0.75rem; text-transform: uppercase; width: 35px; }
    .label-out { color: var(--danger); font-weight: 800; font-size: 0.75rem; text-transform: uppercase; width: 35px; }
    
    .time-val { color: var(--text-main); font-size: 0.85rem; font-weight: 600; font-variant-numeric: tabular-nums; flex: 1; }
    .status-pill { padding: 4px 8px; border-radius: 100px; font-size: 0.65rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; }
    .pill-present { background: #dcfce7; color: #166534; }
    .pill-absent { background: #fee2e2; color: #991b1b; }
    .pill-late { background: #fef3c7; color: #92400e; }
    
    .overlay { position: fixed; top:0; left:0; width:100vw; height:100vh; background: rgba(15, 23, 42, 0.8); backdrop-filter: blur(8px); display: flex; justify-content: center; align-items: center; z-index: 1000; animation: fadeIn 0.3s; }
    .success-box { background: white; padding: 40px; border-radius: 24px; text-align: center; margin: 20px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.5); }
    .check-icon { font-size: 4rem; color: var(--success); margin-bottom: 20px; animation: scaleIn 0.5s cubic-bezier(0.34, 1.56, 0.64, 1); }

    #successOverlay { position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: var(--card-bg); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); color: var(--text-main); display: <?= $show_success ? 'flex' : 'none'; ?>; flex-direction: column; align-items: center; justify-content: center; z-index: 9999; animation: slideUpFade 0.4s; }
    .big-id { font-size: 7rem; font-weight: 800; color: var(--primary); margin: 0; letter-spacing: -0.04em; }
    
    @keyframes scaleIn { from { transform: scale(0); } to { transform: scale(1); } }
    @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

    .view-all-btn { 
        display: block; text-align: center; color: var(--primary); 
        background: transparent; border: none; font-size: 0.85rem; font-weight: 700; 
        margin-top: 16px; cursor: pointer; padding: 8px; border-radius: 8px;
        transition: 0.2s; 
    }
    .view-all-btn:hover { background: #eff6ff; }
</style>
</head>
<body>

<div id="successOverlay">
    <div style="font-size: 1.5rem; color: #94a3b8;">Welcome!</div>
    <div class="big-id"><?= htmlspecialchars($_SESSION['id_number'] ?? $_SESSION['username']); ?></div>
    <div style="font-size: 1.5rem; color: #94a3b8;">Attendance Saved</div>
    <p style="color:#475569; margin-top:20px;">Logging out in <span id="cnt">5</span>s</p>
</div>

<div class="card">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <div style="display:flex; gap:15px; align-items:center;">
            <a href="../index" style="color:var(--primary); text-decoration:none; font-size:0.8rem; font-weight:700;"><i class="fas fa-home"></i> Back to System Hub</a>
            <a href="../election/" style="color:var(--success); text-decoration:none; font-size:0.8rem; font-weight:700;"><i class="fas fa-box"></i> Election Hub</a>
        </div>
        <div class="user-name" style="margin:0;"><?= htmlspecialchars($_SESSION['username']) ?></div>
        <button id="darkModeToggle" style="background: rgba(37, 99, 235, 0.1); color: var(--primary); border: none; border-radius: 50%; width: 32px; height: 32px; cursor: pointer; display: flex; align-items: center; justify-content: center;">
            <i class="fas fa-moon" style="font-size:0.8rem;"></i>
        </button>
    </div>
    <div class="time-display" id="liveClock"><?= date("g:i:s A") ?></div>
    <div style="color: var(--text-dim); margin-bottom: 25px;"><?= date("F j, Y") ?></div>

    <?php if($is_closed): ?>
        <div class="schedule-warning" style="background:#f1f5f9; color:#475569; border-color:#cbd5e1;">
            <i class="fas fa-lock"></i> 
            <?php 
                if($is_weekend) echo "System is closed. Attendance is Mon-Fri only.";
                elseif($is_too_early) echo "System is closed. Window opens at " . date("g:i A", strtotime($global_start));
                elseif($is_too_late) echo "The attendance window for today has closed.";
            ?>
        </div>
    <?php elseif($has_in && !$has_out && $is_past_end): ?>
        <div class="schedule-warning">
            <i class="fas fa-clock"></i> <strong>Schedule reached.</strong><br>
            Please log out to finalize your attendance record.
        </div>
    <?php endif; ?>

    <?php if($msg): ?><p style="color:#ef4444; font-size:0.8rem; margin-bottom:15px;"><?= $msg ?></p><?php endif; ?>

    <?php if(!$is_closed): ?>
    <form method="POST">
        <div class="btn-group">
            <button name="clock_in" class="btn btn-in" <?= $in_dis ?>>LOGIN</button>
            <button name="clock_out" class="btn btn-out" <?= $out_dis ?>>LOGOUT</button>
        </div>
    </form>
    <?php endif; ?>

    <div class="history-section">
        <div class="history-title">Recent Activity</div>
        <div id="history-container"></div>
        <?php if(count($full_history) > 5): ?>
            <a id="toggleHistoryBtn" class="view-all-btn">View All</a>
        <?php endif; ?>
    </div>

    <a href="logout" style="display:block; margin-top:25px; color:#94a3b8; text-decoration:none; font-size:0.8rem; font-weight:700;">EXIT SYSTEM</a>
</div>

<script>
// --- Live Clock ---
function updateClock() {
    const now = new Date();
    document.getElementById('liveClock').textContent = now.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: true });
}
setInterval(updateClock, 1000);

// --- Success Overlay Countdown ---
<?php if($show_success): ?>
let timeLeft = 5;
setInterval(() => {
    timeLeft--;
    document.getElementById('cnt').textContent = timeLeft;
    if (timeLeft <= 0) window.location.href = 'logout';
}, 1000);
<?php endif; ?>

// --- History Display ---
const fullHistory = <?= json_encode($full_history) ?>;
let showAll = false;

function renderHistory() {
    const container = document.getElementById('history-container');
    container.innerHTML = '';
    const list = showAll ? fullHistory : fullHistory.slice(0,5);

    list.forEach(row => {
        const pill_class = row.status === 'Present' ? 'pill-present' : (row.status === 'Late' ? 'pill-late' : 'pill-absent');
        const card = document.createElement('div');
        card.className = 'history-card';
        card.innerHTML = `
            <div class="date-box">
                <span class="day">${new Date(row.date).getDate().toString().padStart(2,'0')}</span>
                <span class="month">${new Date(row.date).toLocaleString('default', { month: 'short' })}</span>
            </div>
            <div class="time-info">
                <div class="time-row">
                    <span class="label-in">IN:</span>
                    <span class="time-val">${row.time_in ? row.time_in : '--:--'}</span>
                    <span class="status-pill ${pill_class}">${row.status}</span>
                </div>
                <div class="time-row">
                    <span class="label-out">OUT:</span>
                    <span class="time-val">${row.time_out ? row.time_out : '--:--'}</span>
                </div>
            </div>
        `;
        container.appendChild(card);
    });
}
renderHistory();

document.getElementById('toggleHistoryBtn')?.addEventListener('click', function(){
    showAll = !showAll;
    renderHistory();
    this.textContent = showAll ? 'Collapse' : 'View All';
});
</script>
    <script>
        const darkModeToggle = document.getElementById('darkModeToggle');
        const body = document.body;
        const icon = darkModeToggle.querySelector('i');

        if (localStorage.getItem('dark-mode') === 'enabled') {
            body.classList.add('dark-mode');
            icon.classList.replace('fa-moon', 'fa-sun');
        }

        darkModeToggle.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            if (body.classList.contains('dark-mode')) {
                localStorage.setItem('dark-mode', 'enabled');
                icon.classList.replace('fa-moon', 'fa-sun');
            } else {
                localStorage.setItem('dark-mode', 'disabled');
                icon.classList.replace('fa-sun', 'fa-moon');
            }
        });
    </script>
</body>
</html>
