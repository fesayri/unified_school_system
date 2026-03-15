<?php
session_start();
require_once 'config.php';

// Only allow if logged in and setup is required (or for profile update)
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: login");
    exit;
}

$user_id = $_SESSION["user_id"];
$error = "";
$success = "";

// Define specific security questions (Harmonized with forgot_password.php)
$q1_text = "What is your mother’s maiden name?";
$q2_text = "What is your favorite cousin's name?";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $ans1 = strtolower(trim($_POST['ans1']));
    $ans2 = strtolower(trim($_POST['ans2']));
    $new_pw = $_POST['new_password'];
    $confirm_pw = $_POST['confirm_password'];

    if (empty($ans1) || empty($ans2)) {
        $error = "Both security answers are required.";
    } elseif (!empty($new_pw) && $new_pw !== $confirm_pw) {
        $error = "Passwords do not match.";
    } else {
        try {
            if (!empty($new_pw)) {
                $hashed_pw = password_hash($new_pw, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET sec_q1_ans = ?, sec_q2_ans = ?, password_hash = ? WHERE id = ?");
                $stmt->execute([$ans1, $ans2, $hashed_pw, $user_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET sec_q1_ans = ?, sec_q2_ans = ? WHERE id = ?");
                $stmt->execute([$ans1, $ans2, $user_id]);
            }
            
            unset($_SESSION['setup_required']);
            $success = "Profile security updated successfully! Redirecting...";
            header("refresh:2;url=index");
        } catch (Exception $e) {
            $error = "An error occurred. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Your Account | School Hub</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { 
            --primary: #2563eb; 
            --bg: #f8fafc; 
            --card-glass: rgba(255, 255, 255, 0.9);
            --border: rgba(148, 163, 184, 0.2); 
            --text-main: #0f172a; 
            --text-dim: #64748b;
            --success: #22c55e;
            --danger: #ef4444;
        }

        body { 
            font-family: 'Outfit', sans-serif; 
            background: var(--bg); 
            margin: 0; 
            display: flex; 
            align-items: center;
            justify-content: center;
            color: var(--text-main);
            background-image: 
                radial-gradient(circle at 15% 50%, rgba(37, 99, 235, 0.05), transparent 25%),
                radial-gradient(circle at 85% 30%, rgba(56, 189, 248, 0.05), transparent 25%);
            min-height: 100vh;
            padding: 20px;
        }

        .card { 
            background: var(--card-glass); 
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 40px; 
            border-radius: 32px; 
            width: 100%;
            max-width: 450px; 
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border); 
            text-align: center;
            box-sizing: border-box;
        }

        .icon-box {
            width: 64px;
            height: 64px;
            background: var(--primary);
            color: white;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 24px;
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.3);
        }

        h2 { font-size: 1.75rem; font-weight: 800; letter-spacing: -0.03em; margin: 0 0 12px 0; }
        p.desc { font-size: 0.95rem; color: var(--text-dim); margin-bottom: 32px; font-weight: 500; line-height: 1.5; }

        .form-section { text-align: left; }
        
        label { display: block; font-size: 0.85rem; font-weight: 700; color: var(--text-dim); margin-top: 20px; margin-bottom: 8px; }
        
        input { 
            width: 100%; 
            padding: 14px 16px; 
            border-radius: 12px; 
            border: 1px solid var(--border); 
            background: #fff; 
            box-sizing: border-box; 
            transition: all 0.2s; 
            font-family: inherit;
            font-size: 1rem;
        }
        input:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1); }

        .btn { 
            width: 100%; 
            padding: 14px; 
            background: var(--primary); 
            color: white; 
            border: none; 
            border-radius: 12px; 
            font-weight: 700; 
            cursor: pointer; 
            margin-top: 32px; 
            transition: all 0.2s; 
            font-family: inherit;
            font-size: 1rem;
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.2);
        }
        .btn:hover { background: #1d4ed8; transform: translateY(-1px); box-shadow: 0 15px 20px -3px rgba(37, 99, 235, 0.3); }

        .alert { 
            padding: 16px; 
            border-radius: 16px; 
            font-size: 0.9rem; 
            margin-bottom: 24px; 
            font-weight: 600;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            text-align: left;
        }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid rgba(239, 68, 68, 0.2); }
        .alert-success { background: #f0fdf4; color: #166534; border: 1px solid rgba(34, 197, 94, 0.2); }

        .hint { font-size: 0.75rem; color: var(--text-dim); margin-top: 4px; display: block; font-weight: 500; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon-box">
            <i class="fa-solid fa-shield-halved"></i>
        </div>
        <h2>Secure Your Profile</h2>
        <p class="desc">To protect your account and enable password recovery, please set your security questions and update your default password.</p>
        
        <?php if($error): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation" style="margin-top: 3px;"></i>
                <div><?= $error ?></div>
            </div>
        <?php endif; ?>

        <?php if($success): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check" style="margin-top: 3px;"></i>
                <div><?= $success ?></div>
            </div>
        <?php endif; ?>

        <form method="POST" class="form-section">
            <label>SECURITY QUESTION 1</label>
            <div style="font-size: 0.9rem; font-weight: 600; margin-bottom: 8px;"><?= $q1_text ?></div>
            <input type="text" name="ans1" placeholder="Your answer" required autofocus spellcheck="false" autocomplete="off">
            <span class="hint">Answers are not case-sensitive but must match exactly for recovery.</span>

            <label>SECURITY QUESTION 2</label>
            <div style="font-size: 0.9rem; font-weight: 600; margin-bottom: 8px;"><?= $q2_text ?></div>
            <input type="text" name="ans2" placeholder="Your answer" required spellcheck="false" autocomplete="off">

            <hr style="margin: 32px 0; border: 0; border-top: 1px solid var(--border);">

            <label>NEW PASSWORD (OPTIONAL)</label>
            <input type="password" name="new_password" placeholder="Leave blank to keep current" autocomplete="new-password">
            <span class="hint">Recommended to change your default password now.</span>

            <label>CONFIRM NEW PASSWORD</label>
            <input type="password" name="confirm_password" placeholder="Confirm new password" autocomplete="new-password">

            <button type="submit" class="btn">Save Security Profile</button>
        </form>
    </div>
</body>
</html>
