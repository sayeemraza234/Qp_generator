<?php
require_once __DIR__ . '/includes/session.php';
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF Debug Log - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <style>
        .log-container {
            padding-top: 80px;
            min-height: 100vh;
            background: var(--bg-primary);
            padding-bottom: var(--space-8);
        }
        
        .log-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--space-4);
        }
        
        .log-card {
            background: var(--bg-glass);
            border-radius: var(--radius-2xl);
            padding: var(--space-8);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            box-shadow: var(--shadow-2xl);
        }
        
        .log-text {
            background: #1a1a2e;
            color: #00ff00;
            padding: var(--space-4);
            border-radius: var(--radius-lg);
            font-family: 'Courier New', monospace;
            font-size: var(--font-size-sm);
            white-space: pre-wrap;
            overflow-x: auto;
            max-height: 600px;
            overflow-y: auto;
        }
        
        .btn-clear {
            background: var(--gradient-error);
            color: white;
            padding: var(--space-3) var(--space-6);
            border-radius: var(--radius-lg);
            border: none;
            cursor: pointer;
            margin-top: var(--space-4);
        }
    </style>
</head>
<body>
    <div class="animated-bg">
        <div class="floating-shapes">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
        </div>
    </div>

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
                <a href="upload_dump_questions.php" class="btn btn-glass">
                    <i class="fas fa-arrow-left"></i>
                    Back to Upload
                </a>
            </div>
        </div>
    </nav>

    <div class="log-container">
        <div class="log-content">
            <div class="log-card">
                <h2 style="color: var(--text-primary); margin-bottom: var(--space-4);">
                    <i class="fas fa-bug"></i> PDF Extraction Debug Log
                </h2>
                
                <p style="color: var(--text-secondary); margin-bottom: var(--space-6);">
                    This log shows what the system found when trying to extract questions from your PDF.
                    Use this to troubleshoot extraction issues.
                </p>
                
                <?php
                $logFile = __DIR__ . '/uploads/pdf_debug.log';
                
                if (file_exists($logFile)) {
                    $logContent = file_get_contents($logFile);
                    if (empty($logContent)) {
                        echo '<div class="log-text">Log file is empty. No PDF extraction attempts have been made yet.</div>';
                    } else {
                        echo '<div class="log-text">' . htmlspecialchars($logContent) . '</div>';
                        
                        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_log'])) {
                            file_put_contents($logFile, '');
                            header('Location: view_pdf_debug.php');
                            exit;
                        }
                        
                        echo '<form method="POST">
                                <button type="submit" name="clear_log" class="btn-clear">
                                    <i class="fas fa-trash"></i> Clear Log
                                </button>
                              </form>';
                    }
                } else {
                    echo '<div class="log-text">Log file not found. The file will be created automatically when you upload a PDF.</div>';
                }
                ?>
            </div>
        </div>
    </div>
</body>
</html>
