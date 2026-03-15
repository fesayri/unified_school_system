<?php
session_start();
require_once '../includes/db_connect.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit();
}
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['admin_id'] = $_SESSION['user_id'];
}

$voting_mode = $pdo->query("SELECT voting_mode FROM settings WHERE id = 1")->fetchColumn();

$msg = "";

// 2. Add New Position
if (isset($_POST['add_position'])) {
    $description = trim($_POST['description']);
    $max_vote = (int)$_POST['max_vote'];

    if (!empty($description)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO positions (description, max_vote) VALUES (?, ?)");
            $stmt->execute([$description, $max_vote]);
            $msg = "<div class='alert alert-success border-0 shadow-sm small py-2'><i class='bi bi-check-circle me-2'></i>Position added successfully!</div>";
        } catch (PDOException $e) {
            $msg = "<div class='alert alert-danger border-0 shadow-sm small py-2'>Error: " . $e->getMessage() . "</div>";
        }
    }
}

// 3. Delete Position
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM positions WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: positions?msg=deleted");
    exit();
}

// 4. Fetch all positions - Sorted by Custom Hierarchy (President down to Grade 12)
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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Positions | FIX-IT VOTE PRO</title>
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
        
        .card { border: none; border-radius: 12px; transition: transform 0.2s; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .table thead th { background-color: #f1f5f9; text-transform: uppercase; font-size: 0.75rem; color: #64748b; border: none; padding: 15px; }
        .table td { padding: 15px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        
        /* Group Header Styling */
        .group-header { background-color: #f8fafc !important; font-size: 0.65rem; font-weight: 800; color: #3b82f6; text-transform: uppercase; letter-spacing: 1px; }

        .form-control { border-radius: 10px; padding: 10px 15px; border: 1px solid #e2e8f0; }
        .form-control:focus { box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1); border-color: var(--accent); }

        /* Mobile Adjustments */
        .mobile-header { display: none; position: sticky; top: 0; z-index: 1050; }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; width: 100%; padding: 20px; }
            .mobile-header { display: flex !important; }
        }
    </style>
</head>
<body>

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
                <a class="nav-link active" href="positions"><i class="bi bi-list-task me-3"></i>Positions</a>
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
                    <a class="nav-link active" href="positions"><i class="bi bi-list-task me-3"></i>Positions</a>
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
            <div class="mb-5">
                <h2 class="fw-bold text-dark mb-1">Manage Election Positions</h2>
                <p class="text-muted mb-0">Powered by <span class="text-primary fw-bold">FIX-IT</span> Digital Solutions</p>
            </div>

            <?php echo $msg; ?>
            <?php if(isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
                <div class='alert alert-info border-0 shadow-sm py-2 small'><i class='bi bi-trash me-2'></i>Position deleted successfully.</div>
            <?php endif; ?>

            <div class="row g-4">
                <div class="col-12 col-xl-4">
                    <div class="card p-4 h-100">
                        <h5 class="fw-bold mb-4">Add New Position</h5>
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-muted text-uppercase">Position Title</label>
                                <input type="text" name="description" class="form-control" placeholder="e.g. Secretary" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label small fw-bold text-muted text-uppercase">Max Votes Allowed</label>
                                <input type="number" name="max_vote" class="form-control" value="1" min="1" required>
                                <div class="form-text small mt-2">Max candidates a voter can select for this role.</div>
                            </div>
                            <button type="submit" name="add_position" class="btn btn-primary w-100 shadow-sm">
                                <i class="bi bi-plus-lg me-2"></i>Save Position
                            </button>
                        </form>
                    </div>
                </div>

                <div class="col-12 col-xl-8">
                    <div class="card overflow-hidden h-100">
                        <div class="card-header bg-white p-4 border-0">
                            <h5 class="fw-bold m-0">Existing Organizational Roles</h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-4">Position Description</th>
                                        <th class="text-center">Vote Limit</th>
                                        <th class="text-end pe-4">Options</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $has_group_header = false;
                                    foreach ($positions as $p): 
                                        // Logic to inject the Grade Level Group Header
                                        if (!$has_group_header && stripos($p['description'], 'Representative') !== false):
                                            $has_group_header = true;
                                    ?>
                                        <tr>
                                            <td colspan="3" class="group-header ps-4 py-2">Grade Level Representatives</td>
                                        </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold text-dark"><?php echo htmlspecialchars($p['description']); ?></div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                                                <?php echo $p['max_vote']; ?> Vote(s)
                                            </span>
                                        </td>
                                        <td class="text-end pe-4">
                                            <a href="?delete=<?php echo $p['id']; ?>" 
                                               class="btn btn-sm btn-outline-danger border-0 rounded-circle" 
                                               onclick="return confirm('Are you sure? This will remove all candidates associated with this position.')">
                                                <i class="bi bi-trash3-fill"></i>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if(empty($positions)): ?>
                                        <tr><td colspan="3" class="text-center py-5 text-muted small">No positions created yet.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
