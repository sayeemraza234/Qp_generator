<?php
require_once __DIR__ . '/includes/session.php';
require_once "includes/config.php";
require_once "includes/ai.php";
require_once "includes/question_sanitizer.php";

// Security: Check if user is logged in
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check if we have extracted text from previous step
if(!isset($_SESSION["extracted_text"]) && !isset($_SESSION['extracted_text_full'])){
    $_SESSION['error'] = 'No text found. Please upload a PDF or paste text first.';
    header("location: dashboard.php");
    exit;
}

$extracted_text = $_SESSION['extracted_text_full'] ?? $_SESSION["extracted_text"];
$show_form = true;
$error = null;
$success = null;
$used_ai = null;
$questions = [];
$generation_metadata = [];

// Enhanced form processing with validation
if($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["generate"])) {
    try {
        // CSRF validation
        if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
            throw new Exception('Invalid request. Please try again.');
        }
        
        // Input validation
        $question_count = filter_input(INPUT_POST, 'count', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 50]
        ]);
        
        if ($question_count === false) {
            throw new Exception('Invalid question count. Please select between 1-50 questions.');
        }
        
        $topic = trim(filter_input(INPUT_POST, 'topic', FILTER_SANITIZE_STRING));
        
        // INTELLIGENT TOPIC DETECTION
        // If topic is empty, perform deep analysis on extracted text
        if (empty($topic) && !empty($extracted_text)) {
            error_log('INFO: Performing intelligent topic detection on extracted text');
            $topic = detect_topic_from_text($extracted_text);
            error_log("SUCCESS: Auto-detected topic: $topic");
        } elseif (empty($topic)) {
            throw new Exception('Topic must be at least 2 characters long.');
        }
        
        $difficulty = filter_input(INPUT_POST, 'difficulty', FILTER_SANITIZE_STRING);
        $valid_difficulties = ['easy', 'medium', 'hard', 'mixed'];
        if (!in_array($difficulty, $valid_difficulties)) {
            $difficulty = 'mixed';
        }
        
        // Generate questions with enhanced error handling
        try {
            $result = generate_questions_with_fallback($extracted_text, $topic, $question_count, $difficulty, 'en');
            
            if (empty($result['questions'])) {
                throw new Exception('No questions could be generated from the provided content. Please try with different text or check your API configuration.');
            }
            
            $questions = sanitize_question_collection($result['questions']);
            $used_ai = $result['used_ai'] ?? false;
            $generation_metadata = $result['metadata'] ?? [];
            
            // Handle different result scenarios
            if (isset($result['demo_mode']) && $result['demo_mode']) {
                $success = "Demo questions generated successfully! " . $result['message'];
            } elseif (isset($result['error'])) {
                $error = $result['error'];
            } else {
                $aiModel = $generation_metadata['model'] ?? 'AI';
                $qualityLevel = $generation_metadata['quality_level'] ?? 'high';
                $success = "✓ Successfully generated " . count($questions) . " {$qualityLevel}-quality questions using {$aiModel}!";
            }
            
        } catch (Exception $aiException) {
            error_log("AI Generation failed: " . $aiException->getMessage());
            // Show more user-friendly error message with troubleshooting suggestions
            $errorMessage = $aiException->getMessage();
            
            // Provide specific guidance based on error type
            if (strpos($errorMessage, 'timeout') !== false || strpos($errorMessage, 'longer than expected') !== false) {
                $error = "The AI is taking longer than expected to generate your questions. Please try again with fewer questions (5-10) or try again in a few minutes.";
            } elseif (strpos($errorMessage, 'API key') !== false) {
                $error = "There's an issue with the AI API configuration. Please contact the administrator to verify the API key is properly configured.";
            } elseif (strpos($errorMessage, '404') !== false) {
                $error = "The AI service is temporarily unavailable. Please try again in a few minutes or contact support.";
            } else {
                $error = "We're having trouble generating questions right now. Please try again with fewer questions or contact support if the problem persists. Error: " . substr($errorMessage, 0, 100) . "...";
            }
            
            $show_form = true; // Allow user to try again
        }
        
        if (!isset($error)) {
            $show_form = false;
            
            // Store in session for save_questions.php
            $_SESSION["generated_questions"] = $questions;
            $_SESSION["question_topic"] = $topic;
            $_SESSION["generation_metadata"] = $generation_metadata;
        }
        
        // Log the activity
        logActivity($_SESSION['id'], 'question_generated', [
            'topic' => $topic,
            'count' => count($questions),
            'difficulty' => $difficulty,
            'used_ai' => $used_ai,
            'processing_time' => time()
        ]);
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        error_log("Question generation error: " . $e->getMessage());
    }
}

// Generate new CSRF token for the form
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Questions - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <meta name="description" content="Generate AI-powered multiple choice questions">
</head>
<style>
    /* Page-specific UI improvements: center the content and style the form panel */
    .container { max-width: 1100px; margin: 64px auto; padding: 1.5rem; }
    .panel {
        background: rgba(255,255,255,0.02);
        border: 1px solid rgba(255,255,255,0.04);
        padding: 1.75rem;
        border-radius: 12px;
        box-shadow: 0 12px 30px rgba(2,6,23,0.6);
    }
    .panel h2 { font-size: 1.5rem; margin-bottom: 0.25rem; }
    .panel p.text-muted { margin-bottom: 1rem; color: var(--text-secondary); }

    /* Alerts centered and consistent */
    .alert { max-width: 980px; margin: 12px auto; border-radius: 10px; }
    .alert .btn-close { background: transparent; border: none; color: inherit; float: right; }

    /* Form inputs: larger, glassy style matching site */
    .glass-input { background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.04); padding: .75rem 1rem; border-radius: 10px; color: var(--text-primary); }
    .form-text { color: var(--text-secondary); font-size: .9rem; }

    /* Buttons styling for prominence */
    .btn-primary { background: linear-gradient(135deg,#667eea,#06b6d4); border: none; color: white; padding: .9rem 1.2rem; border-radius: 12px; }
    .btn-glass { background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.06); color: var(--text-primary); padding: .8rem 1rem; border-radius: 12px; }

    /* Generated question cards */
    .question-card { background: rgba(255,255,255,0.015); border: 1px solid rgba(255,255,255,0.03); padding: 1rem; border-radius: 10px; }
    .question-card h5 { margin-bottom: .5rem; }
    .question-card p.fw-bold { font-size: 1rem; }
    .option-badge { display:inline-block; min-width:28px; text-align:center; margin-right:.6rem; padding:.25rem .45rem; border-radius:6px; }
    .option-label { margin-right:.5rem; }

    /* Responsive tweaks */
    @media (max-width: 768px) {
        .container { margin: 32px 16px; padding: 1rem; }
        .btn-primary, .btn-glass { width: 100%; }
    }
</style>
<style>
    .question-card {
        transition: all 0.3s ease;
        position: relative;
    }
    .question-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.1);
    }
    .btn-outline-danger {
        border-color: #dc3545;
        color: #dc3545;
    }
    .btn-outline-danger:hover {
        background-color: #dc3545;
        color: white;
    }
    .btn-sm {
        padding: 0.25rem 0.5rem;
        font-size: 0.875rem;
    }
    .ms-2 {
        margin-left: 0.5rem;
    }
</style>
</head>
<body class="dashboard">
    <!-- Enhanced Animated Background -->
    <div class="animated-bg">
        <div class="floating-shapes">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
        </div>
    </div>
    
    <!-- Navigation -->
    <nav class="nav-bar" role="navigation">
        <div class="nav-content">
            <div class="brand">
                <div class="logo">
                    <i class="fas fa-brain"></i>
                </div>
                <div class="brand-text">
                    <span class="brand-title">AI MCQ</span>
                    <span class="brand-subtitle">Generator</span>
                </div>
            </div>
            <div class="nav-actions">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span>Welcome, <strong><?php echo htmlspecialchars($_SESSION["name"]); ?></strong></span>
                </div>
                <a href="dashboard.php" class="btn btn-glass">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="includes/logout.php" class="btn btn-glass">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container">
        <!-- Notifications -->
        <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <?php endif; ?>
        
        <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?php echo htmlspecialchars($success); ?>
            <button type="button" class="btn-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <?php endif; ?>
        
        <?php if($used_ai === true): ?>
        <div class="alert alert-info alert-dismissible fade show" role="alert">
            <i class="fas fa-robot me-2"></i>
            Generated using AI (Gemini 1.5). Review and save your questions.
            <button type="button" class="btn-close" onclick="this.parentElement.remove()">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <?php endif; ?>
        <?php if($show_form): ?>
            <!-- Question Generation Form -->
            <div class="row">
                <div class="col-md-8 mx-auto">
                    <div class="panel">
                        <h2><i class="fas fa-cogs me-2"></i>Generate Questions</h2>
                        <p class="text-muted">Configure your question generation settings</p>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Text extracted successfully! Ready to generate questions.
                        </div>

                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            
                            <div class="mb-3">
                                <label for="topic" class="form-label">
                                    <i class="fas fa-tag me-2 text-primary"></i>
                                    Topic Name
                                </label>
                                <input type="text" class="form-control glass-input" id="topic" name="topic" 
                                       placeholder="Enter topic name (e.g., Mathematics, Biology, History)" 
                                       maxlength="100" required>
                                <div class="form-text">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Choose a descriptive topic name for better organization
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="count" class="form-label">
                                    <i class="fas fa-list-ol me-2 text-accent"></i>
                                    Number of Questions
                                </label>
                                <select class="form-select glass-input" id="count" name="count" required>
                                    <option value="5">5 Questions</option>
                                    <option value="10" selected>10 Questions</option>
                                    <option value="15">15 Questions</option>
                                    <option value="20">20 Questions</option>
                                    <option value="25">25 Questions</option>
                                    <option value="30">30 Questions</option>
                                    <option value="35">35 Questions</option>
                                    <option value="40">40 Questions</option>
                                    <option value="45">45 Questions</option>
                                    <option value="50">50 Questions</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="difficulty" class="form-label">
                                    <i class="fas fa-signal me-2 text-warning"></i>
                                    Difficulty Level
                                </label>
                                <select class="form-select glass-input" id="difficulty" name="difficulty" required>
                                    <option value="mixed" selected>Mixed (Recommended)</option>
                                    <option value="easy">Easy - Basic recall and understanding</option>
                                    <option value="medium">Medium - Analysis and application</option>
                                    <option value="hard">Hard - Synthesis and evaluation</option>
                                </select>
                                <div class="form-text">
                                    <i class="fas fa-lightbulb me-1"></i>
                                    Mixed difficulty provides the best variety for assessments
                                </div>
                            </div>

                            <div class="d-flex gap-3 flex-wrap">
                                <button type="submit" name="generate" class="btn btn-3d btn-primary btn-lg">
                                    <i class="fas fa-wand-magic-sparkles me-2"></i>
                                    Generate Questions with AI
                                </button>
                                <a href="dashboard.php" class="btn btn-glass btn-lg">
                                    <i class="fas fa-arrow-left me-2"></i>
                                    Back to Dashboard
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Generated Questions Display -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="text-gradient m-0">
                    <i class="fas fa-edit me-2"></i>Generated Questions
                </h2>
                <div class="d-flex gap-2">
                    <button type="button" id="btnShuffleQuestions" class="btn btn-secondary">
                        <i class="fas fa-random me-2"></i>Shuffle Questions
                    </button>
                    <form method="post" style="display: inline;">
                        <input type="hidden" name="topic" value="<?php echo htmlspecialchars($topic); ?>">
                        <input type="hidden" name="count" value="<?php echo count($questions); ?>">
                        <input type="hidden" name="difficulty" value="<?php echo htmlspecialchars($difficulty ?? 'mixed'); ?>">
                        <button type="submit" name="generate" class="btn">
                            <i class="fas fa-redo me-2"></i>Regenerate
                        </button>
                    </form>
                    <a href="save_questions.php" class="btn btn-success">
                        <i class="fas fa-save me-2"></i>Save Questions
                    </a>
                </div>
            </div>

            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                Generated <?php echo count($questions); ?> questions for topic: <strong><?php echo htmlspecialchars($topic); ?></strong>
            </div>

            <div class="row">
                <?php foreach($questions as $index => $q): ?>
                <div class="col-lg-6 mb-4">
                    <div class="question-card">
                        <h5 class="mb-2">
                            <i class="fas fa-question-circle me-2"></i>
                            Question <?php echo $index + 1; ?>
                        </h5>
                        <div class="mb-2">
                            <span class="badge bg-secondary">Difficulty: <?php echo htmlspecialchars($q['difficulty'] ?? 'medium'); ?></span>
                        </div>

                        <p class="fw-bold mb-3"><?php echo htmlspecialchars($q['question']); ?></p>

                        <div class="mb-3">
                            <?php foreach($q['options'] as $opt_index => $option): ?>
                            <div class="mb-2 d-flex align-items-start">
                                <?php $isCorrect = isset($q['correct_answer']) && trim($option) === trim($q['correct_answer']); ?>
                                <span class="option-badge text-white <?php echo $isCorrect ? 'bg-success' : 'bg-secondary'; ?> option-label">
                                    <?php echo chr(65 + $opt_index); ?>
                                </span>
                                <div><?php echo htmlspecialchars($option); ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">
                                <i class="fas fa-check-circle me-1"></i>
                                Correct Answer: <?php echo htmlspecialchars($q['correct_answer'] ?? ''); ?>
                            </small>
                            <?php if (!empty($q['explanation'])): ?>
                            <div class="text-secondary small">
                                <i class="fas fa-info-circle me-1"></i>
                                <?php echo htmlspecialchars($q['explanation']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-4">
                <a href="save_questions.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-save me-2"></i>Save All Questions
                </a>
                <a href="dashboard.php" class="btn btn-lg">
                    <i class="fas fa-home me-2"></i>Back to Dashboard
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Include Dashboard JavaScript -->
    <script src="js/dashboard.js?v=20250101"></script>
    <script>
    // Enhanced form handling
    (function(){
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alerts after 5 seconds
            setTimeout(() => {
                document.querySelectorAll('.alert').forEach(alert => {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateY(-20px)';
                    setTimeout(() => alert.remove(), 300);
                });
            }, 5000);
            
            // Enhanced form submission handling
            document.querySelectorAll('form').forEach(function(form){
                form.addEventListener('submit', function(e){
                    const btn = form.querySelector('button[type="submit"]');
                    if (btn && !btn.disabled) {
                        btn.disabled = true;
                        btn.classList.add('loading');
                        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Generating Questions...';
                        
                        // Show AI notification
                        setTimeout(() => {
                            showAINotification('AI is analyzing your content and generating intelligent questions...', 'processing');
                        }, 500);
                    }
                });
            });
            
            // Enhanced form validation
            const topicInput = document.querySelector('#topic');
            if (topicInput) {
                topicInput.addEventListener('input', function() {
                    if (this.value.length >= 2) {
                        this.classList.remove('error');
                        const error = this.parentNode.querySelector('.field-error');
                        if (error) error.remove();
                    }
                });
            }
            
            // Add delete functionality to questions
            document.querySelectorAll('.question-card').forEach((card, index) => {
                // Add delete button
                const deleteBtn = document.createElement('button');
                deleteBtn.className = 'btn btn-sm btn-outline-danger ms-2';
                deleteBtn.innerHTML = '<i class="fas fa-trash"></i>';
                deleteBtn.title = 'Delete question';
                deleteBtn.onclick = function() {
                    if (confirm('Are you sure you want to delete this question?')) {
                        card.remove();
                    }
                };
                
                // Add to card header
                const header = card.querySelector('h5');
                if (header) {
                    header.appendChild(deleteBtn);
                }
            });
            
            // Add shuffle functionality
            const shuffleBtn = document.getElementById('btnShuffleQuestions');
            if (shuffleBtn) {
                shuffleBtn.addEventListener('click', function() {
                    const container = document.querySelector('.row');
                    if (container) {
                        const cards = Array.from(container.children);
                        // Shuffle the cards
                        for (let i = cards.length - 1; i > 0; i--) {
                            const j = Math.floor(Math.random() * (i + 1));
                            container.insertBefore(cards[j], cards[i]);
                        }
                        // Renumber the questions
                        renumberQuestions();
                    }
                });
            }
        });
        
        function renumberQuestions() {
            document.querySelectorAll('.question-card').forEach((card, index) => {
                const questionNum = card.querySelector('h5');
                if (questionNum) {
                    // Update the question number
                    questionNum.innerHTML = `
                        <i class="fas fa-question-circle me-2"></i>
                        Question ${index + 1}
                        <button class="btn btn-sm btn-outline-danger ms-2" onclick="deleteQuestion(this)">
                            <i class="fas fa-trash"></i>
                        </button>
                    `;
                }
            });
        }
        
        function deleteQuestion(button) {
            if (confirm('Are you sure you want to delete this question?')) {
                const card = button.closest('.question-card');
                if (card) {
                    card.remove();
                    renumberQuestions();
                }
            }
        }
        
        // AI Notification function
        function showAINotification(message, type = 'info') {
            const notification = document.createElement('div');
            notification.className = `ai-notification ${type}`;
            notification.innerHTML = `
                <i class="fas fa-robot"></i>
                <span>${message}</span>
            `;
            document.body.appendChild(notification);
            
            setTimeout(() => notification.classList.add('show'), 100);
            
            setTimeout(() => {
                notification.classList.remove('show');
                setTimeout(() => notification.remove(), 300);
            }, 5000);
        }
    })();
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
