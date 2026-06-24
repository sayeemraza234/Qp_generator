<?php
require_once __DIR__ . '/includes/session.php';
require_once "includes/config.php";

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: index.php");
    exit;
}

if (!isset($_GET["topic"])) {
    $_SESSION['error'] = "No topic selected.";
    header("location: dashboard.php");
    exit;
}

$topic = trim($_GET["topic"]);
$faculty_id = $_SESSION["id"];

$allowed_difficulties = ['all', 'easy', 'medium', 'hard'];
$filterDifficulty = isset($_GET['difficulty']) && in_array($_GET['difficulty'], $allowed_difficulties) ? $_GET['difficulty'] : 'all';

$questions = [];
$params = [$faculty_id, $topic];
$types = "is";

// Determine if a display_order column exists. If it does, use it for ordering.
$orderClause = "ORDER BY created_at DESC";
try {
    $conn = getDbConnection();
    $colStmt = $conn->prepare("SHOW COLUMNS FROM `questions` LIKE 'display_order'");
    $colStmt->execute();
    $colRes = $colStmt->get_result();
    if ($colRes && $colRes->num_rows > 0) {
        $orderClause = "ORDER BY COALESCE(display_order, 0) ASC, created_at DESC";
    }
    $colStmt->close();
} catch (Exception $e) {
    // keep default orderClause on any error
}

$sql = "SELECT * FROM questions WHERE faculty_id = ? AND topic = ?";
if ($filterDifficulty !== 'all') {
    $sql .= " AND difficulty = ?";
    $params[] = $filterDifficulty;
    $types .= "s";
}
$sql .= " " . $orderClause;

try {
    // Use earlier connection if available
    if (!isset($conn)) {
        $conn = getDbConnection();
    }
    $stmt = executeQuery($conn, $sql, $types, $params);
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $questions[] = $row;
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("View Questions Error: " . $e->getMessage());
    $_SESSION['error'] = "An error occurred while fetching questions.";
    header("location: dashboard.php");
    exit;
}

// Remember context for Google Form generation
$_SESSION['google_form_topic'] = $topic;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Questions - <?php echo htmlspecialchars($topic); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250828" rel="stylesheet">
    <style>
        /* Minimal, dark-theme friendly adjustments to preserve original site look */
        .question-card { padding: 16px; border-radius: 10px; background: transparent; color: inherit; }
        .options-list { margin: 0; padding: 0; list-style: none; }
        /* Keep option boxes subtle on dark background (similar to original design)
           - gentle off-white/transparent background so they read well on both light and dark themes */
        .options-list .option {
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 10px;
            background: rgba(255,255,255,0.04);
            border: 1px solid rgba(255,255,255,0.06);
            color: rgba(255,255,255,0.92);
            font-weight: 500;
        }
        .option-letter { font-weight: 700; color: rgba(255,255,255,0.75); margin-right: 10px; }
        .question-card .panel { background: transparent; box-shadow: none; }
        .action-btns .btn { padding: 6px 8px; }
        .toast-container { position: fixed; top: 22px; right: 22px; z-index: 1100; }
        .question-card h5 { color: #9ad3ff; }
        .question-card p.fw-bold { color: rgba(255,255,255,0.95); font-size: 1.02rem; }
        .correct-answer { color: #b8f3c7; }
        .explanation small { color: rgba(255,255,255,0.65); }
        .badge.bg-secondary { background: rgba(255,255,255,0.06); color: rgba(255,255,255,0.9); }
        /* Buttons: subtle outlines for move, and a compact red delete icon like original */
        .action-btns .btn-outline-secondary { color: rgba(255,255,255,0.9); border-color: rgba(255,255,255,0.06); }
        .action-btns .btn-outline-secondary:hover { background: rgba(255,255,255,0.03); }
        .action-btns .btn-outline-danger { color: #fff; border-color: rgba(255,255,255,0.06); }
        /* Correct answer highlight */
        .option.correct {
            background: linear-gradient(90deg, rgba(72,187,120,0.18), rgba(72,187,120,0.12));
            border-color: rgba(72,187,120,0.35);
            color: #e9fff3;
            position: relative;
            box-shadow: 0 6px 18px rgba(72,187,120,0.08);
            transform: translateY(-2px);
            transition: transform 220ms ease, box-shadow 220ms ease;
        }
        .option.correct .option-letter { color: #16a34a; }
        .option.correct .correct-badge {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: #16a34a;
            color: white;
            width: 28px;
            height: 28px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            box-shadow: 0 4px 10px rgba(16,148,64,0.2);
            opacity: 0;
            animation: popIn 360ms ease forwards;
        }
        @keyframes popIn {
            from { transform: translateY(-50%) scale(0.6); opacity: 0; }
            to { transform: translateY(-50%) scale(1); opacity: 1; }
        }
        /* Filter panel styles */
        .filter-panel { max-width: 740px; margin: 0 auto; border-radius: 10px; }
        .filter-panel .filter-label { min-width: 140px; font-weight: 600; color: rgba(255,255,255,0.9); }
        .filter-select { min-width: 260px; background: rgba(255,255,255,0.04); color: rgba(255,255,255,0.95); border: 1px solid rgba(255,255,255,0.06); padding: 10px 12px; border-radius: 8px; }
        /* Shuffle button styles */
        #btnShuffleQuestions { 
            background: rgba(255,255,255,0.05); 
            color: var(--text-primary); 
            border: 1px solid rgba(255,255,255,0.15); 
            padding: 6px 12px; 
            border-radius: 8px; 
            cursor: pointer; 
        }
        #btnShuffleQuestions:hover { 
            background: rgba(255,255,255,0.08); 
        }
        @media (max-width: 575px) {
            .filter-panel { padding: 10px 6px; }
            .filter-select { min-width: 100%; }
            .filter-panel .filter-label { text-align: center; }
        }
    </style>
</head>
<body class="dashboard">
    <nav class="nav-bar no-print">
        <div class="nav-content">
            <div class="brand">
                <div class="logo">QG</div>
                <div>MCQ Generator</div>
            </div>
            <div class="nav-actions">
                <div>Welcome, <strong><?php echo htmlspecialchars($_SESSION["name"]); ?></strong></div>
                <a href="dashboard.php" class="btn">Dashboard</a>
                <a href="includes/logout.php" class="btn logout-btn">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h2 class="text-gradient m-0">Saved Questions: <?php echo htmlspecialchars($topic); ?></h2>
            <div>
                <button type="button" id="btnShuffleQuestions" class="btn btn-secondary me-2">
                    <i class="fas fa-random me-2"></i>Shuffle Questions
                </button>
                <a href="dashboard.php" class="btn"><i class="fas fa-arrow-left me-2"></i>Back to Dashboard</a>
            </div>
        </div>

        <?php if (isset($_SESSION["success"])) : ?>
            <div class="alert alert-success alert-dismissible fade show no-print" role="alert">
                <?php echo htmlspecialchars($_SESSION["success"]); unset($_SESSION["success"]); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['flash'])) : ?>
            <?php $flash = $_SESSION['flash']; unset($_SESSION['flash']); ?>
            <?php
                $flashType = $flash['type'] ?? 'info';
                $alertClass = 'alert-info';
                if ($flashType === 'success') {
                    $alertClass = 'alert-success';
                } elseif ($flashType === 'error') {
                    $alertClass = 'alert-danger';
                }
            ?>
            <div class="alert <?php echo $alertClass; ?> alert-dismissible fade show no-print" role="alert">
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
                    <div>
                        <?php echo htmlspecialchars($flash['message'] ?? ''); ?>
                        <?php if (!empty($flash['link'])) : ?>
                            <div class="mt-1">
                                Student link:
                                <a href="<?php echo htmlspecialchars($flash['link']); ?>" target="_blank" rel="noopener" class="link-light text-decoration-underline">
                                    <?php echo htmlspecialchars($flash['link']); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($flash['edit_link'])) : ?>
                            <div class="mt-1">
                                Faculty edit link:
                                <a href="<?php echo htmlspecialchars($flash['edit_link']); ?>" target="_blank" rel="noopener" class="link-light text-decoration-underline">
                                    <?php echo htmlspecialchars($flash['edit_link']); ?>
                                </a>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($flash['sheet'])) : ?>
                            <div class="mt-1">
                                Responses sheet:
                                <a href="<?php echo htmlspecialchars($flash['sheet']); ?>" target="_blank" rel="noopener" class="link-light text-decoration-underline">Open in Google Sheets</a>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($flash['log'])) : ?>
                            <div class="mt-3">
                                <label class="form-label">Recent OAuth log (for debugging):</label>
                                <pre style="max-height:320px; overflow:auto; background:#0b0b0b; color:#f8f8f8; padding:12px; border-radius:6px;"><?php echo htmlspecialchars($flash['log']); ?></pre>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($flash['link'])) : ?>
                        <button type="button" class="btn btn-outline-light" data-copy-link="<?php echo htmlspecialchars($flash['link']); ?>">
                            <i class="fas fa-copy me-2"></i>Copy student link
                        </button>
                    <?php endif; ?>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row mb-4 no-print">
            <div class="col-12">
                <div class="panel d-flex flex-wrap justify-content-center align-items-center gap-2">
                    <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print me-2"></i>Print</button>
                    <a href="generate_pdf.php?topic=<?php echo urlencode($topic); ?>&mode=both" class="btn btn-success"><i class="fas fa-file-pdf me-2"></i>PDF (Questions + Answers)</a>
                    <a href="generate_pdf.php?topic=<?php echo urlencode($topic); ?>&mode=questions" class="btn btn-outline-primary"><i class="fas fa-file-alt me-2"></i>PDF (Questions Only)</a>
                    <a href="generate_pdf.php?topic=<?php echo urlencode($topic); ?>&mode=answers" class="btn btn-outline-secondary"><i class="fas fa-key me-2"></i>PDF (Answer Key)</a>
                    <a href="export_csv.php?topic=<?php echo urlencode($topic); ?>" class="btn btn-outline-success"><i class="fas fa-file-csv me-2"></i>Export CSV</a>
                    <?php if (!empty($questions)) : ?>
                        <a class="btn btn-primary" href="<?php echo htmlspecialchars(getBaseUrl() . 'google_integration.php?action=create_form'); ?>">Create Google Form</a>
                        <?php
                        // Check if a google_oauth_tokens row exists for this faculty to show Disconnect
                        $hasGoogleToken = false;
                        try {
                            $db = getDbConnection();
                            $s = executeQuery($db, 'SELECT id FROM google_oauth_tokens WHERE faculty_id = ? LIMIT 1', 'i', [$faculty_id]);
                            $r = $s->get_result();
                            if ($r && $r->num_rows > 0) $hasGoogleToken = true;
                            $s->close();
                        } catch (Exception $e) {
                            // ignore
                        }
                        if ($hasGoogleToken) : ?>
                            <a class="btn btn-outline-danger" href="<?php echo htmlspecialchars(getBaseUrl() . 'google_integration.php?action=disconnect&topic=' . urlencode($topic)); ?>">Disconnect Google</a>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="row no-print mb-3">
            <div class="col-12">
                <div class="panel">
                    <form method="get">
                        <input type="hidden" name="topic" value="<?php echo htmlspecialchars($topic); ?>" />
                        <div class="filter-panel d-flex flex-column flex-sm-row align-items-center justify-content-center gap-3 p-3">
                            <div class="filter-label text-muted text-center text-sm-start">Filter by Difficulty:</div>
                            <div>
                                <select id="difficulty" name="difficulty" class="form-select filter-select" onchange="this.form.submit()">
                                    <option value="all" <?php echo ($filterDifficulty === 'all') ? 'selected' : ''; ?>>All Difficulties</option>
                                    <option value="easy" <?php echo ($filterDifficulty === 'easy') ? 'selected' : ''; ?>>Easy</option>
                                    <option value="medium" <?php echo ($filterDifficulty === 'medium') ? 'selected' : ''; ?>>Medium</option>
                                    <option value="hard" <?php echo ($filterDifficulty === 'hard') ? 'selected' : ''; ?>>Hard</option>
                                </select>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <?php if (empty($questions)) : ?>
            <div class="col-12">
                <div class="panel text-center">
                    <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                    <h4>No Questions Found</h4>
                    <p class="text-muted">No questions match the selected topic and difficulty.</p>
                    <a href="dashboard.php" class="btn btn-primary">Generate New Questions</a>
                </div>
            </div>
        <?php else : ?>
            <div class="row">
                <?php foreach ($questions as $index => $q) : ?>
                    <div class="col-md-6 mb-4" data-question-id="<?php echo (int)$q['id']; ?>" data-correct="<?php echo htmlspecialchars($q['correct_answer']); ?>">
                        <div class="panel question-card">
                            <div class="d-flex justify-content-between align-items-start">
                                <h5 class="text-gradient mb-2">Question <?php echo $index + 1; ?></h5>
                                <div class="d-flex align-items-center gap-2 action-btns">
                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($q['difficulty']); ?></span>
                                    <button class="btn btn-sm btn-outline-secondary" title="Move up" onclick="moveQuestion(<?php echo (int)$q['id']; ?>, 'up')"><i class="fas fa-arrow-up"></i></button>
                                    <button class="btn btn-sm btn-outline-secondary" title="Move down" onclick="moveQuestion(<?php echo (int)$q['id']; ?>, 'down')"><i class="fas fa-arrow-down"></i></button>
                                    <button class="btn btn-sm btn-outline-danger" title="Delete question" onclick="deleteQuestion(<?php echo (int)$q['id']; ?>)"><i class="fas fa-trash"></i></button>
                                </div>
                            </div>
                            <p class="fw-bold mb-3"><?php echo htmlspecialchars($q["question_text"]); ?></p>
                            <ul class="options-list">
                                <li class="option" data-option="A"><span class="option-letter">A:</span> <?php echo htmlspecialchars($q["option_a"]); ?></li>
                                <li class="option" data-option="B"><span class="option-letter">B:</span> <?php echo htmlspecialchars($q["option_b"]); ?></li>
                                <li class="option" data-option="C"><span class="option-letter">C:</span> <?php echo htmlspecialchars($q["option_c"]); ?></li>
                                <li class="option" data-option="D"><span class="option-letter">D:</span> <?php echo htmlspecialchars($q["option_d"]); ?></li>
                            </ul>
                            <div class="correct-answer mt-3">
                                <i class="fas fa-check-circle text-success me-2"></i>
                                Correct Answer: <strong><?php echo htmlspecialchars($q["correct_answer"]); ?></strong>
                            </div>
                            <?php if (!empty($q['explanation'])) : ?>
                                <div class="explanation mt-2">
                                    <small class="text-muted"><?php echo htmlspecialchars($q['explanation']); ?></small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // CSRF token from server
        const CSRF_TOKEN = '<?php echo htmlspecialchars($_SESSION["csrf_token"] ?? ''); ?>';

        // Show a bootstrap toast
        function showToast(message, type = 'info') {
            const container = document.querySelector('.toast-container') || document.createElement('div');
            container.classList.add('toast-container');
            if (!document.body.contains(container)) document.body.appendChild(container);

            const toastId = 'toast-' + Date.now();
            const bg = (type === 'success') ? 'bg-success text-white' : (type === 'danger' ? 'bg-danger text-white' : 'bg-secondary text-white');

            const toast = document.createElement('div');
            toast.className = 'toast ' + bg;
            toast.id = toastId;
            toast.role = 'alert';
            toast.ariaLive = 'assertive';
            toast.ariaAtomic = 'true';
            toast.style.minWidth = '200px';
            toast.innerHTML = `
                <div class="d-flex">
                    <div class="toast-body">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            `;

            container.appendChild(toast);
            const bsToast = new bootstrap.Toast(toast, { delay: 2500 });
            bsToast.show();
            toast.addEventListener('hidden.bs.toast', () => toast.remove());
        }

        async function postAction(data) {
            try {
                // inject CSRF token
                if (!data.has('csrf_token')) data.append('csrf_token', CSRF_TOKEN);
                const resp = await fetch('includes/question_actions.php', {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin'
                });
                const json = await resp.json();
                return json;
            } catch (err) {
                return { success: false, message: err.message };
            }
        }

        function deleteQuestion(id) {
            if (!confirm('Delete this question? This action cannot be undone.')) return;
            const fd = new FormData();
            fd.append('action', 'delete');
            fd.append('id', id);
            postAction(fd).then(res => {
                if (res.success) {
                    const el = document.querySelector('[data-question-id="' + id + '"]');
                    if (el) el.remove();
                    showToast('Question deleted', 'success');
                    if (!document.querySelectorAll('[data-question-id]').length) setTimeout(() => location.reload(), 600);
                } else {
                    showToast('Failed: ' + (res.message || 'Unknown error'), 'danger');
                }
            });
        }

        function moveQuestion(id, direction) {
            const fd = new FormData();
            fd.append('action', 'move');
            fd.append('id', id);
            fd.append('direction', direction);
            postAction(fd).then(res => {
                if (res.success) {
                    showToast('Question moved', 'success');
                    setTimeout(() => location.reload(), 500);
                } else {
                    showToast('Failed to move: ' + (res.message || 'Unknown error'), 'danger');
                }
            });
        }
        
        // Add shuffle functionality
        document.addEventListener('DOMContentLoaded', function() {
            const shuffleBtn = document.getElementById('btnShuffleQuestions');
            if (shuffleBtn) {
                shuffleBtn.addEventListener('click', function() {
                    if (confirm('Are you sure you want to shuffle all questions?')) {
                        const container = document.querySelector('.row');
                        if (container) {
                            const cards = Array.from(container.children);
                            // Shuffle the cards
                            for (let i = cards.length - 1; i > 0; i--) {
                                const j = Math.floor(Math.random() * (i + 1));
                                container.insertBefore(cards[j], cards[i]);
                            }
                        }
                    }
                });
            }
        });

        // Highlight correct options after render
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-question-id]').forEach(qEl => {
                const correct = (qEl.getAttribute('data-correct') || '').toUpperCase();
                if (!correct) return;
                const opt = qEl.querySelector('.option[data-option="' + correct + '"]');
                if (opt) {
                    opt.classList.add('correct');
                    // add a small check badge
                    const badge = document.createElement('span');
                    badge.className = 'correct-badge';
                    badge.innerHTML = '<i class="fas fa-check" style="font-size:12px"></i>';
                    opt.appendChild(badge);
                }
            });

            document.querySelectorAll('[data-copy-link]').forEach(btn => {
                btn.addEventListener('click', () => {
                    const link = btn.getAttribute('data-copy-link');
                    if (!link) return;
                    navigator.clipboard.writeText(link).then(() => {
                        showToast('Student link copied to clipboard', 'success');
                    }).catch(() => {
                        showToast('Copy failed. Please copy manually.', 'danger');
                    });
                });
            });
        });
    </script>
    <div class="toast-container"></div>
    
    <!-- Created by attribution -->
    <div class="created-by">Created by: S3P</div>
    
    <style>
        .created-by {
            position: fixed;
            bottom: 10px;
            right: 20px;
            font-size: 14px;
            color: #ccc;
            font-family: Arial, sans-serif;
            opacity: 0.8;
            z-index: 1000;
        }
    </style>
</body>
</html>
<script src="js/animated-icon.js?v=20250101"></script>
