<?php
require_once __DIR__ . '/includes/session.php';
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}

require_once "includes/config.php";
require_once "includes/app_config.php";
require_once "includes/ai.php";

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Clear old generated questions when loading the page (NOT after POST)
if ($_SERVER["REQUEST_METHOD"] !== "POST" && isset($_SESSION['generated_questions'])) {
    unset($_SESSION['generated_questions']);
    unset($_SESSION['question_topic']);
    unset($_SESSION['generation_metadata']);
}

$error = null;
$success = null;
$questions = null;

// Load questions from session if they exist (after POST redirect)
if (isset($_SESSION['generated_questions'])) {
    $questions = $_SESSION['generated_questions'];
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        try {
            $text = trim($_POST['text'] ?? '');
            $questionCount = intval($_POST['question_count'] ?? 10);
            $subjectInput = trim($_POST['subject'] ?? '');
            
            // INTELLIGENT SUBJECT DETECTION
            // If user provided a subject, use it; otherwise auto-detect from text
            $defaultPlaceholder = "AI will automatically detect the subject from the text";
            
            if (!empty($subjectInput) && $subjectInput !== $defaultPlaceholder) {
                // User entered a subject manually - use it exactly
                $topic = $subjectInput;
                error_log("INFO: Using user-entered subject: $topic");
            } else {
                // Subject field is empty or has default text - auto-detect from text
                if (!empty($text)) {
                    error_log('INFO: Performing intelligent subject detection on user text');
                    $topic = detect_topic_from_text($text);
                    error_log("SUCCESS: Auto-detected subject: $topic");
                } else {
                    $topic = 'General Knowledge';
                }
            }
            
            $difficulty = $_POST['difficulty'] ?? 'medium';
            
            // Validate inputs
            if (empty($text)) {
                throw new Exception('Please enter some text content.');
            }
            
            if (strlen($text) < 50) {
                throw new Exception('Text content should be at least 50 characters long.');
            }
            
            if ($questionCount < 1 || $questionCount > 50) {
                throw new Exception('Question count must be between 1 and 50.');
            }
            
            // Generate questions using AI
            // $aiGenerator = new AIQuestionGenerator();
            $result = generate_questions_with_fallback(
                $text,
                $topic,
                $questionCount,
                $difficulty
            );
            
            if ($result && isset($result['questions']) && is_array($result['questions']) && count($result['questions']) > 0) {
                // Store questions in session
                $_SESSION['generated_questions'] = $result['questions'];
                $_SESSION['question_topic'] = $topic;
                $_SESSION['source_text'] = $text;
                
                // Determine if AI was used or fallback
                $usedAI = isset($result['used_ai']) ? $result['used_ai'] : true;
                
                // Log activity
                logActivity($_SESSION['id'], 'questions_generated', [
                    'count' => count($result['questions']),
                    'topic' => $topic,
                    'difficulty' => $difficulty,
                    'source' => 'text_input',
                    'used_ai' => $usedAI
                ]);
                
                $aiStatus = $usedAI ? 'using AI' : 'using fallback generation';
                $success = "Successfully generated " . count($result['questions']) . " questions {$aiStatus}!";
                $questions = $result['questions']; // Set for display
            } else {
                // Surface detailed AI error to help the user fix configuration/content issues
                $detailed = '';
                if (isset($result['metadata']['error']) && $result['metadata']['error']) {
                    $detailed = ' (' . $result['metadata']['error'] . ')';
                } elseif (isset($result['error']) && $result['error']) {
                    $detailed = ' (' . $result['error'] . ')';
                }
                throw new Exception('Failed to generate questions. Please try again.' . $detailed);
            }
            
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create with AI - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <style>
        .create-container {
            padding-top: 80px;
            min-height: 100vh;
            background: var(--bg-primary);
            padding-bottom: 3rem;
        }
        
        .create-header {
            text-align: center;
            margin-bottom: 3rem;
            padding: 2rem;
        }
        
        .create-title {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--text-primary);
            letter-spacing: -0.02em;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .create-subtitle {
            color: var(--text-secondary);
            font-size: 1.2rem;
            max-width: 500px;
            margin: 0 auto;
            line-height: 1.6;
        }
        
        .create-content {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .create-card {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 24px;
            padding: 3rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(20px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .create-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 32px 64px rgba(0, 0, 0, 0.15);
            border-color: rgba(102, 126, 234, 0.2);
        }
        
        .form-section {
            margin-bottom: 2.5rem;
        }
        
        .section-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.9rem;
        }
        
        .section-title i {
            color: #667eea;
            font-size: 1.2rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-label {
            display: block;
            font-size: 0.9rem;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .form-textarea {
            width: 100%;
            min-height: 180px;
            padding: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-primary);
            font-size: 1rem;
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            resize: vertical;
            transition: all 0.3s ease;
        }
        
        .form-textarea:focus {
            outline: none;
            border-color: #667eea;
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .form-input, .form-select {
            width: 100%;
            padding: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-primary);
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-input:focus, .form-select:focus {
            outline: none;
            border-color: #667eea;
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .create-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 2rem;
        }
        
        .btn-create {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            border-radius: 16px;
            border: none;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn-create:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 12px 40px rgba(102, 126, 234, 0.4);
        }
        
        .btn-create:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-clear {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-primary);
            padding: 1rem 2rem;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            text-decoration: none;
            font-size: 1.1rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .btn-clear:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        
        .questions-preview {
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: var(--space-4);
            max-height: 400px;
            overflow-y: auto;
            margin-bottom: var(--space-6);
        }
        
        .question-item {
            background: var(--bg-glass);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: var(--space-4);
            margin-bottom: var(--space-4);
        }
        
        .question-text {
            font-weight: var(--font-weight-medium);
            color: var(--text-primary);
            margin-bottom: var(--space-3);
        }
        
        .options-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .option-item {
            padding: var(--space-2) var(--space-3);
            margin-bottom: var(--space-2);
            background: var(--bg-quaternary);
            border-radius: var(--radius-md);
            color: var(--text-secondary);
            font-size: var(--font-size-sm);
        }
        
        .option-item.correct {
            background: rgba(16, 185, 129, 0.2);
            color: var(--success);
            border: 1px solid var(--success);
        }
        /* Preview toolbar */
        .preview-header { display:flex; align-items:center; justify-content:space-between; margin-bottom: var(--space-3); }
        .btn-mini { background: rgba(255,255,255,0.05); color: var(--text-primary); border: 1px solid rgba(255,255,255,0.15); padding: 6px 10px; border-radius: 10px; cursor:pointer; }
        .btn-mini:hover { background: rgba(255,255,255,0.08); }
        /* Delete icon + head */
        .question-head { display:flex; align-items:center; justify-content:space-between; margin-bottom: .5rem; }
        .btn-icon { background: transparent; border: none; color: var(--text-secondary); cursor: pointer; }
        .btn-icon:hover { color:#ff6b6b; }
        
        .final-actions {
            text-align: center;
            margin-top: var(--space-8);
            padding: var(--space-8);
        }
        
        .btn-final {
            background: linear-gradient(135deg, #4f46e5 0%, #06b6d4 100%);
            color: #ffffff;
            padding: var(--space-4) var(--space-8);
            border-radius: var(--radius-xl);
            text-decoration: none;
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-medium);
            transition: transform var(--duration-200) var(--ease-out), box-shadow var(--duration-200) var(--ease-out), filter var(--duration-200) var(--ease-out);
            transform-style: preserve-3d;
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
            margin: 0 var(--space-2);
            border: none;
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.25);
        }
        
        .btn-final:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(79, 70, 229, 0.3);
            filter: brightness(1.03);
        }
        
        .error-message {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
            padding: 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            text-align: center;
            font-weight: 500;
        }
        
        .success-message {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #10b981;
            padding: 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            text-align: center;
            font-weight: 500;
        }
        
        .loading {
            position: relative;
            pointer-events: none;
        }
        
        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid transparent;
            border-top: 2px solid currentColor;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
        
        .text-counter {
            text-align: right;
            font-size: var(--font-size-sm);
            color: var(--text-muted);
            margin-top: var(--space-2);
        }
        
        .text-counter.limit {
            color: var(--warning);
        }
        
        .text-counter.exceeded {
            color: var(--error);
        }
        
        .ai-info {
            background: rgba(102, 126, 234, 0.1);
            border: 1px solid rgba(102, 126, 234, 0.3);
            color: #667eea;
            padding: 1.5rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            text-align: center;
            font-size: 1rem;
        }
        
        .ai-info i {
            margin-right: 0.5rem;
            font-size: 1.2rem;
        }
        
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .create-card {
                padding: 2rem;
                margin: 0 1rem;
            }
            
            .create-actions {
                flex-direction: column;
                align-items: center;
            }
            
            .btn-create, .btn-clear {
                width: 100%;
                max-width: 300px;
            }
            
            .settings-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 480px) {
            .create-header {
                padding: 1rem;
            }
            
            .create-title {
                font-size: 2.5rem;
            }
            
            .create-card {
                padding: 1.5rem;
            }
            
            .create-content {
                padding: 0 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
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
                <a href="dashboard.php" class="btn btn-glass">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <!-- Create Container -->
    <div class="create-container">
        <div class="create-header">
            <h1 class="create-title">
                <span class="text-gradient">Create with AI</span>
            </h1>
            <p class="create-subtitle">
                Paste your text and let AI automatically generate intelligent MCQs with answers and explanations
            </p>
        </div>

        <div class="create-content">
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <!-- AI Info -->
            <div class="ai-info">
                <i class="fas fa-robot"></i>
                <strong>AI-Powered:</strong> Our advanced AI will analyze your text and automatically generate relevant multiple-choice questions with correct answers and explanations.
            </div>

            <!-- Create Question Form -->
            <div class="create-card">
                <form method="POST" class="create-form" id="createForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <!-- Text Input -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-edit"></i>
                            Paste Your Text
                        </h3>
                        <div class="form-group">
                            <label class="form-label">Content</label>
                            <textarea 
                                name="text" 
                                class="form-textarea" 
                                placeholder="Paste or type your text content here (2-3 paragraphs). The AI will analyze this text and automatically generate relevant questions..."
                                required
                                id="textInput"
                            ><?php echo htmlspecialchars($_POST['text'] ?? ''); ?></textarea>
                            <div class="text-counter" id="textCounter">
                                <span id="charCount">0</span> characters
                            </div>
                        </div>
                    </div>
                    
                    <!-- Question Settings -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-cog"></i>
                            AI Generation Settings
                        </h3>
                        <div class="settings-grid">
                            <div class="form-group">
                                <label class="form-label">Number of Questions</label>
                                <input type="number" name="question_count" class="form-input" value="<?php echo htmlspecialchars($_POST['question_count'] ?? '0'); ?>" placeholder="Enter the number of questions">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Subject (Optional)</label>
                                <input 
                                    type="text" 
                                    name="subject" 
                                    class="form-input" 
                                    placeholder="AI auto-detection or enter a custom subject"
                                    value="<?php echo htmlspecialchars($_POST['subject'] ?? ($topic ?? '')); ?>"
                                >
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Difficulty</label>
                                <select name="difficulty" class="form-select">
                                    <option value="easy" <?php echo ($_POST['difficulty'] ?? 'medium') === 'easy' ? 'selected' : ''; ?>>Easy</option>
                                    <option value="medium" <?php echo ($_POST['difficulty'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>Medium</option>
                                    <option value="hard" <?php echo ($_POST['difficulty'] ?? 'medium') === 'hard' ? 'selected' : ''; ?>>Hard</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="create-actions">
                        <button type="submit" class="btn-create" id="createBtn">
                            <i class="fas fa-brain"></i>
                            Generate Questions with AI
                        </button>
                        <button type="button" class="btn-clear" id="clearBtn">
                            <i class="fas fa-eraser"></i>
                            Clear Text
                        </button>
                    </div>
                </form>
            </div>

            <!-- Questions Preview -->
            <?php if ($questions): ?>
                <div class="create-card">
                    <div class="preview-header">
                        <h3 class="section-title" style="margin:0;">
                            <i class="fas fa-eye"></i>
                            AI-Generated Questions Preview
                        </h3>
                        <button id="shuffle-btn" type="button" class="btn-mini" title="Shuffle Questions" onclick="shuffleQuestions()"><i class="fas fa-random"></i> Shuffle Questions</button>
                    </div>
                    <div class="questions-preview" id="questionContainer">
                        <?php foreach ($questions as $index => $question): ?>
                            <div class="question-item" id="q-<?php echo $index + 1; ?>" data-id="<?php echo $index + 1; ?>">
                                <div class="question-head">
                                    <div class="question-text">
                                        <strong>Q<span class="q-number"><?php echo $index + 1; ?></span>:</strong> 
                                        <?php echo htmlspecialchars($question['question']); ?>
                                    </div>
                                    <button class="btn-icon btn-delete" type="button" title="Delete question" onclick="deleteQuestion('q-<?php echo $index + 1; ?>')"><i class="fas fa-trash-alt"></i></button>
                                </div>
                                <ul class="options-list">
                                    <?php foreach ($question['options'] as $index => $option): ?>
                                        <li class="option-item <?php echo $option === $question['correct_answer'] ? 'correct' : ''; ?>">
                                            <?php echo chr(65 + $index) . '. ' . htmlspecialchars($option); ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Final Actions -->
                    <div class="final-actions">
                        <h3 style="margin-bottom: var(--space-6); color: var(--text-primary);">
                            🎉 AI Generated Questions Successfully!
                        </h3>
                        <a href="save_questions.php" class="btn-final">
                            <i class="fas fa-save"></i>
                            Save Questions
                        </a>
                        <a href="export_questions.php" class="btn-final">
                            <i class="fas fa-download"></i>
                            Export Questions
                        </a>
                        <a href="dashboard.php" class="btn-final secondary">
                            <i class="fas fa-home"></i>
                            Back to Dashboard
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- AI Notification -->
    <div class="ai-notification" id="aiNotification">
        <i class="fas fa-robot"></i>
        <span>AI is ready to analyze your text and generate questions!</span>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            initializeCreatePage();
            initializeAnimations();
            initializeAINotification();
        });

        function initializeCreatePage() {
            const textInput = document.getElementById('textInput');
            const textCounter = document.getElementById('textCounter');
            const charCount = document.getElementById('charCount');
            const createBtn = document.getElementById('createBtn');
            const clearBtn = document.getElementById('clearBtn');
            const form = document.getElementById('createForm');
            
            // Character counter
            if (textInput) {
                textInput.addEventListener('input', function() {
                    const count = this.value.length;
                    charCount.textContent = count;
                    
                    // Update counter styling
                    textCounter.className = 'text-counter';
                    if (count > 5000) {
                        textCounter.classList.add('exceeded');
                    } else if (count > 4000) {
                        textCounter.classList.add('limit');
                    }
                });
            }
            
            // Clear button
            if (clearBtn) {
                clearBtn.addEventListener('click', function() {
                    if (textInput) {
                        textInput.value = '';
                        charCount.textContent = '0';
                        textCounter.className = 'text-counter';
                    }
                });
            }
            
            // Form submission
            if (form) {
                form.addEventListener('submit', function(e) {
                    const text = textInput.value.trim();
                    if (text.length < 50) {
                        e.preventDefault();
                        alert('Please enter at least 50 characters of text for AI to analyze.');
                        return;
                    }
                    
                    // Show loading state
                    createBtn.classList.add('loading');
                    createBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> AI is Generating...';
                createBtn.disabled = true;
            });
        }
        
        // Shuffle + Delete handlers (inline callable from buttons)
        function shuffleQuestions(){
            const container = document.getElementById('questionContainer');
            if (!container) return;
            const cards = Array.from(container.querySelectorAll('.question-item'));
            for (let i = cards.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                container.insertBefore(cards[j], cards[i]);
                const tmp = cards[i]; cards[i] = cards[j]; cards[j] = tmp;
            }
            renumberPreview();
        }

        function renumberPreview() {
            const container = document.getElementById('questionContainer');
            if (!container) return;
            const cards = Array.from(container.querySelectorAll('.question-item'));
            cards.forEach((card, index) => {
                const numSpan = card.querySelector('.q-number');
                if (numSpan) numSpan.textContent = index + 1;
                card.id = 'q-' + (index + 1);
                const delBtn = card.querySelector('.btn-delete');
                if (delBtn) delBtn.setAttribute('onclick', `deleteQuestion('q-${index + 1}')`);
            });
        }

        // Real-time Topic Detection
        let detectionTimeout;
        const textInput = document.getElementById('textInput');
        const subjectInput = document.querySelector('input[name="subject"]');
        
        if (textInput && subjectInput) {
            textInput.addEventListener('input', function() {
                clearTimeout(detectionTimeout);
                const text = this.value.trim();
                
                // Only detect if text is sufficient length and subject is empty (or has previous auto-detection)
                if (text.length > 50) {
                    // Show loading state in placeholder
                    const originalPlaceholder = subjectInput.placeholder;
                    subjectInput.placeholder = "Detecting topic...";
                    
                    detectionTimeout = setTimeout(() => {
                        detectTopic(text);
                    }, 1000); // Debounce for 1 second
                }
            });
        }

        function detectTopic(text) {
            const formData = new FormData();
            formData.append('text', text);

            fetch('api/detect_topic.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data.topic) {
                    subjectInput.value = data.data.topic;
                    subjectInput.placeholder = "AI auto-detection or enter a custom subject";
                    
                    // Optional: Flash effect to show it updated
                    subjectInput.style.transition = "background-color 0.5s";
                    subjectInput.style.backgroundColor = "rgba(102, 126, 234, 0.1)";
                    setTimeout(() => {
                        subjectInput.style.backgroundColor = "";
                    }, 1000);
                }
            })
            .catch(error => {
                console.error('Topic detection failed:', error);
                subjectInput.placeholder = "AI auto-detection or enter a custom subject";
            });
        }
        function deleteQuestion(id){
            const el = document.getElementById(id);
            const container = document.getElementById('questionContainer');
            if (el) el.remove();
            if (container && container.querySelectorAll('.question-item').length === 0){
                container.innerHTML = '<p class="text-muted">No questions available. Please generate again.</p>';
            } else {
                renumberPreview();
            }
        }
        function renumberPreview(){
            document.querySelectorAll('#questionContainer .question-item').forEach((el, idx)=>{
                const badge = el.querySelector('.q-number');
                if (badge) badge.textContent = idx + 1;
                el.id = 'q-' + (idx + 1);
            });
        }
        
        // Topic field behavior: Allow user to override, show placeholder hint
        const topicInput = document.querySelector('input[name="topic"]');
        const textAreaForTopic = document.getElementById('textInput');
        if (topicInput && textAreaForTopic) {
            textAreaForTopic.addEventListener('input', function() {
                const txt = this.value.trim();
                if (txt.length > 50 && !topicInput.value.trim()) {
                    topicInput.placeholder = 'Leave empty for auto-detection (AI will analyze text)';
                } else if (txt.length === 0) {
                    topicInput.placeholder = 'Enter topic (optional)';
                }
            });
        }
    }        function initializeAnimations() {
            // Add entrance animations
            const animatedElements = document.querySelectorAll('[data-aos]');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            });
            
            animatedElements.forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = 'all 0.6s ease-out';
                observer.observe(el);
            });
            
            // Add hover effects to create card
            const createCard = document.querySelector('.create-card');
            if (createCard) {
                createCard.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-4px) rotate3d(1, 1, 0, 1deg)';
                });
                
                createCard.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) rotate3d(0, 0, 0, 0deg)';
                });
            }
        }

        function initializeAINotification() {
            // Show AI notification only once
            const notification = document.getElementById('aiNotification');
            if (notification) {
                setTimeout(() => {
                    notification.classList.add('show');
                    setTimeout(() => {
                        notification.classList.remove('show');
                    }, 3000);
                }, 2000);
            }
        }

        // Parallax effect for floating shapes
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const shapes = document.querySelectorAll('.shape');
            
            shapes.forEach((shape, index) => {
                const speed = (index + 1) * 0.5;
                shape.style.transform = `translateY(${scrolled * speed}px) rotate(${scrolled * 0.1}deg)`;
            });
        });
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
