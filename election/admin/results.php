<?php
session_start();
require_once '../includes/db_connect.php';

/**
 * HELPER: CLEAN NAMES (Removes ID suffixes like "(1)")
 */
function cleanName($string) {
    if (empty($string)) return "";
    return preg_replace('/\s*\(\d+\)/', '', $string);
}
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'teacher')) {
    header("Location: ../../login.php");
    exit();
}

$is_admin = ($_SESSION['role'] === 'admin');
$is_teacher = ($_SESSION['role'] === 'teacher');
$user_id = $_SESSION['user_id'];

// Scoped Variables
$voting_mode = $is_teacher ? 'room-vote' : 'selected-vote';
$section_id = 0; // Default: Global (Admin)

if ($is_teacher) {
    // Get the teacher's section id
    $stmt_sec = $pdo->prepare("SELECT section_id FROM sections WHERE adviser_id = (SELECT teacher_id FROM teachers WHERE user_id = ?)");
    $stmt_sec->execute([$user_id]);
    $section_id = $stmt_sec->fetchColumn() ?: 0;
}

// ALIGNED: Tie Resolution Action
if (isset($_POST['force_winner'])) {
    $pos_id = $_POST['position_id'];
    $win_id = $_POST['winner_id'];
    
    // REPLACE into the new section-aware schema
    $stmt = $pdo->prepare("REPLACE INTO tied_resolutions (position_id, voting_mode, section_id, winner_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$pos_id, $voting_mode, $section_id, $win_id]);
    header("Location: results?msg=tie_resolved");
    exit();
}

// Handle the Official Proclamation Unlock (Admin ONLY)
if (isset($_POST['official_proclaim']) && $is_admin) {
    $pdo->query("UPDATE settings SET is_proclaimed = 1, voting_status = 0 WHERE id = 1");
    header("Location: results?msg=proclaimed"); 
    exit();
}

// Fetch Settings
$settings = $pdo->query("SELECT voting_status, is_proclaimed, voting_mode FROM settings WHERE id = 1")->fetch();
$voting_status = $settings['voting_status'];
$is_proclaimed = $settings['is_proclaimed'];
$current_system_mode = $settings['voting_mode'] ?? 'room-vote';

// ALIGNED: Custom Sorting from Higher to Lower position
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
        WHEN description LIKE '%Grade 7%' THEN 9
        WHEN description LIKE '%Grade 8%' THEN 10
        WHEN description LIKE '%Grade 9%' THEN 11
        WHEN description LIKE '%Grade 10%' THEN 12
        WHEN description LIKE '%Grade 11%' THEN 13
        WHEN description LIKE '%Grade 12%' THEN 14
        ELSE 15
    END ASC")->fetchAll();

// Total Participation logic
if ($is_teacher) {
    // Teachers: Count unique voters from THEIR section for Room Vote
    $voter_count_stmt = $pdo->prepare("SELECT COUNT(DISTINCT voter_id) FROM votes v JOIN enrollments e ON v.voter_enrollment_id = e.enrollment_id WHERE v.voting_mode = 'room-vote' AND e.section_id = ?");
    $voter_count_stmt->execute([$section_id]);
} else {
    // Admins: Count unique voters for Official Ballot
    $voter_count_stmt = $pdo->prepare("SELECT COUNT(DISTINCT voter_id) FROM votes WHERE voting_mode = 'selected-vote'");
    $voter_count_stmt->execute();
}
$total_voters_finished = $voter_count_stmt->fetchColumn();

// Fetch ties specifically for this mode and section
$res_stmt = $pdo->prepare("SELECT position_id, winner_id FROM tied_resolutions WHERE voting_mode = ? AND section_id = ?");
$res_stmt->execute([$voting_mode, $section_id]);
$resolutions = $res_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$overall_winners = [];
$report_view = isset($_GET['view']) && $_GET['view'] === 'report';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title>Election Tally | FIX-IT VOTE PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root { --sidebar-bg: #1e293b; --accent: #3b82f6; }
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; overflow-x: hidden; }
        
        <?php if(!$report_view): ?>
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
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); min-height: 100vh; transition: all 0.3s; }
        <?php else: ?>
        .sidebar { display: none; }
        .main-content { padding: 40px; max-width: 1000px; margin: auto; background: white; min-height: 100vh; box-shadow: 0 0 50px rgba(0,0,0,0.1); }
        @media print { .no-print { display: none !important; } body { background: white; } .main-content { box-shadow: none; padding: 0; margin: 0; width: 100%; max-width: 100%; } }
        <?php endif; ?>

        .status-header { background: #fff; border-radius: 16px; padding: 25px; margin-bottom: 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); }
        .results-table { background: white; border-radius: 16px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: none; }
        .table thead th { background-color: #f1f5f9; text-transform: uppercase; font-size: 0.7rem; color: #64748b; padding: 15px; }
        .candidate-img { width: 45px; height: 45px; object-fit: cover; border-radius: 12px; border: 2px solid #e2e8f0; }
        .progress { height: 8px; border-radius: 10px; background-color: #f1f5f9; margin-top: 8px; }
        
        .group-row-header { background-color: #f8fafc !important; font-size: 0.7rem; font-weight: 800; color: #3b82f6; text-transform: uppercase; letter-spacing: 1px; border-top: 2px solid #eef2f7; }

        .winner-tag { font-size: 0.6rem; color: #16a34a; background: #dcfce7; padding: 3px 10px; border-radius: 20px; font-weight: 800; text-transform: uppercase; }
        .leading-tag { font-size: 0.6rem; color: #2563eb; background: #dbeafe; padding: 3px 10px; border-radius: 20px; font-weight: 800; text-transform: uppercase; }
        .tie-tag { font-size: 0.6rem; color: #9a3412; background: #ffedd5; padding: 3px 10px; border-radius: 20px; font-weight: 800; text-transform: uppercase; }
        .grayscale { filter: grayscale(1); opacity: 0.6; }

        .mobile-header { display: none; position: sticky; top: 0; z-index: 1050; }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; width: 100%; padding: 20px; }
            .mobile-header { display: flex !important; }
        }
    </style>
</head>
<body class="bg-light">

<?php if(!$report_view): ?>
    <div class="mobile-header bg-dark text-white p-3 justify-content-between align-items-center shadow-sm">
        <div class="d-flex align-items-center">
            <div class="bg-primary rounded-2 p-1 me-2"><i class="bi bi-tools text-white fs-6"></i></div>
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
                <a class="nav-link active" href="results"><i class="bi bi-bar-chart-fill me-3"></i>Live Results</a>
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

                    <a class="nav-link active" href="results"><i class="bi bi-bar-chart-fill me-3"></i>Live Results</a>
                    <a class="nav-link" href="voter_logs"><i class="bi bi-journal-text me-3"></i>Voter Logs</a> 
                    <a class="nav-link" href="winners_proclamation"><i class="bi bi-megaphone-fill me-3"></i>Proclamation</a>
                    <hr class="my-4 opacity-25"/>
                    <a class="nav-link text-danger fw-bold" href="../logout"><i class="bi bi-box-arrow-left me-3"></i>Sign Out</a>
                </nav>
            </div>
        </div>
<?php endif; ?>

<div class="main-content">
    <div class="status-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <?php if($report_view): ?>
                <div class="mb-3">
                    <h4 class="fw-bold text-primary mb-0">FIX-IT VOTE PRO</h4>
                    <span class="text-muted small">Official Election Summary Report</span>
                </div>
            <?php endif; ?>
            <h2 class="fw-bold text-dark mb-1"><?php echo $report_view ? "Final Result Summary" : "Live Election Tally"; ?></h2>
            <p class="text-muted mb-0">
                <?php if ($is_teacher): ?>
                    <span class="badge bg-info text-dark me-2">OPEN ASSEMBLY</span>
                    Section: <span class="fw-bold text-dark me-2"><?php 
                        $sec_name = $pdo->query("SELECT section_name FROM sections WHERE section_id = $section_id")->fetchColumn();
                        echo htmlspecialchars($sec_name ?: 'N/A');
                    ?></span>
                <?php else: ?>
                    <span class="badge bg-success text-white me-2">OFFICIAL BALLOT</span>
                <?php endif; ?>
                Participation: <span class="fw-bold text-dark"><?php echo $total_voters_finished; ?></span> Voters
                <?php if (!$is_teacher && $current_system_mode !== 'selected-vote'): ?>
                <span class="badge bg-warning text-dark ms-2" title="System is currently in Open Assembly mode, but these results are for Official Ballot only."><i class="bi bi-exclamation-triangle-fill me-1"></i>Official Ballot Mode Inactive</span>
                <?php endif; ?>
            </p>
        </div>
        <div class="text-md-end no-print">
            <div class="d-flex gap-2 justify-content-md-end mb-2">
                <?php if($report_view): ?>
                    <a href="results" class="btn btn-outline-secondary btn-sm rounded-pill px-3">Back</a>
                    <button onclick="window.print()" class="btn btn-primary btn-sm rounded-pill px-3">Print Report</button>
                <?php else: ?>
                    <a href="?view=report" class="btn btn-dark btn-sm rounded-pill px-3">Generate Report</a>
                <?php endif; ?>
            </div>
            <span class="badge <?php echo $voting_status ? 'bg-primary' : 'bg-danger'; ?> px-4 py-2 rounded-pill shadow-sm">
                POLLS <?php echo $voting_status ? 'ONGOING' : 'CLOSED'; ?>
            </span>
        </div>
    </div>

    <div class="results-table <?php echo $report_view ? 'border' : ''; ?>">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4" style="min-width: 180px;">Position</th>
                        <th style="min-width: 250px;">Candidate Detail</th>
                        <th class="text-center" style="width: 100px;">Votes</th>
                        <?php if(!$report_view): ?><th class="text-center" style="width: 100px;">Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $has_group_header = false;
                    foreach ($positions as $pos): 
                        if (!$has_group_header && stripos($pos['description'], 'Grade Level Representative') !== false):
                            $has_group_header = true;
                    ?>
                        <tr>
                            <td colspan="<?php echo $report_view ? '3' : '4'; ?>" class="group-row-header ps-4 py-2">
                                Grade Level Representatives
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php
                        if ($is_admin) {
                            // ADMIN: Official Ballot Tally
                            $tally_stmt = $pdo->prepare("SELECT u.id, u.full_name, u.photo, sec.section_name as section, COUNT(v.vote_id) as vote_count FROM users u JOIN students s ON u.id = s.user_id JOIN candidates c ON s.student_id = c.student_id LEFT JOIN enrollments e ON s.student_id = e.student_id LEFT JOIN sections sec ON e.section_id = sec.section_id LEFT JOIN votes v ON c.candidate_id = v.candidate_id AND v.is_abstain = 0 AND v.voting_mode = 'selected-vote' AND v.position_id = ? WHERE c.position_id = ? GROUP BY u.id ORDER BY vote_count DESC");
                            $tally_stmt->execute([$pos['id'], $pos['id']]);
                        } else {
                            // TEACHER: Open Assembly Tally (Filtered by Teacher's Section)
                            $tally_stmt = $pdo->prepare("
                                SELECT u.id, u.full_name, u.photo, sec.section_name as section, COUNT(v.vote_id) as vote_count 
                                FROM votes v 
                                JOIN students s ON v.candidate_id = s.student_id 
                                JOIN users u ON s.user_id = u.id 
                                LEFT JOIN enrollments e ON s.student_id = e.student_id 
                                LEFT JOIN sections sec ON e.section_id = sec.section_id 
                                WHERE v.position_id = ? 
                                  AND v.is_abstain = 0 
                                  AND v.voting_mode = 'room-vote' 
                                  AND e.section_id = ?
                                GROUP BY u.id 
                                ORDER BY vote_count DESC");
                            $tally_stmt->execute([$pos['id'], $section_id]);
                        }
                        $results = $tally_stmt->fetchAll();

                        $max_seats = (int)$pos['max_vote'];
                        $forced_winner_id = $resolutions[$pos['id']] ?? null;
                        
                        $eligible_results = array_filter($results, fn($r) => !in_array($r['id'], $overall_winners));
                        $vote_values = array_column($eligible_results, 'vote_count');
                        $threshold_vote = $vote_values[$max_seats - 1] ?? -1;
                        
                        $tied_ids_at_threshold = array_filter($eligible_results, fn($er) => $er['vote_count'] == $threshold_vote && $threshold_vote > 0);
                        $is_tie_at_threshold = (count($tied_ids_at_threshold) > ($max_seats - (array_search($threshold_vote, $vote_values) ?: 0)));
                        
                        $seats_filled = 0;

                        if (count($results) > 0): 
                            foreach ($results as $index => $res): 
                                $v_count = (int)$res['vote_count'];
                                $is_forced = ($res['id'] == $forced_winner_id);
                                $already_won_higher = in_array($res['id'], $overall_winners);
                                $status_label = "";
                                $can_be_elected = false;

                                if ($v_count > 0) {
                                    if ($already_won_higher) { $status_label = '<span class="badge bg-secondary text-white-50" style="font-size:0.55rem;">WON HIGHER</span>'; }
                                    elseif ($is_forced) { $status_label = ($voting_status == 1) ? '<span class="leading-tag">LEADING</span>' : '<span class="winner-tag">ELECTED</span>'; $can_be_elected = true; }
                                    elseif ($v_count === $threshold_vote && $is_tie_at_threshold) {
                                        $status_label = ($forced_winner_id !== null) ? '<span class="text-muted small">RANKED LOWER</span>' : '<span class="tie-tag">TIE</span>';
                                    }
                                    elseif ($seats_filled < $max_seats && !$already_won_higher && !$is_tie_at_threshold) {
                                        $status_label = ($voting_status == 1) ? '<span class="leading-tag">LEADING</span>' : '<span class="winner-tag">ELECTED</span>'; $can_be_elected = true;
                                    }
                                }

                                if ($can_be_elected) { $overall_winners[] = $res['id']; $seats_filled++; }
                                
                                // SYNCHRONIZED AVATAR LOGIC (Matches voters.php)
                                $img_file = $res['photo'];
                                if (!empty($img_file) && file_exists("../assets/img/candidates/" . $img_file)) {
                                    $display_img = "../assets/img/candidates/" . $img_file;
                                } else {
                                    $avatar_num = ($res['id'] % 3) + 1;
                                    $display_img = "../assets/img/candidates/avatar" . $avatar_num . ".png";
                                }
                            ?>
                            <tr>
                                <?php if ($index === 0): ?>
                                    <td rowspan="<?php echo count($results); ?>" class="fw-bold border-end bg-light ps-4">
                                        <?php echo htmlspecialchars(cleanName($pos['description'])); ?>
                                        <div class="small text-muted fw-normal">Seats: <?php echo $max_seats; ?></div>
                                    </td>
                                <?php endif; ?>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <?php if(!$report_view): ?>
                                        <img src="<?= $display_img; ?>" 
                                             class="candidate-img <?php echo $already_won_higher ? 'grayscale' : ''; ?>" 
                                             onerror="this.src='../assets/img/candidates/avatar1.png'">
                                        <?php endif; ?>
                                        <div class="flex-grow-1">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="fw-bold <?php echo $already_won_higher ? 'text-muted' : 'text-dark'; ?>"><?php echo htmlspecialchars(cleanName($res['full_name'])); ?></span>
                                                <div><?php echo $status_label; ?></div>
                                            </div>
                                            <?php if(!$report_view): ?>
                                            <div class="progress"><div class="progress-bar <?php echo $can_be_elected ? 'bg-primary' : 'bg-secondary opacity-50'; ?>" style="width: <?php echo ($total_voters_finished > 0) ? ($v_count / $total_voters_finished * 100) : 0; ?>%"></div></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center fw-bold"><?php echo $v_count; ?></td>
                                <?php if(!$report_view): ?>
                                 <td class="text-center">
                                    <?php if (($is_admin || $is_teacher) && $is_tie_at_threshold && $v_count === $threshold_vote && !$voting_status && !$already_won_higher && !$is_forced): ?>
                                        <form method="POST">
                                            <input type="hidden" name="position_id" value="<?php echo $pos['id']; ?>"><input type="hidden" name="winner_id" value="<?php echo $res['id']; ?>">
                                            <button type="submit" name="force_winner" class="btn btn-sm btn-outline-primary rounded-pill py-1 px-2" style="font-size: 0.6rem;">FIX TIE</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php if(!$report_view && !$voting_status): ?>
<div class="mt-5 mb-5 p-4 bg-white rounded-4 shadow-sm border text-center no-print">
    <h5 class="fw-bold mb-3">Official Proclamation</h5>
    <?php if ($is_proclaimed): ?>
        <p class="text-muted small mb-4">Election finalized. This result is now permanent.</p>
        <a href="winners_proclamation" target="_blank" class="btn btn-primary rounded-pill px-5 fw-bold shadow-sm">VIEW PROCLAMATION</a>
    <?php elseif ($is_admin): ?>
        <form method="POST" onsubmit="return confirm('Officially release results? This will lock the system permanently.');">
            <button type="submit" name="official_proclaim" class="btn btn-success rounded-pill px-5 fw-bold shadow-sm">UNLOCK & PROCLAIM</button>
        </form>
    <?php else: ?>
        <p class="text-muted small">Awaiting Administrator to release the official results.</p>
    <?php endif; ?>
</div>
<?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const isPollsClosed = <?php echo $voting_status ? 'false' : 'true'; ?>;
    
    // Live Polling
    async function updateTally() {
        if (isPollsClosed) return;
        
        try {
            const response = await fetch('api/tally.php');
            const data = await response.json();
            
            if (data.tally) {
                // Update total voters and percentages without full reload
                document.querySelectorAll('.progress-bar').forEach(bar => {
                    // Logic to find the right candidate's bar would go here
                    // For now, let's keep it simple and just do a smooth update if we have IDs
                });
                
                // Optional: If you want a full table replacement without flicker
                // fetch current page and swap Tally table content
            }
        } catch (e) {
            console.error("Live update failed", e);
        }
    }

    if (!isPollsClosed) {
        setInterval(updateTally, 10000); // Update every 10 seconds
    }
</script>
</body>
</html>
