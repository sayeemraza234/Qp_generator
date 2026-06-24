<?php
require_once __DIR__ . '/includes/session.php';
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}
require_once "includes/config.php";
require_once "includes/app_config.php";

$faculty_id = $_SESSION["id"];
$error = '';
$success = '';
$exam_questions = [];
$exam_title = '';
$selected_topic = '';
$num_questions = 0;

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Get topics for selection
$topics = [];
try {
    $conn = getDbConnection();
    $sql = "SELECT DISTINCT topic FROM questions WHERE faculty_id = ? ORDER BY topic";
    $stmt = executeQuery($conn, $sql, "i", [$faculty_id]);
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()){
        $topics[] = $row['topic'];
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("Start Exam Topics Error: " . $e->getMessage());
    $error = "Could not load topics. Please try again.";
}

// Handle form submission
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['create_form'])){
    // CSRF protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $selected_topic = trim($_POST['topic']);
        $exam_title = trim($_POST['exam_title']);
        $num_questions = (int)$_POST['num_questions'];

        if (empty($exam_title)) {
            $error = "Exam title cannot be empty.";
        } elseif (empty($selected_topic)) {
            $error = "Please select a topic.";
        } elseif ($num_questions <= 0) {
            $error = "Number of questions must be positive.";
        } else {
            try {
                // Get questions for the selected topic
                $sql = "SELECT question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, explanation FROM questions WHERE faculty_id = ? AND topic = ? ORDER BY RAND() LIMIT ?";
                $stmt = executeQuery($conn, $sql, "isi", [$faculty_id, $selected_topic, $num_questions]);
                $result = $stmt->get_result();
                while($row = $result->fetch_assoc()){
                    $exam_questions[] = $row;
                }
                $stmt->close();
                
                if(empty($exam_questions)){
                    $error = "No questions found for the selected topic.";
                } else {
                    $_SESSION['exam_questions'] = $exam_questions;
                    $_SESSION['exam_title'] = $exam_title;
                    $_SESSION['exam_topic'] = $selected_topic;
                    $success = "Exam created successfully! " . count($exam_questions) . " questions selected.";
                }
            } catch (Exception $e) {
                error_log("Start Exam Generation Error: " . $e->getMessage());
                $error = "An error occurred during exam creation. Please try again.";
            }
        }
    }
}

// If exam questions are in session, retrieve them for display
if (isset($_SESSION['exam_questions'])) {
    $exam_questions = $_SESSION['exam_questions'];
    $exam_title = $_SESSION['exam_title'];
    $selected_topic = $_SESSION['exam_topic'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Start Exam - MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250828" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background-color: #fff; color: #000; }
            .question-card { border: 1px solid #ccc; padding: 15px; margin-bottom: 15px; }
            .options-list div { margin-bottom: 5px; }
            .option-letter { font-weight: bold; margin-right: 5px; }
            .correct-answer { display: none; } /* Hide correct answer in print */
            .explanation { display: none; } /* Hide explanation in print */
        }
    </style>
</head>
<body class="dashboard">
    <nav class="nav-bar no-print" role="navigation">
        <div class="nav-content">
            <div class="brand">
                <div class="logo">QG</div>
                <div>MCQ Generator</div>
            </div>
            <div class="nav-actions">
                <div>Welcome, <strong><?php echo htmlspecialchars($_SESSION["name"]); ?></strong></div>
                <a href="dashboard.php" class="btn">Dashboard</a>
                <a href="includes/logout.php" class="btn">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4 no-print">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="panel">
                    <h2><i class="fas fa-rocket me-2"></i>Start Exam</h2>
                    <p class="text-muted">Create an exam from your saved questions</p>

                    <?php if(!empty($error)): ?>
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>

                    <?php if(!empty($success)): ?>
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                        </div>
                    <?php endif; ?>

                    <?php if(empty($topics)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No questions available to create an exam. <a href="dashboard.php">Generate and save some questions first</a>.
                        </div>
                    <?php else: ?>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                            <div class="mb-3">
                                <label for="exam_title" class="form-label">Exam Title</label>
                                <input type="text" class="form-control glass-input" id="exam_title" name="exam_title" 
                                       placeholder="Enter exam title" value="<?php echo htmlspecialchars($exam_title); ?>" required>
                            </div>

                            <div class="mb-3">
                                <label for="topic" class="form-label">Select Topic</label>
                                <select class="form-select" id="topic" name="topic" required>
                                    <option value="">-- Choose Topic --</option>
                                    <?php foreach($topics as $t): ?>
                                        <option value="<?php echo htmlspecialchars($t); ?>" <?php echo ($selected_topic === $t) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($t); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="num_questions" class="form-label">Number of Questions</label>
                                <input type="number" class="form-control glass-input" id="num_questions" name="num_questions" 
                                       min="1" value="<?php echo ($num_questions > 0) ? $num_questions : 10; ?>" required>
                                <small class="text-muted">Enter the desired number of questions for the exam.</small>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" name="create_form" class="btn btn-primary">
                                    <i class="fas fa-rocket me-2"></i>Create Exam
                                </button>
                                <a href="dashboard.php" class="btn">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                                </a>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if(!empty($exam_questions)): ?>
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4 no-print">
            <h2 class="text-gradient m-0">Exam Preview: <?php echo htmlspecialchars($exam_title); ?></h2>
            <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print me-2"></i>Print Exam</button>
        </div>

        <div class="row">
            <?php foreach ($exam_questions as $index => $q) : ?>
                <div class="col-md-6 mb-4">
                    <div class="panel question-card">
                        <div class="d-flex justify-content-between align-items-start">
                            <h5 class="text-gradient mb-2">Question <?php echo $index + 1; ?></h5>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($q['difficulty']); ?></span>
                        </div>
                        <p class="fw-bold mb-3"><?php echo htmlspecialchars($q["question_text"]); ?></p>
                        <div class="options-list">
                            <div class="option"><span class="option-letter">A</span><?php echo htmlspecialchars($q["option_a"]); ?></div>
                            <div class="option"><span class="option-letter">B</span><?php echo htmlspecialchars($q["option_b"]); ?></div>
                            <div class="option"><span class="option-letter">C</span><?php echo htmlspecialchars($q["option_c"]); ?></div>
                            <div class="option"><span class="option-letter">D</span><?php echo htmlspecialchars($q["option_d"]); ?></div>
                        </div>
                        <div class="correct-answer mt-3 no-print">
                            <i class="fas fa-check-circle text-success me-2"></i>
                            Correct Answer: <strong><?php echo $q["correct_answer"]; ?></strong>
                        </div>
                        <?php if (!empty($q['explanation'])) : ?>
                            <div class_="explanation mt-2 no-print">
                                <small class="text-muted"><?php echo htmlspecialchars($q['explanation']); ?></small>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Disable submit button on form submit
        document.addEventListener('DOMContentLoaded', function(){
            var form = document.querySelector('form[method="post"]');
            if (!form) return;
            form.addEventListener('submit', function(){
                var btn = form.querySelector('button[type="submit"]');
                if (btn && !btn.disabled) {
                    btn.disabled = true;
                    btn.innerHTML = '<i class="fas fa-circle-notch fa-spin me-2"></i>Creating...';
                }
            });
        });
    </script>
    <script>
        // Removed custom logout handler
    </script>
    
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
