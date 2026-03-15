<?php
session_start();

// Unified Login Page
$host = "localhost";
$dbname = "school_mgmt_system_db";
$user = "root";
$pass = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

if (isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true) {
    header("location: index");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $login_input = trim($_POST["username"]);
    $password = trim($_POST["password"]);

    $stmt = $pdo->prepare("SELECT id, username, id_number, full_name, password_hash, role FROM users WHERE username = ? OR id_number = ?");
    $stmt->execute([$login_input, $login_input]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION["loggedin"] = true;
        $_SESSION["user_id"] = $user['id']; // Used by Hub & Election
        $_SESSION["id"] = $user['id'];      // Used by Attendance
        $_SESSION["username"] = $user['username'];
        $_SESSION["full_name"] = $user['full_name']; // Used by Hub
        $_SESSION["fullname"] = $user['full_name'];  // Used by Election
        $_SESSION["id_number"] = $user['id_number'];
        $_SESSION["role"] = $user['role'];
        
        if ($user['role'] === 'admin') {
            $_SESSION["admin_id"] = $user['id'];
        }
        
        // Attendance specific
        $_SESSION["schedule_start"] = $user['schedule_start'] ?? '07:30:00';
        $_SESSION["schedule_end"] = $user['schedule_end'] ?? '17:00:00';

        // Check if security questions are set
        $q_check = $pdo->prepare("SELECT sec_q1_ans, sec_q2_ans FROM users WHERE id = ?");
        $q_check->execute([$user['id']]);
        $q_status = $q_check->fetch();
        
        if (($user['role'] === 'student' || $user['role'] === 'teacher') && (empty($q_status['sec_q1_ans']) || empty($q_status['sec_q2_ans']))) {
            $_SESSION['setup_required'] = true;
            header("location: setup_security");
        } else {
            header("location: index");
        }
        exit;
    } else {
        $error = "Invalid Credentials. Access Denied.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>FixIT School Hub | Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        @import url('https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css');

        :root {
            --primary: #3b82f6;
            --primary-bg: #1e3a8a;
            --primary-hover: #60a5fa;
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
            --bg-light: #0f172a;
            --card-glass: rgba(30, 41, 59, 0.7);
            --border-light: rgba(255, 255, 255, 0.1);
        }

        [data-theme="light"] {
            --primary: #2563eb;
            --primary-bg: #eff6ff;
            --primary-hover: #1d4ed8;
            --text-main: #0f172a;
            --text-dim: #64748b;
            --bg-light: #f8fafc;
            --card-glass: rgba(255, 255, 255, 0.95);
            --border-light: rgba(148, 163, 184, 0.2);
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: var(--bg-light);
            height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            -webkit-font-smoothing: antialiased;
            color: var(--text-main);
            transition: background-color 0.3s ease;
        }

        /* Tech Background Elements */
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
            background: radial-gradient(circle, #8b5cf6, transparent 70%);
            filter: blur(60px);
            bottom: -100px; left: -100px;
            opacity: 0.2;
        }

        .login-card {
            background: var(--card-glass);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid var(--border-light);
            border-radius: 24px;
            padding: 48px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.01);
            animation: slideUpFade 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            transform: translateY(20px);
            z-index: 10;
        }

        @keyframes slideUpFade {
            to { opacity: 1; transform: translateY(0); }
        }

        .logo-box { 
            width: 48px; height: 48px; 
            background: linear-gradient(135deg, var(--primary), #14b8a6); 
            border-radius: 12px; display: flex; align-items: center; justify-content: center; 
            color: white; font-size: 1.5rem; margin: 0 auto 15px auto;
        }

        h2 {
            margin-bottom: 8px;
            font-size: 2rem;
            font-weight: 800;
            text-align: center;
            color: var(--text-main);
            letter-spacing: -0.03em;
        }

        p.subtitle {
            text-align: center;
            color: var(--text-dim);
            margin-bottom: 32px;
            font-size: 1rem;
            font-weight: 500;
        }

        .input-group {
            margin-bottom: 24px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-dim);
            font-size: 0.85rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        input {
            width: 100%;
            padding: 14px 16px;
            background: rgba(255, 255, 255, 0.05);
            border: 1.5px solid var(--border-light);
            border-radius: 12px;
            color: var(--text-main);
            font-size: 1rem;
            box-sizing: border-box;
            transition: all 0.2s ease;
            font-family: inherit;
        }

        [data-theme="light"] input {
            background: rgba(255, 255, 255, 1);
        }

        input::placeholder {
            color: #cbd5e1;
            opacity: 0.5;
        }

        input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
        }

        button.btn-submit {
            width: 100%;
            padding: 14px;
            background: var(--primary);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            margin-top: 10px;
            box-shadow: 0 4px 6px -1px rgba(59, 130, 246, 0.2);
        }

        button.btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.25);
            background: #2563eb;
        }

        button.btn-submit:active {
            transform: scale(0.98);
        }

        .error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #ef4444;
            padding: 12px;
            border-radius: 12px;
            font-size: 0.85rem;
            margin-bottom: 24px;
            text-align: center;
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .role-badge {
            display: inline-block;
            padding: 6px 14px;
            background: rgba(59, 130, 246, 0.1);
            color: var(--primary);
            border-radius: 100px;
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            margin-bottom: 20px;
            border: 1px solid rgba(59, 130, 246, 0.2);
        }

        .footer {
            margin-top: 28px;
            text-align: center;
            font-size: 0.85rem;
            color: var(--text-dim);
            font-weight: 500;
        }

        .footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 700;
            transition: color 0.2s;
        }

        .footer a:hover {
            text-decoration: underline;
        }

        .theme-toggle {
            position: absolute;
            top: 20px;
            right: 20px;
            background: var(--card-glass);
            border: 1px solid var(--border-light);
            border-radius: 12px;
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            color: var(--text-main);
            backdrop-filter: blur(8px);
            transition: all 0.2s;
            z-index: 100;
        }

        .theme-toggle:hover {
            background: rgba(255,255,255,0.1);
        }
    </style>
</head>
<body>
    <div class="tech-bg">
        <div class="tech-circle"></div>
        <div class="tech-circle-2"></div>
    </div>
    <button class="theme-toggle" onclick="toggleTheme()" id="themeBtn">
        <i class="fa-solid fa-sun"></i>
    </button>
    <div class="login-card">
        <div class="logo-box"><i class="fa-solid fa-shield-halved"></i></div>
        <h2>FixIT School Hub</h2>
        <p class="subtitle">Secure Identity Verification</p>

        <?php if(isset($error)): ?>
            <div class="error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo $error; ?></div>
        <?php endif; ?>

        <div id="id_status" style="text-align:center;"></div>

        <form method="POST">
            <div class="input-group">
                <label for="username">ID Number or Username</label>
                <input type="text" id="username" name="username" required autofocus placeholder="e.g. 2024-001">
            </div>
            
            <div class="input-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required placeholder="••••••••">
            </div>
            <button type="submit" class="btn-submit">Complete Sign In <i class="fa-solid fa-arrow-right-to-bracket" style="margin-left: 5px;"></i></button>
        </form>

        <div class="footer">
            <p>Having trouble? <a href="forgot_password">Reset Access via Security Questions</a></p>
        </div>
    </div>

    <script>
        function toggleTheme() {
            const body = document.documentElement;
            const btn = document.getElementById('themeBtn');
            const icon = btn.querySelector('i');
            
            if (body.getAttribute('data-theme') === 'dark') {
                body.removeAttribute('data-theme');
                localStorage.setItem('theme', 'light');
                icon.className = 'fa-solid fa-moon';
            } else {
                body.setAttribute('data-theme', 'dark');
                localStorage.setItem('theme', 'dark');
                icon.className = 'fa-solid fa-sun';
            }
        }

        // Check for saved theme preference
        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.setAttribute('data-theme', 'dark');
            document.getElementById('themeBtn').querySelector('i').className = 'fa-solid fa-sun';
        }
        // ID Role Detection
        const userField = document.getElementById('username');
        const statusDiv = document.getElementById('id_status');

        userField.addEventListener('blur', function() {
            const id = this.value;
            if (!id) return;

            fetch('check_role_login.php?id=' + encodeURIComponent(id))
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'found') {
                        statusDiv.innerHTML = `<span class="role-badge"><i class="fa-solid fa-user-check"></i> Verified ${data.role}</span>`;
                    } else {
                        statusDiv.innerHTML = '';
                    }
                });
        });
    </script>
</body>
</html>
