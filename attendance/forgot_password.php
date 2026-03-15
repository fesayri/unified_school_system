<?php
require_once 'config.php';

$step = 1;
$user_id = null;
$error = "";

// Define your specific questions here
$q1_text = "What is your mother’s maiden name?";
$q2_text = "What is your favorite cousin's name?";

// STEP 1: Find User by Username or ID Number
if (isset($_POST['find_user'])) {
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR id_number = ?");
    $stmt->execute([$_POST['login_input'], $_POST['login_input']]);
    if ($u = $stmt->fetch()) {
        $user_id = $u['id'];
        $step = 2;
    } else { 
        $error = "User not found in our system."; 
    }
}

// STEP 2: Verify Answers to Security Questions
if (isset($_POST['verify_questions'])) {
    $user_id = $_POST['user_id'];
    
    // Answers are cross-checked in lowercase for user convenience
    $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ? AND sec_q1_ans = ? AND sec_q2_ans = ?");
    $stmt->execute([
        $user_id, 
        strtolower(trim($_POST['ans1'])), 
        strtolower(trim($_POST['ans2']))
    ]);
    
    if ($stmt->fetch()) {
        $step = 3;
    } else { 
        $error = "The answers provided are incorrect."; 
        $step = 2; 
        $user_id = $_POST['user_id']; // Retain user context for the retry
    }
}

// STEP 3: Reset Password
if (isset($_POST['reset_now'])) {
    $user_id = $_POST['user_id'];
    $new_pw = password_hash($_POST['new_pw'], PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
    if($stmt->execute([$new_pw, $user_id])) {
        // Redirect back to login with a success indicator
        header("location: login.php?reset=success");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password | School System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        :root { --primary: #3b82f6; --bg: #0f172a; }
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; background: var(--bg); color: white; display: flex; height: 100vh; align-items: center; justify-content: center; margin: 0; }
        .card { background: rgba(30, 41, 59, 0.8); backdrop-filter: blur(10px); padding: 40px; border-radius: 24px; width: 380px; border: 1px solid rgba(255,255,255,0.1); text-align: center; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); }
        h3 { margin-bottom: 20px; color: #fff; letter-spacing: -0.025em; }
        label { display: block; text-align: left; font-size: 0.85rem; color: #94a3b8; margin-top: 15px; font-weight: 500; }
        input { width: 100%; padding: 12px; margin: 8px 0; border-radius: 10px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15, 23, 42, 0.6); color: white; box-sizing: border-box; transition: 0.2s; }
        input:focus { outline: none; border-color: var(--primary); background: rgba(15, 23, 42, 0.8); }
        .btn { width: 100%; padding: 14px; background: var(--primary); color: white; border: none; border-radius: 10px; font-weight: 700; cursor: pointer; margin-top: 20px; transition: background 0.2s; }
        .btn:hover { background: #2563eb; }
        .error { background: rgba(239, 68, 68, 0.1); color: #f87171; padding: 10px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 15px; border: 1px solid rgba(239, 68, 68, 0.2); }
        .back-link { display: block; margin-top: 20px; font-size: 0.85rem; color: #64748b; text-decoration: none; transition: color 0.2s; }
        .back-link:hover { color: #94a3b8; }
    </style>
</head>
<body>
    <div class="card">
        <h3>Account Recovery</h3>
        
        <?php if($error) echo "<div class='error'>$error</div>"; ?>

        <?php if($step == 1): ?>
            <p style="color: #94a3b8; font-size: 0.9rem;">Enter your Username or ID Number to verify your account.</p>
            <form method="POST">
                <input type="text" name="login_input" placeholder="Username or ID Number" required autofocus autocomplete="off">
                <button type="submit" name="find_user" class="btn">Search Account</button>
            </form>

        <?php elseif($step == 2): ?>
            <p style="color: #94a3b8; font-size: 0.9rem;">Identity found. Please answer your security questions.</p>
            <form method="POST">
                <input type="hidden" name="user_id" value="<?= $user_id ?>">
                
                <label><?= htmlspecialchars($q1_text) ?></label>
                <input type="text" name="ans1" required autofocus autocomplete="off">
                
                <label><?= htmlspecialchars($q2_text) ?></label>
                <input type="text" name="ans2" required autocomplete="off">
                
                <button type="submit" name="verify_questions" class="btn">Verify Answers</button>
            </form>

        <?php elseif($step == 3): ?>
            <p style="color: #94a3b8; font-size: 0.9rem;">Verification successful. Enter your new password below.</p>
            <form method="POST">
                <input type="hidden" name="user_id" value="<?= $user_id ?>">
                <input type="password" name="new_pw" placeholder="New Password" required autofocus autocomplete="new-password">
                <button type="submit" name="reset_now" class="btn">Update Password</button>
            </form>
        <?php endif; ?>

        <a href="login.php" class="back-link">Return to Login</a>
    </div>
</body>
</html>
