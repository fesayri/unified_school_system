<?php
session_start();
require_once '../includes/db_connect.php';

// ===============================
// SECURITY CHECK
// ===============================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../login.php");
    exit();
}
if (!isset($_SESSION['admin_id'])) {
    $_SESSION['admin_id'] = $_SESSION['user_id'];
}

$voting_mode = $pdo->query("SELECT voting_mode FROM settings WHERE id = 1")->fetchColumn();

// ===============================
// HANDLE PHOTO UPDATE (FIXED: PRG PATTERN)
// ===============================
if (isset($_POST['update_photo'])) {
    $user_id = (int) $_POST['user_id'];
    $current_photo = $_POST['current_photo'] ?? '';

    if (!empty($_FILES['new_photo']['name']) && $_FILES['new_photo']['error'] === 0) {
        $allowed = ['jpg','jpeg','png'];
        $ext = strtolower(pathinfo($_FILES['new_photo']['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $filename = $user_id . "_" . time() . "." . $ext;
            $targetPath = "../assets/img/candidates/" . $filename;

            if (move_uploaded_file($_FILES['new_photo']['tmp_name'], $targetPath)) {
                // Safeguard: Don't delete the 3 permanent random avatar files
                $is_random_avatar = preg_match('/^avatar[1-3]\.png$/', $current_photo);
                
                if (!empty($current_photo) && !$is_random_avatar && $current_photo !== 'default.png' && file_exists("../assets/img/candidates/" . $current_photo)) {
                    unlink("../assets/img/candidates/" . $current_photo);
                }

                $stmt = $pdo->prepare("UPDATE users SET photo = ? WHERE id = ?");
                $stmt->execute([$filename, $user_id]);

                $_SESSION['msg'] = "
                <div class='alert alert-success border-0 shadow-sm small py-2 mb-4 animate__animated animate__fadeIn'>
                    <i class='bi bi-check-circle me-2'></i> Profile updated successfully!
                </div>";
            }
        }
    }

    // REDIRECT AFTER POST: This stops the "infinite loading" on refresh
    $redirectUrl = $_SERVER['PHP_SELF'];
    if(isset($_GET['page'])){ $redirectUrl .= '?page='.(int)$_GET['page']; }
    header("Location: $redirectUrl");
    exit();
}

// ===============================
// PAGINATION SETTINGS (Strict 20)
// ===============================
$limit = 20;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int) $_GET['page'] : 1;
$offset = ($page - 1) * $limit;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'student'");
$countStmt->execute();
$totalUsers = $countStmt->fetchColumn();
$totalPages = ceil($totalUsers / $limit);

$stmt = $pdo->prepare("
    SELECT u.id, u.full_name, u.id_number, sec.grade_level, sec.section_name as section, 
    (SELECT COUNT(*) FROM votes JOIN enrollments e_sub ON voter_enrollment_id = e_sub.enrollment_id WHERE e_sub.student_id = s.student_id) as voted, u.photo
    FROM users u
    LEFT JOIN students s ON u.id = s.user_id
    LEFT JOIN enrollments e ON s.student_id = e.student_id
    LEFT JOIN sections sec ON e.section_id = sec.section_id
    WHERE u.role = 'student'
    ORDER BY u.full_name ASC
    LIMIT :limit OFFSET :offset
");
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$candidates = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ===============================
// HANDLE INDIVIDUAL VOTE RESET
// ===============================
if (isset($_POST['reset_user_vote'])) {
    $reset_id = (int)$_POST['reset_id'];
    try {
        $pdo->beginTransaction();
        
        // 1. Delete Official Ballot votes ONLY for this user
        $stmt_del = $pdo->prepare("DELETE FROM votes WHERE voter_id = ? AND voting_mode = 'selected-vote'");
        $stmt_del->execute([$reset_id]);
        
        // 2. Clear the voted flag in the users table
        $stmt_upd = $pdo->prepare("UPDATE users SET voted = 0 WHERE id = ?");
        $stmt_upd->execute([$reset_id]);
        
        $pdo->commit();
        $_SESSION['msg'] = "
        <div class='alert alert-info border-0 shadow-sm small py-2 mb-4 animate__animated animate__fadeIn'>
            <i class='bi bi-info-circle me-2'></i> User's votes have been reset. They can now vote again.
        </div>";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['msg'] = "<div class='alert alert-danger'>Error resetting vote: " . $e->getMessage() . "</div>";
    }
    
    $redirectUrl = $_SERVER['PHP_SELF'];
    if(isset($_GET['page'])){ $redirectUrl .= '?page='.(int)$_GET['page']; }
    header("Location: $redirectUrl");
    exit();
}

// ===============================
// HANDLE RESET ALL VOTES
// ===============================
if (isset($_POST['reset_all_votes'])) {
    try {
        $pdo->beginTransaction();
        
        // 1. Delete Official Ballot votes ONLY
        $pdo->query("DELETE FROM votes WHERE voting_mode = 'selected-vote'");
        
        // 2. Clear tie resolutions for Official Ballot
        $pdo->query("DELETE FROM tied_resolutions WHERE voting_mode = 'selected-vote'");
        
        // 3. Clear the voted flag for all users (Consistency)
        $pdo->query("UPDATE users SET voted = 0");
        
        $pdo->commit();
        $_SESSION['msg'] = "
        <div class='alert alert-danger border-0 shadow-sm small py-2 mb-4 animate__animated animate__fadeIn'>
            <i class='bi bi-exclamation-triangle-fill me-2'></i> ALL election votes have been permanently cleared.
        </div>";
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['msg'] = "<div class='alert alert-danger'>Error resetting all votes: " . $e->getMessage() . "</div>";
    }
    
    header("Location: candidates");
    exit();
}

$display_msg = "";
if (isset($_SESSION['msg'])) {
    $display_msg = $_SESSION['msg'];
    unset($_SESSION['msg']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Candidate Management | FIX-IT VOTE PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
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
        .card { background: var(--card); border: none; border-radius: 12px; transition: transform 0.2s; box-shadow: 0 4px 15px rgba(0,0,0,0.05); color: var(--text-main); }
        .candidate-thumb { width: 40px; height: 40px; object-fit: cover; border-radius: 8px; cursor: pointer; }
        .candidate-row { cursor: pointer; transition: 0.2s; }
        .candidate-row:hover { background-color: rgba(0,0,0,0.02); }
        body.dark-mode .candidate-row:hover { background-color: rgba(255,255,255,0.05); }
        .table { color: var(--text-main); }
        .table thead th { background: rgba(0,0,0,0.02); color: var(--text-dim); }
        body.dark-mode .table thead th { background: rgba(255,255,255,0.05); color: var(--text-dim); }
        .badge-status { padding: 5px 10px; border-radius: 6px; font-weight: 700; font-size: 0.6rem; }
        .modal-profile-img { width: 120px; height: 120px; object-fit: cover; border-radius: 24px; border: 4px solid #fff; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
        @media (max-width: 991.98px) { .sidebar { transform: translateX(-100%); } .main-content { margin-left: 0; width: 100%; padding: 20px; } }
    </style>
</head>
<body>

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
                <a class="nav-link active" href="candidates"><i class="bi bi-person-badge-fill me-3"></i>Candidates</a>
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
                    <a class="nav-link active" href="candidates"><i class="bi bi-person-badge-fill me-3"></i>Candidates</a>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="fw-bold mb-0" style="color: var(--text-main) !important;">Candidates Hub</h2>
            <div class="d-flex gap-2">
                <button id="darkModeToggle" class="btn border-0 shadow-sm" style="background: var(--card); color: var(--accent); border-radius: 10px; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center;">
                    <i class="bi bi-moon-fill"></i>
                </button>
                <button class="btn btn-primary btn-sm rounded-pill px-4 fw-bold shadow-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
                    <i class="bi bi-list-task me-2"></i>Menu
                </button>
            </div>
        </div>
        <?= $display_msg; ?>

        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
            <div class="input-group shadow-sm" style="max-width: 400px; border-radius: 10px; overflow: hidden;">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" id="candidateSearchInput" class="form-control border-start-0" placeholder="Live search name or ID...">
            </div>
            <form method="POST" onsubmit="return confirm('CRITICAL: This will permanently delete ALL cast ballots and reset all students to PENDING. This cannot be undone. Proceed?');">
                <button type="submit" name="reset_all_votes" class="btn btn-outline-danger btn-sm rounded-pill px-4 fw-bold">
                    <i class="bi bi-trash3-fill me-2"></i>Reset All Votes
                </button>
            </form>
        </div>

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:80px;" class="ps-4">User</th>
                            <th>Full Name</th>
                            <th>Grade & Section</th>
                            <th class="text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody id="candidateTableBody">
                        <?php foreach($candidates as $c): 
                            // --- 3 AVATAR OFFLINE LOGIC ---
                            $candidate_photo = $c['photo'];
                            if (!empty($candidate_photo) && $candidate_photo !== 'default.png' && file_exists("../assets/img/candidates/" . $candidate_photo)) {
                                $display_photo = "../assets/img/candidates/" . $candidate_photo;
                            } else {
                                // Math: User ID modulo 3 + 1 (Ensures only avatar1.png, avatar2.png, or avatar3.png)
                                $avatar_num = ($c['id'] % 3) + 1;
                                $display_photo = "../assets/img/candidates/avatar" . $avatar_num . ".png";
                            }
                        ?>
                        <tr class="candidate-row" 
                            data-id="<?= $c['id']; ?>" 
                            data-name="<?= htmlspecialchars($c['full_name']); ?>" 
                            data-student="<?= htmlspecialchars($c['id_number']); ?>" 
                            data-grade="<?= htmlspecialchars($c['grade_level'] ?? 'N/A'); ?>" 
                            data-section="<?= htmlspecialchars($c['section'] ?? 'N/A'); ?>" 
                            data-voted="<?= $c['voted']; ?>" 
                            data-photo="<?= $display_photo; ?>">
                            <td class="ps-4">
                                <img src="<?= $display_photo; ?>" class="candidate-thumb border" onerror="if (this.src != '../assets/img/candidates/avatar1.png') this.src='../assets/img/candidates/avatar1.png';">
                            </td>
                            <td>
                                <div class="fw-bold text-primary"><?= htmlspecialchars($c['full_name']); ?></div>
                                <small class="text-muted">ID: <?= htmlspecialchars($c['id_number']); ?></small>
                            </td>
                            <td><?= htmlspecialchars($c['grade_level'] ?? 'N/A') . " - " . htmlspecialchars($c['section'] ?? 'N/A'); ?></td>
                            <td class="text-center">
                                <div class="d-flex align-items-center justify-content-center gap-2">
                                    <?= $c['voted'] ? "<span class='badge-status bg-success-subtle text-success border border-success-subtle'>VOTED</span>" : "<span class='badge-status bg-warning-subtle text-warning border border-warning-subtle'>PENDING</span>"; ?>
                                    
                                    <?php if($c['voted']): ?>
                                    <form method="POST" class="d-inline" onsubmit="return confirm('Reset votes for this student? This action is permanent and will let them vote again.');">
                                        <input type="hidden" name="reset_id" value="<?= $c['id']; ?>">
                                        <button type="submit" name="reset_user_vote" class="btn btn-link p-0 text-danger" title="Reset Vote">
                                            <i class="bi bi-x-circle fs-6"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <tr id="noResultsRow" style="display: none;">
                            <td colspan="4" class="text-center py-4 text-muted small">No matching candidates found on this page.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if ($totalPages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?><li class="page-item"><a class="page-link" href="?page=<?= $page-1; ?>">Previous</a></li><?php endif; ?>
                <?php for ($i=1;$i<=$totalPages;$i++): ?>
                    <li class="page-item <?= $i==$page ? 'active' : '';?>"><a class="page-link" href="?page=<?= $i; ?>"><?= $i; ?></a></li>
                <?php endfor; ?>
                <?php if ($page < $totalPages): ?><li class="page-item"><a class="page-link" href="?page=<?= $page+1; ?>">Next</a></li><?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="profileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-light border-0">
                <h6 class="modal-title fw-bold">Candidate Profile</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <img id="modalPhoto" src="" class="modal-profile-img mb-3">
                <h4 id="modalName" class="fw-bold mb-4"></h4>
                <div class="bg-light p-3 rounded-3 mb-4 text-start">
                    <div class="d-flex justify-content-between mb-2"><span>Student ID:</span><span id="modalStudent" class="fw-bold"></span></div>
                    <div class="d-flex justify-content-between"><span>Grade & Section:</span><span id="modalGrade" class="fw-bold"></span></div>
                </div>
                <form method="POST" enctype="multipart/form-data" class="text-start">
                    <input type="hidden" name="user_id" id="modalUserId">
                    <input type="hidden" name="current_photo" id="modalCurrentPhoto">
                    <label class="form-label small fw-bold">Update Profile Photo</label>
                    <input type="file" name="new_photo" class="form-control form-control-sm mb-3" required>
                    <button type="submit" name="update_photo" class="btn btn-primary w-100 rounded-pill fw-bold">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Prevent multiple modal instances
const profileModalElement = document.getElementById('profileModal');
const profileModal = new bootstrap.Modal(profileModalElement);

document.querySelectorAll('.candidate-row').forEach(row => {
    row.addEventListener('click', function() {
        // Correctly handle paths for the modal
        const photoPath = this.dataset.photo;
        
        document.getElementById('modalUserId').value = this.dataset.id;
        document.getElementById('modalCurrentPhoto').value = photoPath.split('/').pop(); // Extracts just the filename
        document.getElementById('modalName').innerText = this.dataset.name;
        document.getElementById('modalStudent').innerText = this.dataset.student;
        document.getElementById('modalGrade').innerText = this.dataset.grade + " - " + this.dataset.section;
        document.getElementById('modalPhoto').src = photoPath;
        
        profileModal.show();
    });
});

    <script>
        const darkModeToggle = document.getElementById('darkModeToggle');
        const body = document.body;
        const icon = darkModeToggle.querySelector('i');

        if (localStorage.getItem('dark-mode') === 'enabled') {
            body.classList.add('dark-mode');
            icon.classList.replace('bi-moon-fill', 'bi-sun-fill');
        }

        darkModeToggle.addEventListener('click', () => {
            body.classList.toggle('dark-mode');
            if (body.classList.contains('dark-mode')) {
                localStorage.setItem('dark-mode', 'enabled');
                icon.classList.replace('bi-moon-fill', 'bi-sun-fill');
            } else {
                localStorage.setItem('dark-mode', 'disabled');
                icon.classList.replace('bi-sun-fill', 'bi-moon-fill');
            }
        });

        // Live Search
        document.getElementById('candidateSearchInput').addEventListener('input', function(){
            let query = this.value.toLowerCase();
            let rows = document.querySelectorAll('.candidate-row');
            let noResults = document.getElementById('noResultsRow');
            let foundCount = 0;

            rows.forEach(r => {
                let text = (r.dataset.name + " " + r.dataset.student).toLowerCase();
                if(text.includes(query)) {
                    r.style.display = "";
                    foundCount++;
                } else {
                    r.style.display = "none";
                }
            });

            if (noResults) {
                noResults.style.display = (foundCount === 0) ? "" : "none";
            }
        });
    </script>
</body>
</html>
