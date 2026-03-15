<?php
session_start();
require_once '../includes/db_connect.php';

// Security: Admins and Teachers allowed
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'teacher')) {
    header("Location: ../../login.php");
    exit();
}
if ($_SESSION['role'] === 'admin' && !isset($_SESSION['admin_id'])) {
    $_SESSION['admin_id'] = $_SESSION['user_id'];
}

// Role-based mode: Teachers see Open Assembly, Admins see Official Ballot
$log_mode = ($_SESSION['role'] === 'teacher') ? 'room-vote' : 'selected-vote';
$log_mode_label = ($_SESSION['role'] === 'teacher') ? 'Open Assembly' : 'Official Ballot';

// Fetch voters based on role and mode
if ($_SESSION['role'] === 'teacher') {
    // Teachers only see students from their own section who voted in Open Assembly
    $voters_stmt = $pdo->prepare("
        SELECT u.id, u.id_number, u.full_name, sec.section_name as section, sec.grade_level 
        FROM users u
        JOIN students s ON u.id = s.user_id
        JOIN enrollments e ON s.student_id = e.student_id
        JOIN sections sec ON e.section_id = sec.section_id
        JOIN teachers t ON sec.adviser_id = t.teacher_id
        WHERE u.role = 'student' 
          AND t.user_id = ? 
          AND (SELECT COUNT(*) FROM votes v2 JOIN enrollments e2 ON v2.voter_enrollment_id = e2.enrollment_id WHERE e2.student_id = s.student_id AND v2.voting_mode = 'room-vote') > 0 
        ORDER BY u.full_name ASC
    ");
    $voters_stmt->execute([$_SESSION['user_id']]);
} else {
    // Admins see everyone who voted in Official Ballot
    $voters_stmt = $pdo->query("
        SELECT u.id, u.id_number, u.full_name, sec.section_name as section, sec.grade_level 
        FROM users u
        LEFT JOIN students s ON u.id = s.user_id
        LEFT JOIN enrollments e ON s.student_id = e.student_id
        LEFT JOIN sections sec ON e.section_id = sec.section_id
        WHERE u.role = 'student' AND (SELECT COUNT(*) FROM votes v2 JOIN enrollments e2 ON v2.voter_enrollment_id = e2.enrollment_id WHERE e2.student_id = s.student_id AND v2.voting_mode = 'selected-vote') > 0 
        ORDER BY u.full_name ASC
    ");
}
$voters = $voters_stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voter Audit Logs | FIX-IT VOTE PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-bg: #1e293b; --accent: #3b82f6; }
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; overflow-x: hidden; }
        
        /* Fixed & Scrollable Sidebar */
        .sidebar { 
            height: 100vh; 
            width: 260px; 
            background: var(--sidebar-bg); 
            color: white; 
            position: fixed; 
            top: 0; left: 0;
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

        /* Main Content */
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); min-height: 100vh; transition: all 0.3s; }
        .voter-card { border: none; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); background: white; margin-bottom: 30px; }

        /* Mobile Adjustments */
        .mobile-header { display: none; position: sticky; top: 0; z-index: 1050; }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; width: 100%; padding: 20px; }
            .mobile-header { display: flex !important; }
        }
        
        /* Print Styles */
        @media print {
            .sidebar, .btn-print-action, .sidebar-section-title, .mobile-header, .offcanvas { display: none !important; }
            .main-content { margin-left: 0 !important; width: 100% !important; padding: 0 !important; }
            .voter-print-wrapper { page-break-after: always; display: block; width: 100%; }
            body { background-color: white !important; }
            .voter-card { box-shadow: none; border: 1px solid #eee; }
        }
    </style>
</head>
<body class="bg-light">

    <div class="mobile-header bg-dark text-white p-3 justify-content-between align-items-center shadow-sm no-print">
        <div class="d-flex align-items-center">
            <div class="bg-primary rounded-2 p-1 me-2"><i class="bi bi-tools text-white fs-6"></i></div>
            <h5 class="mb-0 fw-bold">FIX-IT <span class="text-primary">VOTE</span></h5>
        </div>
        <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
            <i class="bi bi-list fs-5"></i>
        </button>
    </div>

    <div class="d-flex">
        <div class="sidebar p-3 shadow text-start d-none d-lg-block no-print">
            <div class="mb-5 px-2 pt-3">
                <div class="d-flex align-items-center mb-1">
                    <div class="bg-primary rounded-3 p-2 me-2 shadow-sm">
                        <i class="bi <?php echo $_SESSION['role'] === 'admin' ? 'bi-tools' : 'bi-shield-lock-fill'; ?> text-white fs-5"></i>
                    </div>
                    <h4 class="fw-bold tracking-tight text-white mb-0">
                        <?php echo $_SESSION['role'] === 'admin' ? 'FIX-IT <span class="text-primary">VOTE</span>' : 'TEACHER <span class="text-primary">HUB</span>'; ?>
                    </h4>
                </div>
                <div class="ps-5">
                    <span class="badge bg-black text-white-50 border border-secondary" style="font-size: 0.6rem; letter-spacing: 1px;">SYSTEM PRO v2.0</span>
                </div>
            </div>

            <nav class="nav flex-column gap-1">
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a class="nav-link" href="../../index"><i class="bi bi-house-door-fill me-3"></i>Home Hub</a>
                    <a class="nav-link" href="dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Dashboard</a>
                    <div class="sidebar-section-title">Setup</div>
                    <a class="nav-link" href="positions"><i class="bi bi-list-task me-3"></i>Positions</a>
                    <a class="nav-link" href="candidates"><i class="bi bi-person-badge-fill me-3"></i>Candidates</a>
                    <?php if($voting_mode === 'selected-vote'): ?>
                    <a class="nav-link text-warning" href="selected_candidates"><i class="bi bi-person-check-fill me-3"></i>Qualify Candidates</a>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="sidebar-section-title">Teacher Control</div>
                    <a class="nav-link" href="../teacher_dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Voting Status</a>
                <?php endif; ?>

                <div class="sidebar-section-title">Live Data</div>
                <a class="nav-link" href="results"><i class="bi bi-bar-chart-fill me-3"></i>Live Results</a>
                <a class="nav-link active" href="voter_logs"><i class="bi bi-journal-text me-3"></i>Voter Logs</a> 
                <a class="nav-link" href="winners_proclamation"><i class="bi bi-megaphone-fill me-3"></i>Proclamation</a>
                <hr class="my-4 opacity-25"/>
                <a class="nav-link text-danger fw-bold mb-5" href="../logout"><i class="bi bi-box-arrow-left me-3"></i>Sign Out</a>
            </nav>
        </div>

        <div class="offcanvas offcanvas-start bg-dark text-white no-print" tabindex="-1" id="sidebarOffcanvas" style="width: 280px; --bs-offcanvas-bg: var(--sidebar-bg);">
            <div class="offcanvas-header border-bottom border-secondary">
                <h5 class="offcanvas-title fw-bold">MENU</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body p-3">
                <nav class="nav flex-column gap-1">
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a class="nav-link" href="../../index"><i class="bi bi-house-door-fill me-3"></i>Home Hub</a>
                        <a class="nav-link" href="dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Dashboard</a>
                        <a class="nav-link" href="positions"><i class="bi bi-list-task me-3"></i>Positions</a>
                        <a class="nav-link" href="candidates"><i class="bi bi-person-badge-fill me-3"></i>Candidates</a>
                        <?php if($voting_mode === 'selected-vote'): ?>
                        <a class="nav-link text-warning" href="selected_candidates"><i class="bi bi-person-check-fill me-3"></i>Qualify Candidates</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a class="nav-link" href="../teacher_dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Voting Status</a>
                    <?php endif; ?>

                    <a class="nav-link" href="results"><i class="bi bi-bar-chart-fill me-3"></i>Live Results</a>
                    <a class="nav-link active" href="voter_logs"><i class="bi bi-journal-text me-3"></i>Voter Logs</a>
                    <a class="nav-link" href="winners_proclamation"><i class="bi bi-megaphone-fill me-3"></i>Proclamation</a>
                    <hr class="my-4 opacity-25"/>
                    <a class="nav-link text-danger fw-bold" href="../logout"><i class="bi bi-box-arrow-left me-3"></i>Sign Out</a>
                </nav>
            </div>
        </div>

        <div class="main-content">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-5">
                <div class="no-print">
                    <h2 class="fw-bold text-dark mb-1">Voter Audit Logs</h2>
                    <p class="text-muted mb-0">Official individual ballot records for transparency.</p>
                </div>
                <div class="no-print">
                    <button onclick="window.print()" class="btn btn-primary rounded-pill px-4 btn-print-action shadow-sm w-100">
                        <i class="bi bi-printer me-2"></i>Print All Ballots
                    </button>
                </div>
            </div>

            <?php if (empty($voters)): ?>
                <div class="card p-5 text-center border-0 shadow-sm">
                    <i class="bi bi-info-circle text-muted fs-1 mb-3"></i>
                    <p class="text-muted">No ballots have been cast yet.</p>
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($voters as $voter): ?>
                        <div class="col-12 voter-print-wrapper">
                            <div class="card voter-card shadow-sm mb-4">
                                <div class="card-header bg-white py-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center border-bottom gap-2">
                                    <div>
                                        <span class="fw-bold text-primary" style="font-size: 1.1rem;">
                                            <?php echo htmlspecialchars($voter['full_name']); ?>
                                        </span>
                                        <small class="text-muted ms-sm-2 d-block d-sm-inline">ID: <?php echo htmlspecialchars($voter['id_number']); ?></small>
                                    </div>
                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-2 align-self-start">
                                        <?php echo htmlspecialchars($voter['grade_level'] . " - " . $voter['section']); ?>
                                    </span>
                                </div>
                                <div class="card-body p-4">
                                    <h6 class="mb-4 text-uppercase fw-bold text-muted small letter-spacing-1">Ballot Summary</h6>
                                    <div class="row g-3">
                                        <?php
                                        $log_stmt = $pdo->prepare("
                                            SELECT p.description as position_name, 
                                                   COALESCE(u_sv.full_name, u_rv.full_name) as candidate_name, 
                                                   v.is_abstain,
                                                   v.voting_mode
                                            FROM positions p
                                            LEFT JOIN votes v ON p.id = v.position_id AND v.voter_id = ?
                                            -- Path 1: Selected Vote (Match via official candidates table)
                                            LEFT JOIN candidates c ON v.candidate_id = c.candidate_id AND v.voting_mode = 'selected-vote'
                                            LEFT JOIN students s_sv ON c.student_id = s_sv.student_id
                                            LEFT JOIN users u_sv ON s_sv.user_id = u_sv.id
                                            -- Path 2: Room Vote (Match directly via student_id)
                                            LEFT JOIN students s_rv ON v.candidate_id = s_rv.student_id AND v.voting_mode = 'room-vote'
                                            LEFT JOIN users u_rv ON s_rv.user_id = u_rv.id
                                            ORDER BY p.id ASC
                                        ");
                                        $log_stmt->execute([$voter['id']]);
                                        $logs = $log_stmt->fetchAll();

                                        foreach ($logs as $log):
                                        ?>
                                            <div class="col-12 col-md-6">
                                                <div class="p-3 border-0 bg-light rounded-4 h-100">
                                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                                        <strong class="text-uppercase text-muted" style="font-size: 0.65rem;">
                                                            <?php echo htmlspecialchars($log['position_name']); ?>
                                                        </strong>
                                                        <?php if ($log['voting_mode']): ?>
                                                            <span class="badge bg-white text-dark border opacity-75" style="font-size: 0.55rem;">
                                                                <?php echo strtoupper(str_replace('-', ' ', $log['voting_mode'])); ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    
                                                    <?php if ($log['is_abstain']): ?>
                                                        <div class="fw-bold text-warning small mt-2"><i class="bi bi-dash-circle me-1"></i>ABSTAINED</div>
                                                    <?php elseif ($log['candidate_name']): ?>
                                                        <div class="fw-bold text-success small mt-2"><i class="bi bi-check2-circle me-1"></i><?php echo htmlspecialchars($log['candidate_name']); ?></div>
                                                    <?php else: ?>
                                                        <div class="text-muted small mt-2">NO DATA / DID NOT VOTE</div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="mt-4 pt-3 border-top text-center text-muted" style="font-size: 0.7rem;">
                                        Official Audit Log generated by <span class="fw-bold">FIX-IT VOTE PRO</span> on <?php echo date('Y-m-d H:i:s'); ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
