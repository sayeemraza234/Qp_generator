<?php
require_once __DIR__ . '/includes/session.php';
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
        header("location: index.php");
        exit;
}
require_once "includes/config.php";
require_once "includes/app_config.php";

// Enhanced statistics and data fetching
$faculty_id = $_SESSION["id"];
$topics = [];
$stats = [];

// Fetch enhanced statistics
try {
    // Basic stats
    $sql = "SELECT COUNT(*) as total_questions FROM questions WHERE faculty_id = ?";
    $stmt = executeQuery($conn, $sql, "i", [$faculty_id]);
    $result = mysqli_stmt_get_result($stmt);
    $stats['total_questions'] = mysqli_fetch_assoc($result)['total_questions'] ?? 0;
    mysqli_stmt_close($stmt);
    
    // Unique topics count
    $sql = "SELECT COUNT(DISTINCT topic) as topic_count FROM questions WHERE faculty_id = ?";
    $stmt = executeQuery($conn, $sql, "i", [$faculty_id]);
    $result = mysqli_stmt_get_result($stmt);
    $stats['total_topics'] = mysqli_fetch_assoc($result)['topic_count'] ?? 0;
    mysqli_stmt_close($stmt);
    
    // Questions by difficulty
    $sql = "SELECT difficulty, COUNT(*) as count FROM questions WHERE faculty_id = ? GROUP BY difficulty";
    $stmt = executeQuery($conn, $sql, "i", [$faculty_id]);
    $result = mysqli_stmt_get_result($stmt);
    $stats['difficulty_breakdown'] = [];
    while($row = mysqli_fetch_assoc($result)) {
        $stats['difficulty_breakdown'][$row['difficulty']] = $row['count'];
    }
    mysqli_stmt_close($stmt);
    
    // Recent questions (last 7 days)
    $sql = "SELECT COUNT(*) as recent_count FROM questions WHERE faculty_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    $stmt = executeQuery($conn, $sql, "i", [$faculty_id]);
    $result = mysqli_stmt_get_result($stmt);
    $stats['recent_questions'] = mysqli_fetch_assoc($result)['recent_count'] ?? 0;
    mysqli_stmt_close($stmt);
    
    // AI vs Manual questions
    // Use activity log to count AI-generated questions more reliably
    $sql = "SELECT 
                COALESCE(SUM(
                    CASE 
                        WHEN details LIKE '%\"used_ai\":true%' THEN 1
                        WHEN details LIKE '%\"source\":\"ai\"%' THEN 1
                        WHEN details LIKE '%\"source\":\"text_input\"%' THEN 1
                        WHEN details LIKE '%\"source\":\"pdf\"%' THEN 1
                        WHEN action = 'questions_generated' THEN 1
                        ELSE 0
                    END
                ), 0) AS ai_count
            FROM activity_log 
            WHERE user_id = ? AND action IN ('questions_generated', 'questions_saved')";
    
    $stmt = executeQuery($conn, $sql, "i", [$faculty_id]);
    $result = mysqli_stmt_get_result($stmt);
    $ai_count = mysqli_fetch_assoc($result)['ai_count'] ?? 0;
    mysqli_stmt_close($stmt);
    
    // If activity log doesn't have data, assume all questions are AI-generated
    if ($ai_count == 0 && $stats['total_questions'] > 0) {
        $stats['ai_questions'] = $stats['total_questions'];
    } else {
        $stats['ai_questions'] = $ai_count;
    }
    $stats['manual_questions'] = $stats['total_questions'] - $stats['ai_questions'];
    
    // Topics list with question counts
    $sql = "SELECT topic, COUNT(*) as question_count FROM questions WHERE faculty_id = ? GROUP BY topic ORDER BY question_count DESC";
    $stmt = executeQuery($conn, $sql, "i", [$faculty_id]);
    $result = mysqli_stmt_get_result($stmt);
    while($row = mysqli_fetch_assoc($result)) {
        $topics[] = $row;
    }
    mysqli_stmt_close($stmt);
    
    // Recent activity
    $sql = "SELECT action, details, created_at FROM activity_log WHERE user_id = ? ORDER BY created_at DESC LIMIT 10";
    $stmt = executeQuery($conn, $sql, "i", [$faculty_id]);
    $result = mysqli_stmt_get_result($stmt);
    $recent_activity = [];
    while($row = mysqli_fetch_assoc($result)) {
        $recent_activity[] = $row;
    }
    mysqli_stmt_close($stmt);
    
} catch (Exception $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    // Set default values
    $stats = [
        'total_questions' => 0,
        'total_topics' => 0,
        'recent_questions' => 0,
        'ai_questions' => 0,
        'manual_questions' => 0,
        'difficulty_breakdown' => []
    ];
    $topics = [];
    $recent_activity = [];
}

// Log dashboard access
logActivity($faculty_id, 'dashboard_access', ['timestamp' => time()]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI MCQ Generator - Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <script src="js/animated-icon.js?v=20250101"></script>
    <style>
        /* Dashboard-specific styles */
        .dashboard-container {
            padding-top: 80px;
            min-height: 100vh;
            background: var(--bg-primary);
        }
        
        .dashboard-header {
            background: var(--bg-glass);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            padding: var(--space-8) 0;
            margin-bottom: var(--space-8);
        }
        
        .dashboard-title {
            font-size: var(--font-size-4xl);
            font-weight: var(--font-weight-bold);
            text-align: center;
            margin-bottom: var(--space-4);
        }
        
        .dashboard-subtitle {
            text-align: center;
            color: var(--text-secondary);
            font-size: var(--font-size-lg);
        }
        
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: var(--space-6);
            margin-bottom: var(--space-12);
        }
        
        .stat-card-3d {
            background: var(--bg-glass);
            border-radius: var(--radius-xl);
            padding: var(--space-6);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            transition: all var(--duration-300) var(--ease-out);
            transform-style: preserve-3d;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card-3d::before {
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
        
        .stat-card-3d:hover::before {
            transform: scaleX(1);
        }
        
        .stat-card-3d:hover {
            transform: translateY(-8px) rotate3d(1, 1, 0, 2deg);
            box-shadow: var(--shadow-2xl);
            border-color: var(--border-hover);
        }
        
        .stat-icon-3d {
            width: 56px;
            height: 56px;
            background: var(--gradient-primary);
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--font-size-xl);
            color: white;
            margin-bottom: var(--space-4);
            transform-style: preserve-3d;
        }
        
        .stat-card-3d:hover .stat-icon-3d {
            transform: rotate3d(1, 1, 0, 15deg) scale(1.1);
        }
        
        .stat-number-3d {
            font-size: var(--font-size-3xl);
            font-weight: var(--font-weight-bold);
            color: var(--text-primary);
            margin-bottom: var(--space-2);
        }
        
        .stat-label-3d {
            font-size: var(--font-size-sm);
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: var(--space-6);
            margin-bottom: var(--space-12);
        }
        
        .action-card {
            background: var(--bg-glass);
            border-radius: var(--radius-xl);
            padding: var(--space-8);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            transition: all var(--duration-300) var(--ease-out);
            transform-style: preserve-3d;
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }
        
        .action-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-accent);
            transform: scaleX(0);
            transition: transform var(--duration-300) var(--ease-out);
        }
        
        .action-card:hover::before {
            transform: scaleX(1);
        }
        
        .action-card:hover {
            transform: translateY(-8px) rotate3d(1, 1, 0, 3deg);
            box-shadow: var(--shadow-2xl);
            border-color: var(--border-hover);
        }
        
        .action-icon {
            width: 64px;
            height: 64px;
            background: var(--gradient-accent);
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--font-size-2xl);
            color: white;
            margin-bottom: var(--space-6);
            transform-style: preserve-3d;
        }
        
        .action-card:hover .action-icon {
            transform: rotate3d(1, 1, 0, 20deg) scale(1.2);
        }
        
        .action-title {
            font-size: var(--font-size-xl);
            font-weight: var(--font-weight-bold);
            color: var(--text-primary);
            margin-bottom: var(--space-3);
        }
        
        .action-description {
            color: var(--text-secondary);
            margin-bottom: var(--space-6);
        }
        
        .action-btn {
            background: var(--gradient-primary);
            color: white;
            padding: var(--space-3) var(--space-6);
            border-radius: var(--radius-lg);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
            font-weight: var(--font-weight-medium);
            transition: all var(--duration-200) var(--ease-out);
            transform-style: preserve-3d;
        }
        
        .action-btn:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: var(--shadow-lg);
        }
        
        .recent-activity {
            background: var(--bg-glass);
            border-radius: var(--radius-xl);
            padding: var(--space-8);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
        }
        
        .activity-title {
            font-size: var(--font-size-xl);
            font-weight: var(--font-weight-bold);
            color: var(--text-primary);
            margin-bottom: var(--space-6);
            display: flex;
            align-items: center;
            gap: var(--space-3);
        }
        
        .activity-list {
            display: flex;
            flex-direction: column;
            gap: var(--space-4);
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            gap: var(--space-4);
            padding: var(--space-4);
            background: var(--bg-tertiary);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            transition: all var(--duration-200) var(--ease-out);
        }
        
        .activity-item:hover {
            transform: translateX(8px);
            border-color: var(--border-hover);
            background: var(--bg-quaternary);
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            background: var(--gradient-primary);
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--font-size-sm);
            color: white;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-text {
            color: var(--text-primary);
            font-weight: var(--font-weight-medium);
            margin-bottom: var(--space-1);
        }
        
        .activity-time {
            color: var(--text-muted);
            font-size: var(--font-size-sm);
        }
        
        .topics-section {
            background: var(--bg-glass);
            border-radius: var(--radius-xl);
            padding: var(--space-8);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            margin-bottom: var(--space-8);
        }
        
        .topics-title {
            font-size: var(--font-size-xl);
            font-weight: var(--font-weight-bold);
            color: var(--text-primary);
            margin-bottom: var(--space-6);
            display: flex;
            align-items: center;
            gap: var(--space-3);
        }
        
        .topics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--space-4);
        }
        
        .topic-card {
            background: var(--bg-tertiary);
            border-radius: var(--radius-lg);
            padding: var(--space-4);
            border: 1px solid var(--border);
            transition: all var(--duration-200) var(--ease-out);
            text-align: center;
        }
        
        .topic-card:hover {
            transform: translateY(-4px);
            border-color: var(--border-hover);
            background: var(--bg-quaternary);
        }
        
        .topic-name {
            color: var(--text-primary);
            font-weight: var(--font-weight-medium);
            margin-bottom: var(--space-2);
        }
        
        .topic-count {
            color: var(--accent);
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-bold);
        }
        
        .logout-section {
            text-align: center;
            padding: var(--space-8) 0;
        }
        
        .logout-btn {
            background: var(--gradient-error);
            color: white;
            padding: var(--space-3) var(--space-6);
            border-radius: var(--radius-lg);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
            font-weight: var(--font-weight-medium);
            transition: all var(--duration-200) var(--ease-out);
        }
        
        .logout-link {
            background: var(--gradient-error);
            color: #fff;
            padding: 10px 16px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        
        /* 3D Animation Enhancements */
        .floating-animation {
            animation: float var(--duration-3000) var(--ease-in-out) infinite;
        }
        
        .pulse-animation {
            animation: pulse var(--duration-2000) var(--ease-in-out) infinite;
        }
        
        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }
        
        /* Modal Styles */
        #exportModal.modal {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.4);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        #exportModal .modal-content {
            background: #181c2f;
            color: #fff;
            border-radius: 12px;
            padding: 32px 32px 24px 32px;
            min-width: 340px;
            max-width: 95vw;
            box-shadow: 0 8px 32px rgba(0,0,0,0.25);
            text-align: center;
            position: relative;
        }
        #exportModal h2 {
            font-size: 1.4rem;
            margin-bottom: 24px;
            color: #7ecbff;
        }
        #exportModal .export-options label {
            display: flex;
            align-items: center;
            background: #23284a;
            border-radius: 6px;
            margin-bottom: 14px;
            padding: 10px 16px;
            cursor: pointer;
            transition: background 0.2s;
        }
        #exportModal .export-options label:hover {
            background: #2d335c;
        }
        #exportModal input[type="radio"] {
            accent-color: #00bfff;
            margin-right: 12px;
            width: 18px;
            height: 18px;
        }
        #exportModal button#confirmExport, #exportModal button#downloadFile {
            background: linear-gradient(90deg, #00bfff 0%, #007bff 100%);
            color: #fff;
            border: none;
            padding: 10px 32px;
            border-radius: 6px;
            font-size: 1rem;
            margin-top: 18px;
            cursor: pointer;
            transition: background 0.2s;
        }
        #exportModal button#confirmExport:hover, #exportModal button#downloadFile:hover {
            background: linear-gradient(90deg, #007bff 0%, #00bfff 100%);
        }
        #exportModal #loadingAnimation {
            margin-top: 18px;
            color: #7ecbff;
            font-size: 1.1rem;
        }
        #exportModal .close-modal {
            position: absolute;
            top: 12px;
            right: 18px;
            font-size: 1.5rem;
            color: #7ecbff;
            background: none;
            border: none;
            cursor: pointer;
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
                <span class="user-welcome">Welcome, <?php echo htmlspecialchars($_SESSION["name"]); ?></span>
                <a href="includes/logout.php" class="btn logout-link">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>
    </nav>

    <!-- Dashboard Container -->
    <div class="dashboard-container">
            <div class="container">
            <!-- Dashboard Header -->
            <div class="dashboard-header">
                <h1 class="dashboard-title">
                    <span class="text-gradient">Welcome back, <?php echo htmlspecialchars($_SESSION["name"]); ?>!</span>
                </h1>
                <p class="dashboard-subtitle">
                    Ready to create amazing questions with AI? Let's get started!
                </p>
            </div>

            <!-- Statistics Overview -->
            <div class="stats-overview">
                <div class="stat-card-3d" data-aos="fade-up">
                    <div class="stat-icon-3d">
                            <i class="fas fa-question-circle"></i>
                        </div>
                    <div class="stat-number-3d" id="statTotalQuestions"><?php echo number_format($stats['total_questions']); ?></div>
                    <div class="stat-label-3d">Total Questions</div>
                    </div>
                    
                <div class="stat-card-3d" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-icon-3d">
                        <i class="fas fa-layer-group"></i>
                        </div>
                    <div class="stat-number-3d" id="statTotalTopics"><?php echo number_format($stats['total_topics']); ?></div>
                    <div class="stat-label-3d">Topics Covered</div>
                    </div>
                    
                <div class="stat-card-3d" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-icon-3d">
                            <i class="fas fa-robot"></i>
                        </div>
                    <div class="stat-number-3d" id="statAI"><?php echo number_format($stats['ai_questions']); ?></div>
                    <div class="stat-label-3d">AI Generated</div>
                    </div>
                    
                <div class="stat-card-3d" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-icon-3d">
                        <i class="fas fa-clock"></i>
                        </div>
                    <div class="stat-number-3d" id="statThisWeek"><?php echo number_format($stats['recent_questions']); ?></div>
                    <div class="stat-label-3d">This Week</div>
                    </div>
                </div>
                
            <!-- Quick Actions -->
            <div class="quick-actions">
                <div class="action-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="action-icon">
                                <i class="fas fa-upload"></i>
                        </div>
                    <h3 class="action-title">Upload PDF</h3>
                    <p class="action-description">
                        Upload a PDF document and let AI extract content to generate intelligent questions.
                    </p>
                    <a href="upload_pdf.php" class="action-btn">
                        <i class="fas fa-arrow-right"></i>
                        Start Upload
                    </a>
                </div>

                <div class="action-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="action-icon">
                        <i class="fas fa-edit"></i>
                    </div>
                    <h3 class="action-title">Create with AI</h3>
                    <p class="action-description">
                        Paste your text and let AI automatically generate intelligent MCQs with answers and explanations.
                    </p>
                    <a href="create_question.php" class="action-btn">
                        <i class="fas fa-arrow-right"></i>
                        Generate with AI
                    </a>
                        </div>
                        
                <div class="action-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="action-icon">
                        <i class="fas fa-chart-line"></i>
                        </div>
                    <h3 class="action-title">View Analytics</h3>
                    <p class="action-description">
                        Analyze your question performance and get insights into student progress.
                    </p>
                    <a href="analytics.php" class="action-btn">
                        <i class="fas fa-arrow-right"></i>
                        View Analytics
                    </a>
                </div>

                <div class="action-card" data-aos="fade-up" data-aos-delay="400">
                    <div class="action-icon">
                        <i class="fas fa-download"></i>
                    </div>
                    <h3 class="action-title">Export Questions</h3>
                    <p class="action-description">
                        Export your questions in multiple formats including PDF, CSV, and LMS integration.
                    </p>
                    <a href="export_questions.php" class="action-btn">
                        <i class="fas fa-arrow-right"></i>
                        Export Now
                    </a>
                </div>

                <div class="action-card" data-aos="fade-up" data-aos-delay="500">
                    <div class="action-icon" style="background: transparent; padding: 0;">
                        <img src="images/response_analysis_icon.png" alt="Response Analysis" style="width: 64px; height: 64px; border-radius: 12px;">
                    </div>
                    <h3 class="action-title">Response Sheet Analysis</h3>
                    <p class="action-description">
                        Upload student response sheets and get comprehensive performance analytics with dynamic graphs.
                    </p>
                    <a href="response_sheet_analysis.php" class="action-btn">
                        <i class="fas fa-arrow-right"></i>
                        Analyze Responses
                    </a>
                </div>

                <div class="action-card" data-aos="fade-up" data-aos-delay="550">
                    <div class="action-icon">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <h3 class="action-title">Direct Upload (Dump Questions)</h3>
                    <p class="action-description">
                        Upload PDF with ready questions and options. Extract, preview, save to database, and auto-generate Google Form.
                    </p>
                    <a href="upload_dump_questions.php" class="action-btn">
                        <i class="fas fa-arrow-right"></i>
                        Upload Questions
                    </a>
                </div>


            </div>

            <!-- Recent Activity & Topics -->
           

    <!-- AI Notification -->
    <div class="ai-notification" id="aiNotification">
        <i class="fas fa-robot"></i>
        <span>AI is ready to help you create amazing questions!</span>
    </div>

    <!-- Modal for Export Questions -->
    <div id="exportModal" class="modal">
        <div class="modal-content">
            <button class="close-modal" onclick="document.getElementById('exportModal').style.display='none'">&times;</button>
            <h2>Select Export Format</h2>
            <form id="exportForm">
                <div class="export-options">
                    <label><input type="radio" name="exportFormat" value="pdf" required> PDF</label>
                    <label><input type="radio" name="exportFormat" value="csv"> CSV</label>
                    <label><input type="radio" name="exportFormat" value="lms"> LMS Integration</label>
                </div>
                <button type="button" id="confirmExport">Export</button>
            </form>
            <div id="loadingAnimation" style="display: none;">
                <span>Exporting...</span>
            </div>
            <div id="downloadSection" style="display: none;">
                <button id="downloadFile">Download File</button>
            </div>
        </div>
    </div>

    <script src="js/dashboard.js"></script>
    <script>
        // Enhanced dashboard interactions
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize 3D effects
            initialize3DEffects();
            
            // Initialize animations
            initializeAnimations();
            
            // Initialize AI notification
            initializeAINotification();

            // Auto-refresh stats initially and after actions
            refreshDashboardStats();
            // Listen for storage events in case other tabs update
            window.addEventListener('storage', function(e){
                if (e.key === 'questionsUpdated') { refreshDashboardStats(); }
            });
        });

        async function refreshDashboardStats() {
            try {
                const res = await fetch('dashboard_stats.php', { credentials: 'same-origin' });
                if (!res.ok) return;
                const json = await res.json();
                if (!json || !json.ok) return;
                const d = json.data || {};
                animateCount(document.getElementById('statTotalQuestions'), d.total_questions);
                animateCount(document.getElementById('statTotalTopics'), d.total_topics);
                animateCount(document.getElementById('statAI'), d.ai_questions);
                animateCount(document.getElementById('statThisWeek'), d.recent_questions);
                // Hint when empty
                if ((d.total_questions|0) === 0) {
                    showNoDataHint();
                }
            } catch (e) { /* silent */ }
        }

        function animateCount(el, target) {
            if (!el) return;
            const start = parseInt((el.textContent || '0').replace(/,/g,''), 10) || 0;
            const end = parseInt(target, 10) || 0;
            const duration = 500;
            const startTime = performance.now();
            const step = (t) => {
                const p = Math.min(1, (t - startTime) / duration);
                const val = Math.round(start + (end - start) * p);
                el.textContent = new Intl.NumberFormat().format(val);
                if (p < 1) requestAnimationFrame(step);
            };
            requestAnimationFrame(step);
        }

        function showNoDataHint() {
            const header = document.querySelector('.dashboard-header');
            if (!header || document.getElementById('noDataHint')) return;
            const hint = document.createElement('div');
            hint.id = 'noDataHint';
            hint.style.textAlign = 'center';
            hint.style.color = 'var(--text-secondary)';
            hint.style.marginTop = '8px';
            hint.textContent = 'No questions yet. Start by uploading a PDF or creating with AI.';
            header.appendChild(hint);
        }

        // JavaScript to handle modal initiation and export logic
        const exportButton = document.querySelector('.action-btn[href="export_questions.php"]');
        const exportModal = document.getElementById('exportModal');
        const confirmExportButton = document.getElementById('confirmExport');
        const loadingAnimation = document.getElementById('loadingAnimation');
        const downloadSection = document.getElementById('downloadSection');
        const downloadFileButton = document.getElementById('downloadFile');

        let generatedFileUrl = null;

        exportButton.addEventListener('click', (e) => {
            e.preventDefault();
            exportModal.style.display = 'flex';
            loadingAnimation.style.display = 'none';
            downloadSection.style.display = 'none';
            confirmExportButton.style.display = 'inline-block';
            document.getElementById('exportForm').reset();
        });

        confirmExportButton.addEventListener('click', () => {
            const selectedFormat = document.querySelector('input[name="exportFormat"]:checked');
            if (!selectedFormat) {
                alert('Please select an export format.');
                return;
            }

            const format = selectedFormat.value;

            // Show loading animation
            loadingAnimation.style.display = 'block';
            confirmExportButton.style.display = 'none';

            // Send the selected format to the backend
            fetch('export_questions.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ format }),
            })
            .then(response => {
                if (response.ok) {
                    return response.blob();
                } else {
                    throw new Error('Failed to export questions.');
                }
            })
            .then(blob => {
                generatedFileUrl = window.URL.createObjectURL(blob);
                loadingAnimation.style.display = 'none';
                downloadSection.style.display = 'block';
            })
            .catch(error => {
                console.error(error);
                alert('An error occurred while exporting questions.');
                loadingAnimation.style.display = 'none';
                confirmExportButton.style.display = 'inline-block';
            });
        });

        downloadFileButton.addEventListener('click', () => {
            if (generatedFileUrl) {
                const a = document.createElement('a');
                a.style.display = 'none';
                a.href = generatedFileUrl;
                a.download = `questions_export.${document.querySelector('input[name="exportFormat"]:checked').value}`;
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(generatedFileUrl);
                generatedFileUrl = null;
                exportModal.style.display = 'none';
            }
        });

        // Close modal when clicking outside
        window.addEventListener('click', (e) => {
            if (e.target === exportModal) {
                exportModal.style.display = 'none';
            }
        });

        function initialize3DEffects() {
            // Add 3D tilt effect to cards
            const cards = document.querySelectorAll('.stat-card-3d, .action-card');
            
            cards.forEach(card => {
                card.addEventListener('mousemove', function(e) {
                    const rect = this.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    
                    const centerX = rect.width / 2;
                    const centerY = rect.height / 2;
                    
                    const rotateX = (y - centerY) / 10;
                    const rotateY = (centerX - x) / 10;
                    
                    this.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateZ(20px)`;
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateZ(0px)';
                });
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
        }

        function initializeAINotification() {
            // Show AI notification only once per session and less frequently
            const notification = document.getElementById('aiNotification');
            if (notification) {
                // Check if notification has been shown this session
                if (!sessionStorage.getItem('aiNotificationShown')) {
                    // Random delay between 5-15 seconds to reduce frequency
                    const randomDelay = Math.random() * 10000 + 5000;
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
        
        // Removed custom logout JS to avoid interference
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

<?php
// Helper functions
function getActivityIcon($action) {
    $icons = [
        'dashboard_access' => 'home',
        'question_created' => 'plus',
        'question_updated' => 'edit',
        'question_deleted' => 'trash',
        'pdf_uploaded' => 'file-pdf',
        'questions_generated' => 'robot',
        'export_downloaded' => 'download',
        'login' => 'sign-in-alt',
        'logout' => 'sign-out-alt'
    ];
    
    return $icons[$action] ?? 'info-circle';
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } else {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    }
}
?>
