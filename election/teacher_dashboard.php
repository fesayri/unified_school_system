<?php
session_start();
require_once 'includes/db_connect.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: ../login?error=unauthorized");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get Teacher name independently (for navbar even if no sections)
$stmt_name = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
$stmt_name->execute([$user_id]);
$teacher_name = $stmt_name->fetchColumn() ?: 'Teacher';

// 2. Fetch Global Settings
$settings = $pdo->query("SELECT voting_status, voting_mode FROM settings WHERE id = 1")->fetch();
$global_voting_status = $settings['voting_status'];
$voting_mode = $settings['voting_mode'] ?? 'room-vote';

// 3. Get Section(s) for the logged-in teacher with participation stats
// STRICT: Teacher dashboard always counts Open Assembly (room-vote) participation
$stmt = $pdo->prepare("
    SELECT s.section_id, s.section_name, s.voting_status,
    (SELECT COUNT(*) FROM enrollments e WHERE e.section_id = s.section_id) as total_students,
    (SELECT COUNT(DISTINCT v.voter_id) FROM votes v 
     JOIN enrollments e_sub ON v.voter_enrollment_id = e_sub.enrollment_id 
     WHERE e_sub.section_id = s.section_id AND v.voting_mode = 'room-vote') as voted_students
    FROM sections s
    JOIN teachers t ON s.adviser_id = t.teacher_id
    WHERE t.user_id = ?
");
$stmt->execute([$user_id]);
$sections = $stmt->fetchAll();

// 4. Handle Voting Status Toggle (Teacher Request)
if (isset($_POST['toggle_voting'])) {
    $section_id = $_POST['section_id'];
    $new_status = $_POST['status'];
    
    // Verify teacher owns this section
    $check = $pdo->prepare("SELECT 1 FROM sections WHERE section_id = ? AND adviser_id = (SELECT teacher_id FROM teachers WHERE user_id = ?)");
    $check->execute([$section_id, $user_id]);
    
    if ($check->fetch()) {
        $update = $pdo->prepare("UPDATE sections SET voting_status = ? WHERE section_id = ?");
        $update->execute([$new_status, $section_id]);
        
        $msg_text = "";
        if ($new_status == 2) $msg_text = "Voting request sent to Admin for approval.";
        elseif ($new_status == 1) $msg_text = "Voting is now LIVE for your section.";
        else $msg_text = "Voting session closed.";
        
        $_SESSION['msg'] = $msg_text;
        header("Location: teacher_dashboard");
        exit();
    }
}

// 5. Handle Section Reset (Teacher Action)
if (isset($_POST['reset_section'])) {
    $section_id = $_POST['section_id'];
    
    // Verify teacher owns this section
    $check = $pdo->prepare("SELECT 1 FROM sections WHERE section_id = ? AND adviser_id = (SELECT teacher_id FROM teachers WHERE user_id = ?)");
    $check->execute([$section_id, $user_id]);
    
    if ($check->fetch()) {
        try {
            $pdo->beginTransaction();
            
            // STRICT: Teacher dashboard reset always targets Open Assembly (room-vote)
            $target_mode = 'room-vote';

            // 1. Clear votes for this section (using subquery to ensure matching user_ids)
            $reset_stmt = $pdo->prepare("
                DELETE FROM votes 
                WHERE voting_mode = ? 
                AND voter_id IN (
                    SELECT s.user_id 
                    FROM students s 
                    JOIN enrollments e ON s.student_id = e.student_id 
                    WHERE e.section_id = ?
                )
            ");
            $reset_stmt->execute([$target_mode, $section_id]);
            $count = $reset_stmt->rowCount();
            
            // 2. Clear tie resolutions for this section and mode
            $reset_ties = $pdo->prepare("DELETE FROM tied_resolutions WHERE section_id = ? AND voting_mode = ?");
            $reset_ties->execute([$section_id, $target_mode]);
            
            // 3. Clear global voted flag for users in this section (Consistency)
            $reset_users = $pdo->prepare("
                UPDATE users u
                JOIN students s ON u.id = s.user_id
                JOIN enrollments e ON s.student_id = e.student_id
                SET u.voted = 0
                WHERE e.section_id = ?
            ");
            $reset_users->execute([$section_id]);
            
            $pdo->commit();
            $_SESSION['msg'] = "Reset successful! Cleared all OPEN ASSEMBLY votes for this section. Students can now vote again.";
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = "Error resetting section: " . $e->getMessage();
        }
        header("Location: teacher_dashboard");
        exit();
    }
}

$msg = $_SESSION['msg'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['msg'], $_SESSION['error']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Panel | FIX-IT VOTE PRO</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { 
            --sidebar-bg: #1e293b; 
            --accent: #3b82f6; 
            --bg: #f8fafc;
            --radius: 16px;
        }
        body { background: var(--bg); color: #0f172a; font-family: 'Inter', sans-serif; overflow-x: hidden; }
        
        /* Sidebar Styles */
        .sidebar { 
            height: 100vh; width: 260px; background: var(--sidebar-bg); color: white; 
            position: fixed; top: 0; left: 0; z-index: 1040; transition: all 0.3s; 
        }
        .sidebar .nav-link { color: #94a3b8; padding: 12px 20px; text-decoration: none; display: flex; align-items: center; transition: 0.3s; font-size: 0.95rem; }
        .sidebar .nav-link:hover { color: white; background: rgba(255,255,255,0.1); border-radius: 8px; }
        .sidebar .nav-link.active { background: var(--accent); color: white; border-radius: 8px; }
        .sidebar-section-title { font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; color: #64748b; margin: 20px 0 10px 20px; text-transform: uppercase; }
        
        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); min-height: 100vh; transition: all 0.3s; }
        
        .dashboard-card { background: #fff; border-radius: var(--radius); border: 1px solid #e2e8f0; box-shadow: 0 4px 20px rgba(0,0,0,0.03); padding: 2rem; }
        .section-item { padding: 1.5rem; border: 1px solid #e2e8f0; border-radius: 12px; margin-bottom: 1rem; display: flex; justify-content: space-between; align-items: center; transition: all 0.2s; background: white; }
        .section-item:hover { border-color: var(--accent); transform: translateY(-2px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); }
        .status-badge { padding: 0.5rem 1rem; border-radius: 50px; font-weight: 700; font-size: 0.75rem; }
        .status-open { background: #dcfce7; color: #166534; }
        .status-closed { background: #fee2e2; color: #991b1b; }
        .status-pending { background: #fef3c7; color: #92400e; }

        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; width: 100%; padding: 20px; }
            .mobile-header { display: flex !important; }
        }
        .mobile-header { display: none; position: sticky; top: 0; z-index: 1050; }
    </style>
</head>
<body>

<div class="mobile-header bg-dark text-white p-3 justify-content-between align-items-center shadow-sm">
    <div class="d-flex align-items-center">
        <div class="bg-primary rounded-2 p-1 me-2"><i class="bi bi-shield-lock-fill text-white fs-6"></i></div>
        <h5 class="mb-0 fw-bold">FIX-IT <span class="text-primary">VOTE</span></h5>
    </div>
    <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
        <i class="bi bi-list fs-5"></i>
    </button>
</div>

<div class="d-flex">
    <!-- Sidebar -->
    <div class="sidebar p-3 shadow text-start d-none d-lg-block">
        <div class="mb-5 px-2 pt-3">
            <div class="d-flex align-items-center mb-1">
                <div class="bg-primary rounded-3 p-2 me-2 shadow-sm">
                    <i class="bi bi-shield-lock-fill text-white fs-5"></i>
                </div>
                <h4 class="fw-bold tracking-tight text-white mb-0">TEACHER <span class="text-primary">HUB</span></h4>
            </div>
            <div class="ps-5">
                <span class="badge bg-black text-white-50 border border-secondary" style="font-size: 0.6rem; letter-spacing: 1px;">SYSTEM PRO v2.0</span>
            </div>
        </div>

        <nav class="nav flex-column gap-1">
            <div class="sidebar-section-title">Management</div>
            <a class="nav-link active" href="teacher_dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Voting Status</a>
            
            <div class="sidebar-section-title">Reports</div>
            <a class="nav-link" href="admin/results"><i class="bi bi-bar-chart-fill me-3"></i>Live Results</a>
            <a class="nav-link" href="admin/voter_logs"><i class="bi bi-journal-text me-3"></i>Voter Logs</a> 
            <a class="nav-link" href="admin/winners_proclamation"><i class="bi bi-megaphone-fill me-3"></i>Proclamation</a>
            
            <hr class="my-4 opacity-25"/>
            <div class="px-3 mb-3">
                <small class="text-white-50 d-block">Logged in as:</small>
                <div class="fw-bold text-white small mt-1"><?php echo htmlspecialchars($teacher_name); ?></div>
            </div>
            <a class="nav-link text-danger fw-bold" href="../logout"><i class="bi bi-box-arrow-left me-3"></i>Sign Out</a>
        </nav>
    </div>

    <!-- Mobile Offcanvas -->
    <div class="offcanvas offcanvas-start bg-dark text-white" tabindex="-1" id="sidebarOffcanvas" style="width: 280px; --bs-offcanvas-bg: var(--sidebar-bg);">
        <div class="offcanvas-header border-bottom border-secondary">
            <h5 class="offcanvas-title fw-bold">MENU</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body p-3">
            <nav class="nav flex-column gap-1">
                <a class="nav-link active" href="teacher_dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Voting Status</a>
                <a class="nav-link" href="admin/results"><i class="bi bi-bar-chart-fill me-3"></i>Live Results</a>
                <a class="nav-link" href="admin/voter_logs"><i class="bi bi-journal-text me-3"></i>Voter Logs</a>
                <a class="nav-link" href="admin/winners_proclamation"><i class="bi bi-megaphone-fill me-3"></i>Proclamation</a>
                <hr class="my-4 opacity-25"/>
                <a class="nav-link text-danger fw-bold" href="../logout"><i class="bi bi-box-arrow-left me-3"></i>Sign Out</a>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <div class="mb-4 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="fw-bold text-dark mb-1">Section Control</h2>
                <p class="text-muted mb-0">Manage voting access for your assigned sections.</p>
            </div>
            <div class="text-end">
                <span class="badge <?php echo $global_voting_status ? 'bg-primary' : 'bg-danger'; ?> px-4 py-2 rounded-pill shadow-sm">
                    POLLS <?php echo $global_voting_status ? 'ONGOING' : 'CLOSED'; ?>
                </span>
                <div class="small text-muted mt-1">Mode: <?php echo strtoupper(str_replace('-', ' ', $voting_mode)); ?></div>
            </div>
        </div>

        <div class="dashboard-card">
            <?php if($msg): ?>
                <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 mb-4 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <?php echo $msg; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 mb-4 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if (empty($sections)): ?>
                <div class="text-center p-5">
                    <i class="bi bi-info-circle text-muted" style="font-size: 3rem;"></i>
                    <p class="mt-3 text-muted">You are not assigned to any section as an adviser.</p>
                </div>
            <?php else: ?>
                <div class="sections-list">
                    <?php foreach ($sections as $section): 
                        $status = (int)$section['voting_status'];
                        $status_class = 'status-closed';
                        $status_text = 'CLOSED';
                        
                        if ($status === 1) {
                            $status_class = 'status-open';
                            $status_text = 'LIVE / OPEN';
                        } elseif ($status === 2) {
                            $status_class = 'status-pending';
                            $status_text = 'PENDING APPROVAL';
                        }
                    ?>
                        <div class="section-item">
                            <div>
                                <h5 class="fw-bold mb-1"><?php echo htmlspecialchars($section['section_name']); ?></h5>
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge bg-light text-dark border rounded-pill" style="font-size: 0.65rem;">
                                        <i class="bi bi-people-fill me-1"></i> <?php echo $section['total_students']; ?> Total
                                    </span>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border-primary border-opacity-25 rounded-pill" style="font-size: 0.65rem;">
                                        <i class="bi bi-check-circle-fill me-1"></i> <?php echo $section['voted_students']; ?> Done
                                    </span>
                                    <span class="badge bg-warning bg-opacity-10 text-warning border-warning border-opacity-25 rounded-pill" style="font-size: 0.65rem;">
                                        <i class="bi bi-clock-history me-1"></i> <?php echo ($section['total_students'] - $section['voted_students']); ?> Pending
                                    </span>
                                </div>
                                <p class="text-muted small mb-0">Control the voting window for this classroom.</p>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="status-badge <?php echo $status_class; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                                
                                <div class="d-flex gap-2">
                                    <form method="POST">
                                        <input type="hidden" name="section_id" value="<?php echo $section['section_id']; ?>">
                                        <?php if ($status === 0): ?>
                                            <input type="hidden" name="status" value="2">
                                            <button type="submit" name="toggle_voting" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                                                <i class="bi bi-send-fill me-2"></i> REQUEST TO OPEN
                                            </button>
                                        <?php elseif ($status === 2): ?>
                                            <button type="button" class="btn btn-outline-secondary rounded-pill px-4 fw-bold" disabled>
                                                <i class="bi bi-hourglass-split me-2"></i> AWAITING ADMIN
                                            </button>
                                            <input type="hidden" name="status" value="0">
                                            <button type="submit" name="toggle_voting" class="btn btn-link text-danger btn-sm text-decoration-none">Cancel Request</button>
                                        <?php else: ?>
                                            <input type="hidden" name="status" value="0">
                                            <button type="submit" name="toggle_voting" class="btn btn-danger rounded-pill px-4 fw-bold shadow-sm">
                                                CLOSE VOTING
                                            </button>
                                        <?php endif; ?>
                                    </form>

                                    <!-- Reset Action -->
                                    <form method="POST" onsubmit="return confirm('WARNING: This will permanently delete all votes cast by students in THIS section for OPEN ASSEMBLY. This cannot be undone. Proceed?')">
                                        <input type="hidden" name="section_id" value="<?php echo $section['section_id']; ?>">
                                        <button type="submit" name="reset_section" class="btn btn-outline-danger rounded-circle p-2" title="Reset Section Data">
                                            <i class="bi bi-arrow-counterclockwise"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="mt-5 pt-4 border-top">
                <div class="alert alert-warning border-0 rounded-4 py-3 bg-light shadow-sm">
                    <h6 class="fw-bold text-dark"><i class="bi bi-info-circle-fill me-2 text-primary"></i> Operating Guide:</h6>
                    <div class="row mt-3">
                        <div class="col-md-6 mb-3 mb-md-0">
                            <div class="d-flex gap-3">
                                <div class="bg-white rounded-circle p-2 shadow-sm d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">1</div>
                                <div>
                                    <p class="small mb-0 mt-2">Ensure students from your section are present and the Room Vote mode is officially preferred.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex gap-3">
                                <div class="bg-white rounded-circle p-2 shadow-sm d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">2</div>
                                <div>
                                    <p class="small mb-0 mt-2">Initiate request. Once Admin approves, voting will be unlocked for your students.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
