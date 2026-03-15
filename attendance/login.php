<?php
session_start();
// This sub-login is deprecated. Redirecting to the Unified Login.
header("location: ../login.php");
exit;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | Attendance System</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, sans-serif; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); display: flex; height: 100vh; align-items: center; justify-content: center; margin: 0; color: #f8fafc; }
        .login-card { background: rgba(255, 255, 255, 0.05); backdrop-filter: blur(10px); padding: 40px; border-radius: 24px; border: 1px solid rgba(255, 255, 255, 0.1); box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); width: 380px; }
        h2 { margin-bottom: 8px; font-weight: 700; text-align: center; color: #fff; letter-spacing: -0.025em; }
        p.subtitle { text-align: center; color: #94a3b8; margin-bottom: 30px; font-size: 0.9rem; }
        input { width: 100%; padding: 14px; margin-bottom: 15px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px; box-sizing: border-box; color: white; font-size: 1rem; transition: all 0.2s; }
        input:focus { outline: none; border-color: #3b82f6; background: rgba(255, 255, 255, 0.1); box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2); }
        button { width: 100%; padding: 14px; background: #3b82f6; color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; font-size: 1rem; transition: transform 0.1s, background 0.2s; }
        button:hover { background: #2563eb; }
        button:active { transform: scale(0.98); }
        .error { background: rgba(239, 68, 68, 0.1); color: #f87171; padding: 12px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 20px; text-align: center; border: 1px solid rgba(239, 68, 68, 0.2); }
        .success { background: rgba(34, 197, 94, 0.1); color: #4ade80; padding: 12px; border-radius: 8px; font-size: 0.85rem; margin-bottom: 20px; text-align: center; border: 1px solid rgba(34, 197, 94, 0.2); }
        .footer-links { margin-top: 25px; display: flex; flex-direction: column; gap: 10px; align-items: center; font-size: 0.85rem; }
        .footer-links a { color: #94a3b8; text-decoration: none; transition: color 0.2s; }
        .footer-links a:hover { color: #3b82f6; text-decoration: underline; }
        .signup-btn { color: #3b82f6 !important; font-weight: 600; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>School Portal</h2>
        <p class="subtitle">Enter your credentials to continue</p>
        
        <?php if(isset($error)) echo "<div class='error'>$error</div>"; ?>
        <?php if($signup_success) echo "<div class='success'>✅ Account created! Please log in.</div>"; ?>
        
        <form method="POST">
            <input type="text" name="username" placeholder="Username or ID Number" required autofocus>
            <input type="password" name="password" placeholder="Password" required autocomplete="off">
            <button type="submit">Sign In</button>
        </form>

        <div class="footer-links">
            <a href="signup.php" class="signup-btn">New student? Sign-up here</a>
            <a href="forgot_password.php">Forgot password?</a>
        </div>
    </div>
</body>
</html>
