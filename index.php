<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login");
    exit;
}

// Fetch Election Status
$voting_active = false;
try {
    $v_stmt = $pdo->query("SELECT voting_status FROM settings LIMIT 1");
    $v_res = $v_stmt->fetch();
    $voting_active = ($v_res && $v_res['voting_status'] == 1);
} catch (Exception $e) {}

$user = [
    'name' => $_SESSION["full_name"],
    'role' => $_SESSION["role"],
    'id' => $_SESSION["id_number"]
];

$role_label = strtoupper($user['role']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>FixIT School Hub | Unified System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #3b82f6;
            --accent-teal: #14b8a6;
            --accent-purple: #8b5cf6;
            --bg-dark: #0f172a;
            --bg-card: #1e293b;
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
            --border: rgba(255, 255, 255, 0.1);
            --glass: rgba(30, 41, 59, 0.7);
        }

        body.light-mode {
            --bg-dark: #f8fafc;
            --bg-card: #ffffff;
            --text-main: #0f172a;
            --text-dim: #64748b;
            --border: rgba(0, 0, 0, 0.1);
            --glass: rgba(255, 255, 255, 0.8);
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-dark);
            margin: 0;
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            transition: background-color 0.3s ease;
        }

        /* High-Tech Background Elements */
        .tech-bg {
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            z-index: -1;
            overflow: hidden;
            opacity: 0.4;
        }
        .tech-circle {
            position: absolute;
            width: 600px; height: 600px;
            border-radius: 50%;
            background: radial-gradient(circle, var(--primary), transparent 70%);
            filter: blur(80px);
            top: -200px; right: -100px;
            opacity: 0.3;
        }
        .tech-circle-2 {
            position: absolute;
            width: 400px; height: 400px;
            border-radius: 50%;
            background: radial-gradient(circle, var(--accent-purple), transparent 70%);
            filter: blur(60px);
            bottom: -100px; left: -100px;
            opacity: 0.2;
        }

        /* Navbar */
        nav {
            padding: 1rem 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: var(--glass);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -0.02em;
        }
        .logo-box {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, var(--primary), var(--accent-teal));
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            box-shadow: 0 8px 16px rgba(59, 130, 246, 0.4);
        }

        .nav-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .user-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--border);
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        .user-pill .avatar {
            width: 28px; height: 28px;
            background: var(--primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            color: white;
        }

        .btn-icon {
            background: none;
            border: none;
            color: var(--text-main);
            font-size: 1.2rem;
            cursor: pointer;
            transition: 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .btn-icon:hover { color: var(--primary); transform: scale(1.1); }

        .btn-logout {
            color: #f43f5e;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.9rem;
        }

        /* Hero */
        .hero {
            text-align: center;
            padding: 5rem 5% 4rem;
            max-width: 900px;
            margin: 0 auto;
        }
        .hero h1 {
            font-size: 3.5rem;
            font-weight: 900;
            margin-bottom: 1rem;
            letter-spacing: -0.04em;
            background: linear-gradient(to right, #fff, var(--text-dim));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        body.light-mode .hero h1 { background: linear-gradient(to right, #000, #475569); -webkit-background-clip: text; }

        .hero p {
            font-size: 1.15rem;
            color: var(--text-dim);
            line-height: 1.6;
            font-weight: 400;
        }

        /* Grid */
        .container {
            padding: 0 5% 5rem;
            max-width: 1300px;
            margin: 0 auto;
            width: 100%;
            box-sizing: border-box;
        }

        .module-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .module-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 20px;
            padding: 2rem;
            text-decoration: none;
            color: var(--text-main);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            position: relative;
            overflow: hidden;
        }

        .module-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 4px;
            background: linear-gradient(to right, var(--primary), var(--accent-teal));
            opacity: 0;
            transition: 0.3s;
        }

        .module-card:hover {
            transform: translateY(-8px);
            border-color: var(--primary);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }
        .module-card:hover::before { opacity: 1; }

        .card-icon {
            width: 50px; height: 50px;
            background: rgba(59, 130, 246, 0.1);
            color: var(--primary);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            transition: 0.3s;
        }
        .module-card:hover .card-icon {
            background: var(--primary);
            color: white;
            transform: rotate(-5deg);
        }

        .card-inner h3 {
            font-size: 1.25rem;
            font-weight: 700;
            margin: 0 0 0.5rem 0;
        }
        .card-inner p {
            font-size: 0.9rem;
            color: var(--text-dim);
            line-height: 1.5;
            margin: 0;
        }

        /* Footer */
        footer {
            margin-top: auto;
            border-top: 1px solid var(--border);
            padding: 2.5rem 5%;
            background: var(--glass);
            text-align: center;
        }
        .footer-content {
            display: flex;
            flex-direction: column;
            gap: 10px;
            color: var(--text-dim);
            font-size: 0.9rem;
        }
        .footer-links {
            display: flex;
            justify-content: center;
            gap: 20px;
            margin-top: 10px;
        }
        .footer-links a { color: var(--primary); text-decoration: none; font-weight: 600; }
        .footer-links a:hover { text-decoration: underline; }

        @media (max-width: 768px) {
            .hero h1 { font-size: 2.5rem; }
            .module-grid { grid-template-columns: 1fr; }
            .nav-right .user-pill span { display: none; }
        }
    </style>
</head>
<body>
    <div class="tech-bg">
        <div class="tech-circle"></div>
        <div class="tech-circle-2"></div>
    </div>

    <nav>
        <div class="logo">
            <div class="logo-box"><i class="bi bi-cpu"></i></div>
            FixIT School Hub
        </div>
        <div class="nav-right">
            <div class="user-pill">
                <div class="avatar"><?= substr($user['name'], 0, 1) ?></div>
                <span><?= htmlspecialchars($user['name']) ?></span>
            </div>
            <button id="themeToggle" class="btn-icon" title="Toggle Theme">
                <i class="bi bi-moon-stars"></i>
            </button>
            <a href="logout" class="btn-logout">Sign Out</a>
        </div>
    </nav>

    <div class="hero">
        <h1>FixIT School Hub</h1>
        <p>A centralized platform that integrates school operations, academic management, and technical support into one unified system.</p>
    </div>

    <div class="container">
        <div class="module-grid">
            <!-- Enrollment -->
            <?php if ($user['role'] === 'admin'): ?>
            <a href="admin_enrollment" class="module-card">
                <div class="card-icon"><i class="bi bi-person-plus-fill"></i></div>
                <div class="card-inner">
                    <h3>Enrollment</h3>
                    <p>Manage student registration, academic level assignments, and section mapping.</p>
                </div>
            </a>
            <?php endif; ?>

            <!-- Attendance -->
            <?php if ($user['role'] === 'admin' || $user['role'] === 'student' || $user['role'] === 'teacher'): ?>
            <a href="attendance/<?= ($user['role'] === 'teacher') ? 'teacher_view' : '' ?>" class="module-card">
                <div class="card-icon"><i class="bi bi-calendar-check-fill"></i></div>
                <div class="card-inner">
                    <h3><?= ($user['role'] === 'teacher') ? 'Student Attendance' : 'Attendance' ?></h3>
                    <p>Track student login/logout logs and monitor real-time attendance records.</p>
                </div>
            </a>
            <?php endif; ?>

            <!-- Grading -->
            <?php if ($user['role'] === 'admin' || $user['role'] === 'teacher'): ?>
            <a href="grading/" class="module-card">
                <div class="card-icon"><i class="bi bi-journal-text"></i></div>
                <div class="card-inner">
                    <h3>Grading System</h3>
                    <p>Enter and calculate student grades, process scores, and generate report cards.</p>
                </div>
            </a>
            <?php endif; ?>

            <!-- Election -->
            <?php if ($user['role'] === 'admin' || $user['role'] === 'teacher' || $user['role'] === 'student'): ?>
            <a href="election/" class="module-card">
                <div class="card-icon"><i class="bi bi-box-seam-fill"></i></div>
                <div class="card-inner">
                    <h3>Election</h3>
                    <p>Conduct secure school elections, manage candidates, and view live results.</p>
                </div>
            </a>
            <?php endif; ?>

            <!-- User Directory -->
            <?php if ($user['role'] === 'admin'): ?>
            <a href="users" class="module-card">
                <div class="card-icon"><i class="bi bi-people-fill"></i></div>
                <div class="card-inner">
                    <h3>User Directory</h3>
                    <p>Access and manage detailed profiles for all teachers and students in the system.</p>
                </div>
            </a>
            <?php endif; ?>

            <!-- Academic Setup -->
            <?php if ($user['role'] === 'admin'): ?>
            <a href="admin_academic" class="module-card">
                <div class="card-icon"><i class="bi bi-gear-wide-connected"></i></div>
                <div class="card-inner">
                    <h3>Academic Setup</h3>
                    <p>Configure academic years, subjects, sections, and structural system defaults.</p>
                </div>
            </a>
            <?php endif; ?>

        </div>
    </div>

    <footer>
        <div class="footer-content">
            <div>&copy; 2026 FixIT School Hub | Developed by: Felex V. Sayri</div>
            <div class="footer-links">
                <a href="#">Support Ticket</a>
                <a href="#">Documentation</a>
                <a href="#">Privacy Policy</a>
            </div>
        </div>
    </footer>

    <script>
        const themeToggle = document.getElementById('themeToggle');
        const body = document.body;
        const icon = themeToggle.querySelector('i');

        if (localStorage.getItem('theme') === 'light') {
            body.classList.add('light-mode');
            icon.classList.replace('bi-moon-stars', 'bi-sun-fill');
        }

        themeToggle.addEventListener('click', () => {
            body.classList.toggle('light-mode');
            if (body.classList.contains('light-mode')) {
                localStorage.setItem('theme', 'light');
                icon.classList.replace('bi-moon-stars', 'bi-sun-fill');
            } else {
                localStorage.setItem('theme', 'dark');
                icon.classList.replace('bi-sun-fill', 'bi-moon-stars');
            }
        });
    </script>
</body>
</html>

