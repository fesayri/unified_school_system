<?php
session_start();
require_once 'includes/db_connect.php';

// Security: Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: index");
    exit();
}

$voter_id = $_SESSION['user_id'];

// --- CASE 1: FINAL CONFIRMATION (Saving to Database) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_final_vote'])) {
    $votes = json_decode($_POST['serialized_votes'], true);

    try {
        $settings = $pdo->query("SELECT voting_mode FROM settings WHERE id = 1")->fetch();
        $current_mode = $_SESSION['active_voting_mode'] ?? $settings['voting_mode'] ?? 'room-vote';

        $pdo->beginTransaction();

        // Check if user has already voted IN THIS SPECIFIC MODE
        $check_voted = $pdo->prepare("SELECT COUNT(*) FROM votes WHERE voter_id = ? AND voting_mode = ? FOR UPDATE");
        $check_voted->execute([$voter_id, $current_mode]);
        $has_voted = $check_voted->fetchColumn() > 0;

        if ($has_voted) {
            throw new Exception("You have already cast your vote for this session type (" . ($current_mode === 'room-vote' ? 'Open Assembly' : 'Official Ballot') . ").");
        }

        $enrollment_stmt = $pdo->prepare("
            SELECT s.student_id, e.enrollment_id 
            FROM students s 
            JOIN enrollments e ON s.student_id = e.student_id 
            WHERE s.user_id = ? 
            ORDER BY e.enrollment_id DESC LIMIT 1
        ");
        $enrollment_stmt->execute([$voter_id]);
        $enrollment = $enrollment_stmt->fetch();
        $student_id = $enrollment['student_id'] ?? 0;
        $enrollment_id = $enrollment['enrollment_id'] ?? 0;

        $insert_stmt = $pdo->prepare("INSERT INTO votes (voter_id, voter_student_id, voter_enrollment_id, position_id, candidate_id, is_abstain, voting_mode) VALUES (?, ?, ?, ?, ?, ?, ?)");

        foreach ($votes as $pos_id => $candidate_ids) {
            $candidate_ids = (array)$candidate_ids;
            if (in_array('abstain', $candidate_ids)) {
                $insert_stmt->execute([$voter_id, $student_id, $enrollment_id, $pos_id, null, 1, $current_mode]);
            } else {
                foreach ($candidate_ids as $can_id) {
                    if (is_numeric($can_id)) {
                        $insert_stmt->execute([$voter_id, $student_id, $enrollment_id, $pos_id, $can_id, 0, $current_mode]);
                    }
                }
            }
        }

        $update_user = $pdo->prepare("UPDATE users SET voted = 1 WHERE id = ?");
        $update_user->execute([$voter_id]);

        $pdo->commit();
        header("Location: home"); 
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        die("Submission Failed: " . $e->getMessage());
    }
}

// --- CASE 2: REVIEW MODE (Initial Redirect from home.php) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['votes'])) {
    $votes = $_POST['votes'];

    // FETCH VOTER GRADE: Used to filter the display list
    $v_stmt = $pdo->prepare("
        SELECT sec.grade_level 
        FROM users u
        LEFT JOIN students s ON u.id = s.user_id
        LEFT JOIN enrollments e ON s.student_id = e.student_id
        LEFT JOIN sections sec ON e.section_id = sec.section_id
        WHERE u.id = ?
        ORDER BY e.enrollment_id DESC LIMIT 1
    ");
    $v_stmt->execute([$voter_id]);
    $voter_grade_str = $v_stmt->fetchColumn();
    // Extract number from Grade Level (e.g., "Grade 10" -> 10)
    $voter_grade_num = (int)filter_var($voter_grade_str, FILTER_SANITIZE_NUMBER_INT);

    // Fetch the current voting mode to correctly look up candidate names
    $mode_row = $pdo->query("SELECT voting_mode FROM settings WHERE id = 1")->fetch();
    $current_voting_mode = $mode_row['voting_mode'] ?? 'room-vote';

    $pos_ids = array_keys($votes);
    $ordered_positions = [];
    
    if (!empty($pos_ids)) {
        $placeholders = implode(',', array_fill(0, count($pos_ids), '?'));
        $sort_query = "SELECT position_id, description FROM positions WHERE position_id IN ($placeholders) ORDER BY 
            CASE 
                WHEN description = 'President' THEN 1
                WHEN description = 'Vice President' THEN 2
                WHEN description = 'Secretary' THEN 3
                WHEN description = 'Treasurer' THEN 4
                WHEN description = 'Auditor' THEN 5
                WHEN description = 'Public Information Officer (PIO)' THEN 6
                WHEN description = 'Sergeant-at-Arms' THEN 7
                WHEN description = 'Peace Officer' THEN 8
                WHEN description LIKE '%Grade 7 Representative%' THEN 9
                WHEN description LIKE '%Grade 8 Representative%' THEN 10
                WHEN description LIKE '%Grade 9 Representative%' THEN 11
                WHEN description LIKE '%Grade 10 Representative%' THEN 12
                WHEN description LIKE '%Grade 11 Representative%' THEN 13
                WHEN description LIKE '%Grade 12 Representative%' THEN 14
                ELSE 15
            END ASC";
        $stmt_ordered = $pdo->prepare($sort_query);
        $stmt_ordered->execute($pos_ids);
        $ordered_positions = $stmt_ordered->fetchAll();
    }
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Final Review | E-Vote</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
        <style>
            :root { --brand-primary: #2563eb; --brand-success: #198754; --bg-light: #f4f7f6; }
            body { background-color: var(--bg-light); font-family: 'Inter', sans-serif; color: #333; }
            .review-container { max-width: 750px; margin: 50px auto; }
            .review-card { background: white; border-radius: 15px; border: 1px solid #e0e0e0; padding: 40px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
            .result-row { display: flex; justify-content: space-between; align-items: center; padding: 15px 0; border-bottom: 1px solid #f0f0f0; }
            .result-row:last-child { border-bottom: none; }
            .pos-label { font-weight: 600; color: #333; font-size: 1.05rem; }
            .selection-val { color: #666; font-size: 1.05rem; text-align: right; }
            .abstain-val { color: #FFB800; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; }
            .btn-confirm { background-color: var(--brand-success); color: white; border-radius: 30px; padding: 12px 35px; font-weight: 600; border: none; transition: all 0.2s; }
            .btn-confirm:hover { background-color: #146c43; transform: translateY(-1px); }
            .status-indicator { height: 6px; width: 100%; background: #e2e8f0; border-radius: 10px; margin-bottom: 30px; }
            .status-progress { height: 100%; width: 100%; background: var(--brand-primary); border-radius: 10px; }
        </style>
    </head>
    <body class="py-5">
        <div class="container review-container">
            <div class="status-indicator"><div class="status-progress"></div></div>

            <div class="review-card">
                <div class="text-center mb-5">
                    <h3 class="fw-bold">Final Ballot Review</h3>
                    <p class="text-muted">Please confirm your choices before finalizing your vote.</p>
                </div>

                <div class="ballot-summary mb-5">
                    <?php 
                    foreach ($ordered_positions as $pos): 
                        $pos_id = $pos['position_id'];
                        $pos_desc = $pos['description'];
                        $candidate_ids = (array)$votes[$pos_id];

                        // DISPLAY FILTERING logic
                        if (stripos($pos_desc, 'Representative') !== false) {
                            preg_match('/\d+/', $pos_desc, $matches);
                            $pos_grade = isset($matches[0]) ? (int)$matches[0] : null;
                            
                            // If this position is for a different grade than the voter, hide it
                            if ($pos_grade !== null && $pos_grade !== $voter_grade_num) {
                                continue;
                            }
                        }
                    ?>
                        <div class="result-row">
                            <div class="pos-label"><?php echo htmlspecialchars($pos_desc); ?></div>
                            <div class="selection-val">
                                <?php 
                                if (in_array('abstain', $candidate_ids)) {
                                    echo '<span class="abstain-val">ABSTAINED</span>';
                                } else {
                                    $names = [];
                                    foreach ($candidate_ids as $can_id) {
                                        if (!is_numeric($can_id)) continue;
                                        // First try: lookup via official candidates table (selected-vote mode)
                                        $c_stmt = $pdo->prepare("SELECT u.full_name FROM users u JOIN students s ON u.id = s.user_id JOIN candidates c ON s.student_id = c.student_id WHERE c.candidate_id = ?");
                                        $c_stmt->execute([$can_id]);
                                        $res = $c_stmt->fetchColumn();
                                        if ($res) {
                                            $names[] = $res;
                                        } else {
                                            // Fallback: lookup by student_id directly (open-assembly mode)
                                            $s_stmt = $pdo->prepare("SELECT u.full_name FROM users u JOIN students s ON u.id = s.user_id WHERE s.student_id = ?");
                                            $s_stmt->execute([$can_id]);
                                            $res2 = $s_stmt->fetchColumn();
                                            if ($res2) $names[] = $res2;
                                        }
                                    }
                                    echo !empty($names) 
                                        ? '<span class="fw-bold text-dark">' . htmlspecialchars(implode(", ", $names)) . '</span>'
                                        : '<span class="text-warning small">Abstained</span>';
                                }
                                ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="alert alert-warning border-0 text-center mb-4 py-3" style="border-radius: 12px; background-color: #fff9e6;">
                    <small class="fw-bold text-dark">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> Confirmed ballots are permanent and cannot be modified.
                    </small>
                </div>

                <div class="d-flex justify-content-center gap-3">
                    <form method="POST">
                        <input type="hidden" name="serialized_votes" value='<?php echo json_encode($votes); ?>'>
                        <button type="submit" name="confirm_final_vote" class="btn btn-confirm shadow-sm">
                            <i class="bi bi-check-circle me-2"></i>CONFIRM & SUBMIT
                        </button>
                    </form>
                </div>
                
                <div class="text-center mt-3">
                    <a href="home" class="text-decoration-none text-muted small"><i class="bi bi-arrow-left me-1"></i>Edit Selections</a>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
} else {
    header("Location: home");
    exit();
}
?>
