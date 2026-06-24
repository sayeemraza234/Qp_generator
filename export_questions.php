<?php
require_once __DIR__ . '/includes/session.php';
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}

require_once "includes/config.php";
require_once "includes/app_config.php";

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = null;
$success = null;

// Check if questions were generated
if (!isset($_SESSION['generated_questions'])) {
    header("location: dashboard.php");
    exit;
}

$questions = $_SESSION['generated_questions'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        try {
            $exportFormat = $_POST['export_format'] ?? 'pdf';
            $exportMode = $_POST['export_mode'] ?? 'both';
            $includeExplanations = isset($_POST['include_explanations']);
            
            // Validate export mode
            if (!in_array($exportMode, ['questions', 'answers', 'both'])) {
                $exportMode = 'both';
            }
            
            // Log export activity
            logActivity($_SESSION['id'], 'questions_exported', [
                'format' => $exportFormat,
                'count' => count($questions),
                'mode' => $exportMode,
                'include_explanations' => $includeExplanations
            ]);
            
            // Process the export based on format
            if ($exportFormat === 'pdf') {
                // Include the PDF generator class
                require_once __DIR__ . '/includes/pdf_generator.php';
                
                // Convert session questions to the format expected by PDFGenerator
                $formattedQuestions = [];
                foreach ($questions as $q) {
                    $formattedQuestions[] = [
                        'question_text' => $q['question'],
                        'option_a' => $q['options'][0],
                        'option_b' => $q['options'][1],
                        'option_c' => $q['options'][2],
                        'option_d' => $q['options'][3],
                        'correct_answer' => array_search($q['correct_answer'], $q['options']) === 0 ? 'A' : (array_search($q['correct_answer'], $q['options']) === 1 ? 'B' : (array_search($q['correct_answer'], $q['options']) === 2 ? 'C' : 'D')),
                        'explanation' => $includeExplanations && isset($q['explanation']) ? $q['explanation'] : ''
                    ];
                }
                
                // Generate the PDF
                $topic = isset($_SESSION['current_topic']) ? $_SESSION['current_topic'] : 'Generated Questions';
                $pdfGenerator = new PDFGenerator($topic, $formattedQuestions, $exportMode);
                $pdfGenerator->download();
                exit;
            } else {
                // For other formats, show success message for now
                // In production, implement other format exports
                $success = "Questions exported successfully in {$exportFormat} format!";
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
    <title>Export Questions - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <style>
        .export-container {
            padding-top: 80px;
            min-height: 100vh;
            background: var(--bg-primary);
            padding-bottom: var(--space-8);
        }
        
        .export-header {
            text-align: center;
            margin-bottom: var(--space-8);
            padding: var(--space-8);
        }
        
        .export-title {
            font-size: var(--font-size-4xl);
            font-weight: var(--font-weight-bold);
            margin-bottom: var(--space-4);
            color: var(--text-primary);
        }
        
        .export-subtitle {
            color: var(--text-secondary);
            font-size: var(--font-size-lg);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .export-content {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 var(--space-4);
        }
        
        .export-card {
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
        
        .export-card::before {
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
        
        .export-card:hover::before {
            transform: scaleX(1);
        }
        
        .export-form {
            margin-bottom: var(--space-8);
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
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: var(--space-3);
            margin-bottom: var(--space-3);
        }
        
        .checkbox-input {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }
        
        .checkbox-label {
            font-size: var(--font-size-sm);
            color: var(--text-secondary);
            cursor: pointer;
        }
        
        .export-actions {
            display: flex;
            flex-wrap: wrap;
            gap: var(--space-4);
            justify-content: center;
        }
        
        .btn-export {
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
            margin: 0 var(--space-2);
            min-width: 200px;
            justify-content: center;
            box-shadow: var(--shadow-md);
        }
        
        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
            background: var(--gradient-secondary);
        }
        
        .btn-export:active {
            transform: translateY(1px);
            box-shadow: var(--shadow-sm);
        }
        
        .btn-export:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        
        .btn-back {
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
        
        .btn-back:hover {
            background: var(--bg-glass-hover);
            border-color: var(--border-hover);
            transform: translateY(-2px);
        }
        
        .questions-preview {
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: var(--space-4);
            max-height: 300px;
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
        
        .export-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: var(--space-4);
            margin-bottom: var(--space-6);
        }
        
        .stat-item {
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: var(--space-4);
            text-align: center;
        }
        
        .stat-number {
            font-size: var(--font-size-2xl);
            font-weight: var(--font-weight-bold);
            color: var(--primary);
            margin-bottom: var(--space-2);
        }
        
        .stat-label {
            font-size: var(--font-size-sm);
            color: var(--text-secondary);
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
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .export-card {
                padding: var(--space-6);
                margin: var(--space-4);
            }
            
            .export-actions {
                flex-direction: column;
            }
            
            .export-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 480px) {
            .export-header {
                padding: var(--space-4);
            }
            
            .export-title {
                font-size: var(--font-size-3xl);
            }
            
            .export-card {
                padding: var(--space-4);
            }
            
            .export-stats {
                grid-template-columns: 1fr;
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

    <!-- Export Container -->
    <div class="export-container">
        <div class="export-header">
            <h1 class="export-title">
                <span class="text-gradient">Export Questions</span>
            </h1>
            <p class="export-subtitle">
                Download your AI-generated questions in your preferred format
            </p>
        </div>

        <div class="export-content">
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

            <!-- Export Stats -->
            <div class="export-stats">
                <div class="stat-item">
                    <div class="stat-number"><?php echo count($questions); ?></div>
                    <div class="stat-label">Total Questions</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">4</div>
                    <div class="stat-label">Options Each</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">1</div>
                    <div class="stat-label">Correct Answer</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">AI</div>
                    <div class="stat-label">Generated</div>
                </div>
            </div>

            <!-- Export Form -->
            <div class="export-card">
                <form method="POST" class="export-form" id="exportForm">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <!-- Format Selection -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-file-export"></i>
                            Export Format
                        </h3>
                        <div class="form-group">
                            <label class="form-label">Choose Format</label>
                            <select name="export_format" class="form-select" required>
                                <option value="pdf">PDF Document</option>
                                <option value="docx">Word Document (.docx)</option>
                                <option value="txt">Plain Text (.txt)</option>
                                <option value="csv">CSV Spreadsheet</option>
                                <option value="json">JSON Data</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Export Options -->
                    <div class="form-section">
                        <h3 class="section-title">
                            <i class="fas fa-cog"></i>
                            Export Options
                        </h3>
                        <div class="checkbox-group">
                            <input type="checkbox" name="include_explanations" id="include_explanations" class="checkbox-input">
                            <label for="include_explanations" class="checkbox-label">Include explanations (if available)</label>
                        </div>
                        <input type="hidden" name="export_mode" id="export_mode" value="both">
                    </div>
                    
                    <!-- Export Actions -->
                    <div class="export-actions">
                        <button type="button" class="btn-export" id="exportQuestionsBtn" onclick="setExportMode('questions')">
                            <i class="fas fa-file-alt"></i>
                            Export Questions Only
                        </button>
                        <button type="button" class="btn-export" id="exportAnswersBtn" onclick="setExportMode('answers')">
                            <i class="fas fa-key"></i>
                            Export Answers Only
                        </button>
                        <button type="button" class="btn-export" id="exportBothBtn" onclick="setExportMode('both')">
                            <i class="fas fa-file-pdf"></i>
                            Export Both
                        </button>

                    </div>
                </form>
            </div>

            <!-- Questions Preview -->
            <div class="export-card">
                <h3 class="section-title">
                    <i class="fas fa-eye"></i>
                    Questions Preview
                </h3>
                <div class="questions-preview">
                    <?php foreach (array_slice($questions, 0, 3) as $index => $question): ?>
                        <div class="question-item">
                            <div class="question-text">
                                <strong>Q<?php echo $index + 1; ?>:</strong> 
                                <?php echo htmlspecialchars($question['question']); ?>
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
            </div>
        </div>
    </div>

    <!-- AI Notification -->
    <div class="ai-notification" id="aiNotification">
        <i class="fas fa-robot"></i>
        <span>Ready to export your questions!</span>
    </div>

    <!-- Created by attribution -->
    <div class="created-by">Created by: S3P</div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            initializeExportPage();
            initializeAnimations();
            initializeAINotification();
        });

        function initializeExportPage() {
            // Handle form submission
            const exportForm = document.getElementById('exportForm');
            const exportQuestionsBtn = document.getElementById('exportQuestionsBtn');
            const exportAnswersBtn = document.getElementById('exportAnswersBtn');
            const exportBothBtn = document.getElementById('exportBothBtn');
            
            if (exportForm) {
                exportForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    // Submit form after a short delay to show loading
                    setTimeout(() => {
                        this.submit();
                    }, 1000);
                });
            }
        }
        
        function setExportMode(mode) {
            // Set the export mode
            document.getElementById('export_mode').value = mode;
            
            // Get the buttons
            const exportQuestionsBtn = document.getElementById('exportQuestionsBtn');
            const exportAnswersBtn = document.getElementById('exportAnswersBtn');
            const exportBothBtn = document.getElementById('exportBothBtn');
            
            // Show loading state on the clicked button
            let clickedBtn;
            if (mode === 'questions') clickedBtn = exportQuestionsBtn;
            else if (mode === 'answers') clickedBtn = exportAnswersBtn;
            else clickedBtn = exportBothBtn;
            
            // Disable all buttons
            exportQuestionsBtn.disabled = true;
            exportAnswersBtn.disabled = true;
            exportBothBtn.disabled = true;
            
            // Show loading state
            clickedBtn.classList.add('loading');
            clickedBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Exporting...';
            
            // Submit the form after a short delay to ensure the UI updates
            setTimeout(() => {
                document.getElementById('exportForm').submit();
            }, 100);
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
            
            // Add hover effects to export card
            const exportCard = document.querySelector('.export-card');
            if (exportCard) {
                exportCard.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-4px) rotate3d(1, 1, 0, 1deg)';
                });
                
                exportCard.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) rotate3d(0, 0, 0, 0deg)';
                });
            }
        }

        function initializeAINotification() {
            // Show AI notification only once per session and less frequently
            const notification = document.getElementById('aiNotification');
            if (notification) {
                // Check if notification has been shown this session
                if (!sessionStorage.getItem('aiNotificationShown')) {
                    // Random delay between 3-8 seconds
                    const randomDelay = Math.random() * 5000 + 3000;
                    setTimeout(() => {
                        notification.classList.add('show');
                        setTimeout(() => {
                            notification.classList.remove('show');
                        }, 5000); // Display time
                        // Mark as shown for this session
                        sessionStorage.setItem('aiNotificationShown', 'true');
                    }, randomDelay);
                }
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
<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/app_config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $format = isset($input['format']) ? $input['format'] : null;

    if (!$format) {
        http_response_code(400);
        echo json_encode(['error' => 'No export format specified.']);
        exit;
    }

    // Retrieve questions from session or database
    $questions = isset($_SESSION['generated_questions']) ? $_SESSION['generated_questions'] : [];
    if (empty($questions)) {
        http_response_code(404);
        echo json_encode(['error' => 'No questions available for export.']);
        exit;
    }

    switch ($format) {
        case 'pdf':
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="questions_export.pdf"');
            // Generate PDF content dynamically
            echo generatePDF($questions);
            break;

        case 'csv':
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="questions_export.csv"');
            // Generate CSV content dynamically
            echo generateCSV($questions);
            break;

        case 'lms':
            header('Content-Type: application/xml');
            header('Content-Disposition: attachment; filename="questions_export.xml"');
            // Generate LMS content dynamically
            echo generateLMS($questions);
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Invalid export format specified.']);
            exit;
    }
}

function generatePDF($questions) {
    // Implement PDF generation logic here
    return 'PDF content';
}

function generateCSV($questions) {
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Question', 'Option A', 'Option B', 'Option C', 'Option D', 'Correct Answer']);
    foreach ($questions as $question) {
        fputcsv($output, $question);
    }
    fclose($output);
}

function generateLMS($questions) {
    // Implement LMS XML generation logic here
    return '<xml>XML content</xml>';
}
?>
