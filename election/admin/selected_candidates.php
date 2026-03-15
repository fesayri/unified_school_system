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

// 1. Handle Position Assignment Logic
if (isset($_POST['assign_position'])) {
    $voter_id = $_POST['voter_id'];
    $position_id = (int)$_POST['position_id']; 

    if ($position_id === 0) {
        // Remove qualification in users table
        $stmt = $pdo->prepare("UPDATE users SET is_qualified = 0, running_for_id = NULL WHERE id = ?");
        $stmt->execute([$voter_id]);
        
        // Remove from candidates table
        $del = $pdo->prepare("DELETE FROM candidates WHERE student_id = (SELECT student_id FROM students WHERE user_id = ?)");
        $del->execute([$voter_id]);
    } else {
        // Update qualification in users table
        $stmt = $pdo->prepare("UPDATE users SET is_qualified = 1, running_for_id = ? WHERE id = ?");
        $stmt->execute([$position_id, $voter_id]);
        
        // Ensure student exists in candidates table
        $s_stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id = ?");
        $s_stmt->execute([$voter_id]);
        $student_id = $s_stmt->fetchColumn();
        
        if ($student_id) {
            // Get active school year
            $sy_id = $pdo->query("SELECT school_year_id FROM school_year WHERE status = 'active' LIMIT 1")->fetchColumn();
            if (!$sy_id) $sy_id = $pdo->query("SELECT school_year_id FROM school_year ORDER BY school_year_id DESC LIMIT 1")->fetchColumn();

            // Check if already exists to preserve platform
            $check = $pdo->prepare("SELECT platform FROM candidates WHERE student_id = ?");
            $check->execute([$student_id]);
            $existing_platform = $check->fetchColumn();

            // Clear old entries for this student and position
            $pdo->prepare("DELETE FROM candidates WHERE student_id = ?")->execute([$student_id]);
            
            // Insert new entry (preserving platform)
            $ins = $pdo->prepare("INSERT INTO candidates (student_id, position_id, school_year_id, platform) VALUES (?, ?, ?, ?)");
            $ins->execute([$student_id, $position_id, $sy_id, $existing_platform]);
        }
    }
    
    // Redirect back to current page with message
    $currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    header("Location: selected_candidates?page=$currentPage&msg=position_updated");
    exit();
}

// 1.5 Handle Platform Update
if (isset($_POST['update_platform'])) {
    $voter_id = (int)$_POST['student_id'];
    $platform = trim($_POST['platform']);
    
    // Find student_id
    $s_stmt = $pdo->prepare("SELECT student_id FROM students WHERE user_id = ?");
    $s_stmt->execute([$voter_id]);
    $student_id = $s_stmt->fetchColumn();

    if ($student_id) {
        $stmt = $pdo->prepare("UPDATE candidates SET platform = ? WHERE student_id = ?");
        $stmt->execute([$platform, $student_id]);
    }
    
    $currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    header("Location: selected_candidates?page=$currentPage&msg=platform_updated");
    exit();
}

// 2. Handle Individual Reset
if (isset($_GET['reset_id'])) {
    $voter_id = $_GET['reset_id'];
    $stmt = $pdo->prepare("UPDATE users SET is_qualified = 0, running_for_id = NULL WHERE id = ?");
    $stmt->execute([$voter_id]);

    // Also remove from candidates
    $del = $pdo->prepare("DELETE FROM candidates WHERE student_id = (SELECT student_id FROM students WHERE user_id = ?)");
    $del->execute([$voter_id]);

    header("Location: selected_candidates?msg=individual_reset");
    exit();
}

// 3. Handle Global Reset Logic
if (isset($_POST['reset_all_assignments'])) {
    $pdo->query("UPDATE users SET is_qualified = 0, running_for_id = NULL WHERE role = 'student'");
    
    // Clear candidates table for active school year
    $sy_id = $pdo->query("SELECT school_year_id FROM school_year WHERE status = 'active' LIMIT 1")->fetchColumn();
    if($sy_id) {
        $stmt = $pdo->prepare("DELETE FROM candidates WHERE school_year_id = ?");
        $stmt->execute([$sy_id]);
    } else {
        $pdo->query("DELETE FROM candidates");
    }

    header("Location: selected_candidates?msg=all_reset");
    exit();
}

// ===============================
// 4. PAGINATION SETTINGS (Strict 20 Limit)
// ===============================
$limit = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Count total for pagination
$countStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'");
$totalUsers = $countStmt->fetchColumn();
$totalPages = ceil($totalUsers / $limit);

// Fetch paginated voters
$stmt = $pdo->prepare("
    SELECT u.*, c.platform, c.candidate_id 
    FROM users u 
    LEFT JOIN students s ON u.id = s.user_id 
    LEFT JOIN candidates c ON s.student_id = c.student_id 
    WHERE u.role = 'student' 
    ORDER BY u.full_name ASC 
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$candidates = $stmt->fetchAll();

// 5. Fetch all positions for the dropdown
$positions_list = $pdo->query("SELECT * FROM positions ORDER BY id ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Qualify Candidates | FIX-IT VOTE PRO</title>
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
        .card { border: none; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); background: white; overflow: hidden; }
        .table thead th { background-color: #f1f5f9; text-transform: uppercase; font-size: 0.7rem; color: #64748b; border: none; padding: 15px; }
        .table td { padding: 15px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        .avatar-img { width: 45px; height: 45px; object-fit: cover; border-radius: 12px; border: 2px solid #e2e8f0; }
        
        .search-box { background: white; border-radius: 12px; border: 1px solid #e2e8f0; padding-left: 40px; }
        .search-container { position: relative; width: 100%; max-width: 350px; }
        .search-container i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
        
        .btn-reset-voter { color: #94a3b8; transition: 0.2s; }
        .btn-reset-voter:hover { color: #ef4444; transform: rotate(-90deg); }

        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; width: 100%; padding: 20px; }
        }
    </style>
</head>
<body class="bg-light">

    <div class="mobile-header bg-dark text-white p-3 justify-content-between align-items-center shadow-sm d-lg-none" style="display:flex; position: sticky; top: 0; z-index: 1050;">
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
                <a class="nav-link active" href="selected_candidates"><i class="bi bi-person-check-fill me-3"></i>Qualify Candidates</a>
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
                    <a class="nav-link active" href="selected_candidates"><i class="bi bi-person-check-fill me-3"></i>Qualify Candidates</a>
                    <a class="nav-link" href="results"><i class="bi bi-bar-chart-fill me-3"></i>Live Results</a>
                    <a class="nav-link" href="voter_logs"><i class="bi bi-journal-text me-3"></i>Voter Logs</a> 
                    <a class="nav-link" href="winners_proclamation"><i class="bi bi-megaphone-fill me-3"></i>Proclamation</a>
                    <hr class="my-4 opacity-25"/>
                    <a class="nav-link text-danger fw-bold" href="../logout"><i class="bi bi-box-arrow-left me-3"></i>Sign Out</a>
                </nav>
            </div>
        </div>

        <div class="main-content">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-5">
                <div>
                    <h2 class="fw-bold text-dark mb-1">Position Assignment</h2>
                    <p class="text-muted mb-0">Displaying 20 candidates per page.</p>
                </div>
                <div class="d-flex flex-wrap gap-2 w-100 w-md-auto">
                    <form method="POST" onsubmit="return confirm('CRITICAL: Reset ALL assignments?')" class="flex-grow-1 flex-md-grow-0">
                        <button type="submit" name="reset_all_assignments" class="btn btn-outline-danger rounded-pill px-4 w-100">
                            <i class="bi bi-arrow-counterclockwise"></i> Reset All
                        </button>
                    </form>
                    <div class="search-container flex-grow-1 flex-md-grow-0">
                        <i class="bi bi-search"></i>
                        <input type="text" id="candSearch" class="form-control search-box shadow-sm" placeholder="Search students...">
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="candTable">
                        <thead>
                            <tr>
                                <th class="ps-4">Student Profile</th>
                                <th>Student ID</th>
                                <th>Target Position</th>
                                <th>Manifesto</th>
                                <th class="text-center">Status</th>
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($candidates as $c): 
                                // --- OFFLINE RANDOM AVATAR LOGIC ---
                                $img_file = $c['photo'];
                                $img_path = "../assets/img/candidates/" . $img_file;

                                if (!empty($img_file) && $img_file !== 'avatar1.png' && file_exists($img_path)) {
                                    $display_img = $img_path;
                                } else {
                                    // Cycles through avatar1.png, avatar2.png, avatar3.png
                                    $avatar_num = ($c['id'] % 3) + 1;
                                    $display_img = "../assets/img/candidates/avatar" . $avatar_num . ".png";
                                }
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <img src="<?= $display_img; ?>" class="avatar-img me-3 shadow-sm" onerror="if (this.src != '../assets/img/candidates/avatar1.png') this.src='../assets/img/candidates/avatar1.png';">
                                        <div class="fw-bold text-dark candidate-name"><?php echo htmlspecialchars($c['full_name']); ?></div>
                                    </div>
                                </td>
                                <td class="text-secondary small fw-medium candidate-id"><?php echo htmlspecialchars($c['id_number']); ?></td>
                                <td>
                                    <form method="POST" class="d-flex gap-2 align-items-center">
                                        <input type="hidden" name="voter_id" value="<?php echo $c['id']; ?>">
                                        <select name="position_id" class="form-select form-select-sm rounded-pill" style="min-width: 160px;">
                                            <option value="0">-- Not Running --</option>
                                            <?php foreach($positions_list as $p): ?>
                                                <option value="<?php echo $p['id']; ?>" <?php echo ($c['running_for_id'] == $p['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($p['description']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" name="assign_position" class="btn btn-sm btn-primary rounded-pill">Assign</button>
                                    </form>
                                </td>
                                <td>
                                    <?php if($c['is_qualified']): ?>
                                        <button type="button" class="btn btn-sm btn-outline-info rounded-pill px-3 edit-platform-btn" 
                                                data-id="<?= $c['id']; ?>" 
                                                data-name="<?= htmlspecialchars($c['full_name']); ?>"
                                                data-platform="<?= htmlspecialchars($c['platform'] ?? ''); ?>">
                                            <i class="bi bi-pencil-square me-1"></i> Edit
                                        </button>
                                    <?php else: ?>
                                        <span class="text-muted small">N/A</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if($c['is_qualified']): ?>
                                        <span class="badge bg-success rounded-pill px-3">Running</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border px-3">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if($c['is_qualified']): ?>
                                        <a href="?reset_id=<?php echo $c['id']; ?>&page=<?= $page; ?>" class="btn-reset-voter" onclick="return confirm('Reset student?')">
                                            <i class="bi bi-x-circle-fill fs-5"></i>
                                        </a>
                                    <?php else: ?>
                                        <i class="bi bi-dash text-muted"></i>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($totalPages > 1): ?>
            <nav class="mt-4">
                <ul class="pagination justify-content-center">
                    <?php if($page > 1): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?= $page-1; ?>">Previous</a></li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= ($i == $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?= $i; ?>"><?= $i; ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if($page < $totalPages): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?= $page+1; ?>">Next</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>

    <!-- Platform Modal -->
    <div class="modal fade" id="platformModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg">
                <form method="POST">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold">Platform / Manifesto</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted small mb-3">Candidate: <span id="platformCandidateName" class="fw-bold text-dark"></span></p>
                        <input type="hidden" name="student_id" id="platformStudentId">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted">Aspiration & Promises</label>
                            <textarea name="platform" id="platformText" class="form-control" rows="6" placeholder="What is your vision for the students?"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_platform" class="btn btn-primary rounded-pill px-4">Save Platform</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Platform Modal Logic
        const pModal = new bootstrap.Modal(document.getElementById('platformModal'));
        document.querySelectorAll('.edit-platform-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                // We need the student_id from the database candidates table.
                // In assigning logic, we use user_id to find student_id.
                // But for platform update, let's just use user_id and fetch inside if needed, or pass it.
                // Wait, I fetched candidate_id and platform in the main query.
                // Let's pass user_id and then in PHP find the student_id.
                // Or better, I can pass the student_id directly if I add it to the query.
                document.getElementById('platformStudentId').value = this.dataset.id;
                document.getElementById('platformCandidateName').innerText = this.dataset.name;
                document.getElementById('platformText').value = this.dataset.platform;
                pModal.show();
            });
        });

        // Live search for current page
        document.getElementById('candSearch').addEventListener('input', function() {
            let q = this.value.toLowerCase();
            document.querySelectorAll('#candTable tbody tr').forEach(row => {
                let name = row.querySelector('.candidate-name').innerText.toLowerCase();
                let sid = row.querySelector('.candidate-id').innerText.toLowerCase();
                row.style.display = (name.includes(q) || sid.includes(q)) ? '' : 'none';
            });
        });
    </script>
</body>
</html>
