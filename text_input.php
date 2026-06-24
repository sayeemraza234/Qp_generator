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

$error = null;
$success = null;
$questions = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        try {
            $text = trim($_POST['text'] ?? '');
            $questionCount = intval($_POST['question_count'] ?? 10);
            
            // INTELLIGENT TOPIC DETECTION
            // If user provided a topic, use it; otherwise perform deep analysis
            $topic = trim($_POST['topic'] ?? '');
            
            if (empty($topic) && !empty($text)) {
                // Perform comprehensive topic analysis
                error_log('INFO: Performing intelligent topic detection on user text');
                $topic = detect_topic_from_text($text);
                error_log("SUCCESS: Auto-detected topic: $topic");
            } elseif (empty($topic)) {
                $topic = 'General Knowledge'; // Fallback only if no text provided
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
            
            // Generate questions using AI (correct wrapper/function order)
            $result = generate_questions_with_fallback(
                $text,
                $topic,
                $questionCount,
                $difficulty
            );
            
            if ($result && isset($result['questions']) && is_array($result['questions']) && count($result['questions']) > 0) {
                // Store questions in session
                $_SESSION['generated_questions'] = $result['questions'];
                $_SESSION['source_text'] = $text;
                $_SESSION['question_topic'] = $topic;
                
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
                $questions = $result['questions']; // For display
            } else {
                throw new Exception('Failed to generate questions. Please try again.');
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
    <title>Text Input - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <style>
        .text-input-container {
            padding-top: 80px;
            min-height: 100vh;
            background: var(--bg-primary);
            padding-bottom: var(--space-8);
        }
        
        .text-input-header {
            text-align: center;
            margin-bottom: var(--space-8);
            padding: var(--space-8);
        }
        
        .text-input-title {
            font-size: var(--font-size-4xl);
            font-weight: var(--font-weight-bold);
            margin-bottom: var(--space-4);
            color: var(--text-primary);
        }
        
        .text-input-subtitle {
            color: var(--text-secondary);
            font-size: var(--font-size-lg);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .text-input-content {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 var(--space-4);
        }
        
        .text-input-card {
            background: var(--bg-glass);
            border-radius: var(--radius-2xl);
            padding: var(--space-8);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: var(--shadow-2xl);
            transform-style: preserve-3d;
            position: relative;
            overflow: hidden;
            margin-bottom: var(--space-8);
        }
        
        .text-input-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
            transform: scaleX(0);
            transition: transform var(--duration-300) var(--ease-out);
        }
        
        .text-input-card:hover::before {
            transform: scaleX(1);
        }
        
        .form-section {
            margin-bottom: var(--space-6);
        }
        
        .section-title {
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
            margin-bottom: var(--space-4);
            display: flex;
            align-items: center;
            gap: var(--space-2);
        }
        
        .section-title i {
            color: var(--primary);
        }
        
        .form-group {
            margin-bottom: var(--space-4);
        }
        
        .form-label {
            display: block;
            font-size: var(--font-size-sm);
            font-weight: var(--font-weight-medium);
            color: var(--text-primary);
            margin-bottom: var(--space-2);
        }
        
        .form-textarea {
            width: 100%;
            min-height: 200px;
            padding: var(--space-4);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            background: var(--bg-glass);
            color: var(--text-primary);
            font-size: var(--font-size-base);
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            resize: vertical;
            transition: all var(--duration-200) var(--ease-out);
        }
        
        .form-textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .form-input {
            width: 100%;
            padding: var(--space-3);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            background: var(--bg-glass);
            color: var(--text-primary);
            font-size: var(--font-size-base);
            transition: all var(--duration-200) var(--ease-out);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .form-select {
            width: 100%;
            padding: var(--space-3);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            background: var(--bg-glass);
            color: var(--text-primary);
            font-size: var(--font-size-base);
            transition: all var(--duration-200) var(--ease-out);
        }
        
        .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
        }
        
        .text-actions {
            display: flex;
            gap: var(--space-4);
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .btn-generate {
            background: var(--gradient-primary);
            color: white;
            padding: var(--space-4) var(--space-8);
            border-radius: var(--radius-lg);
            border: none;
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-medium);
            cursor: pointer;
            transition: all var(--duration-200) var(--ease-out);
            transform-style: preserve-3d;
            display: flex;
            align-items: center;
            gap: var(--space-2);
        }
        
        .btn-generate:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
        }
        
        .btn-generate:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-clear {
            background: var(--bg-glass);
            color: var(--text-primary);
            padding: var(--space-4) var(--space-8);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            text-decoration: none;
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-medium);
            transition: all var(--duration-200) var(--ease-out);
            display: flex;
            align-items: center;
            gap: var(--space-2);
        }
        
        .btn-clear:hover {
            background: var(--bg-glass-hover);
            border-color: var(--border-hover);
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
        /* Question number */
        .q-number { color: var(--primary); }
        
        .final-actions {
            text-align: center;
            margin-top: var(--space-8);
            padding: var(--space-8);
        }
        
        .btn-final {
            background: var(--gradient-success);
            color: white;
            padding: var(--space-4) var(--space-8);
            border-radius: var(--radius-lg);
            text-decoration: none;
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-medium);
            transition: all var(--duration-200) var(--ease-out);
            transform-style: preserve-3d;
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
            margin: 0 var(--space-2);
        }
        
        .btn-final:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
        }
        
        .error-message {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid var(--error);
            color: var(--error);
            padding: var(--space-4);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-6);
            text-align: center;
        }
        
        .success-message {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid var(--success);
            color: var(--success);
            padding: var(--space-4);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-6);
            text-align: center;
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
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .text-input-card {
                padding: var(--space-6);
                margin: var(--space-4);
            }
            
            .text-actions {
                flex-direction: column;
            }
            
            .btn-final {
                display: block;
                margin: var(--space-2) auto;
                max-width: 200px;
            }
        }
        
        @media (max-width: 480px) {
            .text-input-header {
                padding: var(--space-4);
            }
            
            .text-input-title {
                font-size: var(--font-size-3xl);
            }
            
            .text-input-card {
                padding: var(--space-4);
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

    <!-- Text Input Container -->
    <div class="text-input-container">
        <div class="text-input-header">
            <h1 class="text-input-title">
                <span class="text-gradient">Text Input</span>
            </h1>
            <p class="text-input-subtitle">
                Enter your text content and let AI generate intelligent questions
            </p>
        </div>

        <div class="text-input-content">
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

            <!-- Text Input Form -->
            <div class="text-input-card">
                <form method="POST" class="text-input-form" id="textInputForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <!-- Text Input -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-edit"></i>
                            Enter Your Text
                        </h3>
                        <div class="form-group">
                            <label class="form-label">Content</label>
                            <textarea 
                                name="text" 
                                class="form-textarea" 
                                placeholder="Paste or type your text content here. The AI will analyze this text and generate relevant questions..."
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
                            Question Settings
                        </h3>
                        <div class="form-group">
                            <label class="form-label">Number of Questions</label>
                            <input type="number" name="question_count" class="form-input" value="<?php echo htmlspecialchars($_POST['question_count'] ?? '10'); ?>" min="1" max="50" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Topic</label>
                            <input type="text" name="topic" class="form-input" value="<?php echo htmlspecialchars($_POST['topic'] ?? ($topic ?? '')); ?>" placeholder="AI auto-detection or enter a custom subject">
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
                    
                    <!-- Actions -->
                    <div class="text-actions">
                        <button type="submit" class="btn-generate" id="generateBtn">
                            <i class="fas fa-brain"></i>
                            Generate Questions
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
                <div class="text-input-card">
                    <div class="preview-header">
                        <h3 class="section-title">
                            <i class="fas fa-eye"></i>
                            Generated Questions Preview
                        </h3>
                        <button id="btnShufflePreview" type="button" class="btn-mini" title="Shuffle Questions">
                            <i class="fas fa-random"></i> Shuffle Questions
                        </button>
                    </div>
                    <div class="questions-preview" id="questionsPreview">
                        <?php foreach (array_slice($questions, 0, 3) as $index => $question): ?>
                            <div class="question-item">
                                <div class="question-head">
                                    <div class="question-text">
                                        <strong>Q<span class="q-number"><?php echo $index + 1; ?></span>:</strong> 
                                        <?php echo htmlspecialchars($question['question']); ?>
                                    </div>
                                    <button class="btn-icon btn-delete" type="button" title="Delete question">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                                <ul class="options-list">
                                    <?php foreach ($question['options'] as $option): ?>
                                        <li class="option-item <?php echo $option === $question['correct_answer'] ? 'correct' : ''; ?>">
                                            <?php echo htmlspecialchars($option); ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                        <?php if (count($questions) > 3): ?>
                            <p class="text-muted">... and <?php echo count($questions) - 3; ?> more questions</p>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Final Actions -->
                    <div class="final-actions">
                        <h3 style="margin-bottom: var(--space-6); color: var(--text-primary);">
                            🎉 Questions Generated Successfully!
                        </h3>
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
        <span>AI is ready to analyze your text!</span>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            initializeTextInput();
            initializeAnimations();
            initializeAINotification();
            wirePreviewControls();
        });

        function initializeTextInput() {
            const textInput = document.getElementById('textInput');
            const textCounter = document.getElementById('textCounter');
            const charCount = document.getElementById('charCount');
            const generateBtn = document.getElementById('generateBtn');
            const clearBtn = document.getElementById('clearBtn');
            const form = document.getElementById('textInputForm');
            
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
                        alert('Please enter at least 50 characters of text.');
                        return;
                    }
                    
                    // Show loading state
                    generateBtn.classList.add('loading');
                    generateBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Generating...';
                    generateBtn.disabled = true;
                });
            }
        }

        function wirePreviewControls(){
            const list = document.getElementById('questionsPreview');
            if (!list) return;
            
            // Delete functionality
            list.addEventListener('click', function(e){
                const del = e.target.closest('.btn-delete');
                if (!del) return;
                if (!confirm('Are you sure you want to delete this question?')) return;
                const item = del.closest('.question-item');
                if (item) { 
                    item.remove(); 
                    renumberPreview(); 
                }
            });
            
            // Shuffle functionality
            const btnShuffle = document.getElementById('btnShufflePreview');
            if (btnShuffle){
                btnShuffle.addEventListener('click', function(){
                    const items = Array.from(list.querySelectorAll('.question-item'));
                    for (let i=items.length-1;i>0;i--){
                        const j = Math.floor(Math.random()*(i+1));
                        list.insertBefore(items[j], items[i]);
                        const tmp = items[i]; items[i]=items[j]; items[j]=tmp;
                    }
                    renumberPreview();
                });
            }
        }
        
        function renumberPreview(){
            document.querySelectorAll('#questionsPreview .question-item').forEach((el, idx)=>{
                const num = idx+1;
                const numSpan = el.querySelector('.q-number');
                if (numSpan) numSpan.textContent = num;
            });
        }

        function initializeAnimations() {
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
            
            // Add hover effects to text input card
            const textInputCard = document.querySelector('.text-input-card');
            if (textInputCard) {
                textInputCard.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-4px) rotate3d(1, 1, 0, 1deg)';
                });
                
                textInputCard.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) rotate3d(0, 0, 0, 0deg)';
                });
            }
        }

        // Real-time Topic Detection
        let detectionTimeout;
        const textInput = document.getElementById('textInput');
        const topicInput = document.querySelector('input[name="topic"]');
        
        if (textInput && topicInput) {
            textInput.addEventListener('input', function() {
                clearTimeout(detectionTimeout);
                const text = this.value.trim();
                
                // Only detect if text is sufficient length and topic is empty
                if (text.length > 50) {
                    // Show loading state in placeholder
                    topicInput.placeholder = "Detecting topic...";
                    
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
                    topicInput.value = data.data.topic;
                    topicInput.placeholder = "AI auto-detection or enter a custom subject";
                    
                    // Optional: Flash effect to show it updated
                    topicInput.style.transition = "background-color 0.5s";
                    topicInput.style.backgroundColor = "rgba(102, 126, 234, 0.1)";
                    setTimeout(() => {
                        topicInput.style.backgroundColor = "";
                    }, 1000);
                }
            })
            .catch(error => {
                console.error('Topic detection failed:', error);
                topicInput.placeholder = "AI auto-detection or enter a custom subject";
            });
        }

        function initializeAINotification() {
            // Show AI notification
            const notification = document.getElementById('aiNotification');
            if (notification) {
                setTimeout(() => {
                    notification.classList.add('show');
                    setTimeout(() => {
                        notification.classList.remove('show');
                    }, 5000);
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
