<?php
session_start();
require_once 'includes/db_connect.php'; 

/* --------------------------------------------------------------------------
   REDIRECT IF ALREADY LOGGED IN
-------------------------------------------------------------------------- */
if (isset($_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard");
    } elseif ($_SESSION['role'] === 'student') {
        header("Location: home");
    }
    exit();
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_btn'])) {
    
    $sid      = trim($_POST['id_number'] ?? '');
    $lrn      = trim($_POST['lrn_number'] ?? '');
    $name     = trim($_POST['full_name'] ?? '');
    $grade    = trim($_POST['grade_level'] ?? '');
    $section  = trim($_POST['section'] ?? '');
    $pass     = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    // photo upload removed per request to save storage on self-registration
    $filename = "default.png";

    if (empty($sid) || empty($lrn) || empty($name) || empty($pass) || empty($grade)) {
        $message = "Required fields marked with (*) are missing!";
    } elseif ($pass !== $confirm) {
        $message = "Passwords do not match!";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id, password_hash, full_name FROM users WHERE id_number = ?");
            $stmt->execute([$sid]);
            $user = $stmt->fetch();

            if (!$user) {
                $message = "<strong>Access Denied:</strong> This Student ID is not authorized.";
            } elseif ($user['password_hash'] !== null || !empty($user['full_name'])) {
                $message = "This ID is already registered.";
            } else {
                $hashed_password = password_hash($pass, PASSWORD_DEFAULT);
                
                $update_sql = "UPDATE users SET 
                                lrn_number = :lrn,
                                full_name = :full_name, 
                                section = :section, 
                                grade_level = :grade,
                                password_hash = :password_hash,
                                photo = :photo,
                                sec_q1_ans = :q1,
                                sec_q2_ans = :q2
                               WHERE id_number = :sid";
                
                $update_stmt = $pdo->prepare($update_sql);
                $result = $update_stmt->execute([
                    ':lrn'      => $lrn,
                    ':full_name' => $name,
                    ':section'  => $section,
                    ':grade'    => $grade,
                    ':password_hash' => $hashed_password,
                    ':photo'    => 'avatar1.png', // Fallback to existing avatar
                    ':q1'       => strtolower(trim($_POST['sec_q1'])),
                    ':q2'       => strtolower(trim($_POST['sec_q2'])),
                    ':sid'      => $sid
                ]);

                if ($result) {
                    header("Location: index?msg=password_updated");
                    exit();
                }
            }
        } catch (PDOException $e) {
            $message = "System Error: " . htmlspecialchars($e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | FIX-IT VOTE PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { --brand-dark: #1e293b; --brand-primary: #3b82f6; }
        body { 
            background: radial-gradient(circle at top right, #1e293b, #0f172a);
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 40px 0;
        }
        .register-card {
            border: none;
            border-radius: 24px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.3);
            background: white;
            padding: 40px;
        }
        .form-label {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
            color: #64748b;
            margin-bottom: 0.5rem;
        }
        .input-group {
            background: #f1f5f9;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
        }
        .input-group-text { background: none; border: none; color: #94a3b8; }
        .form-control, .form-select { background: none; border: none; padding: 10px 12px; }
        .form-control:focus, .form-select:focus { box-shadow: none; background: none; }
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
        <div class="col-sm-11 col-md-9 col-lg-7 col-xl-6 mx-auto">
            <div class="register-card">
                
                <div class="brand-header-box">
                    <div class="d-flex align-items-center mb-1">
                        <div class="bg-primary rounded-3 p-2 me-2 shadow-sm">
                            <i class="bi bi-person-plus-fill text-white fs-5"></i>
                        </div>
                        <h4 class="fw-bold tracking-tight text-white mb-0">
                            FIX-IT <span class="text-primary">VOTE</span>
                        </h4>
                    </div>
                    <div class="ps-5">
                        <span class="badge bg-dark text-white-50 border border-secondary" style="font-size: 0.6rem; letter-spacing: 1px;">
                            PROFILE REGISTRATION
                        </span>
                    </div>
                </div>

                <?php if($message): ?>
                    <div class="alert alert-danger border-0 small text-center py-2 mb-4">
                        <i class="bi bi-exclamation-circle me-2"></i><?= $message ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="register_btn" value="1">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Authorized ID *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-card-checklist"></i></span>
                                <input type="text" name="id_number" class="form-control" placeholder="Student ID" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">LRN Number *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-hash"></i></span>
                                <input type="text" name="lrn_number" class="form-control" placeholder="12-digit LRN" required>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Full Name *</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                            <input type="text" name="full_name" class="form-control" placeholder="Surname, First Name M.I." required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Grade Level *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-mortarboard-fill"></i></span>
                                <select name="grade_level" class="form-select" required>
                                    <option value="" selected disabled>Select</option>
                                    <?php for($i=7; $i<=12; $i++): ?>
                                        <option value="<?= $i ?>">Grade <?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Section *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-door-closed-fill"></i></span>
                                <input type="text" name="section" class="form-control" placeholder="Section Name" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Password *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Confirm Password *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-shield-lock-fill"></i></span>
                                <input type="password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Security Q1: Mother's Maiden Name? *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                                <input type="text" name="sec_q1" class="form-control" placeholder="Answer 1" required>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Security Q2: Favorite Cousin? *</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                                <input type="text" name="sec_q2" class="form-control" placeholder="Answer 2" required>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 mb-4 shadow-sm">
                        CREATE PROFILE <i class="bi bi-arrow-right-circle-fill ms-2"></i>
                    </button>

                    <div class="text-center border-top pt-3">
                        <p class="small text-muted mb-0">Already have an account? 
                            <a href="index" class="text-primary text-decoration-none fw-bold">Return to Login</a>
                        </p>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>

