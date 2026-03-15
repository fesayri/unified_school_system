<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION["loggedin"]) || $_SESSION["role"] !== "admin") { 
    header("location: login.php"); 
    exit; 
}

$search = $_GET['search'] ?? '';
$search_param = "%$search%";

// Pagination Logic
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

try {
    $total_stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role = 'student' AND (full_name LIKE ? OR lrn_number LIKE ?)");
    $total_stmt->execute([$search_param, $search_param]);
    $total_students = $total_stmt->fetchColumn();
    $total_pages = ceil($total_students / $limit);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'student' AND (full_name LIKE ? OR lrn_number LIKE ?) ORDER BY full_name ASC LIMIT $limit OFFSET $offset");
    $stmt->execute([$search_param, $search_param]);
    $students = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Master List | School System</title>
    <style>
        :root { --primary: #3b82f6; --bg: #f1f5f9; --sidebar: #1e293b; --white: #ffffff; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); margin: 0; display: flex; }
        .sidebar { width: 260px; background: var(--sidebar); height: 100vh; color: white; position: fixed; padding: 25px; box-sizing: border-box; }
        .main { margin-left: 260px; padding: 40px; width: calc(100% - 260px); }
        .card { background: var(--white); border-radius: 16px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1); padding: 30px; border: 1px solid #e2e8f0; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; }
        .search-box { display: flex; gap: 10px; }
        input[type="text"] { padding: 12px 20px; border-radius: 10px; border: 1px solid #d1d5db; width: 300px; outline: none; transition: 0.2s; }
        input[type="text"]:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.2); }
        table { width: 100%; border-collapse: separate; border-spacing: 0 10px; }
        th { text-align: left; padding: 12px 20px; color: #64748b; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; }
        td { padding: 20px; background: #f8fafc; border-top: 1px solid #edf2f7; border-bottom: 1px solid #edf2f7; }
        td:first-child { border-left: 1px solid #edf2f7; border-top-left-radius: 12px; border-bottom-left-radius: 12px; }
        td:last-child { border-right: 1px solid #edf2f7; border-top-right-radius: 12px; border-bottom-right-radius: 12px; }
        .status-pill { padding: 5px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; }
        .status-active { background: #dcfce7; color: #15803d; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .btn-search { background: var(--primary); color: white; border: none; padding: 12px 25px; border-radius: 10px; font-weight: 600; cursor: pointer; }
        .pagination { margin-top: 30px; display: flex; gap: 8px; justify-content: center; }
        .page-link { padding: 10px 18px; border: 1px solid #e2e8f0; text-decoration: none; border-radius: 8px; color: #475569; background: white; transition: 0.2s; }
        .page-link.active { background: var(--primary); color: white; border-color: var(--primary); }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2 style="color: #60a5fa;">Admin Portal</h2>
        <a href="admin.php" style="display:block; color:#94a3b8; text-decoration:none; margin-bottom:15px;">Dashboard</a>
        <a href="student_list.php" style="display:block; color:white; text-decoration:none; font-weight:700;">Student Viewer</a>
    </div>

    <div class="main">
        <div class="header-flex">
            <h1>Student Master List</h1>
            <form method="GET" class="search-box">
                <input type="text" name="search" placeholder="Search Name or LRN..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn-search">Search</button>
            </form>
        </div>

        <div class="card">
            <table>
                <thead>
                    <tr>
                        <th>LRN</th>
                        <th>Student Name</th>
                        <th>Section</th>
                        <th>Grade</th>
                        <th>Account Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($students as $s): ?>
                    <tr>
                        <td style="font-weight: 600; color: #1e293b;"><?= htmlspecialchars($s['lrn_number'] ?? '---') ?></td>
                        <td>
                            <div style="font-weight: 700; color: #111827;"><?= htmlspecialchars($s['full_name'] ?? 'N/A') ?></div>
                            <div style="font-size: 0.75rem; color: #64748b;">@<?= htmlspecialchars($s['username']) ?></div>
                        </td>
                        <td><?= htmlspecialchars($s['section'] ?? 'N/A') ?></td>
                        <td>Grade <?= htmlspecialchars($s['grade_level'] ?? 'N/A') ?></td>
                        <td>
                            <span class="status-pill <?= ($s['status'] == 'active') ? 'status-active' : 'status-pending' ?>">
                                <?= ucfirst($s['status'] ?? 'pending') ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="pagination">
                <?php for($i=1; $i<=$total_pages; $i++): ?>
                    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>" class="page-link <?= ($i == $page) ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        </div>
    </div>
</body>
</html>
