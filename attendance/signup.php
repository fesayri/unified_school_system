<?php
session_start();
require_once 'includes/db_connect.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activate_lrn'])) {
    
    // 1. Data Collection
    $student_id_input = trim($_POST['student_id_input'] ?? ''); 
    $lrn_no           = trim($_POST['lrn_no'] ?? '');           
    $chosen_username  = trim($_POST['username'] ?? '');         
    $fullname         = trim($_POST['fullname'] ?? '');
    
    // Grade (Numbered) and Section (Mixed letters/numbers)
    $grade_level      = trim($_POST['grade_level'] ?? '');
    $section_name     = trim($_POST['section_name'] ?? '');
    $formatted_section = "Grade " . $grade_level . " - " . $section_name;

    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $ans1             = strtolower(trim($_POST['ans1'] ?? '')); 
    $ans2             = strtolower(trim($_POST['ans2'] ?? ''));
    
    // Schedule selection
    $sch_start        = $_POST['sch_start'] ?? '08:00:00';
    $sch_end          = $_POST['sch_end'] ?? '16:30:00';

    if (empty($student_id_input) || empty($lrn_no) || empty($grade_level) || empty($section_name)) {
        $message = "<div class='alert alert-danger shadow-sm'>All fields are required!</div>";
    } elseif ($password !== $confirm_password) {
        $message = "<div class='alert alert-danger shadow-sm'>Passwords do not match!</div>";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE id_number = ?");
            $stmt->execute([$student_id_input]);
            $user = $stmt->fetch();

            if (!$user) {
                $message = "<div class='alert alert-danger shadow-sm'><strong>Access Denied:</strong> ID # <strong>$student_id_input</strong> is not authorized.</div>";
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $update_sql = "UPDATE users SET 
                                full_name = :fname, 
                                username = :uname, 
                                password_hash = :pword,
                                grade_level = :g_level,
                                section = :sect_formatted,
                                lrn_number = :lrn,
                                sec_q1_ans = :ans1,
                                sec_q2_ans = :ans2,
                                schedule_start = :s_start,
                                schedule_end = :s_end,
                                status = 'active'
                               WHERE id_number = :sid";
                
                $update_stmt = $pdo->prepare($update_sql);
                $result = $update_stmt->execute([
                    ':fname'          => $fullname,
                    ':uname'          => $chosen_username,
                    ':pword'          => $hashed_password,
                    ':g_level'        => $grade_level,      
                    ':sect_formatted' => $formatted_section, 
                    ':lrn'            => $lrn_no,
                    ':ans1'           => $ans1,
                    ':ans2'           => $ans2,
                    ':s_start'        => $sch_start,
                    ':s_end'          => $sch_end,
                    ':sid'            => $student_id_input
                ]);

                if ($result) {
                    $message = "<div class='alert alert-success shadow-sm'>Account activated! <a href='login.php' class='fw-bold'>Login here</a></div>";
                }
            }
        } catch (PDOException $e) {
            $message = "<div class='alert alert-danger shadow-sm'>System Error: " . $e->getMessage() . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Student Registration | Attendance System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; padding: 50px 0; }
        .register-card { background: white; padding: 40px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); max-width: 600px; margin: auto; position: relative; }
        .form-label { font-size: 0.75rem; font-weight: 700; color: #475569; margin-top: 15px; display: block; text-transform: uppercase; }
        .section-title { border-bottom: 2px solid #f1f5f9; padding-bottom: 5px; margin-top: 25px; color: #2563eb; font-size: 0.9rem; }
        .back-to-login { text-decoration: none; color: #64748b; font-size: 0.9rem; font-weight: 600; display: inline-flex; align-items: center; gap: 5px; margin-bottom: 20px; transition: color 0.2s; }
        .back-to-login:hover { color: #2563eb; }
    </style>
</head>
<body>
    <div class="container">
        <div class="register-card">
            <a href="login.php" class="back-to-login">
                <i class="bi bi-arrow-left"></i> Back to Login
            </a>

            <h3 class="text-center fw-bold text-primary">Student Registration</h3>
            <p class="text-center text-muted small mb-4">Complete the fields below to activate your account</p>
            
            <?php echo $message; ?>
            
            <form method="POST">
                <input type="hidden" name="activate_lrn" value="1">

                <div class="section-title fw-bold">1. Verification</div>
                <label class="form-label">Authorized Student ID</label>
                <input type="text" name="student_id_input" class="form-control" placeholder="The ID Number given by your Admin" required>

                <div class="section-title fw-bold">2. Personal & Account Details</div>
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="e.g. dcapulong" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">LRN (12-Digits)</label>
                        <input type="text" name="lrn_no" class="form-control" placeholder="Learner Reference Number" required>
                    </div>
                </div>

                <label class="form-label">Full Name</label>
                <input type="text" name="fullname" class="form-control" placeholder="First Name Last Name" required>
                
                <div class="row">
                    <div class="col-md-4">
                        <label class="form-label">Grade Level</label>
                        <select name="grade_level" class="form-control" required>
                            <option value="11">11</option>
                            <option value="12">12</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Section</label>
                        <input type="text" name="section_name" class="form-control" placeholder="e.g. Einstein, STEM-A, or 1" required>
                    </div>
                </div>

                <div class="section-title fw-bold">3. Attendance Schedule</div>
                <div class="row">
                    <div class="col-md-6">
                        <label class="form-label">Official Time-In</label>
                        <select name="sch_start" class="form-control">
                            <option value="07:30:00">7:30 AM</option>
                            <option value="07:45:00">7:45 AM</option>
                            <option value="08:00:00" selected>8:00 AM</option>
                            <option value="08:15:00">8:15 AM</option>
                            <option value="08:30:00">8:30 AM</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Official Time-Out</label>
                        <select name="sch_end" class="form-control">
                            <option value="16:15:00">4:15 PM</option>
                            <option value="16:30:00" selected>4:30 PM</option>
                            <option value="16:45:00">4:45 PM</option>
                            <option value="17:00:00">5:00 PM</option>
                            <option value="17:15:00">5:15 PM</option>
                            <option value="17:30:00">5:30 PM</option>
                            <option value="17:45:00">5:45 PM</option>
                            <option value="18:00:00">6:00 PM</option>
                        </select>
                    </div>
                </div>

                <div class="section-title fw-bold">4. Security & Recovery</div>
                <label class="form-label">Mother’s maiden name?</label>
                <input type="text" name="ans1" class="form-control" required>

                <label class="form-label">Favorite cousin's name?</label>
                <input type="text" name="ans2" class="form-control" required>
                
                <div class="row mt-3">
                    <div class="col-md-6">
                        <label class="form-label">Create Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-primary w-100 mt-4 fw-bold py-2 shadow-sm">ACTIVATE ACCOUNT</button>
            </form>

            <div class="mt-4 text-center">
                <p class="text-muted small">Already activated? <a href="login.php" class="text-primary fw-bold text-decoration-none">Go to Login</a></p>
            </div>
        </div>
    </div>
</body>
</html>
