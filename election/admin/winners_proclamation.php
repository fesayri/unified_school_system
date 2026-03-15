<?php
session_start();
require_once '../includes/db_connect.php';

/**
 * HELPER: CLEAN NAMES
 */
function cleanName($string) {
    if (empty($string)) return "";
    return preg_replace('/\s*\(\d+\)/', '', $string);
}

// 1. Security Check
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'teacher')) {
    header("Location: ../../login.php");
    exit();
}

$is_admin = ($_SESSION['role'] === 'admin');
$is_teacher = ($_SESSION['role'] === 'teacher');
$user_id = $_SESSION['user_id'];

// Scoped Variables
$voting_mode = $is_teacher ? 'room-vote' : 'selected-vote';
$section_id = 0;

if ($is_teacher) {
    // Get the teacher's section id
    $stmt_sec = $pdo->prepare("SELECT section_id FROM sections WHERE adviser_id = (SELECT teacher_id FROM teachers WHERE user_id = ?)");
    $stmt_sec->execute([$user_id]);
    $section_id = $stmt_sec->fetchColumn() ?: 0;
}

// Fetch Voting Status and Proclamation Lock Status
$settings = $pdo->query("SELECT voting_status, is_proclaimed FROM settings WHERE id = 1")->fetch();
$voting_status = $settings['voting_status'];
$is_proclaimed = $settings['is_proclaimed'];

$display_list = [];

if (!$voting_status && ($is_teacher || $is_proclaimed)) {
    $positions = $pdo->query("SELECT * FROM positions ORDER BY 
        CASE 
            WHEN description = 'President' THEN 1
            WHEN description = 'Vice President' THEN 2
            WHEN description = 'Secretary' THEN 3
            WHEN description = 'Treasurer' THEN 4
            ELSE 5
        END ASC")->fetchAll();
    
    // Fetch ties specifically for this mode and section
    $res_stmt = $pdo->prepare("SELECT position_id, winner_id FROM tied_resolutions WHERE voting_mode = ? AND section_id = ?");
    $res_stmt->execute([$voting_mode, $section_id]);
    $resolutions = $res_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $overall_winners_ids = [];

    foreach ($positions as $pos) {
        $max_seats = (int)$pos['max_vote'];
        $pos_id = $pos['id'];
        $forced_winner_id = $resolutions[$pos_id] ?? null;

        if ($is_admin) {
            // ADMIN: Official Ballot Tally
            $tally_stmt = $pdo->prepare("
                SELECT u.id, u.full_name, u.photo, COUNT(v.vote_id) as vote_count 
                FROM users u
                JOIN students s ON u.id = s.user_id
                JOIN candidates c ON s.student_id = c.student_id
                JOIN votes v ON c.candidate_id = v.candidate_id 
                WHERE v.position_id = ? AND v.is_abstain = 0 AND v.voting_mode = 'selected-vote'
                GROUP BY u.id 
                ORDER BY vote_count DESC
            ");
            $tally_stmt->execute([$pos_id]);
        } else {
            // TEACHER: Room Vote Tally
            $tally_stmt = $pdo->prepare("
                SELECT u.id, u.full_name, u.photo, COUNT(v.vote_id) as vote_count 
                FROM votes v 
                JOIN students s ON v.candidate_id = s.student_id 
                JOIN users u ON s.user_id = u.id 
                LEFT JOIN enrollments e ON s.student_id = e.student_id 
                WHERE v.position_id = ? 
                  AND v.is_abstain = 0 
                  AND v.voting_mode = 'room-vote' 
                  AND e.section_id = ?
                GROUP BY u.id 
                ORDER BY vote_count DESC
            ");
            $tally_stmt->execute([$pos_id, $section_id]);
        }
        $candidates = $tally_stmt->fetchAll();

        $eligible_for_threshold = [];
        foreach($candidates as $c) {
            if (!in_array($c['id'], $overall_winners_ids)) {
                $eligible_for_threshold[] = $c;
            }
        }
        $vote_values = array_column($eligible_for_threshold, 'vote_count');
        $threshold_vote = $vote_values[$max_seats - 1] ?? -1;

        $tied_ids_at_threshold = [];
        foreach($eligible_for_threshold as $er) {
            if ($er['vote_count'] == $threshold_vote && $threshold_vote > 0) {
                $tied_ids_at_threshold[] = $er['id'];
            }
        }
        $is_tie_at_threshold = (count($tied_ids_at_threshold) > ($max_seats - (isset($vote_values) ? array_search($threshold_vote, $vote_values) : 0)));

        $seats_filled = 0;
        foreach($candidates as $res) {
            if ($seats_filled >= $max_seats) break;

            $is_already_winner = in_array($res['id'], $overall_winners_ids);
            $is_forced = ($res['id'] == $forced_winner_id);
            $is_elected = false;

            if ($res['vote_count'] > 0 && !$is_already_winner) {
                if ($is_forced) {
                    $is_elected = true;
                } elseif ($seats_filled < $max_seats && !$is_tie_at_threshold) {
                    $is_elected = true;
                }
            }

            if ($is_elected) {
                $display_list[] = [
                    'id' => $res['id'], // Added ID to align with avatar logic
                    'position' => $pos['description'],
                    'name' => $res['full_name'],
                    'photo' => $res['photo'],
                    'votes' => $res['vote_count']
                ];
                $overall_winners_ids[] = $res['id'];
                $seats_filled++;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Winners Proclamation | FIX-IT VOTE PRO</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root { 
            --sidebar-bg: #1e293b; 
            --accent: #3b82f6; 
            --ui-red: #dc3545; 
            --gold: #ffc107; 
            --light-blue: #00d4ff; 
        }
        body { background-color: #f8fafc; font-family: 'Inter', sans-serif; overflow-x: hidden; }

        /* Fixed & Scrollable Sidebar */
        .sidebar { 
            height: 100vh; 
            width: 260px; 
            background: var(--sidebar-bg); 
            color: white; 
            position: fixed; 
            top: 0; left: 0;
            z-index: 1040; 
            transition: all 0.3s; 
            overflow-y: auto; 
            scrollbar-width: thin;
            scrollbar-color: #475569 transparent; 
        }
        .sidebar::-webkit-scrollbar { width: 5px; }
        .sidebar::-webkit-scrollbar-thumb { background-color: #475569; border-radius: 10px; }

        .sidebar .nav-link { color: #94a3b8; padding: 12px 20px; text-decoration: none; display: flex; align-items: center; transition: 0.3s; font-size: 0.95rem; }
        .sidebar .nav-link:hover { color: white; background: rgba(255,255,255,0.1); border-radius: 8px; }
        .sidebar .nav-link.active { background: var(--accent); color: white; border-radius: 8px; }
        .sidebar-section-title { font-size: 0.65rem; font-weight: 800; letter-spacing: 1px; color: #64748b; margin: 20px 0 10px 20px; text-transform: uppercase; }

        .main-content { margin-left: 260px; padding: 40px; width: calc(100% - 260px); min-height: 100vh; transition: all 0.3s; }

        .proclamation-card {
            background: #000; border-radius: 24px; overflow: hidden; position: relative;
            height: 75vh; min-height: 500px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        #bgVideo {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            z-index: 1; object-fit: cover; filter: brightness(0.3);
        }

        .presentation-wrap {
            height: 100%; width: 100%; display: flex; flex-direction: column;
            justify-content: center; align-items: center; color: white; 
            position: relative; z-index: 10; text-align: center; padding: 20px;
        }

        .pos-header {
            font-size: clamp(1.5rem, 5vw, 2.8rem); font-weight: 900; text-transform: uppercase;
            letter-spacing: clamp(2px, 1vw, 6px); margin-bottom: 20px;
            color: #ffffff; -webkit-text-stroke: 1px var(--light-blue);
            text-shadow: 0 0 25px rgba(0, 212, 255, 0.6), 4px 4px 10px rgba(0,0,0,0.9);
        }

        .profile-stage {
            position: relative; width: clamp(200px, 40vh, 400px); height: clamp(200px, 40vh, 400px);
            margin-bottom: 25px; flex-shrink: 0;
        }

        .winner-photo {
            width: 100%; height: 100%; object-fit: cover; border-radius: 50%; 
            border: clamp(5px, 1vw, 10px) solid var(--gold);
            box-shadow: 0 0 50px rgba(59, 130, 246, 0.5);
            animation: grand-pulse 3s infinite ease-in-out;
        }

        @keyframes grand-pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.04); }
        }

        .info-box h1 { 
            font-size: clamp(1.8rem, 6vw, 3.5rem); font-weight: 900; margin: 0; 
            color: #ffffff; -webkit-text-stroke: 1.5px var(--ui-red); 
            text-shadow: 5px 5px 20px rgba(0,0,0,1); text-transform: uppercase;
        }

        .congrats-text {
            font-size: clamp(2rem, 7vw, 4rem); font-weight: 900; font-style: italic;
            color: var(--ui-red); margin-top: 10px; text-transform: uppercase;
            text-shadow: 3px 3px 15px rgba(0,0,0,1);
            animation: fadeInOut 2s infinite alternate;
        }

        @keyframes fadeInOut {
            from { opacity: 0.7; transform: scale(0.98); }
            to { opacity: 1; transform: scale(1); }
        }

        .proclamation-tools {
            background: white; padding: 15px 30px;
            border-radius: 0 0 20px 20px; border: 1px solid #e2e8f0;
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
        }

        .mobile-header { display: none; position: sticky; top: 0; z-index: 1050; }
        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .main-content { margin-left: 0; width: 100%; padding: 20px; }
            .mobile-header { display: flex !important; }
            .proclamation-card { height: 60vh; }
        }
    </style>
</head>
<body class="bg-light">

    <div class="mobile-header bg-dark text-white p-3 justify-content-between align-items-center shadow-sm">
        <div class="d-flex align-items-center">
            <div class="bg-primary rounded-2 p-1 me-2"><i class="bi bi-tools text-white fs-6"></i></div>
            <h5 class="mb-0 fw-bold">FIX-IT <span class="text-primary">VOTE</span></h5>
        </div>
        <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas">
            <i class="bi bi-list fs-5"></i>
        </button>
    </div>

    <div class="d-flex">
        <div class="sidebar p-3 shadow text-start d-none d-lg-block no-print">
            <div class="mb-5 px-2 pt-3">
                <div class="d-flex align-items-center mb-1">
                    <div class="bg-primary rounded-3 p-2 me-2 shadow-sm">
                        <i class="bi <?php echo $_SESSION['role'] === 'admin' ? 'bi-tools' : 'bi-shield-lock-fill'; ?> text-white fs-5"></i>
                    </div>
                    <h4 class="fw-bold tracking-tight text-white mb-0">
                        <?php echo $_SESSION['role'] === 'admin' ? 'FIX-IT <span class="text-primary">VOTE</span>' : 'TEACHER <span class="text-primary">HUB</span>'; ?>
                    </h4>
                </div>
                <div class="ps-5">
                    <span class="badge bg-black text-white-50 border border-secondary" style="font-size: 0.6rem; letter-spacing: 1px;">SYSTEM PRO v2.0</span>
                </div>
            </div>

            <nav class="nav flex-column gap-1">
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a class="nav-link" href="../../index"><i class="bi bi-house-door-fill me-3"></i>Home Hub</a>
                    <a class="nav-link" href="dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Dashboard</a>
                    <div class="sidebar-section-title">Setup</div>
                    <a class="nav-link" href="positions"><i class="bi bi-list-task me-3"></i>Positions</a>
                    <a class="nav-link" href="candidates"><i class="bi bi-person-badge-fill me-3"></i>Candidates</a>
                    <?php if($voting_mode === 'selected-vote'): ?>
                    <a class="nav-link text-warning" href="selected_candidates"><i class="bi bi-person-check-fill me-3"></i>Qualify Candidates</a>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="sidebar-section-title">Teacher Control</div>
                    <a class="nav-link" href="../teacher_dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Voting Status</a>
                <?php endif; ?>

                <div class="sidebar-section-title">Live Data</div>
                <a class="nav-link" href="results"><i class="bi bi-bar-chart-fill me-3"></i>Live Results</a>
                <a class="nav-link" href="voter_logs"><i class="bi bi-journal-text me-3"></i>Voter Logs</a> 
                <a class="nav-link active" href="winners_proclamation"><i class="bi bi-megaphone-fill me-3"></i>Proclamation</a>
                <hr class="my-4 opacity-25"/>
                <a class="nav-link text-danger fw-bold mb-5" href="../logout"><i class="bi bi-box-arrow-left me-3"></i>Sign Out</a>
            </nav>
        </div>

        <div class="offcanvas offcanvas-start bg-dark text-white no-print" tabindex="-1" id="sidebarOffcanvas" style="width: 280px; --bs-offcanvas-bg: var(--sidebar-bg);">
            <div class="offcanvas-header border-bottom border-secondary">
                <h5 class="offcanvas-title fw-bold">MENU</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body p-3">
                <nav class="nav flex-column gap-1">
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <a class="nav-link" href="../../index"><i class="bi bi-house-door-fill me-3"></i>Home Hub</a>
                        <a class="nav-link" href="dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Dashboard</a>
                        <a class="nav-link" href="positions"><i class="bi bi-list-task me-3"></i>Positions</a>
                        <a class="nav-link" href="candidates"><i class="bi bi-person-badge-fill me-3"></i>Candidates</a>
                        <?php if($voting_mode === 'selected-vote'): ?>
                        <a class="nav-link text-warning" href="selected_candidates"><i class="bi bi-person-check-fill me-3"></i>Qualify Candidates</a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a class="nav-link" href="../teacher_dashboard"><i class="bi bi-grid-1x2-fill me-3"></i>Voting Status</a>
                    <?php endif; ?>

                    <a class="nav-link" href="results"><i class="bi bi-bar-chart-fill me-3"></i>Live Results</a>
                    <a class="nav-link" href="voter_logs"><i class="bi bi-journal-text me-3"></i>Voter Logs</a> 
                    <a class="nav-link active" href="winners_proclamation"><i class="bi bi-megaphone-fill me-3"></i>Proclamation</a>
                    <hr class="my-4 opacity-25"/>
                    <a class="nav-link text-danger fw-bold" href="../logout"><i class="bi bi-box-arrow-left me-3"></i>Sign Out</a>
                </nav>
            </div>
        </div>

        <div class="main-content">
            <div class="mb-4 no-print">
                <h2 class="fw-bold text-dark mb-1">Grand Proclamation Stage</h2>
                <p class="text-muted mb-0">Showcasing the Official Winners</p>
            </div>

            <div class="proclamation-card shadow-lg">
                <video autoplay muted loop playsinline id="bgVideo">
                    <source src="../assets/video/celebration.mp4" type="video/mp4">
                </video>

                <?php if ($voting_status): ?>
                    <div class="presentation-wrap">
                        <i class="bi bi-hourglass-split text-warning display-1 mb-4"></i>
                        <h2 class="fw-bold text-white">Election Still Ongoing</h2>
                    </div>
                <?php elseif (!$is_proclaimed): ?>
                    <div class="presentation-wrap">
                        <i class="bi bi-shield-lock text-primary display-1 mb-4"></i>
                        <h2 class="fw-bold text-white">Results are Locked</h2>
                    </div>
                <?php elseif (empty($display_list)): ?>
                    <div class="presentation-wrap">
                        <h2 class="fw-bold text-white">No winners to display.</h2>
                    </div>
                <?php else: ?>
                    <div id="winnerCarousel" class="carousel slide carousel-fade h-100" data-bs-ride="carousel" data-bs-interval="5000">
                        <div class="carousel-inner h-100">
                            <?php foreach ($display_list as $index => $winner): 
                                // ALIGNED AVATAR LOGIC
                                $img_file = $winner['photo'];
                                if (!empty($img_file) && file_exists("../assets/img/candidates/" . $img_file)) {
                                    $display_img = "../assets/img/candidates/" . $img_file;
                                } else {
                                    $avatar_num = ($winner['id'] % 3) + 1;
                                    $display_img = "../assets/img/candidates/avatar" . $avatar_num . ".png";
                                }
                            ?>
                            <div class="carousel-item h-100 <?php echo $index === 0 ? 'active' : ''; ?>">
                                <div class="presentation-wrap">
                                    <div class="pos-header"><?php echo htmlspecialchars($winner['position']); ?></div>
                                    <div class="profile-stage">
                                        <img src="<?= $display_img; ?>" class="winner-photo shadow" onerror="this.src='../assets/img/candidates/avatar1.png'">
                                    </div>
                                    <div class="info-box">
                                        <h1><?php echo htmlspecialchars($winner['name']); ?></h1>
                                        <div class="congrats-text">Congratulations!</div>
                                        <div class="mt-2 text-white-50">Total Votes: <?php echo $winner['votes']; ?></div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="proclamation-tools shadow-sm no-print">
                <div class="small fw-bold text-muted"><i class="bi bi-broadcast text-danger me-2"></i>Official Winners (Sequential - 5s)</div>
                <div class="d-flex gap-2">
                    <button onclick="toggleCarousel()" id="playPauseBtn" class="btn btn-dark btn-sm rounded-pill px-4">Pause</button>
                    <button onclick="toggleFullScreen()" class="btn btn-primary btn-sm rounded-pill px-4">Fullscreen</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const myCarousel = document.getElementById('winnerCarousel');
        const carouselInstance = myCarousel ? new bootstrap.Carousel(myCarousel, { 
            interval: 5000, 
            ride: 'carousel',
            pause: false
        }) : null;
        
        let isPaused = false;

        function toggleCarousel() {
            if(!carouselInstance) return;
            const btn = document.getElementById('playPauseBtn');
            if (isPaused) { 
                carouselInstance.cycle(); 
                btn.innerText = 'Pause'; 
                isPaused = false; 
            } else { 
                carouselInstance.pause(); 
                btn.innerText = 'Play'; 
                isPaused = true; 
            }
        }

        function toggleFullScreen() {
            const stage = document.querySelector('.proclamation-card');
            if (!document.fullscreenElement) { 
                stage.requestFullscreen().catch(err => {
                    alert(`Error attempting to enable full-screen mode: ${err.message}`);
                });
            } else { 
                document.exitFullscreen(); 
            }
        }
    </script>
</body>
</html>
