<?php
session_start();
require_once 'includes/db_connect.php';

// 1. Initial Session Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: ../login?error=unauthorized");
    exit();
}

// 2. Fetch Global Status and Mode
$settings = $pdo->query("SELECT voting_status, voting_mode FROM settings WHERE id = 1")->fetch();
$global_voting_status = $settings['voting_status'];
$voting_mode = $settings['voting_mode'] ?? 'room-vote';

$voter_id = $_SESSION['user_id'];

// Fetch user's section voting status, photo, grade_level AND section_id
$stmt = $pdo->prepare("
    SELECT u.id_number, u.full_name, u.photo, sec.grade_level, sec.section_id as voter_section_id, sec.section_name as voter_section_name, sec.voting_status as section_voting_status
    FROM users u 
    LEFT JOIN students s ON u.id = s.user_id 
    LEFT JOIN enrollments e ON s.student_id = e.student_id 
    LEFT JOIN sections sec ON e.section_id = sec.section_id 
    WHERE u.id = ?
    ORDER BY e.enrollment_id DESC LIMIT 1
");
$stmt->execute([$voter_id]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header("Location: index");
    exit();
}

$section_voting_status = $user['section_voting_status'] ?? 0;

// 3. Determine Active Session & Access
$voted_rv = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE voter_id = ? AND voting_mode = 'room-vote'");
$voted_rv->execute([$voter_id]);
$has_voted_rv = $voted_rv->fetchColumn() > 0;

$voted_sv = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE voter_id = ? AND voting_mode = 'selected-vote'");
$voted_sv->execute([$voter_id]);
$has_voted_sv = $voted_sv->fetchColumn() > 0;

// Gateway Logic
$session_mode = null;
$access_granted = false;

if ($section_voting_status == 1 && !$has_voted_rv) {
    // Teacher opened section and student hasn't done Open Assembly yet
    $session_mode = 'room-vote';
    $access_granted = true;
} elseif ($voting_mode === 'selected-vote' && $global_voting_status == 1 && !$has_voted_sv) {
    // Admin opened Official Ballot and student hasn't done it yet
    $session_mode = 'selected-vote';
    $access_granted = true;
} else {
    // Fallback: If both sessions are done or locks are closed, 
    // we still let them in to see the "Recorded" message if they have voted in ANY mode.
    if ($has_voted_rv || $has_voted_sv) {
        $access_granted = true;
        // Always show the mode the student actually voted in.
        // Priority: room-vote first (Open Assembly), then selected-vote (Official Ballot)
        $session_mode = $has_voted_rv ? 'room-vote' : 'selected-vote';
    }
}


if (!$access_granted) {
    header("Location: waiting"); 
    exit();
}

// Store for submission
$_SESSION['active_voting_mode'] = $session_mode;

// Extract numeric grade for comparison (e.g., "Grade 10" -> 10)
$voter_grade_num = (int)filter_var($user['grade_level'], FILTER_SANITIZE_NUMBER_INT);

// Final "Has Voted" check for the determined session
$check_vote = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE voter_id = ? AND voting_mode = ?");
$check_vote->execute([$voter_id, $session_mode]);
$has_voted_in_mode = $check_vote->fetchColumn() > 0;

// Override: If the global mode is different but we are in the other session
$voting_mode = $session_mode; 

if ($has_voted_in_mode) {
    $show_ballot = false;
} else {
    $show_ballot = true;
    // PREVIOUS CONDITION PRESERVED: Custom hierarchy sorting
    $positions = $pdo->query("SELECT * FROM positions ORDER BY 
        CASE 
            WHEN description = 'President' THEN 1
            WHEN description = 'Vice President' THEN 2
            WHEN description = 'Secretary' THEN 3
            WHEN description = 'Treasurer' THEN 4
            WHEN description = 'Auditor' THEN 5
            WHEN description = 'Public Information Officer (PIO)' THEN 6
            WHEN description = 'Sergeant-at-Arms' THEN 7
            WHEN description = 'Peace Officer' THEN 8
            WHEN description LIKE '%Grade 7 Representative%' THEN 9
            WHEN description LIKE '%Grade 8 Representative%' THEN 10
            WHEN description LIKE '%Grade 9 Representative%' THEN 11
            WHEN description LIKE '%Grade 10 Representative%' THEN 12
            WHEN description LIKE '%Grade 11 Representative%' THEN 13
            WHEN description LIKE '%Grade 12 Representative%' THEN 14
            ELSE 15
        END ASC")->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Official Ballot | E-Vote</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        :root { 
            --primary: #2563eb;
            --primary-dark: #1e40af;
            --primary-light: #eff6ff;
            --secondary: #64748b;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --bg: #f8fafc;
            --card-bg: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border: #e2e8f0;
            --radius: 16px;
        }

        /* ====== DARK MODE ====== */
        body.dark-mode {
            --bg: #0f172a;
            --card-bg: #1e293b;
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --border: #334155;
            --primary-light: rgba(37,99,235,0.15);
        }
        body.dark-mode .navbar { background: #1e293b !important; border-bottom-color: #334155; }
        body.dark-mode .voting-card { background: var(--card-bg); border-color: var(--border); }
        body.dark-mode .card-header-vote { background: linear-gradient(to right, #1e293b, #0f172a); }
        body.dark-mode .p-3.bg-light { background: #1a2a3a !important; }
        body.dark-mode .candidate-grid { background: transparent; }
        body.dark-mode .candidate-card { background: #1e293b; border-color: #334155; }
        body.dark-mode .candidate-card:hover { border-color: var(--primary); }
        body.dark-mode .btn-check:checked + .candidate-card { background: rgba(37,99,235,0.15); }
        body.dark-mode .summary-card { background: #1e293b; border-color: #334155; }
        body.dark-mode .ballot-actions { background: #172130; }
        body.dark-mode .abstain-option { background: #1e293b; border-color: #475569; color: var(--text-main); }
        body.dark-mode .btn-check:checked + .abstain-option { background: rgba(245,158,11,0.12) !important; }
        body.dark-mode .name-badge, body.dark-mode .fw-bold.text-dark { color: var(--text-main) !important; }
        body.dark-mode .text-dark { color: var(--text-main) !important; }
        body.dark-mode .bg-light { background: #1a2a3a !important; }
        body.dark-mode .modal-content { background: #1e293b; color: var(--text-main); }
        body.dark-mode .modal-body { background: #1e293b; }
        body.dark-mode #dispPlatform { background: #0f172a !important; color: var(--text-main) !important; }
        body.dark-mode .form-control { background: #0f172a; border-color: #334155; color: var(--text-main); }
        body.dark-mode .form-control::placeholder { color: #64748b; }
        body.dark-mode .step-dot { background: #334155; }
        body.dark-mode .step-dot.active { background: var(--primary); }
        body.dark-mode .step-dot.completed { background: var(--success); }
        body.dark-mode .summary-item { border-color: #334155; }
        body.dark-mode .alert-primary { background: rgba(37,99,235,0.15) !important; color: #93c5fd !important; }
        body.dark-mode .btn-secondary-vote { border-color: #334155; color: #94a3b8; }
        body.dark-mode .btn-secondary-vote:hover { background: #1e293b; }

        /* Theme toggle button */
        .theme-toggle-btn {
            width: 36px; height: 36px; border-radius: 50%;
            border: 1.5px solid var(--border); background: var(--card-bg);
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; transition: all 0.25s; font-size: 1.1rem;
            color: var(--text-muted); flex-shrink: 0;
        }
        .theme-toggle-btn:hover { border-color: var(--primary); color: var(--primary); transform: rotate(20deg); }

        body { 
            background: var(--bg);
            color: var(--text-main);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }

        .navbar { 
            background: var(--card-bg) !important;
            border-bottom: 1px solid var(--border);
            padding: 0.75rem 0;
            position: sticky;
            top: 0;
            z-index: 1020;
        }

        .nav-profile-img { 
            width: 36px; height: 36px; border-radius: 50%;
            object-fit: cover; border: 2px solid var(--border);
        }

        .step-indicator { 
            display: flex; gap: 8px; justify-content: center;
            margin-bottom: 2rem; padding: 0 1rem;
        }

        .step-dot { 
            width: 10px; height: 10px; border-radius: 50%;
            background: var(--border); transition: all 0.3s ease;
        }

        .step-dot.active { background: var(--primary); transform: scale(1.4); }
        .step-dot.completed { background: var(--success); }

        .voting-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .card-header-vote {
            padding: 1.5rem 2rem;
            border-bottom: 1px solid var(--border);
            background: linear-gradient(to right, #ffffff, var(--bg));
        }

        .main-layout {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 2rem;
            align-items: start;
        }

        @media (max-width: 1024px) {
            .main-layout { grid-template-columns: 1fr; }
            .sidebar-summary { display: none; }
        }

        .sidebar-summary {
            position: sticky;
            top: 2rem;
        }

        .summary-card {
            background: var(--card-bg);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            padding: 1.75rem;
            box-shadow: 0 10px 15px -3px rgba(0,0,0,0.05);
        }

        .summary-title {
            font-size: 0.85rem; font-weight: 800; color: var(--text-main);
            margin-bottom: 1.25rem; text-transform: uppercase; letter-spacing: 0.1em;
            display: flex; align-items: center; gap: 0.5rem;
        }

        .summary-item {
            display: flex; justify-content: space-between; padding: 0.85rem 0;
            border-bottom: 1px solid #f1f5f9; font-size: 0.8rem;
        }

        .summary-item:last-child { border-bottom: none; }
        .summary-pos { font-weight: 600; color: var(--secondary); max-width: 60%; }
        .summary-val { font-weight: 700; color: var(--primary); text-align: right; }

        .candidate-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); 
            gap: 1rem; 
            padding: 1.5rem;
        }

        .candidate-card { 
            position: relative; border-radius: var(--radius);
            border: 2px solid var(--border); background: var(--card-bg);
            padding: 1.25rem 0.75rem; transition: all 0.2s;
            text-align: center; cursor: pointer; height: 100%;
        }

        .candidate-card:hover { border-color: var(--primary); box-shadow: 0 4px 12px rgba(37,99,235,0.1); }

        .btn-check:checked + .candidate-card {
            background: var(--primary-light);
            border-color: var(--primary);
            box-shadow: 0 0 0 2px var(--primary), 0 8px 20px rgba(37,99,235,0.15);
        }

        /* Checkmark badge on selected card */
        .check-icon {
            position: absolute; top: -10px; right: -10px;
            width: 26px; height: 26px; border-radius: 50%;
            background: var(--primary); color: white;
            display: none; align-items: center; justify-content: center;
            font-size: 0.85rem; font-weight: 900;
            box-shadow: 0 2px 8px rgba(37,99,235,0.4);
            z-index: 10;
        }
        .btn-check:checked + .candidate-card .check-icon { display: flex; }

        .profile-container {
            width: 70px; height: 70px; margin: 0 auto 1rem;
            border-radius: 50%; overflow: hidden;
            border: 2px solid var(--border); transition: border-color 0.2s;
        }
        .btn-check:checked + .candidate-card .profile-container {
            border-color: var(--primary);
        }

        .profile-container img { width: 100%; height: 100%; object-fit: cover; }

        .ballot-actions {
            padding: 1.25rem 1.5rem; border-top: 1px solid var(--border);
            display: flex; align-items: center; justify-content: space-between; gap: 0.75rem;
            background: #fcfcfc;
        }

        /* Nav Buttons */
        .btn-primary-vote {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            padding: 0.7rem 1.6rem; border-radius: 12px;
            font-weight: 700; font-size: 0.875rem; border: none;
            background: var(--primary); color: white;
            transition: all 0.2s; cursor: pointer;
        }
        .btn-primary-vote:hover:not(:disabled) { background: var(--primary-dark); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(37,99,235,0.3); }
        .btn-primary-vote:disabled { background: var(--border); color: var(--secondary); cursor: not-allowed; transform: none; box-shadow: none; }

        .btn-secondary-vote {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            padding: 0.7rem 1.4rem; border-radius: 12px;
            font-weight: 600; font-size: 0.875rem;
            background: transparent; border: 1.5px solid var(--border); color: var(--secondary);
            transition: all 0.2s; cursor: pointer;
        }
        .btn-secondary-vote:hover { background: var(--bg); border-color: var(--secondary); }

        .btn-success-vote {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            padding: 0.7rem 1.8rem; border-radius: 12px;
            font-weight: 700; font-size: 0.875rem; border: none;
            background: var(--success); color: white;
            transition: all 0.2s; cursor: pointer;
        }
        .btn-success-vote:hover:not(:disabled) { background: #059669; transform: translateY(-1px); box-shadow: 0 6px 16px rgba(16,185,129,0.3); }
        .btn-success-vote:disabled { background: var(--border); color: var(--secondary); cursor: not-allowed; }

        .greyed-out { opacity: 0.25; filter: grayscale(1); pointer-events: none; }

        .progress-line {
            position: fixed; top: 0; left: 0; width: 100%; height: 3px;
            background: var(--border); z-index: 2000;
        }

        .progress-fill { height: 100%; background: var(--primary); width: 0%; transition: width 0.4s; }

        .position-step { display: none; }
        .position-step.active { display: block; animation: fadeIn 0.3s; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* Abstain option */
        .abstain-option {
            display: flex; align-items: center; gap: 1rem;
            padding: 0.9rem 1.2rem; border-radius: 10px;
            border: 1.5px dashed #cbd5e1; background: #f8fafc;
            cursor: pointer; transition: all 0.2s; width: 100%;
        }
        .abstain-option:hover { border-color: var(--warning); background: #fffbeb; }

        .btn-check:checked + .abstain-option {
            background: #fffbeb !important;
            border: 2px solid var(--warning) !important;
            border-style: solid !important;
            box-shadow: 0 0 0 2px rgba(245,158,11,0.3), 0 4px 12px rgba(245,158,11,0.15);
        }
        .btn-check:checked + .abstain-option .abstain-badge {
            display: inline-flex !important;
        }

        .view-platform-btn {
            font-size: 0.65rem;
            color: var(--primary);
            text-decoration: none;
            margin-top: 8px;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 10px;
            transition: 0.2s;
            border: 1px solid transparent;
            z-index: 5;
            position: relative;
        }
        .view-platform-btn:hover {
            background: rgba(37, 99, 235, 0.05);
            border-color: rgba(37, 99, 235, 0.2);
        }
    </style>
</head>
<body>

<div class="progress-line">
    <div class="progress-fill" id="voteProgressBar"></div>
</div>

<nav class="navbar navbar-light px-3 shadow-sm">
    <div class="container-fluid d-flex justify-content-between align-items-center">
        <span class="navbar-brand fw-bold d-flex align-items-center mb-0" style="color: var(--text-main);">
            <i class="bi bi-shield-check text-primary me-2"></i> Official Ballot
        </span>
        <div class="d-flex align-items-center gap-3">
            <!-- Theme Toggle -->
            <button class="theme-toggle-btn" id="themeToggleBtn" title="Toggle dark/light mode" onclick="toggleTheme()">
                <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
            </button>

            <div class="d-flex align-items-center gap-2">
                <img src="assets/img/candidates/<?php echo (!empty($user['photo']) && $user['photo'] !== 'default.png') ? $user['photo'] : 'avatar1.png'; ?>" class="nav-profile-img shadow-sm" onerror="this.src='assets/img/candidates/avatar1.png';">
                <div class="d-none d-md-block">
                    <div class="fw-bold small lh-1" style="color: var(--text-main);"><?php echo htmlspecialchars($user['full_name']); ?></div>
                    <small class="text-muted" style="font-size: 10px;">GRADE <?php echo $voter_grade_num; ?></small>
                </div>
            </div>
            <a href="../logout" id="navLogoutBtn" class="btn btn-sm btn-outline-danger rounded-pill fw-bold" style="font-size: 10px;">LOGOUT</a>
        </div>
    </div>
</nav>

<div class="container-fluid px-4 py-4">
    <?php if (!$show_ballot): ?>
        <div class="container py-5">
            <div class="text-center p-5 bg-white rounded-4 shadow-sm mx-auto" style="max-width: 620px;">
                <div class="mb-4">
                     <img src="assets/img/candidates/<?php echo (!empty($user['photo']) && $user['photo'] !== 'default.png') ? $user['photo'] : 'avatar1.png'; ?>" style="width: 120px; height: 120px; object-fit: cover; border-radius: 50%; border: 4px solid var(--border); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);" onerror="this.src='assets/img/candidates/avatar1.png';">
                </div>
                <h2 class="fw-bold text-dark">Ballot Recorded</h2>
                <div class="badge bg-success bg-opacity-10 text-success px-3 py-2 rounded-pill mb-4">
                    <i class="bi bi-check-circle-fill me-1"></i> SUBMISSION SUCCESSFUL
                </div>
                <p class="text-muted mb-4">Your selections have been securely processed. Thank you for exercising your right to vote.</p>
                <div class="p-4 bg-light rounded-4 mb-4">
                    <div class="small text-uppercase fw-bold text-muted mb-1">VOTER NAME</div>
                    <div class="fw-bold text-dark fs-5"><?php echo htmlspecialchars($user['full_name']); ?></div>
                </div>
                <a href="logout" class="btn btn-primary w-100 py-3 rounded-pill fw-bold shadow-sm">
                    LOGOUT & EXIT
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="main-layout">
            <div class="ballot-content">
                <div class="step-indicator">
            <?php foreach ($positions as $index => $pos): ?>
                <div class="step-dot" id="dot-<?php echo $index; ?>"></div>
            <?php endforeach; ?>
        </div>

        <form action="submit_vote" method="POST" id="ballotForm">
            <?php foreach ($positions as $index => $pos): 
                $is_rep_pos = (stripos($pos['description'], 'Representative') !== false);
                preg_match('/\d+/', $pos['description'], $pos_grade_matches);
                $pos_grade_num = isset($pos_grade_matches[0]) ? (int)$pos_grade_matches[0] : null;
                $is_restricted = ($is_rep_pos && $pos_grade_num !== null && $pos_grade_num !== $voter_grade_num);

                if (!$is_restricted) {
                    if ($voting_mode === 'selected-vote') {
                        // Mode: Selected Vote (Only pre-qualified candidates for specific roles)
                        $sql = "SELECT c.candidate_id, u.full_name, u.photo, sec.section_name as section_name, c.platform, s.student_id 
                                FROM users u 
                                JOIN students s ON u.id = s.user_id 
                                JOIN candidates c ON s.student_id = c.student_id 
                                LEFT JOIN enrollments e ON s.student_id = e.student_id 
                                LEFT JOIN sections sec ON e.section_id = sec.section_id 
                                WHERE u.role = 'student' AND u.is_qualified = 1 AND u.running_for_id = ? 
                                AND c.position_id = ?
                                GROUP BY c.candidate_id 
                                ORDER BY u.full_name ASC";
                    } else {
                        // Mode: Open Assembly — only show students from the VOTER'S OWN section
                        $sql = "SELECT s.student_id as candidate_id, u.full_name, u.photo, sec.section_name as section_name, '' as platform, s.student_id 
                                FROM users u 
                                JOIN students s ON u.id = s.user_id 
                                JOIN enrollments e ON s.student_id = e.student_id 
                                JOIN sections sec ON e.section_id = sec.section_id 
                                WHERE u.role = 'student' AND e.section_id = ?
                                GROUP BY s.student_id 
                                ORDER BY u.full_name ASC";
                    }

                    $stmt_students = $pdo->prepare($sql);
                    if ($voting_mode === 'selected-vote') {
                        $stmt_students->execute([$pos['position_id'], $pos['position_id']]);
                    } else {
                        // room-vote: filter by the voter's own section
                        $stmt_students->execute([$user['voter_section_id']]);
                    }
                    $students = $stmt_students->fetchAll();

                    // Auto-skip positions that have no candidates — voter can't proceed otherwise
                    if (empty($students)) {
                        $is_restricted = true;
                    }
                }
            ?>
                <div class="position-step <?php echo $index === 0 ? 'active' : ''; ?> <?php echo $is_restricted ? 'auto-skip' : ''; ?>" 
                     id="step-<?php echo $index; ?>" 
                     data-max="<?php echo $pos['max_vote']; ?>"
                     data-position-name="<?php echo htmlspecialchars($pos['description']); ?>"
                     data-restricted="<?php echo $is_restricted ? 'true' : 'false'; ?>">
                    
                    <div class="voting-card">
                        <div class="card-header-vote">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h4 class="fw-bold text-dark mb-0"><?php echo htmlspecialchars($pos['description']); ?></h4>
                                    <p class="text-muted small mb-0">Select your preferred candidate(s) for this position.</p>
                                </div>
                                <div class="text-end">
                                    <span class="badge bg-primary rounded-pill px-3 py-2" style="font-size: 0.7rem;">
                                        STEP <?php echo $index + 1; ?> / <?php echo count($positions); ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <?php if ($is_restricted): ?>
                            <input type="checkbox" name="votes[<?php echo $pos['position_id']; ?>][]" value="abstain" checked style="display:none">
                            <div class="text-center p-5">
                                <div class="mb-3 text-muted">
                                    <i class="bi bi-shield-lock" style="font-size: 3rem; opacity: 0.3;"></i>
                                </div>
                                <h5 class="text-muted fw-bold">Position Restricted</h5>
                                <p class="text-muted small">This position is not applicable to your grade level or has no active candidates.</p>
                                <button type="button" class="btn btn-primary rounded-pill px-4 mt-2" onclick="changeStep(1)">SKIP POSITION</button>
                            </div>
                        <?php else: ?>
                            <div class="p-3 bg-light border-bottom d-flex justify-content-between align-items-center">
                                <div class="selection-info">
                                    <i class="bi bi-info-circle text-primary"></i>
                                    <span>Select up to <?php echo $pos['max_vote']; ?> candidate(s)</span>
                                </div>
                                <div class="position-relative" style="width: 200px;">
                                    <i class="bi bi-search" style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 0.8rem;"></i>
                                    <input type="text" class="form-control form-control-sm ps-5 rounded-pill border-0 shadow-sm" placeholder="Search candidate..." onkeyup="filterCandidates(this, <?php echo $index; ?>)">
                                </div>
                            </div>

                            <div class="card-body p-0">
                                <div class="candidate-grid" id="grid-<?php echo $index; ?>">
                                    <div class="abstain-option-container" style="grid-column: 1 / -1;">
                                        <input type="checkbox" class="btn-check abstain-btn" name="votes[<?php echo $pos['position_id']; ?>][]" id="abstain_<?php echo $pos['position_id']; ?>" value="abstain">
                                        <label class="abstain-option" for="abstain_<?php echo $pos['position_id']; ?>">
                                            <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px; background: rgba(245,158,11,0.12); border-radius: 50%;">
                                                <i class="bi bi-slash-circle-fill text-warning fs-5"></i>
                                            </div>
                                            <div class="flex-grow-1">
                                                <div class="fw-bold text-dark">ABSTAIN / SKIP POSITION</div>
                                                <div class="text-muted" style="font-size: 11px;">Click to leave this position blank</div>
                                            </div>
                                            <span class="abstain-badge badge bg-warning text-dark ms-auto fw-bold px-3" style="display:none; font-size: 0.7rem;"><i class="bi bi-check-lg me-1"></i>SELECTED</span>
                                        </label>
                                    </div>

                                    <?php foreach ($students as $can): 
                                        $input_id = "can_" . $pos['position_id'] . "_" . $can['candidate_id']; 
                                        $img_file = $can['photo'];
                                        $img_path = "assets/img/candidates/" . $img_file;
                                        if (!empty($img_file) && $img_file !== 'avatar1.png' && file_exists($img_path)) {
                                            $display_img = $img_path;
                                        } else {
                                            $avatar_num = ($can['candidate_id'] % 3) + 1;
                                            $display_img = "assets/img/candidates/avatar" . $avatar_num . ".png";
                                        }
                                    ?>
                                    <div class="candidate-item" data-name="<?php echo strtolower(htmlspecialchars($can['full_name'])); ?>">
                                        <input type="checkbox" class="btn-check voter-option" name="votes[<?php echo $pos['position_id']; ?>][]" id="<?php echo $input_id; ?>" value="<?php echo $can['candidate_id']; ?>" data-student-id="<?php echo $can['student_id']; ?>" data-c-name="<?php echo htmlspecialchars($can['full_name']); ?>">
                                        <label class="candidate-card" for="<?php echo $input_id; ?>">
                                            <div class="check-icon"><i class="bi bi-check"></i></div>
                                            <div class="profile-container"><img src="<?php echo $display_img; ?>" onerror="this.src='assets/img/candidates/avatar1.png'"></div>
                                            <div class="name-badge text-uppercase"><?php echo htmlspecialchars($can['full_name']); ?></div>
                                            <div class="section-badge"><?php echo htmlspecialchars($can['section_name'] ?? 'N/A'); ?></div>
                                            <?php if(!empty($can['platform'])): ?>
                                                <button type="button" class="btn view-platform-btn w-100" 
                                                   data-name="<?= htmlspecialchars($can['full_name']); ?>" 
                                                   data-platform="<?= htmlspecialchars($can['platform']); ?>"
                                                   onclick="showPlatform(this, event)">
                                                    MANIFESTO
                                                </button>
                                            <?php endif; ?>
                                        </label>
                                    </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="ballot-actions">
                                    <?php if ($index > 0): ?>
                                        <button type="button" class="btn-secondary-vote" onclick="changeStep(-1)">
                                            <i class="bi bi-arrow-left-circle-fill"></i> Back
                                        </button>
                                    <?php else: ?>
                                        <div></div>
                                    <?php endif; ?>

                                    <div class="text-center">
                                        <div class="inline-counter fw-bold text-primary" style="font-size:0.8rem;">0 / 0 Selected</div>
                                    </div>

                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn-primary-vote step-next-btn" onclick="changeStep(1)">
                                            Next <i class="bi bi-arrow-right-circle-fill"></i>
                                        </button>
                                        
                                        <button type="submit" class="btn-success-vote step-submit-btn d-none" onclick="return confirm('Ready to finalize your vote?')">
                                            <i class="bi bi-send-check-fill"></i> Submit Ballot
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
<?php endforeach; ?>
                </form>
            </div>

            <div class="sidebar-summary">
                <div class="summary-card">
                    <div class="summary-title">
                        <i class="bi bi-card-checklist text-primary"></i> Current Ballot
                    </div>
                    <div id="selectionSummaryList">
                        <?php if (isset($positions)): foreach ($positions as $p): ?>
                            <div class="summary-item" id="summary-pos-<?php echo $p['position_id']; ?>">
                                <div class="summary-pos"><?php echo htmlspecialchars($p['description']); ?></div>
                                <div class="summary-val">(None)</div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                    <div class="mt-4 pt-3 border-top">
                        <div class="alert alert-primary py-2 px-3 border-0 rounded-3 mb-0" style="font-size: 11px;">
                            <i class="bi bi-info-circle-fill me-2"></i> Review your picks before hitting submit.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Platform Modal -->
<div class="modal fade" id="platformDisplayModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Candidate Manifesto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center mb-4">
                    <h4 id="dispName" class="fw-bold text-primary mb-1"></h4>
                    <span class="badge bg-primary bg-opacity-10 text-primary px-3 rounded-pill">ASPIRATIONS & PLATFORM</span>
                </div>
                <div id="dispPlatform" class="p-3 bg-light rounded-4 text-dark" style="white-space: pre-wrap; line-height: 1.6;"></div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-primary w-100 rounded-pill fw-bold" data-bs-dismiss="modal">GOT IT</button>
            </div>
        </div>
    </div>
</div>




<script>
// ====== THEME TOGGLE ======
(function() {
    if (localStorage.getItem('ballot-theme') === 'dark') {
        document.body.classList.add('dark-mode');
    }
})();

function toggleTheme() {
    const isDark = document.body.classList.toggle('dark-mode');
    const icon = document.getElementById('themeIcon');
    if (isDark) {
        icon.className = 'bi bi-sun-fill';
        localStorage.setItem('ballot-theme', 'dark');
    } else {
        icon.className = 'bi bi-moon-stars-fill';
        localStorage.setItem('ballot-theme', 'light');
    }
}

// Sync icon with current state on load
document.addEventListener('DOMContentLoaded', () => {
    const icon = document.getElementById('themeIcon');
    if (icon && document.body.classList.contains('dark-mode')) {
        icon.className = 'bi bi-sun-fill';
    }
});

let currentStep = 0;
const totalSteps = <?php echo count($positions ?? []); ?>;

// Platform Display
const platModalElement = document.getElementById('platformDisplayModal');
const platModal = platModalElement ? new bootstrap.Modal(platModalElement) : null;

function showPlatform(btn, event) {
    event.stopPropagation();
    document.getElementById('dispName').innerText = btn.dataset.name;
    document.getElementById('dispPlatform').innerText = btn.dataset.platform;
    if (platModal) platModal.show();
}

// Search Filtering
function filterCandidates(input, stepIndex) {
    const filter = input.value.toLowerCase();
    const grid = document.getElementById(`grid-${stepIndex}`);
    if (!grid) return;
    const items = grid.getElementsByClassName('candidate-item');
    const abstain = grid.querySelector('.abstain-option-container');

    if (abstain) abstain.style.display = filter === "" ? "" : "none";

    for (let i = 0; i < items.length; i++) {
        const name = items[i].getAttribute('data-name');
        items[i].style.display = name.includes(filter) ? "" : "none";
    }
}

// Logout Button Lockdown
function handleLogoutLockdown() {
    const logoutBtn = document.getElementById('navLogoutBtn');
    if (!logoutBtn) return;
    const hasSelections = document.querySelectorAll('.voter-option:checked, .abstain-btn:checked').length > 0;
    if (hasSelections) {
        logoutBtn.classList.add('disabled-style');
        logoutBtn.style.pointerEvents = 'none';
        logoutBtn.style.opacity = '0.4';
    } else {
        logoutBtn.classList.remove('disabled-style');
        logoutBtn.style.pointerEvents = 'auto';
        logoutBtn.style.opacity = '1';
    }
}

// Update UI States
function updateUI() {
    const steps = document.querySelectorAll('.position-step');
    const group = steps[currentStep];
    if (!group) return;

    const nextBtn = group.querySelector('.step-next-btn');
    const submitBtn = group.querySelector('.step-submit-btn');
    const maxVotes = parseInt(group.getAttribute('data-max') || 1);
    const checkedOptions = group.querySelectorAll('.voter-option:checked');
    const checked = checkedOptions.length;
    const abstainBtn = group.querySelector('.abstain-btn');
    const isAbstain = abstainBtn ? abstainBtn.checked : false;

    // Selection status inline
    const counterText = `${checked} / ${maxVotes} Selected`;
    const inlineCounter = group.querySelector('.inline-counter');
    if (inlineCounter) inlineCounter.textContent = counterText;

    // Sidebar Summary Update
    const posId = group.getAttribute('id').split('-')[1];
    const summaryItem = document.getElementById(`summary-pos-${posId}`); // Note: this needs adjustment if posId logic changes
    // Actually, let's use data-position-id or something more reliable
    // For now, let's update all summaries
    document.querySelectorAll('.position-step').forEach(step => {
        const sMax = parseInt(step.getAttribute('data-max'));
        const sChecked = step.querySelectorAll('.voter-option:checked');
        const sAbstain = step.querySelector('.abstain-btn')?.checked;
        const sPosId = step.querySelector('.abstain-btn')?.id.split('_')[1];
        const sSummary = document.getElementById(`summary-pos-${sPosId}`);
        
        if (sSummary) {
            const valDiv = sSummary.querySelector('.summary-val');
            if (sAbstain) {
                valDiv.innerHTML = '<span class="text-warning">ABSTAINED</span>';
            } else if (sChecked.length > 0) {
                const names = Array.from(sChecked).map(cb => cb.getAttribute('data-c-name'));
                valDiv.innerHTML = `<span class="text-primary">${names.join(', ')}</span>`;
            } else {
                valDiv.innerHTML = '<span class="text-muted">(None)</span>';
            }
        }
    });

    // Updated Progress Bar logic with safe variable naming
    const activeProgress = ((currentStep + 1) / totalSteps) * 100;
    const progressEl = document.getElementById('voteProgressBar');
    if (progressEl) progressEl.style.width = `${activeProgress}%`;

    // Local Grids: Disable based on quota for THIS step
    group.querySelectorAll('.voter-option').forEach(cb => {
        const sid = cb.getAttribute('data-student-id');
        let isPickedElsewhere = false;
        document.querySelectorAll(`.voter-option:checked`).forEach(picked => {
            if (picked.getAttribute('data-student-id') === sid && !group.contains(picked)) {
                isPickedElsewhere = true;
            }
        });

        const isQuotaMet = (checked >= maxVotes && !cb.checked);
        const shouldDisable = isAbstain || isQuotaMet || isPickedElsewhere;
        
        cb.disabled = shouldDisable;
        const lbl = document.querySelector(`label[for="${cb.id}"]`);
        if (lbl) lbl.classList.toggle('greyed-out', shouldDisable);
    });

    // Abstain button greying
    if (abstainBtn) {
        const abstainLbl = document.querySelector(`label[for="${abstainBtn.id}"]`);
        if (abstainLbl) abstainLbl.classList.toggle('greyed-out', (!isAbstain && checked > 0));
    }

    // Determine validity
    const isRestricted = group.getAttribute('data-restricted') === 'true';
    const isValid = isAbstain || (checked > 0 && checked <= maxVotes) || isRestricted;

    let hasFutureStep = false;
    for (let i = currentStep + 1; i < totalSteps; i++) {
        if (steps[i] && steps[i].getAttribute('data-restricted') === 'false') {
            hasFutureStep = true;
            break;
        }
    }

    if (!hasFutureStep) {
        if (nextBtn) nextBtn.classList.add('d-none');
        if (submitBtn) {
            submitBtn.classList.remove('d-none');
            submitBtn.disabled = !isValid;
        }
    } else {
        if (nextBtn) {
            nextBtn.classList.remove('d-none');
            nextBtn.disabled = !isValid;
        }
        if (submitBtn) submitBtn.classList.add('d-none');
    }

    handleLogoutLockdown();
}

// Step Navigation
function changeStep(n) {
    const steps = document.querySelectorAll('.position-step');
    const dots = document.querySelectorAll('.step-dot');
    
    if (steps[currentStep]) steps[currentStep].classList.remove('active');
    if (dots[currentStep]) dots[currentStep].classList.remove('active');
    if (n > 0 && dots[currentStep]) dots[currentStep].classList.add('completed');

    currentStep += n;

    // Skip restricted
    while (currentStep >= 0 && currentStep < totalSteps && steps[currentStep].getAttribute('data-restricted') === 'true') {
        if (dots[currentStep]) dots[currentStep].classList.add('completed');
        currentStep += n;
    }

    if (currentStep >= totalSteps) currentStep = totalSteps - 1;
    if (currentStep < 0) currentStep = 0;
    
    // Safety check: ensure we didn't land on a restricted step when going back/boundary
    while (currentStep > 0 && steps[currentStep].getAttribute('data-restricted') === 'true') {
        currentStep--;
    }

    steps[currentStep].classList.add('active');
    if (dots[currentStep]) dots[currentStep].classList.add('active');
    
    updateUI();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Handle Interactions
document.addEventListener('change', function(e) {
    const target = e.target;
    if (!target.classList.contains('voter-option') && !target.classList.contains('abstain-btn')) return;
    
    const group = target.closest('.position-step');
    if (!group) return;

    if (target.classList.contains('abstain-btn') && target.checked) {
        group.querySelectorAll('.voter-option:checked').forEach(cb => {
            cb.checked = false;
        });
    }

    if (target.classList.contains('voter-option') && target.checked) {
        const abstain = group.querySelector('.abstain-btn');
        if (abstain) abstain.checked = false;
    }

    updateUI();
});

// Initialization
document.addEventListener('DOMContentLoaded', () => {
    const steps = document.querySelectorAll('.position-step');
    
    // HEARTBEAT: Check if session is still active/valid
    setInterval(async () => {
        try {
            const resp = await fetch('api/check_status.php');
            const data = await resp.json();
            if (data.status === 'success') {
                if (!data.live) {
                    alert('🚨 VOTING TERMINATED: This section has been closed by the teacher. Your progress has been stopped.');
                    window.location.reload();
                }
            }
        } catch (e) { console.warn("Status check failed"); }
    }, 10000);

    // Initial check
    if (steps[0] && steps[0].getAttribute('data-restricted') === 'true') {
        changeStep(1);
    } else {
        updateUI();
    }
});
</script>
</body>
</html>
