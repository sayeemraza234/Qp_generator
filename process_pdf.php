<?php
require_once __DIR__ . '/includes/session.php';
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}

require_once "includes/config.php";
require_once "includes/app_config.php";
require_once "includes/ai.php";
require_once __DIR__ . '/vendor/autoload.php';

if (!function_exists('normalize_pdf_text')) {
    function normalize_pdf_text($rawText) {
        if (!is_string($rawText) || $rawText === '') {
            return '';
        }
        $text = str_replace(["\r\n", "\r"], "\n", $rawText);
        $text = str_replace("\f", "\n\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        return trim($text);
    }
}

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = null;
$success = null;
$extractedText = null;
$questions = null;
$processingStatus = 'idle';
$showSteps = false; // streamlined view: show only generated questions

// Check if PDF was uploaded
if (!isset($_SESSION['uploaded_pdf'])) {
    header("location: upload_pdf.php");
    exit;
}

$pdfInfo = $_SESSION['uploaded_pdf'];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        try {
            $action = $_POST['action'] ?? '';
            
            if ($action === 'extract_text') {
                // Extract text from PDF
                $processingStatus = 'extracting';
                
                // Simple text extraction (you can enhance this with proper PDF libraries)
                $pdfPath = $pdfInfo['path'];
                if (file_exists($pdfPath)) {
                    // Fast real extraction with Smalot\PdfParser and aggressive cleanup
                    try {
                        $parser = new Smalot\PdfParser\Parser();
                        $pdf = $parser->parseFile($pdfPath);
                        $rawText = $pdf->getText();
                        $extractedText = normalize_pdf_text($rawText);
                    } catch (Exception $e) {
                        // Fallback to minimal content so the flow continues fast
                        $extractedText = "Unable to fully parse PDF. Proceeding with a limited extract for faster question generation.";
                    }
                    
                    // Store extracted text in session
                    $_SESSION['extracted_text'] = $extractedText;
                    $_SESSION['extracted_text_full'] = $extractedText;
                    $_SESSION['extracted_text_preview'] = function_exists('mb_substr') ? mb_substr($extractedText, 0, 6000) : substr($extractedText, 0, 6000);
                    
                    // INTELLIGENT TOPIC DETECTION - Analyze PDF content immediately after extraction
                    try {
                        error_log('INFO: Performing intelligent topic detection on PDF content');
                        $topicSample = function_exists('mb_substr') ? mb_substr($extractedText, 0, 5000) : substr($extractedText, 0, 5000);
                        $detectedTopic = detect_topic_from_text($topicSample);
                        $_SESSION['detected_topic'] = $detectedTopic;
                        error_log("SUCCESS: Auto-detected topic from PDF: $detectedTopic");
                    } catch (Exception $topicError) {
                        error_log('WARNING: Topic detection failed: ' . $topicError->getMessage());
                        $_SESSION['detected_topic'] = 'General Knowledge';
                    }
                    
                    $processingStatus = 'extracted';
                    $success = 'Text extracted successfully!';
                } else {
                    throw new Exception('PDF file not found.');
                }
                
            } elseif ($action === 'generate_questions') {
                // Generate questions using AI
                $processingStatus = 'generating';
                
                if (!isset($_SESSION['extracted_text'])) {
                    throw new Exception('Please extract text from PDF first.');
                }
                
                $questionCount = intval($_POST['question_count'] ?? 10);
                
                // INTELLIGENT TOPIC DETECTION
                // Use user-provided topic, or fall back to auto-detected topic from extraction
                $topic = trim($_POST['topic'] ?? '');
                
                if (empty($topic)) {
                    // Use the topic detected during PDF extraction
                    $topic = $_SESSION['detected_topic'] ?? 'General Knowledge';
                    error_log("INFO: Using auto-detected topic from PDF: $topic");
                } else {
                    error_log("INFO: Using user-provided topic: $topic");
                }
                
                $difficulty = $_POST['difficulty'] ?? 'medium';
                
                // Validate inputs
                if ($questionCount < 1 || $questionCount > 50) {
                    throw new Exception('Question count must be between 1 and 50.');
                }
                
                // Use full extracted text and let AI pipeline handle cleaning/chunking for quality
                $textForAI = $_SESSION['extracted_text'];
                
                // 2) Session-level caching to avoid re-generating identical requests
                $cacheKey = md5($textForAI . '|' . $topic . '|' . $questionCount . '|' . $difficulty);
                if (!isset($_SESSION['gen_cache'])) {
                    $_SESSION['gen_cache'] = [];
                }
                
                if (isset($_SESSION['gen_cache'][$cacheKey])) {
                    $result = $_SESSION['gen_cache'][$cacheKey];
                } else {
                    // Generate questions using the fast wrapper (includes fallback)
                    $result = generate_questions_with_fallback($textForAI, $topic, $questionCount, $difficulty, 'en');
                    $_SESSION['gen_cache'][$cacheKey] = $result;
                }
                
                if ($result && isset($result['questions']) && is_array($result['questions']) && count($result['questions']) > 0) {
                    // Store questions in session
                    $_SESSION['generated_questions'] = $result['questions'];
                    $_SESSION['question_topic'] = $topic;
                    
                    // Determine if AI was used or fallback
                    $usedAI = isset($result['used_ai']) ? $result['used_ai'] : true;
                    
                    // Log activity
                    logActivity($_SESSION['id'], 'questions_generated', [
                        'count' => count($result['questions']),
                        'topic' => $topic,
                        'difficulty' => $difficulty,
                        'source' => 'pdf',
                        'used_ai' => $usedAI
                    ]);
                    
                    $processingStatus = 'completed';
                    $aiStatus = $usedAI ? 'using AI' : 'using fallback generation';
                    $success = "Successfully generated " . count($result['questions']) . " questions {$aiStatus}!";
                } else {
                    // Provide a more actionable error message when AI returns no questions.
                    $errorMessage = 'Failed to generate questions. Please ensure your AI API key is configured and try again.';
                    if (is_array($result)) {
                        if (!empty($result['metadata']['error'])) {
                            $errorMessage = $result['metadata']['error'];
                        } elseif (!empty($result['message'])) {
                            $errorMessage = $result['message'];
                        }
                    }
                    throw new Exception($errorMessage);
                }
            }
            
        } catch (Exception $e) {
            $error = $e->getMessage();
            $processingStatus = 'error';
        }
    }
}

// Auto-run: as soon as the page loads after successful upload, extract and generate
try {
    // Determine desired question count/topic/difficulty from request/session (fallback to defaults)
    // Prefer explicit GET/POST, then session (set during upload), then fallback default
    $requestedCount = isset($_GET['num_questions']) ? intval($_GET['num_questions']) : (isset($_POST['num_questions']) ? intval($_POST['num_questions']) : 0);
    if ($requestedCount <= 0) { $requestedCount = intval($_SESSION['num_questions'] ?? 0); }
    if ($requestedCount <= 0) { $requestedCount = 10; }
    if ($requestedCount < 1 || $requestedCount > 50) { $requestedCount = 10; }
    $_SESSION['num_questions'] = $requestedCount;
    // Use topic from GET/POST, then session. If session has null, keep empty string so UI remains blank.
    $topic = trim($_GET['topic'] ?? ($_POST['topic'] ?? ($_SESSION['question_topic'] ?? '')));
    $difficulty = $_GET['difficulty'] ?? ($_POST['difficulty'] ?? ($_SESSION['question_difficulty'] ?? 'medium'));

    // 1) Extract if needed — re-extract when a new PDF is uploaded
    $shouldExtract = false;
    $pdfPath = $pdfInfo['path'];
    if (!file_exists($pdfPath)) { throw new Exception('PDF file not found.'); }

    $uploadedAt = $pdfInfo['uploaded_at'] ?? 0;
    $extractedAt = $_SESSION['extracted_at'] ?? 0;

    // If there's no extracted_text or the PDF was uploaded after last extraction, re-extract
    if (!isset($_SESSION['extracted_text']) || $uploadedAt > $extractedAt) {
        $shouldExtract = true;
    }

    if ($shouldExtract) {
        $processingStatus = 'extracting';
        try {
            $parser = new Smalot\PdfParser\Parser();
            $pdf = $parser->parseFile($pdfPath);
            $rawText = $pdf->getText();
            $extractedText = normalize_pdf_text($rawText);
        } catch (Exception $e) {
            $extractedText = "Unable to fully parse PDF. Proceeding with a limited extract for faster question generation.";
        }
        $_SESSION['extracted_text'] = $extractedText;
        $_SESSION['extracted_text_full'] = $extractedText;
        $_SESSION['extracted_text_preview'] = function_exists('mb_substr') ? mb_substr($extractedText, 0, 6000) : substr($extractedText, 0, 6000);
        $_SESSION['extracted_at'] = time();
    }

    // 2) Generate if needed
    if (!isset($_SESSION['generated_questions'])) {
        $processingStatus = 'generating';
    // Use the complete extracted text as context (already normalized for readability and AI chunking).
    $textForAI = $_SESSION['extracted_text'];
        $cacheKey = md5($textForAI . '|' . $topic . '|' . $requestedCount . '|' . $difficulty);
        if (!isset($_SESSION['gen_cache'])) { $_SESSION['gen_cache'] = []; }
        if (isset($_SESSION['gen_cache'][$cacheKey])) {
            $result = $_SESSION['gen_cache'][$cacheKey];
        } else {
            $result = generate_questions_with_fallback($textForAI, $topic, $requestedCount, $difficulty, 'en');
            $_SESSION['gen_cache'][$cacheKey] = $result;
        }
        if (!$result || !isset($result['questions']) || count($result['questions']) === 0) {
            $errorMessage = 'Failed to generate questions. Please ensure your AI API key is configured and try again.';
            if (is_array($result)) {
                if (!empty($result['metadata']['error'])) {
                    $errorMessage = $result['metadata']['error'];
                } elseif (!empty($result['message'])) {
                    $errorMessage = $result['message'];
                }
            }
            throw new Exception($errorMessage);
        }
        $_SESSION['generated_questions'] = $result['questions'];
        $_SESSION['question_topic'] = $topic;
        
        // Determine if AI was used or fallback
        $usedAI = isset($result['used_ai']) ? $result['used_ai'] : true;
        
        logActivity($_SESSION['id'], 'questions_generated', [
            'count' => count($result['questions']),
            'topic' => $topic,
            'difficulty' => $difficulty,
            'source' => 'pdf',
            'used_ai' => $usedAI
        ]);
        $processingStatus = 'completed';
        $aiStatus = $usedAI ? 'using AI' : 'using fallback generation';
        $success = "Successfully generated " . count($result['questions']) . " questions {$aiStatus}!";
    }
} catch (Exception $e) {
    $error = $e->getMessage();
    $processingStatus = 'error';
}

// Get stored data from session
$extractedText = $_SESSION['extracted_text_full'] ?? $_SESSION['extracted_text'] ?? null;
$questions = $_SESSION['generated_questions'] ?? null;

if ($extractedText) {
    $processingStatus = 'extracted';
}
if ($questions) {
    $processingStatus = 'completed';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process PDF - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <link href="css/pdf-sync.css?v=20251029" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.6.82/pdf.min.js" crossorigin="anonymous"></script>
    <script src="js/animated-icon.js?v=20250101"></script>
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

    <!-- Process Container -->
    <div class="process-container">
        <div class="process-header">
            <h1 class="process-title">
                <span class="text-gradient">Process PDF</span>
            </h1>
            <p class="process-subtitle">
                Your questions are generated automatically from the uploaded PDF
            </p>
        </div>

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

        <!-- Split View: PDF (left) + Questions (right) -->
        <?php 
            // Derive a web-accessible URL for the uploaded PDF
            $pdfPathFs = isset($pdfInfo['path']) ? $pdfInfo['path'] : '';
            $pdfUrl = '';
            
            if ($pdfPathFs) {
                // Get the filename from the stored path
                $baseName = basename($pdfPathFs);
                
                // Check if uploads directory exists and file is there
                $uploadsDir = __DIR__ . '/uploads';
                $fullPath = $uploadsDir . '/' . $baseName;
                
                if (file_exists($fullPath)) {
                    // Use relative URL for web access
                    $pdfUrl = 'uploads/' . $baseName;
                } elseif (file_exists($pdfPathFs)) {
                    // If absolute path exists, try to make it relative
                    $relativePath = str_replace(__DIR__ . DIRECTORY_SEPARATOR, '', $pdfPathFs);
                    $pdfUrl = str_replace('\\', '/', $relativePath);
                    
                    // If it doesn't start with 'uploads/', try that
                    if (strpos($pdfUrl, 'uploads/') !== 0 && file_exists($uploadsDir . '/' . $baseName)) {
                        $pdfUrl = 'uploads/' . $baseName;
                    }
                } else {
                    // Last resort: use the stored filename in uploads directory
                    $pdfUrl = 'uploads/' . $baseName;
                }
                
                // Debug: log the URL being used (can be removed later)
                error_log("PDF URL generated: " . $pdfUrl . " from path: " . $pdfPathFs);
            }
            
            // Validate the URL points to an accessible file
            if ($pdfUrl && !file_exists(__DIR__ . '/' . str_replace('/', DIRECTORY_SEPARATOR, $pdfUrl))) {
                error_log("WARNING: PDF file not found at: " . $pdfUrl);
            }
            
            $hasMapping = isset($_SESSION['question_source_map']) && is_array($_SESSION['question_source_map']) && count($_SESSION['question_source_map']) > 0;
        ?>
        <div class="pdfq-split">
            <div class="pdfq-pane pdfq-left">
                <div class="pdfq-pane-header">
                    <span><i class="fas fa-file-alt"></i> Extracted Text</span>
                    <div class="pdfq-legend">
                        <span class="pdfq-chip">
                            <span class="pdfq-badge">#</span>
                            Highlighted text ↔ Question
                        </span>
                        <button id="btnFromSelection" class="btn btn-glass btn-sm" title="Generate MCQ from selected text"><i class="fas fa-highlighter"></i> Highlighted text → Question</button>
                    </div>
                </div>
                <div id="textViewer" class="text-viewer">
                    <div class="pdfq-loading" id="textLoading">
                        <i class="fas fa-spinner fa-spin"></i>
                        <span>Extracting text from PDF...</span>
                    </div>
                </div>
            </div>
            <div class="pdfq-pane pdfq-right">
                <div class="pdfq-pane-header">
                    <span><i class="fas fa-list-ol"></i> AI-Generated MCQs</span>
                    <div class="pdfq-actions">
                        <button id="btnShuffle" class="btn btn-glass btn-sm" title="Shuffle Questions"><i class="fas fa-random"></i> Shuffle</button>
                    </div>
                </div>
                <div id="questionList" class="pdfq-questions">
                    <?php if ($questions): ?>
                        <?php foreach ($questions as $index => $question): ?>
                            <div class="pdfq-question" id="q-<?php echo $index + 1; ?>" data-question-index="<?php echo $index + 1; ?>">
                                <div class="pdfq-question-head">
                                    <span class="pdfq-badge"><?php echo $index + 1; ?></span>
                                    <div class="pdfq-title"><?php echo htmlspecialchars($question['question']); ?></div>
                                    <button class="pdfq-delete" title="Delete question"><i class="fas fa-trash-alt"></i></button>
                                </div>
                                <ul class="pdfq-options">
                                    <?php foreach ($question['options'] as $option): ?>
                                        <li class="pdfq-option <?php echo $option === $question['correct_answer'] ? 'is-correct' : ''; ?>">
                                            <?php echo htmlspecialchars($option); ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="pdfq-empty">No questions generated yet.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Final Actions -->
        <?php if ($questions): ?>
            <div class="final-actions">
                <h3 style="margin-bottom: var(--space-6); color: var(--text-primary);">
                    🎉 Questions Generated Successfully!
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
        <?php endif; ?>
    </div>

    <!-- AI Notification -->
    <div class="ai-notification" id="aiNotification">
        <i class="fas fa-robot"></i>
        <span>AI is processing your PDF...</span>
    </div>

    <script>
        // Expose data for Text sync module
        window.EXTRACTED_TEXT = <?php echo json_encode($extractedText ?? ''); ?>;
        window.AI_QUESTIONS = <?php echo json_encode($questions ?? []); ?>;
        // Optional text mapping if server provides: [{questionIndex, offsets:[start,end]}]
        window.TEXT_QUESTION_MAP = <?php echo json_encode($_SESSION['question_source_map'] ?? []); ?>;
        window.CSRF_TOKEN = <?php echo json_encode($_SESSION['csrf_token']); ?>;
    </script>
    <script>
    // Add delete and shuffle functionality
    document.addEventListener('DOMContentLoaded', function() {
        // Delete functionality
        document.getElementById('questionList').addEventListener('click', function(e) {
            const deleteBtn = e.target.closest('.pdfq-delete');
            if (deleteBtn) {
                if (confirm('Are you sure you want to delete this question?')) {
                    const questionItem = deleteBtn.closest('.pdfq-question');
                    if (questionItem) {
                        questionItem.remove();
                        // Update window.AI_QUESTIONS array
                        updateQuestionsArray();
                    }
                }
            }
        });

        // Shuffle functionality
        const shuffleBtn = document.getElementById('btnShuffle');
        if (shuffleBtn) {
            shuffleBtn.addEventListener('click', function() {
                const questionList = document.getElementById('questionList');
                const questions = Array.from(questionList.children);
                
                // Shuffle the questions
                for (let i = questions.length - 1; i > 0; i--) {
                    const j = Math.floor(Math.random() * (i + 1));
                    questionList.insertBefore(questions[j], questions[i]);
                }
                
                // Renumber the questions
                renumberQuestions();
            });
        }
    });

    function updateQuestionsArray() {
        // Update the AI_QUESTIONS array to reflect the current DOM state
        const questionElements = document.querySelectorAll('.pdfq-question');
        const updatedQuestions = [];
        
        questionElements.forEach((el, index) => {
            // This is a simplified approach - in a real implementation, you might want to store
            // the question data in a data attribute and retrieve it here
            updatedQuestions.push({
                question: el.querySelector('.pdfq-title').textContent,
                // Add other properties as needed
            });
        });
        
        window.AI_QUESTIONS = updatedQuestions;
    }

    function renumberQuestions() {
        const questionElements = document.querySelectorAll('.pdfq-question');
        questionElements.forEach((el, index) => {
            const badge = el.querySelector('.pdfq-badge');
            if (badge) {
                badge.textContent = index + 1;
            }
            el.setAttribute('data-question-index', index + 1);
            el.id = 'q-' + (index + 1);
        });
    }
    </script>
    <style>
        /* Split View Layout */
        .pdfq-split { display: flex; gap: var(--space-4); padding: 0 var(--space-4) var(--space-4); }
        .pdfq-pane { flex: 1 1 50%; min-width: 0; display: flex; flex-direction: column; background: var(--bg-tertiary); border: 1px solid var(--border); border-radius: var(--radius-xl); overflow: hidden; }
        .pdfq-pane-header { display: flex; align-items: center; justify-content: space-between; gap: var(--space-3); padding: var(--space-3) var(--space-4); background: var(--bg-glass); border-bottom: 1px solid var(--border); color: var(--text-secondary); }
        .pdfq-legend { font-size: var(--font-size-sm); color: var(--text-secondary); }
        .pdfq-chip { display: inline-flex; align-items: center; gap: 8px; padding: 4px 8px; border-radius: 999px; background: var(--bg-quaternary); border: 1px solid var(--border); }
        .pdfq-viewer { position: relative; overflow: auto; height: calc(100vh - 280px); background: #111; }
        .text-viewer { position: relative; overflow: auto; height: calc(100vh - 280px); background: var(--bg-primary); padding: var(--space-4); line-height: 1.7; }
        .text-content { color: var(--text-primary); font-size: 0.98rem; }
        .tv-paragraph { margin-bottom: 1rem; }
        .tv-sentence { position: relative; }
        .text-highlight { background: rgba(255, 255, 0, 0.5); border-radius: 4px; box-shadow: 0 0 24px rgba(185,255,0,.35), inset 0 0 6px rgba(185,255,0,.25); transition: box-shadow .2s ease; cursor: pointer; }
        .text-highlight:hover { box-shadow: 0 0 28px rgba(185,255,0,.55), inset 0 0 8px rgba(185,255,0,.35); }
        .text-badge { display: inline-flex; align-items: center; justify-content: center; margin-left: 6px; width: 22px; height: 22px; border-radius: 6px; font-size: 11px; font-weight: 700; color: #0a0a0a; background: linear-gradient(90deg, #d0ff00, #79ff00); box-shadow: 0 0 0 2px rgba(0,0,0,.2), 0 0 20px rgba(121,255,0,.35); vertical-align: text-top; }
        .pdfq-loading { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: var(--text-secondary); gap: 12px; }
        .pdfq-loading.hidden { display: none !important; }
        .pdfq-loading i { font-size: 32px; color: var(--primary); }
        .pdfq-questions { overflow: auto; height: calc(100vh - 280px); padding: var(--space-3) var(--space-3) var(--space-6); }
        .pdfq-embed { width: 100%; height: calc(100vh - 280px); border: 0; background: #111; display: block; }
        .pdfq-question { background: var(--bg-glass); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: var(--space-3); margin-bottom: var(--space-3); position: relative; }
        .pdfq-question-head { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 8px; }
        .pdfq-title { color: var(--text-primary); font-weight: var(--font-weight-medium); line-height: 1.4; flex: 1; }
        .pdfq-actions{display:flex; gap:8px; align-items:center}
        .pdfq-delete{margin-left:auto; background:transparent; border:none; color:var(--text-secondary); cursor:pointer}
        .pdfq-delete:hover{color:#ff6b6b}
        .pdfq-options { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
        .pdfq-option { background: var(--bg-quaternary); border-radius: var(--radius-md); padding: 8px 10px; color: var(--text-secondary); }
        .pdfq-option.is-correct { border: 1px solid var(--success); background: rgba(16,185,129,.15); color: var(--success); }
        .pdfq-empty { color: var(--text-secondary); padding: var(--space-4); }
        .pdfq-badge { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 6px; font-size: 12px; font-weight: 700; color: #0a0a0a; background: linear-gradient(90deg, #d0ff00, #79ff00); box-shadow: 0 0 0 2px rgba(0,0,0,.2), 0 0 20px rgba(121,255,0,.35); }
        /* PDF.js page container and overlays */
        .pdfq-page { position: relative; margin: 16px auto; background: #222; border-radius: 8px; box-shadow: 0 6px 20px rgba(0,0,0,.35); width: fit-content; padding: 8px; }
        .pdfq-canvas-wrapper { position: relative; display: inline-block; }
        .pdfq-canvas { display: block; border-radius: 4px; }
        .pdfq-text-layer { position: absolute; left: 0; top: 0; overflow: hidden; opacity: 0; line-height: 1; }
        .pdfq-overlay { position: absolute; top: 0; left: 0; pointer-events: none; z-index: 2; }
        .pdfq-highlight { position: absolute; background: rgba(255, 255, 0, 0.5); outline: 2px solid rgba(185,255,0,0.95); border-radius: 4px; box-shadow: 0 0 24px rgba(185,255,0,.55), inset 0 0 12px rgba(185,255,0,.3); pointer-events: auto; cursor: pointer; transition: all 0.2s ease; z-index: 3; }
        .pdfq-highlight:hover { background: rgba(255, 255, 0, 0.65); box-shadow: 0 0 32px rgba(185,255,0,.75), inset 0 0 16px rgba(185,255,0,.4); transform: scale(1.02); }
        .pdfq-highlight .pdfq-badge { position: absolute; top: -12px; left: -12px; z-index: 4; }
        .pdfq-highlight:hover::after { content: attr(data-hover); position: absolute; top: -32px; left: 0; background: rgba(0,0,0,0.9); color: #fff; font-size: 11px; padding: 4px 8px; border-radius: 4px; white-space: nowrap; z-index: 5; pointer-events: none; }
        .pdfq-question.active { outline: 2px solid var(--primary); box-shadow: 0 0 0 3px rgba(99,102,241,.2); }
        .text-highlight.pulse { animation: glow 1.2s ease 1; }
        @keyframes glow { 0% { box-shadow: 0 0 0 rgba(185,255,0,0.0);} 50% { box-shadow: 0 0 24px rgba(185,255,0,.85), inset 0 0 14px rgba(185,255,0,.5);} 100% { box-shadow: 0 0 0 rgba(185,255,0,0.0);} }
        @media (max-width: 1024px) { .pdfq-viewer, .text-viewer, .pdfq-questions { height: calc(100vh - 320px); } }
        @media (max-width: 820px) { .pdfq-split { flex-direction: column; } .pdfq-viewer, .text-viewer, .pdfq-questions { height: 50vh; } }
        .process-container {
            padding-top: 80px;
            min-height: 100vh;
            background: var(--bg-primary);
            padding-bottom: var(--space-8);
        }
        
        .process-header {
            text-align: center;
            margin-bottom: var(--space-8);
            padding: var(--space-8);
        }
        
        .process-title {
            font-size: var(--font-size-4xl);
            font-weight: var(--font-weight-bold);
            margin-bottom: var(--space-4);
            color: var(--text-primary);
        }
        
        .process-subtitle {
            color: var(--text-secondary);
            font-size: var(--font-size-lg);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .process-steps {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: var(--space-6);
            margin-bottom: var(--space-8);
            padding: 0 var(--space-4);
        }
        
        .step-card {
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
            transition: all var(--duration-300) var(--ease-out);
        }
        
        .step-card:hover {
            transform: translateY(-8px) rotate3d(1, 1, 0, 2deg);
            box-shadow: var(--shadow-3xl);
        }
        
        .step-card::before {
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
        
        .step-card.active::before {
            transform: scaleX(1);
        }
        
        .step-card.completed::before {
            background: var(--gradient-success);
            transform: scaleX(1);
        }
        
        .step-header {
            display: flex;
            align-items: center;
            gap: var(--space-4);
            margin-bottom: var(--space-6);
        }
        
        .step-number {
            width: 50px;
            height: 50px;
            background: var(--gradient-primary);
            border-radius: var(--radius-xl);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: var(--font-size-xl);
            font-weight: var(--font-weight-bold);
            transform-style: preserve-3d;
            transition: all var(--duration-300) var(--ease-out);
        }
        
        .step-card.completed .step-number {
            background: var(--gradient-success);
            transform: rotate3d(0, 1, 0, 360deg);
        }
        
        .step-info h3 {
            font-size: var(--font-size-xl);
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
            margin-bottom: var(--space-2);
        }
        
        .step-info p {
            color: var(--text-secondary);
            font-size: var(--font-size-sm);
        }
        
        .step-content {
            margin-bottom: var(--space-6);
        }
        
        .step-actions {
            display: flex;
            gap: var(--space-4);
            flex-wrap: wrap;
        }
        
        .btn-step {
            background: var(--gradient-primary);
            color: white;
            padding: var(--space-3) var(--space-6);
            border-radius: var(--radius-lg);
            border: none;
            font-size: var(--font-size-base);
            font-weight: var(--font-weight-medium);
            cursor: pointer;
            transition: all var(--duration-200) var(--ease-out);
            transform-style: preserve-3d;
            display: flex;
            align-items: center;
            gap: var(--space-2);
        }
        
        .btn-step:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
        }
        
        .btn-step:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-step.secondary {
            background: var(--bg-glass);
            color: var(--text-primary);
            border: 1px solid var(--border);
        }
        
        .btn-step.secondary:hover:not(:disabled) {
            background: var(--bg-glass-hover);
            border-color: var(--border-hover);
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
        
        .text-preview {
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: var(--space-4);
            max-height: 200px;
            overflow-y: auto;
            color: var(--text-secondary);
            font-size: var(--font-size-sm);
            line-height: 1.6;
        }
        
        .questions-preview {
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            padding: var(--space-4);
            max-height: 400px;
            overflow-y: auto;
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
        
        .progress-bar {
            width: 100%;
            height: 6px;
            background: var(--bg-tertiary);
            border-radius: var(--radius-full);
            overflow: hidden;
            margin-bottom: var(--space-4);
        }
        
        .progress-fill {
            height: 100%;
            background: var(--gradient-primary);
            border-radius: var(--radius-full);
            transition: width var(--duration-1000) var(--ease-out);
            width: 0%;
        }
        
        .progress-fill.extracting {
            width: 50%;
        }
        
        .progress-fill.generating {
            width: 100%;
        }
        
        .progress-fill.completed {
            width: 100%;
            background: var(--gradient-success);
        }
        
        .status-indicator {
            display: flex;
            align-items: center;
            gap: var(--space-2);
            font-size: var(--font-size-sm);
            color: var(--text-secondary);
        }
        
        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--text-muted);
            transition: all var(--duration-300) var(--ease-out);
        }
        
        .status-dot.active {
            background: var(--primary);
            animation: pulse 2s infinite;
        }
        
        .status-dot.completed {
            background: var(--success);
        }
        
        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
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
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .process-steps {
                grid-template-columns: 1fr;
                gap: var(--space-4);
            }
            
            .step-card {
                padding: var(--space-6);
            }
            
            .step-actions {
                flex-direction: column;
            }
            
            .btn-final {
                display: block;
                margin: var(--space-2) auto;
                max-width: 200px;
            }
        }
        
        @media (max-width: 480px) {
            .process-header {
                padding: var(--space-4);
            }
            
            .process-title {
                font-size: var(--font-size-3xl);
            }
            
            .step-card {
                padding: var(--space-4);
            }
        }
    </style>

    <script>
        // Configure PDF.js worker
        if (typeof pdfjsLib !== 'undefined') {
            pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.6.82/pdf.worker.min.js';
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            initializeProcessPage();
            initializeAnimations();
            initializeAINotification();
            
            // Initialize text viewer - wait for script to load
            function initTextViewer() {
                if (window.initTextSync) {
                    try {
                        window.initTextSync();
                    } catch(e) {
                        console.error('Text sync initialization error:', e);
                    }
                } else {
                    // Retry after 100ms if script not loaded yet
                    setTimeout(initTextViewer, 100);
                }
            }
            initTextViewer();

            // wire extra controls
            wireQuestionControls();
            wireSelectionToQuestion();
        });

        function initializeProcessPage() {
            // Handle form submissions
            const extractBtn = document.getElementById('extractBtn');
            const generateBtn = document.getElementById('generateBtn');
            
            if (extractBtn) {
                extractBtn.addEventListener('click', function() {
                    this.classList.add('loading');
                    this.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Extracting...';
                    this.disabled = true;
                });
            }
            
            if (generateBtn) {
                generateBtn.addEventListener('click', function() {
                    this.classList.add('loading');
                    this.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Generating...';
                    this.disabled = true;
                });
            }
            
            // Update progress bar based on status
            updateProgressBar();
        }

        function updateProgressBar() {
            const progressFill = document.querySelector('.progress-fill');
            const currentStatus = '<?php echo $processingStatus; ?>';
            // If progress bar is not present on this streamlined page, skip safely
            if (!progressFill) return;
            
            // Remove all status classes
            progressFill.classList.remove('extracting', 'generating', 'completed');
            
            // Add current status class
            if (currentStatus !== 'idle') {
                progressFill.classList.add(currentStatus);
            }
        }

        // Manage delete, shuffle, and selection → question
        function wireQuestionControls(){
            const list = document.getElementById('questionList');
            if (!list) return;
            // Delete
            list.addEventListener('click', function(e){
                const del = e.target.closest('.pdfq-delete');
                if (!del) return;
                const card = del.closest('.pdfq-question');
                if (!card) return;
                card.remove();
                renumberQuestions();
                if (window.remapHighlights) window.remapHighlights();
            });
            // Shuffle
            const btnShuffle = document.getElementById('btnShuffle');
            if (btnShuffle){
                btnShuffle.addEventListener('click', ()=>{
                    const cards = Array.from(list.querySelectorAll('.pdfq-question'));
                    // Fisher–Yates
                    for (let i = cards.length - 1; i > 0; i--) {
                        const j = Math.floor(Math.random() * (i + 1));
                        list.insertBefore(cards[j], cards[i]);
                        const tmp = cards[i]; cards[i] = cards[j]; cards[j] = tmp;
                    }
                    renumberQuestions();
                    if (window.remapHighlights) window.remapHighlights();
                });
            }
        }
        function renumberQuestions(){
            const cards = document.querySelectorAll('.pdfq-question');
            cards.forEach((el, idx)=>{
                const num = idx + 1;
                el.id = 'q-' + num;
                el.setAttribute('data-question-index', num);
                const badge = el.querySelector('.pdfq-badge');
                if (badge) badge.textContent = num;
            });
        }
        function wireSelectionToQuestion(){
            const btn = document.getElementById('btnFromSelection');
            const tv = document.getElementById('textViewer');
            if (!btn || !tv) return;
            let lastSelection = '';
            tv.addEventListener('mouseup', ()=>{
                const sel = window.getSelection();
                if (!sel || sel.isCollapsed) return; 
                const range = sel.getRangeAt(0);
                if (!tv.contains(range.commonAncestorContainer)) return;
                lastSelection = sel.toString().trim();
            });
            btn.addEventListener('click', async ()=>{
                const text = (lastSelection||'').trim();
                if (!text || text.length < 10){
                    alert('Please highlight a meaningful span of text first.');
                    return;
                }
                const list = document.getElementById('questionList');
                const placeholder = document.createElement('div');
                placeholder.className = 'pdfq-question';
                placeholder.innerHTML = '<div class="pdfq-question-head"><span class="pdfq-badge">…</span><div class="pdfq-title">Generating question…</div></div>';
                list.appendChild(placeholder);
                try{
                    const resp = await fetch('ajax_generate_from_selection.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({ selected_text: text, csrf_token: window.CSRF_TOKEN })
                    });
                    const data = await resp.json();
                    if (!data || !data.success) throw new Error(data && data.error ? data.error : 'Generation failed');
                    const num = document.querySelectorAll('.pdfq-question').length; // after append
                    const q = data.question;
                    const optionsHtml = q.options.map((op, i)=> `<li class="pdfq-option ${i===0?'is-correct':''}">${escapeHtml(op)}</li>`).join('');
                    const card = document.createElement('div');
                    card.className = 'pdfq-question';
                    card.id = 'q-' + num;
                    card.setAttribute('data-question-index', num);
                    card.innerHTML = `<div class=\"pdfq-question-head\"><span class=\"pdfq-badge\">${num}</span><div class=\"pdfq-title\">${escapeHtml(q.question)}</div><button class=\"pdfq-delete\" title=\"Delete question\"><i class=\"fas fa-trash-alt\"></i></button></div><ul class=\"pdfq-options\">${optionsHtml}</ul>`;
                    list.replaceChild(card, placeholder);
                    renumberQuestions();
                    if (window.remapHighlights) window.remapHighlights();
                }catch(err){
                    console.error(err);
                    placeholder.querySelector('.pdfq-title').textContent = 'Generation failed. Please try again.';
                    setTimeout(()=> placeholder.remove(), 2000);
                }
            });
        }
        function escapeHtml(s){ return (s||'').replace(/[&<>"']/g, c=> ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[c])); }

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
            
            // Add hover effects to step cards
            const stepCards = document.querySelectorAll('.step-card');
            stepCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    if (!this.classList.contains('completed')) {
                        this.style.transform = 'translateY(-8px) rotate3d(1, 1, 0, 2deg)';
                    }
                });
                
                card.addEventListener('mouseleave', function() {
                    if (!this.classList.contains('completed')) {
                        this.style.transform = 'translateY(0) rotate3d(0, 0, 0, 0deg)';
                    }
                });
            });
        }

        function initializeAINotification() {
            // Show AI notification based on current status
            const currentStatus = '<?php echo $processingStatus; ?>';
            const notification = document.getElementById('aiNotification');
            
            if (notification) {
                let message = 'AI is ready to help!';
                
                if (currentStatus === 'extracting') {
                    message = 'AI is extracting text from your PDF...';
                } else if (currentStatus === 'generating') {
                    message = 'AI is generating intelligent questions...';
                } else if (currentStatus === 'completed') {
                    message = 'AI has completed processing!';
                }
                
                notification.querySelector('span').textContent = message;
                
                if (currentStatus !== 'idle') {
                    notification.classList.add('show');
                    setTimeout(() => {
                        notification.classList.remove('show');
                    }, 5000);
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
    <script src="js/text-sync.js?v=20251029"></script>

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

