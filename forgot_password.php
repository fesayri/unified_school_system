<?php
require_once 'config.php';

$step = 1;
$user_id = null;
$error = "";

// Define specific security questions (Harmonized)
$q1_text = "What is your mother’s maiden name?";
$q2_text = "What is your favorite cousin's name?";

// STEP 1: Find User
if (isset($_POST['find_user'])) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR id_number = ?");
    $stmt->execute([$_POST['login_input'], $_POST['login_input']]);
    if ($u = $stmt->fetch()) {
        $user_id = $u['id'];
        $step = 2;
    } else { 
        $error = "Account not found in our directory."; 
    }
}

// STEP 2: Verify Answers
if (isset($_POST['verify_questions'])) {
    $user_id = $_POST['user_id'];
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND sec_q1_ans = ? AND sec_q2_ans = ?");
    $stmt->execute([
        $user_id, 
        strtolower(trim($_POST['ans1'])), 
        strtolower(trim($_POST['ans2']))
    ]);
    
    if ($stmt->fetch()) {
        $step = 3;
    } else { 
        $error = "Incorrect security answers. Please try again."; 
        $step = 2; 
        $user_id = $_POST['user_id'];
    }
}

// STEP 3: Reset Password
if (isset($_POST['reset_now'])) {
    $user_id = $_POST['user_id'];
    $new_pw = password_hash($_POST['new_pw'], PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    if($stmt->execute([$new_pw, $user_id])) {
        header("location: login?reset=success");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Recovery | Unified Hub</title>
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
        }

        .card { 
            background: var(--card-glass); 
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            padding: 48px; 
            border-radius: 32px; 
            width: 400px; 
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
            border: 1px solid var(--border); 
            text-align: center;
        }

        h3 { font-size: 1.75rem; font-weight: 800; letter-spacing: -0.03em; margin: 0 0 16px 0; }
        p.desc { font-size: 0.9rem; color: var(--text-dim); margin-bottom: 32px; font-weight: 500; }

        label { display: block; text-align: left; font-size: 0.85rem; font-weight: 700; color: var(--text-dim); margin-top: 20px; }
        
        input { 
            width: 100%; 
            padding: 14px 16px; 
            margin: 8px 0; 
            border-radius: 12px; 
            border: 1px solid var(--border); 
            background: #fff; 
            box-sizing: border-box; 
            transition: all 0.2s; 
            font-family: inherit;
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
            margin-top: 24px; 
            transition: all 0.2s; 
            font-family: inherit;
            box-shadow: 0 10px 15px -3px rgba(37, 99, 235, 0.2);
        }
        .btn:hover { background: #1d4ed8; transform: translateY(-1px); }

        .error { 
            background: #fee2e2; 
            color: #991b1b; 
            padding: 12px; 
            border-radius: 12px; 
            font-size: 0.85rem; 
            margin-bottom: 24px; 
            border: 1px solid rgba(239, 68, 68, 0.2); 
            font-weight: 600;
        }

        .back-link { 
            display: block; 
            margin-top: 24px; 
            font-size: 0.9rem; 
            color: var(--text-dim); 
            text-decoration: none; 
            font-weight: 700;
        }
        .back-link:hover { color: var(--primary); }
    </style>
</head>
<body>
    <div class="card">
        <h3>Account Recovery</h3>
        
        <?php if($error) echo "<div class='error'><i class='fa-solid fa-circle-exclamation'></i> $error</div>"; ?>

        <?php if($step == 1): ?>
            <p class="desc">Enter your Username or Institutional ID to find your authorized profile.</p>
            <form method="POST">
                <input type="text" name="login_input" placeholder="Username or ID Number" required autofocus spellcheck="false">
                <button type="submit" name="find_user" class="btn">Locate Account</button>
            </form>

        <?php elseif($step == 2): ?>
            <p class="desc">Account localized. Please verify your identity by answering your security questions.</p>
            <form method="POST">
                <input type="hidden" name="user_id" value="<?= $user_id ?>">
                
                <label><?= htmlspecialchars($q1_text) ?></label>
                <input type="text" name="ans1" required autofocus spellcheck="false" autocomplete="off">
                
                <label><?= htmlspecialchars($q2_text) ?></label>
                <input type="text" name="ans2" required spellcheck="false" autocomplete="off">
                
                <button type="submit" name="verify_questions" class="btn">Verify Answers</button>
            </form>

        <?php elseif($step == 3): ?>
            <p class="desc">Verification successful. You may now establish a new password for your account.</p>
            <form method="POST">
                <input type="hidden" name="user_id" value="<?= $user_id ?>">
                <input type="password" name="new_pw" placeholder="New Password" required autofocus autocomplete="new-password">
                <button type="submit" name="reset_now" class="btn">Update Password</button>
            </form>
        <?php endif; ?>

        <div class="footer" style="margin-top: 32px; font-size: 0.8rem; color: var(--text-dim); border-top: 1px solid var(--border); pt-4">
            <p>Haven't set your security questions yet? <br>Please contact the <strong>School ICT Administrator</strong> to reset your access.</p>
        </div>

        <a href="login" class="back-link"><i class="fa-solid fa-arrow-left"></i> Return to Login</a>
    </div>
</body>
</html>
