<?php
session_start();
require_once 'includes/db_connect.php';

// 1. Security Check: Must be logged in as a voter with a reset requirement
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'voter') {
    header("Location: index");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = "";

// 2. Handle Password Update
if ($_SERVER["REQUEST_METHOD"] === 'POST') {
    $new_pass = $_POST['new_password'];
    $confirm_pass = $_POST['confirm_password'];

    if (strlen($new_pass) < 6) {
        $error = "Password must be at least 6 characters long.";
    } elseif ($new_pass !== $confirm_pass) {
        $error = "Passwords do not match.";
    } elseif ($new_pass === '123456') {
        $error = "You cannot use the temporary password. Please choose a unique one.";
    } else {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        
        // Update password and clear the reset flag
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, reset_required = 0 WHERE id = ?");
        if ($stmt->execute([$hashed, $user_id])) {
            // Log them out so they can log back in with the new secure credentials
            session_destroy();
            header("Location: index?msg=password_updated");
            exit();
        } else {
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
    <title>Secure Your Account | FIX-IT VOTE PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --brand-dark: #1e293b; --brand-primary: #3b82f6; }
        body { 
            background: radial-gradient(circle at top right, #1e293b, #0f172a);
            font-family: 'Inter', sans-serif;
            height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-card {
            border: none;
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
            background: white;
            padding: 40px;
        }
        .form-label {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
            color: #64748b;
        }
        .input-group {
            background: #f1f5f9;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .input-group-text { background: none; border: none; color: #94a3b8; }
        .form-control { background: none; border: none; padding: 12px; }
        .form-control:focus { box-shadow: none; background: none; }
        .btn-primary {
            background-color: var(--brand-primary);
            border: none;
            border-radius: 12px;
            padding: 14px;
            font-weight: 600;
        }
        .brand-header-box {
            background: var(--brand-dark);
            margin: -40px -40px 30px -40px;
            padding: 30px;
            border-radius: 20px 20px 0 0;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="row">
        <div class="col-sm-10 col-md-8 col-lg-5 col-xl-4 mx-auto">
            <div class="login-card">
                
                <div class="brand-header-box text-center">
                    <div class="d-flex align-items-center justify-content-center mb-2">
                        <div class="bg-primary rounded-3 p-2 me-2 shadow-sm">
                            <i class="bi bi-shield-lock text-white fs-5"></i>
                        </div>
                        <h4 class="fw-bold tracking-tight text-white mb-0">SECURE <span class="text-primary">ACCOUNT</span></h4>
                    </div>
                    <p class="text-white-50 small mb-0">Mandatory Password Update</p>
                </div>

                <?php if($error): ?>
                    <div class="alert alert-danger border-0 small text-center py-2 mb-4">
                        <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info border-0 small text-center py-2 mb-4">
                        Your account was recently reset. Please set a new private password to continue.
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-4">
                        <label class="form-label">New Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                            <input type="password" name="new_password" class="form-control" placeholder="At least 6 characters" required autofocus>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Confirm New Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-check-all"></i></span>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat new password" required>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mb-2 shadow-sm">
                        UPDATE & SECURE <i class="bi bi-arrow-right-short ms-1"></i>
                    </button>

                    <div class="text-center mt-3">
                        <a href="logout" class="text-muted small text-decoration-none">Cancel and Logout</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>
