<?php
session_start();
require_once '../includes/db_connect.php';

// Check if admin is logged in (Unified Check)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit();
}
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['admin_id'] = $_SESSION['user_id'];
}


$error_msg = "";

// 1. Handle Voting Toggle Logic (Tie Detection Disabled)
if(isset($_POST['toggle_voting'])) {
    $current_status = (int)$_POST['current_status'];
    
    // Check if we are CLOSING the system (moving from 1 to 0)
    if ($current_status === 1) {
        $stmt = $pdo->prepare("UPDATE settings SET voting_status = 0 WHERE id = 1");
        $stmt->execute();
        header("Location: dashboard");
        exit();
    } else {
        $stmt = $pdo->prepare("UPDATE settings SET voting_status = 1 WHERE id = 1");
        $stmt->execute();
        header("Location: dashboard");
        exit();
    }
}

// 2. Fetch Global Settings
$settings = $pdo->query("SELECT voting_status, voting_mode FROM settings WHERE id = 1")->fetch();
$voting_status = $settings['voting_status'];
$voting_mode = $settings['voting_mode'] ?? 'room-vote';

// STRICT: Admin Dashboard metrics = Official Ballot ONLY
$voter_count = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();

// Count unique voters for Official Ballot only
$voted_count_stmt = $pdo->prepare("SELECT COUNT(DISTINCT voter_id) FROM votes WHERE voting_mode = 'selected-vote'");
$voted_count_stmt->execute();
$voted_count = $voted_count_stmt->fetchColumn();

// Check if ANY Official Ballot votes exist (for mode-switch block)
$has_votes_stmt = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE voting_mode = 'selected-vote'");
$has_votes_stmt->execute();
$has_votes = ($has_votes_stmt->fetchColumn() > 0);

// NEW: Handle Voting Mode Toggle with Strict Block
if(isset($_POST['toggle_mode'])) {
    if ($has_votes) {
        $error_msg = "🚨 Action Blocked: Cannot switch modes while votes exist. Reset all votes first.";
    } else {
        $new_mode = ($_POST['current_mode'] === 'room-vote') ? 'selected-vote' : 'room-vote';
        $stmt = $pdo->prepare("UPDATE settings SET voting_mode = ? WHERE id = 1");
        $stmt->execute([$new_mode]);
        header("Location: dashboard?msg=mode_changed");
        exit();
    }
}

// NEW: Handle Teacher Voting Requests
if(isset($_POST['approve_request'])) {
    $sec_id = $_POST['section_id'];
    $stmt = $pdo->prepare("UPDATE sections SET voting_status = 1 WHERE section_id = ?");
    $stmt->execute([$sec_id]);
    header("Location: dashboard?msg=request_approved");
    exit();
}
if(isset($_POST['reject_request'])) {
    $sec_id = $_POST['section_id'];
    $stmt = $pdo->prepare("UPDATE sections SET voting_status = 0 WHERE section_id = ?");
    $stmt->execute([$sec_id]);
    header("Location: dashboard?msg=request_rejected");
    exit();
}

$candidate_count = ($voting_mode === 'selected-vote') 
    ? $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student' AND is_qualified = 1")->fetchColumn()
    : $voter_count; 

// Section Stats: Both Open Assembly AND Official Ballot participation per section
$section_stats = $pdo->prepare("
    SELECT s.section_name, s.grade_level,
    (SELECT COUNT(*) FROM enrollments e WHERE e.section_id = s.section_id) as total_students,
    (SELECT COUNT(DISTINCT v.voter_id) FROM votes v 
     JOIN enrollments e_sub ON v.voter_enrollment_id = e_sub.enrollment_id 
     WHERE e_sub.section_id = s.section_id AND v.voting_mode = 'room-vote') as voted_open_assembly,
    (SELECT COUNT(DISTINCT v.voter_id) FROM votes v 
     JOIN enrollments e_sub ON v.voter_enrollment_id = e_sub.enrollment_id 
     WHERE e_sub.section_id = s.section_id AND v.voting_mode = 'selected-vote') as voted_official
    FROM sections s
    ORDER BY s.grade_level ASC, s.section_name ASC
");
$section_stats->execute();
$all_section_stats = $section_stats->fetchAll();

// Fetch Pending Requests
$pending_requests = $pdo->query("
    SELECT s.section_id, s.section_name, u.full_name as teacher_name
    FROM sections s
    JOIN teachers t ON s.adviser_id = t.teacher_id
    JOIN users u ON t.user_id = u.id
    WHERE s.voting_status = 2
")->fetchAll();
$pending_count = count($pending_requests);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | FIX-IT VOTE PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { 
            --sidebar-bg: #0f172a; 
            --accent: #3b82f6; 
            --bg-light: #f8fafc;
            --text-main: #0f172a;
            --text-dim: #64748b;
            --card: #ffffff;
            --border: rgba(148, 163, 184, 0.2);
        }
        
        body.dark-mode {
            --bg-light: #020617;
            --text-main: #f1f5f9;
            --text-dim: #94a3b8;
            --card: #1e293b;
            --border: rgba(255, 255, 255, 0.1);
        }

        body { 
            background-color: var(--bg-light); 
            color: var(--text-main);
            font-family: 'Inter', sans-serif; 
            overflow-x: hidden; 
        }
        
        /* Fixed & Scrollable Sidebar */
        .sidebar { 
            height: 100vh; 
            width: 260px; 
            background: var(--sidebar-bg); 
            color: white; 
            position: fixed; 
            top: 0;
            left: 0;
            z-index: 1040; 
            transition: all 0.3s; 
            overflow-y: auto; 
            scrollbar-width: thin;
            scrollbar-color: #475569 transparent; 
        }

        .sidebar::-webkit-scrollbar { width: 5px; }
        .sidebar::-webkit-scrollbar-thumb { background-color: #475569; border-radius: 10px; }

        .sidebar .nav-link { color: #94a3b8; padding: 12px 20px; text-decoration: none; display: flex; align-items: center; transition: 0.3s; font-size: 0.95rem; }
        .sidebar .nav-link:hover { color: white; background: rgba(255,255,255,0.1); border-radius: 8px; }
        .sidebar .nav-link.active { background: var(--accent); color: white; border-radius: 8px; }
        .sidebar-section-title { font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; color: #64748b; margin: 20px 0 10px 20px; text-transform: uppercase; }

        /* Main Content logic */
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); min-height: 100vh; transition: all 0.3s; }
        
        .card { border: none; border-radius: 12px; transition: transform 0.2s; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .card:hover { transform: translateY(-5px); }
        .control-box { background: #fff; border-radius: 12px; border: 1px solid #e2e8f0; }
        .action-card { border-left: 5px solid var(--accent); height: 100%; }
        .audit-card { border-left: 5px solid #10b981; } 
        .proclamation-card { border-left: 5px solid #f59e0b; }

        /* Mobile Header */
        .mobile-header { display: none; position: sticky; top: 0; z-index: 1050; }

        /* Responsive Breakpoints */
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; width: 100%; padding: 20px; }
            .mobile-header { display: flex !important; }
        }
    </style>
</head>
<body class="bg-light">

    <div class="mobile-header bg-dark text-white p-3 justify-content-between align-items-center shadow-sm">
        <div class="d-flex align-items-center">
            <div class="bg-primary rounded-2 p-1 me-2">
                <i class="bi bi-tools text-white fs-6"></i>
            </div>
            <h5 class="mb-0 fw-bold">FIX-IT <span class="text-primary">VOTE</span></h5>
        </div>
        <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
            <i class="bi bi-list fs-5"></i>
        </button>
    </div>

    <div class="d-flex">
        <div class="sidebar p-3 shadow text-start d-none d-lg-block">
            <div class="mb-5 px-2 pt-3">
                <div class="d-flex align-items-center mb-1">
                    <div class="bg-primary rounded-3 p-2 me-2 shadow-sm">
                        <i class="bi bi-tools text-white fs-5"></i>
                    </div>
                    <h4 class="fw-bold tracking-tight text-white mb-0">FIX-IT <span class="text-primary">VOTE</span></h4>
                </div>
                <div class="ps-5">
                    <span class="badge bg-black text-white-50 border border-secondary" style="font-size: 0.6rem; letter-spacing: 1px;">SYSTEM PRO v2.0</span>
                </div>
            </div>

            <nav class="nav flex-column gap-1">
                <a class="nav-link" href="../../index"><i class="bi bi-house-door-fill me-3"></i>Home Hub</a>
                <a class="nav-link active" href="dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Dashboard</a>
                <div class="sidebar-section-title">Setup</div>
                <a class="nav-link" href="positions"><i class="bi bi-list-task me-3"></i>Positions</a>
                <a class="nav-link" href="candidates"><i class="bi bi-person-badge-fill me-3"></i>Candidates</a>
                <?php if($voting_mode === 'selected-vote'): ?>
                <a class="nav-link text-warning" href="selected_candidates"><i class="bi bi-person-check-fill me-3"></i>Qualify Candidates</a>
                <?php endif; ?>
                <div class="sidebar-section-title">Live Data</div>
                <a class="nav-link" href="results"><i class="bi bi-bar-chart-fill me-3"></i>Live Results</a>
                <a class="nav-link" href="voter_logs"><i class="bi bi-journal-text me-3"></i>Voter Logs</a> 
                <a class="nav-link" href="winners_proclamation"><i class="bi bi-megaphone-fill me-3"></i>Proclamation</a>
                <hr class="my-4 opacity-25"/>
                <a class="nav-link text-danger fw-bold mb-5" href="../logout"><i class="bi bi-box-arrow-left me-3"></i>Sign Out</a>
            </nav>
        </div>

        <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="sidebarOffcanvas" style="width: 280px; --bs-offcanvas-bg: var(--sidebar-bg);">
            <div class="offcanvas-header border-bottom border-secondary">
                <h5 class="offcanvas-title fw-bold">MENU</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body p-3">
                <nav class="nav flex-column gap-1">
                    <a class="nav-link" href="../../index"><i class="bi bi-house-door-fill me-3"></i>Home Hub</a>
                    <a class="nav-link active" href="dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Dashboard</a>
                    <a class="nav-link" href="positions"><i class="bi bi-list-task me-3"></i>Positions</a>
                    <a class="nav-link" href="candidates"><i class="bi bi-person-badge-fill me-3"></i>Candidates</a>
                    <?php if($voting_mode === 'selected-vote'): ?>
                    <a class="nav-link text-warning" href="selected_candidates"><i class="bi bi-person-check-fill me-3"></i>Qualify Candidates</a>
                    <?php endif; ?>
                    <a class="nav-link" href="results"><i class="bi bi-bar-chart-fill me-3"></i>Live Results</a>
                    <a class="nav-link" href="voter_logs"><i class="bi bi-journal-text me-3"></i>Voter Logs</a> 
                    <a class="nav-link" href="winners_proclamation"><i class="bi bi-megaphone-fill me-3"></i>Proclamation</a>
                    <hr class="my-4 opacity-25"/>
                    <a class="nav-link text-danger fw-bold" href="../logout"><i class="bi bi-box-arrow-left me-3"></i>Sign Out</a>
                </nav>
            </div>
        </div>

        <div class="main-content">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-5">
                <div>
                    <h2 class="fw-bold text-dark mb-1">Dashboard Overview</h2>
                    <p class="text-muted mb-0">Powered by <span class="text-primary fw-bold">FIX-IT</span> Digital Solutions</p>
                </div>
                
                <div class="control-box p-3 shadow-sm d-flex flex-wrap align-items-center gap-2 justify-content-center justify-content-md-start">
                    <div class="pe-md-3 border-end-md">
                        <span class="small text-muted d-block text-uppercase fw-bold mb-1" style="font-size: 0.65rem;">Voting Mode</span>
                        <form method="POST" id="modeToggleForm">
                            <input type="hidden" name="current_mode" value="<?php echo $voting_mode; ?>">
                            <button type="button" onclick="confirmModeChange()" class="btn btn-sm <?php echo ($voting_mode === 'room-vote') ? 'btn-info' : 'btn-warning'; ?> rounded-pill px-3 fw-bold" <?php echo ($voting_status || $has_votes) ? 'disabled' : ''; ?>>
                                <i class="bi <?php echo ($voting_mode === 'room-vote') ? 'bi-door-open' : 'bi-person-check'; ?> me-1"></i>
                                <?php echo ($voting_mode === 'room-vote') ? 'OPEN ASSEMBLY' : 'OFFICIAL BALLOT'; ?>
                            </button>
                            <input type="hidden" name="toggle_mode" value="1">
                        </form>
                    </div>

                    <div class="px-md-3 border-end-md">
                        <span class="small text-muted d-block text-uppercase fw-bold mb-1" style="font-size: 0.65rem;">Status</span>
                        <span class="badge <?php echo $voting_status ? 'bg-success' : 'bg-danger'; ?> rounded-pill px-3">
                            <?php echo $voting_status ? 'ACTIVE' : 'CLOSED'; ?>
                        </span>
                    </div>
                    
                    <form method="POST" class="ps-md-2">
                        <input type="hidden" name="current_status" value="<?php echo $voting_status; ?>">
                        <button type="submit" name="toggle_voting" class="btn btn-sm <?php echo $voting_status ? 'btn-outline-danger' : 'btn-outline-success'; ?> fw-bold px-4 rounded-pill">
                            <?php echo $voting_status ? 'STOP SYSTEM' : 'START SYSTEM'; ?>
                        </button>
                    </form>
                </div>
            </div>

            <?php if($error_msg): ?>
                <div class="alert alert-danger border-0 shadow-sm mb-4 small py-2">
                    <i class="bi bi-exclamation-octagon-fill me-2"></i> <?php echo $error_msg; ?>
                    <a href="candidates" class="alert-link ms-2">Go to Candidates to Reset</a>
                </div>
            <?php endif; ?>
            
            <?php if(isset($_GET['msg']) && $_GET['msg'] === 'request_approved'): ?>
                <div class="alert alert-success border-0 shadow-sm mb-4 small py-2">
                    <i class="bi bi-check-circle-fill me-2"></i> Section request approved and voting is now LIVE.
                </div>
            <?php endif; ?>

            <!-- NEW: Pending Requests Section -->
            <?php if ($pending_count > 0): ?>
            <div class="card border-0 shadow-sm mb-5" style="border-left: 5px solid var(--accent) !important; background: #f0f7ff;">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-primary">
                            <i class="bi bi-bell-fill me-2"></i> Pending Voting Requests (<?php echo $pending_count; ?>)
                        </h5>
                        <span class="badge bg-primary rounded-pill">Needs Approval</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-borderless align-middle mb-0">
                            <thead class="text-muted small text-uppercase">
                                <tr>
                                    <th>Section</th>
                                    <th>Teacher / Adviser</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_requests as $req): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars($req['section_name']); ?></td>
                                    <td><?php echo htmlspecialchars($req['teacher_name']); ?></td>
                                    <td class="text-end">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="section_id" value="<?php echo $req['section_id']; ?>">
                                            <button type="submit" name="approve_request" class="btn btn-sm btn-success rounded-pill px-3 fw-bold me-2">Approve</button>
                                            <button type="submit" name="reject_request" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-bold">Reject</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="row g-4 mb-5">
                <div class="col-12 col-md-8">
                    <div class="row g-4">
                        <div class="col-12 col-sm-6">
                            <div class="card bg-primary text-white shadow h-100 border-0">
                                <div class="card-body p-4">
                                    <h6 class="text-uppercase small opacity-75 fw-bold mb-3">Registered Students</h6>
                                    <h2 class="display-6 fw-bold mb-0 text-center"><?php echo $voter_count; ?></h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <div class="card bg-dark text-white shadow h-100 border-0">
                                <div class="card-body p-4">
                                    <h6 class="text-uppercase small opacity-75 fw-bold mb-3">Total Votes Cast</h6>
                                    <h2 class="display-6 fw-bold mb-0 text-center"><?php echo $voted_count; ?></h2>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card shadow border-0 h-100" style="background: var(--card);">
                        <div class="card-body p-4 text-center">
                            <h6 class="text-uppercase small fw-bold text-muted mb-4">Ballot Turnout</h6>
                            <div style="height: 180px; position: relative;">
                                <canvas id="turnoutChart"></canvas>
                                <div style="position: absolute; top: 55%; left: 50%; transform: translate(-50%, -50%);">
                                    <h3 class="fw-bold mb-0"><?php echo ($voter_count > 0) ? round(($voted_count / $voter_count) * 100) : 0; ?>%</h3>
                                    <span class="small text-muted">Voted</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4">
                <div class="col-12 col-md-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-4">
                            <h5 class="fw-bold text-dark mb-4">Participation by Section</h5>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle">
                                    <thead class="text-muted small text-uppercase">
                                        <tr>
                                            <th>Section</th>
                                            <th>Open Assembly</th>
                                            <th>Official Ballot</th>
                                            <th class="text-center">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($all_section_stats as $stat): 
                                            $total = $stat['total_students'];
                                            $pct_open = ($total > 0) ? round(($stat['voted_open_assembly'] / $total) * 100) : 0;
                                            $pct_official = ($total > 0) ? round(($stat['voted_official'] / $total) * 100) : 0;
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo htmlspecialchars($stat['section_name']); ?></div>
                                                <small class="text-muted">Grade <?php echo htmlspecialchars($stat['grade_level']); ?></small>
                                            </td>
                                            <td style="width: 25%;">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 6px;">
                                                        <div class="progress-bar bg-info" style="width: <?php echo $pct_open; ?>%"></div>
                                                    </div>
                                                    <span class="small fw-bold text-info"><?php echo $pct_open; ?>%</span>
                                                </div>
                                                <small class="text-muted"><?php echo $stat['voted_open_assembly']; ?> / <?php echo $total; ?> voted</small>
                                            </td>
                                            <td style="width: 25%;">
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="progress flex-grow-1" style="height: 6px;">
                                                        <div class="progress-bar bg-primary" style="width: <?php echo $pct_official; ?>%"></div>
                                                    </div>
                                                    <span class="small fw-bold text-primary"><?php echo $pct_official; ?>%</span>
                                                </div>
                                                <small class="text-muted"><?php echo $stat['voted_official']; ?> / <?php echo $total; ?> voted</small>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-light text-dark border"><?php echo $total; ?> students</span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-4">
                    <div class="card action-card proclamation-card bg-white">
                        <div class="card-body p-4">
                            <i class="bi bi-bar-chart-fill fs-2 text-warning mb-3 d-block"></i>
                            <h5 class="fw-bold">Live Election Tally</h5>
                            <p class="text-muted small">Monitor real-time vote counts and resolve ties.</p>
                            <a href="results" class="btn btn-sm btn-warning rounded-pill px-4 fw-bold">View Tally</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function confirmModeChange() {
        const hasVotes = <?php echo $has_votes ? 'true' : 'false'; ?>;
        const currentMode = "<?php echo ($voting_mode === 'room-vote') ? 'Open Assembly' : 'Official Ballot'; ?>";
        const nextMode = "<?php echo ($voting_mode === 'room-vote') ? 'OFFICIAL BALLOT' : 'OPEN ASSEMBLY'; ?>";
        
        if (hasVotes) {
            alert("🚨 ACTION BLOCKED\n\nVotes have already been cast. You must go to the 'Student Database' and 'Reset All Votes' before you can switch modes.");
            return;
        }

        if (confirm(`Are you sure you want to switch from ${currentMode} to ${nextMode}?`)) {
            document.getElementById('modeToggleForm').submit();
        }
    }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Turnout Chart
        const ctx = document.getElementById('turnoutChart').getContext('2d');
        const turnoutChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Voted', 'Pending'],
                datasets: [{
                    data: [<?php echo $voted_count; ?>, <?php echo $voter_count - $voted_count; ?>],
                    backgroundColor: ['#3b82f6', '#e2e8f0'],
                    borderWidth: 0,
                    weight: 0.5
                }]
            },
            options: {
                cutout: '80%',
                plugins: { legend: { display: false } },
                maintainAspectRatio: false
            }
        });

        const darkModeToggle = document.getElementById('darkModeToggle');
        const body = document.body;
        const icon = darkModeToggle.querySelector('i');

        if (localStorage.getItem('dark-mode') === 'enabled') {
            body.classList.add('dark-mode');
            if(icon) icon.classList.replace('bi-moon-fill', 'bi-sun-fill');
        }

        darkModeToggle.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            if (body.classList.contains('dark-mode')) {
                localStorage.setItem('dark-mode', 'enabled');
                if(icon) icon.classList.replace('bi-moon-fill', 'bi-sun-fill');
            } else {
                localStorage.setItem('dark-mode', 'disabled');
                if(icon) icon.classList.replace('bi-sun-fill', 'bi-moon-fill');
            }
        });
    </script>
</body>
</html>
