<?php
session_start();
require_once '../includes/db_connect.php';

// Security: Only Admins allowed
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit();
}
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['admin_id'] = $_SESSION['user_id'];
}

$voting_mode = $pdo->query("SELECT voting_mode FROM settings WHERE id = 1")->fetchColumn();

if (isset($_POST['confirm_reset'])) {
    try {
        $pdo->beginTransaction();

        // 1. Delete all records from the votes table
        $pdo->query("DELETE FROM votes");

        // 2. Reset the 'voted' flag for all students to 0
        $pdo->query("UPDATE users SET voted = 0 WHERE role = 'student'");

        $pdo->commit();
        $msg = "Election has been successfully reset. All students can now vote again.";
    } catch (Exception $e) {
        $pdo->rollBack();
        $msg = "Error resetting election: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Election | Admin</title>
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

        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); min-height: 100vh; transition: 0.3s; }
        .card { border: none; border-radius: 12px; transition: transform 0.2s; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }

        /* Mobile Adjustments */
        .mobile-header { display: none; position: sticky; top: 0; z-index: 1050; }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; width: 100%; padding: 20px; }
            .mobile-header { display: flex !important; }
        }
    </style>
</head>
<body class="bg-light">

    <div class="mobile-header bg-dark text-white p-3 justify-content-between align-items-center shadow-sm d-lg-none" style="display:flex;">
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
                <a class="nav-link" href="dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Dashboard</a>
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
                    <a class="nav-link" href="dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Dashboard</a>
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

        <div class="main-content d-flex align-items-center">
            <div class="container">
                <div class="card shadow-sm mx-auto p-4" style="max-width: 500px;">
                    <div class="card-body text-center">
                <h3 class="text-danger fw-bold">Reset Election Data?</h3>
                <p class="text-muted mt-3">This action will permanently delete all cast votes and allow every registered student to vote again. This cannot be undone.</p>
                
                <?php if(isset($msg)): ?>
                    <div class="alert alert-info"><?php echo $msg; ?></div>
                    <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
                <?php else: ?>
                    <form method="POST">
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" name="confirm_reset" class="btn btn-danger btn-lg" onclick="return confirm('Are you absolutely sure?')">YES, RESET EVERYTHING</button>
                            <a href="dashboard.php" class="btn btn-light">Cancel</a>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
