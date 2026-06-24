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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        try {
            // File validation
            // If PHP's post_max_size was exceeded, $_FILES may be empty — detect and show a helpful message
            $contentLen = isset($_SERVER['CONTENT_LENGTH']) ? intval($_SERVER['CONTENT_LENGTH']) : 0;
            if (!isset($_FILES['pdfFile']) || (isset($_FILES['pdfFile']) && empty($_FILES['pdfFile']['name']))) {
                if ($contentLen > 0 && $contentLen > MAX_FILE_SIZE) {
                    throw new Exception('File size exceeds the server limit. Please upload files smaller than ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB and ensure PHP\'s upload_max_filesize/post_max_size are configured appropriately.');
                }
                throw new Exception('Please select a valid PDF file.');
            }
            // Map common upload errors to readable messages
            $fileError = $_FILES['pdfFile']['error'];
            if ($fileError !== UPLOAD_ERR_OK) {
                switch ($fileError) {
                    case UPLOAD_ERR_INI_SIZE:
                    case UPLOAD_ERR_FORM_SIZE:
                        throw new Exception('File size exceeds the maximum limit of ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB.');
                    case UPLOAD_ERR_PARTIAL:
                        throw new Exception('The uploaded file was only partially uploaded. Please try again.');
                    case UPLOAD_ERR_NO_FILE:
                        throw new Exception('No file was uploaded.');
                    case UPLOAD_ERR_NO_TMP_DIR:
                        throw new Exception('Server error: missing temporary folder.');
                    case UPLOAD_ERR_CANT_WRITE:
                        throw new Exception('Server error: failed to write file to disk.');
                    case UPLOAD_ERR_EXTENSION:
                        throw new Exception('A PHP extension stopped the file upload.');
                    default:
                        throw new Exception('Unknown upload error (code: ' . intval($fileError) . ').');
                }
            }
            
            $file = $_FILES['pdfFile'];
            $fileName = $file['name'];
            $fileSize = $file['size'];
            $fileTmpName = $file['tmp_name'];
            $fileType = $file['type'];
            
            // Check file type
            $allowedTypes = ['application/pdf'];
            if (!in_array($fileType, $allowedTypes)) {
                throw new Exception('Only PDF files are allowed.');
            }
            
            // Check file size
            if ($fileSize > MAX_FILE_SIZE) {
                throw new Exception('File size exceeds the maximum limit of ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB.');
            }
            
            // Check file extension
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            if ($fileExt !== 'pdf') {
                throw new Exception('Only PDF files are allowed.');
            }
            
            // Generate unique filename
            $newFileName = uniqid() . '_' . time() . '.pdf';
            $uploadPath = UPLOAD_DIR . '/' . $newFileName;
            
            // Create upload directory if it doesn't exist
            if (!is_dir(UPLOAD_DIR)) {
                mkdir(UPLOAD_DIR, 0755, true);
            }
            
            // Move uploaded file
            if (!move_uploaded_file($fileTmpName, $uploadPath)) {
                throw new Exception('Failed to upload file. Please try again.');
            }
            
            // Store file info in session for processing
            $_SESSION['uploaded_pdf'] = [
                'filename' => $newFileName,
                'original_name' => $fileName,
                'path' => $uploadPath,
                'size' => $fileSize,
                'uploaded_at' => time()
            ];
            // Clear any previously generated questions or caches so we don't reuse stale data
            // This prevents a previously-generated set (from pasted text or another PDF) being shown
            // when a new PDF is uploaded and processed.
            unset($_SESSION['generated_questions']);
            unset($_SESSION['gen_cache']);
            unset($_SESSION['extracted_text']);
            unset($_SESSION['extracted_text_full']);
            unset($_SESSION['extracted_text_preview']);
            unset($_SESSION['extracted_at']);
            unset($_SESSION['source_text']);
            unset($_SESSION['question_topic']);
            unset($_SESSION['generation_metadata']);
            // Store additional inputs (num_questions, subject, difficulty)
            $numQuestions = isset($_POST['num_questions']) ? intval($_POST['num_questions']) : 0;
            if ($numQuestions < 1 || $numQuestions > 50) { $numQuestions = 10; }
            $_SESSION['num_questions'] = $numQuestions;

            // INTELLIGENT SUBJECT DETECTION FOR PDF
            // If user provided a subject, use it; otherwise auto-detect from PDF
            $subjectInput = trim($_POST['subject'] ?? '');
            $defaultPlaceholder = "Enter subject";
            
            if (!empty($subjectInput) && $subjectInput !== $defaultPlaceholder) {
                // User entered a subject manually - use it exactly
                $_SESSION['question_topic'] = $subjectInput;
                error_log("INFO: Using user-entered subject for PDF: $subjectInput");
            } else {
                // Subject field is empty or has default text - auto-detect from PDF
                try {
                    require_once __DIR__ . '/vendor/autoload.php';
                    $parser = new \Smalot\PdfParser\Parser();
                    $pdf = $parser->parseFile($uploadPath);
                    $fullText = $pdf->getText();
                    if (!empty($fullText)) {
                        error_log('INFO: Performing intelligent subject detection on PDF content');
                        $detected = detect_topic_from_text($fullText);
                        $_SESSION['question_topic'] = $detected ?: 'General Knowledge';
                        error_log("SUCCESS: Auto-detected subject from PDF: " . $_SESSION['question_topic']);
                    } else {
                        $_SESSION['question_topic'] = 'General Knowledge';
                    }
                } catch (Exception $e) {
                    $_SESSION['question_topic'] = 'General Knowledge';
                    error_log("WARNING: Failed to detect subject from PDF: " . $e->getMessage());
                }
            }

            $difficulty = isset($_POST['difficulty']) ? $_POST['difficulty'] : '';
            $allowed = ['easy','medium','hard'];
            $_SESSION['question_difficulty'] = in_array($difficulty, $allowed) ? $difficulty : 'medium';
            
            // Log activity
            logActivity($_SESSION['id'], 'pdf_uploaded', [
                'filename' => $fileName,
                'size' => $fileSize,
                'path' => $uploadPath
            ]);
            
            // Redirect to PDF processing
            header("location: process_pdf.php");
            exit;
            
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
    <title>Upload PDF - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <script src="js/animated-icon.js?v=20250101"></script>
    <style>
        .process-container { padding-top: 80px; min-height: 100vh; background: var(--bg-primary); padding-bottom: var(--space-8); }
        .process-header { text-align: center; margin-bottom: 4rem; padding: 2rem; }
        .process-title { font-size: 3.5rem; font-weight: 700; margin-bottom: 1.5rem; color: var(--text-primary); letter-spacing: -0.02em; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
        .process-subtitle { color: var(--text-secondary); font-size: 1.2rem; max-width: 500px; margin: 0 auto; line-height: 1.6; }
        /* Alert styles for error/success messages */
        .error-message, .success-message {
            position: fixed;
            top: 96px;
            left: 50%;
            transform: translateX(-50%);
            width: calc(100% - 64px);
            max-width: 920px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            padding: 12px 18px;
            border-radius: 12px;
            font-weight: 600;
            box-shadow: 0 10px 30px rgba(0,0,0,0.35);
            line-height: 1.2;
            z-index: 9999;
            text-align: center;
        }
        .error-message {
            background: linear-gradient(180deg, rgba(255,245,245,0.05), rgba(255,235,235,0.02));
            border: 1px solid rgba(220, 38, 38, 0.17);
            color: #ffd6d6; /* light red text */
        }
        .error-message i { color: #ff6b6b; font-size: 1.25rem; background: rgba(255,255,255,0.02); padding: 6px; border-radius: 6px; }
        .success-message {
            background: linear-gradient(180deg, rgba(240,255,245,0.02), rgba(230,255,235,0.02));
            border: 1px solid rgba(34,197,94,0.12);
            color: #b7f5c8;
        }
        .success-message i { color: #22c55e; font-size: 1.1rem; }
        @media (max-width: 640px) {
            .error-message, .success-message { top: 80px; padding: 10px 12px; width: calc(100% - 40px); }
            .error-message i, .success-message i { font-size: 1rem; }
        }
        .upload-section { display: flex; justify-content: center; margin-bottom: 4rem; padding: 0 2rem; }
        .upload-card { background: rgba(255, 255, 255, 0.03); border-radius: 24px; padding: 3rem; border: 1px solid rgba(255, 255, 255, 0.08); backdrop-filter: blur(20px); max-width: 600px; width: 100%; text-align: center; transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1); box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1); }
        .upload-card:hover { transform: translateY(-8px); box-shadow: 0 32px 64px rgba(0, 0, 0, 0.15); border-color: rgba(102, 126, 234, 0.2); }
        .upload-icon { width: 96px; height: 96px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 24px; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: white; margin: 0 auto 2rem; box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3); }
        .upload-title { font-size: 2rem; font-weight: 600; color: var(--text-primary); margin-bottom: 1rem; letter-spacing: -0.01em; }
        .upload-description { color: var(--text-secondary); margin-bottom: 2.5rem; font-size: 1.1rem; line-height: 1.5; }
        .upload-form { text-align: left; }
        .file-upload-area { position: relative; margin-bottom: var(--space-6); }
        .file-input { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
        .file-label { display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 140px; padding: 2rem; border: 2px dashed rgba(102, 126, 234, 0.3); border-radius: 16px; background: rgba(102, 126, 234, 0.05); cursor: pointer; transition: all 0.3s ease; }
        .file-label:hover { border-color: rgba(102, 126, 234, 0.6); background: rgba(102, 126, 234, 0.1); transform: translateY(-2px); }
        .file-label i { font-size: 2.5rem; color: #667eea; margin-bottom: 1rem; }
        .file-label span { color: var(--text-primary); font-weight: var(--font-weight-medium); }
    /* Ensure the main upload instruction and the small note are on separate lines and centered */
    .file-label .upload-text { text-align: center; }
    .file-label .upload-text span { display: block; color: var(--text-primary); font-weight: 600; font-size: 1rem; }
    .file-label .upload-text small { display: block; margin-top: 0.5rem; color: var(--text-secondary); font-size: 0.95rem; }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: var(--space-4); margin-bottom: var(--space-6); }
        .form-group { margin-bottom: var(--space-4); }
        .form-label { display: block; font-size: var(--font-size-sm); font-weight: var(--font-weight-medium); color: var(--text-primary); margin-bottom: var(--space-2); }
        .form-input, .form-select { width: 100%; padding: var(--space-3); border: 1px solid var(--border); border-radius: var(--radius-lg); background: var(--bg-glass); color: var(--text-primary); font-size: var(--font-size-base); transition: all var(--duration-200) var(--ease-out); }
        .form-input:focus, .form-select:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1); }
        .upload-btn { width: 100%; background: linear-gradient(135deg, #4f46e5 0%, #06b6d4 100%); color: white; padding: var(--space-4) var(--space-6); border-radius: var(--radius-xl); border: none; font-size: var(--font-size-lg); font-weight: var(--font-weight-medium); cursor: pointer; transition: transform var(--duration-200) var(--ease-out), box-shadow var(--duration-200) var(--ease-out), filter var(--duration-200) var(--ease-out); display: flex; align-items: center; justify-content: center; gap: var(--space-2); box-shadow: 0 10px 20px rgba(79, 70, 229, 0.25); }
        .upload-btn:hover { transform: translateY(-2px); box-shadow: 0 14px 28px rgba(79, 70, 229, 0.3); filter: brightness(1.03); }
        .upload-btn.loading { pointer-events: none; position: relative; }
        .upload-btn.loading::after { content: ''; position: absolute; top: 50%; right: 20px; width: 20px; height: 20px; margin-top: -10px; border: 2px solid transparent; border-top: 2px solid #fff; border-radius: 50%; animation: spin 1s linear infinite; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        @media (max-width: 768px) { .form-row { grid-template-columns: 1fr; } }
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

    <!-- Process Container (match regenerator UI) -->
    <div class="process-container">
        <div class="process-header">
            <h1 class="process-title">
                <span class="text-gradient">Question Paper Generator</span>
            </h1>
            <p class="process-subtitle">
                Upload (PDFs) and AI will instantly generate questions with highlighted answers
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

        <!-- Main Upload Section (UI duplicated from regenerator - frontend only) -->
        <div class="upload-section">
            <div class="upload-card">
                <div class="upload-icon">
                    <i class="fas fa-file-pdf"></i>
                </div>
                <h3 class="upload-title">Upload PDF</h3>
                <p class="upload-description">
                    Upload your PDF and AI will automatically generate questions with highlighted answers
                </p>
                
                <form method="POST" enctype="multipart/form-data" id="uploadForm" class="upload-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    
                    <div class="file-upload-area">
                        <input type="file" name="pdfFile" accept="application/pdf" id="pdfFile" class="file-input" required>
                        <label for="pdfFile" class="file-label" id="fileUploadArea">
                            <i class="fas fa-cloud-upload-alt"></i>
                            <div class="upload-text">
                                <span>Click to select PDF file or drag & drop</span>
                                <small>Maximum file size: 10MB</small>
                            </div>
                        </label>

                        <!-- Preview area (used by JS) -->
                        <div id="filePreview" class="file-preview" style="display:none;margin-top:12px;text-align:left;color:var(--text-primary);">
                            <div><strong id="fileName"></strong></div>
                            <div style="font-size:0.9rem;color:var(--text-secondary);" id="fileSize"></div>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Number of Questions</label>
                            <input type="number" name="num_questions" id="numQuestions" class="form-input" value="" min="1" max="50" placeholder="Enter number of questions">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Subject (Optional)</label>
                            <input 
                                type="text" 
                                name="subject" 
                                class="form-input" 
                                placeholder="AI auto-detection or enter a custom subject"
                                value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>"
                            >
                        </div>
                        <div class="form-group">
                            <label class="form-label">Difficulty</label>
                            <select name="difficulty" id="difficulty" class="form-select">
                                <option value="">Select difficulty</option>
                                <option value="easy">Easy</option>
                                <option value="medium">Medium</option>
                                <option value="hard">Hard</option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" class="upload-btn" id="uploadBtn">
                        <i class="fas fa-magic"></i>
                        Upload PDF & Generate Questions Automatically
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- AI Notification -->
    <div class="ai-notification" id="aiNotification">
        <i class="fas fa-robot"></i>
        <span>AI is ready to process your PDF!</span>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            initializeFileUpload();
            initializeAnimations();
            initializeAINotification();
        });

        function initializeFileUpload() {
            const fileInput = document.getElementById('pdfFile');
            const fileUploadArea = document.getElementById('fileUploadArea') || document.querySelector('.file-label');
            const filePreview = document.getElementById('filePreview');
            const uploadBtn = document.getElementById('uploadBtn');

            if (!fileInput || !fileUploadArea || !uploadBtn) return;

            // Click to upload
            fileUploadArea.addEventListener('click', () => {
                fileInput.click();
            });

            // File selection
            fileInput.addEventListener('change', (e) => {
                if (e.target.files && e.target.files.length > 0) {
                    const file = e.target.files[0];
                    displayFilePreview(file);
                    uploadBtn.disabled = false;
                }
            });

            // Drag and drop
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, preventDefaults);
            });

            ['dragenter', 'dragover'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, () => {
                    fileUploadArea.classList.add('drag-over');
                });
            });

            ['dragleave', 'drop'].forEach(eventName => {
                fileUploadArea.addEventListener(eventName, () => {
                    fileUploadArea.classList.remove('drag-over');
                });
            });

            fileUploadArea.addEventListener('drop', (e) => {
                const dtFiles = e.dataTransfer && e.dataTransfer.files ? e.dataTransfer.files : null;
                if (dtFiles && dtFiles.length > 0) {
                    try {
                        fileInput.files = dtFiles;
                    } catch (err) {
                        // Some browsers do not allow programmatic setting of FileList. Create a FormData fallback.
                    }
                    const file = dtFiles[0];
                    displayFilePreview(file);
                    uploadBtn.disabled = false;
                }
            });

            // Form submission
            document.getElementById('uploadForm').addEventListener('submit', function(e) {
                if (!fileInput.files || !fileInput.files.length) {
                    e.preventDefault();
                    alert('Please select a PDF file first.');
                    return;
                }

                // If num_questions is empty, set default to 10 before submit
                const numEl = document.getElementById('numQuestions');
                if (numEl && !numEl.value) { numEl.value = 10; }

                // If topic is empty, leave it empty (server will fallback to 'General')

                // Show loading state
                uploadBtn.classList.add('loading');
                uploadBtn.setAttribute('disabled', 'disabled');
            });
        }

        function displayFilePreview(file) {
            const filePreview = document.getElementById('filePreview');
            const fileNameEl = document.getElementById('fileName');
            const fileSizeEl = document.getElementById('fileSize');
            const fileUploadArea = document.getElementById('fileUploadArea') || document.querySelector('.file-label');
            const uploadText = fileUploadArea ? fileUploadArea.querySelector('.upload-text') : null;

            if (fileNameEl) fileNameEl.textContent = file.name;
            if (fileSizeEl) fileSizeEl.textContent = formatFileSize(file.size);

            if (filePreview) filePreview.style.display = 'block';
            if (fileUploadArea) fileUploadArea.classList.add('file-selected');

            // Update upload area text
            if (uploadText) {
                uploadText.innerHTML = `<strong>${file.name}</strong><span style="display:block;font-size:0.9rem;color:var(--text-secondary);">Ready to upload</span>`;
            }
            
            // Trigger topic detection
            detectTopicFromFile(file);
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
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
        }

        function initializeAINotification() {
            // Show AI notification after a delay
            setTimeout(() => {
                const notification = document.getElementById('aiNotification');
                if (notification) {
                    notification.classList.add('show');
                    setTimeout(() => {
                        notification.classList.remove('show');
                    }, 5000);
                }
            }, 2000);
        }

        // Parallax effect for floating shapes

        // Real-time Topic Detection for PDF
        function detectTopicFromFile(file) {
            const subjectInput = document.querySelector('input[name="subject"]');
            if (!subjectInput) return;

            // Only detect if subject is empty
            if (subjectInput.value.trim() !== '') return;

            subjectInput.placeholder = "Detecting topic from PDF...";
            
            const formData = new FormData();
            formData.append('file', file);

            fetch('api/detect_topic.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success && data.data.topic) {
                    subjectInput.value = data.data.topic;
                    subjectInput.placeholder = "AI auto-detection or enter a custom subject";
                    
                    // Flash effect
                    subjectInput.style.transition = "background-color 0.5s";
                    subjectInput.style.backgroundColor = "rgba(102, 126, 234, 0.1)";
                    setTimeout(() => {
                        subjectInput.style.backgroundColor = "";
                    }, 1000);
                } else {
                    subjectInput.placeholder = "AI auto-detection or enter a custom subject";
                }
            })
            .catch(error => {
                console.error('Topic detection failed:', error);
                subjectInput.placeholder = "AI auto-detection or enter a custom subject";
            });
        }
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
