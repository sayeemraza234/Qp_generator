<?php
require_once __DIR__ . '/includes/session.php';
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}

require_once "includes/config.php";
require_once "includes/app_config.php";
require_once "includes/response_sheet_validator.php";
require_once "includes/response_sheet_analyzer.php";

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user_id = $_SESSION['id'];
$error = '';
$success = '';
$warnings = [];
$analysisResults = null;
$analyzer = null;

// Handle File Upload
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["responseSheet"])) {
    try {
        // Validate CSRF token
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            throw new Exception("Invalid request. Please try again.");
        }
        
        // Validate file
        $validator = new ResponseSheetValidator();
        $validationResult = $validator->validateResponseSheet($_FILES["responseSheet"]);
        
        if (!$validationResult['valid']) {
            $error = implode('<br>', $validationResult['errors']);
            throw new Exception($error);
        }
        
        // Analyze data
        $analyzer = new ResponseSheetAnalyzer();
        $analysisResults = $analyzer->analyzeSheet($validationResult['data']);
        
        if (isset($analysisResults['error'])) {
            throw new Exception($analysisResults['error']);
        }
        
        // Check for warnings (duplicates, missing IDs)
        $duplicates = $analyzer->detectDuplicates();
        $missingIds = $analyzer->detectMissingStudentIds();
        
        if (!empty($duplicates)) {
            foreach ($duplicates as $dup) {
                $warnings[] = $dup['message'];
            }
        }
        
        if (!empty($missingIds)) {
            foreach ($missingIds as $miss) {
                $warnings[] = $miss['message'];
            }
        }
        
        $success = "Response sheet analyzed successfully!";
        
    } catch (Exception $e) {
        $error = $e->getMessage();
        $analysisResults = null;
    }
}

// Handle Export
if (isset($_GET['export']) && $analysisResults) {
    $format = $_GET['export'];
    
    if ($format === 'csv') {
        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename="student_rankings_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Rank', 'Student ID', 'Name', 'Score', 'Total', 'Percentage', 'Grade', 'Status']);
        
        foreach ($analysisResults['students'] as $student) {
            fputcsv($output, [
                $student['rank'],
                $student['id'],
                $student['name'],
                $student['score'],
                $student['total'],
                $student['percentage'],
                $student['grade'],
                $student['status']
            ]);
        }
        
        fclose($output);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Response Sheet Analysis - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .response-container {
            padding-top: 80px;
            min-height: 100vh;
            background: var(--bg-primary);
            padding-bottom: var(--space-8);
        }
        
        .response-header {
            text-align: center;
            margin-bottom: var(--space-8);
            padding: var(--space-8);
        }
        
        .response-title {
            font-size: var(--font-size-4xl);
            font-weight: var(--font-weight-bold);
            margin-bottom: var(--space-4);
            color: var(--text-primary);
        }
        
        .response-subtitle {
            color: var(--text-secondary);
            font-size: var(--font-size-lg);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .response-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 var(--space-4);
        }
        
        .upload-card {
            background: var(--bg-glass);
            border-radius: var(--radius-2xl);
            padding: var(--space-8);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            text-align: center;
            max-width: 700px;
            margin: 0 auto var(--space-6);
        }
        
        .upload-zone {
            border: 2px dashed var(--border);
            border-radius: var(--radius-xl);
            padding: var(--space-8);
            cursor: pointer;
            transition: all var(--duration-200);
            margin-bottom: var(--space-4);
        }
        
        .upload-zone:hover {
            border-color: var(--primary);
            background: var(--bg-tertiary);
        }
        
        .upload-icon {
            font-size: 4rem;
            color: var(--primary);
            margin-bottom: var(--space-4);
        }
        
        .alert {
            padding: var(--space-4);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-4);
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #6ee7b7;
        }
        
        .alert-warning {
            background: rgba(245, 158, 11, 0.1);
            border: 1px solid rgba(245, 158, 11, 0.3);
            color: #fbbf24;
        }
        
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: var(--space-4);
            margin-bottom: var(--space-6);
        }
        
        .metric-card {
            background: var(--bg-glass);
            border-radius: var(--radius-xl);
            padding: var(--space-6);
            border: 1px solid var(--border);
            text-align: center;
            transition: all var(--duration-200);
        }
        
        .metric-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        
        .metric-value {
            font-size: var(--font-size-3xl);
            font-weight: var(--font-weight-bold);
            color: var(--primary);
            margin-bottom: var(--space-2);
        }
        
        .metric-label {
            font-size: var(--font-size-sm);
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .chart-section {
            background: var(--bg-glass);
            border-radius: var(--radius-2xl);
            padding: var(--space-6);
            border: 1px solid var(--border);
            margin-bottom: var(--space-6);
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--space-4);
            flex-wrap: wrap;
            gap: var(--space-3);
        }
        
        .chart-title {
            font-size: var(--font-size-xl);
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
        }
        
        .graph-selector {
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            color: var(--text-primary);
            padding: var(--space-2) var(--space-4);
            border-radius: var(--radius-md);
            font-size: var(--font-size-sm);
            cursor: pointer;
        }
        
        .chart-container {
            position: relative;
            height: 400px;
        }
        
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: var(--space-4);
        }
        
        .data-table th,
        .data-table td {
            padding: var(--space-3);
            text-align: left;
            border-bottom: 1px solid var(--border);
            color: var(--text-primary);
        }
        
        .data-table th {
            background: var(--bg-tertiary);
            font-weight: var(--font-weight-semibold);
            font-size: var(--font-size-sm);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .data-table tr:hover {
            background: var(--bg-tertiary);
        }
        
        .badge {
            padding: var(--space-1) var(--space-2);
            border-radius: var(--radius-md);
            font-size: var(--font-size-xs);
            font-weight: var(--font-weight-medium);
        }
        
        .badge-success { background: rgba(16, 185, 129, 0.2); color: #34d399; }
        .badge-danger { background: rgba(239, 68, 68, 0.2); color: #f87171; }
        .badge-warning { background: rgba(245, 158, 11, 0.2); color: #fbbf24; }
        .badge-info { background: rgba(59, 130, 246, 0.2); color: #60a5fa; }
        .badge-purple { background: rgba(139, 92, 246, 0.2); color: #a78bfa; }
        
        .sample-link {
            color: var(--primary);
            text-decoration: underline;
            cursor: pointer;
            font-size: var(--font-size-sm);
        }
        
        .leaderboard-item {
            display: flex;
            align-items: center;
            gap: var(--space-4);
            padding: var(--space-4);
            background: var(--bg-tertiary);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-3);
            border: 1px solid var(--border);
            transition: all var(--duration-200);
        }
        
        .leaderboard-item:hover {
            transform: translateX(8px);
            border-color: var(--primary);
        }
        
        .leaderboard-item.top-performer {
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(59, 130, 246, 0.1));
            border-color: rgba(16, 185, 129, 0.5);
        }
        
        .rank-badge {
            width: 48px;
            height: 48px;
            background: var(--gradient-primary);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--font-size-xl);
            font-weight: var(--font-weight-bold);
            color: white;
        }
        
        .rank-badge.gold {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #000;
        }
        
        .student-info {
            flex: 1;
        }
        
        .student-name {
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
            margin-bottom: var(--space-1);
        }
        
        .student-id {
            font-size: var(--font-size-sm);
            color: var(--text-secondary);
        }
        
        .student-score {
            text-align: right;
        }
        
        .score-value {
            font-size: var(--font-size-2xl);
            font-weight: var(--font-weight-bold);
            color: var(--primary);
        }
        
        .score-label {
            font-size: var(--font-size-xs);
            color: var(--text-secondary);
        }
        
        .export-buttons {
            display: flex;
            gap: var(--space-3);
            flex-wrap: wrap;
        }
        
        .btn-export {
            background: var(--bg-tertiary);
            color: var(--text-primary);
            padding: var(--space-2) var(--space-4);
            border-radius: var(--radius-md);
            border: 1px solid var(--border);
            text-decoration: none;
            font-size: var(--font-size-sm);
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
            transition: all var(--duration-200);
        }
        
        .btn-export:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .performance-level {
            display: inline-block;
            padding: var(--space-2) var(--space-4);
            border-radius: var(--radius-lg);
            font-weight: var(--font-weight-semibold);
            font-size: var(--font-size-sm);
        }
        
        .tabs {
            display: flex;
            gap: var(--space-2);
            margin-bottom: var(--space-6);
            border-bottom: 2px solid var(--border);
        }
        
        .tab {
            padding: var(--space-3) var(--space-6);
            background: transparent;
            border: none;
            color: var(--text-secondary);
            font-size: var(--font-size-md);
            font-weight: var(--font-weight-medium);
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: all var(--duration-200);
        }
        
        .tab:hover {
            color: var(--text-primary);
        }
        
        .tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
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

    <!-- Response Container -->
    <div class="response-container">
        <div class="response-header">
            <h1 class="response-title">
                <span class="text-gradient">Response Sheet Analysis</span>
            </h1>
            <p class="response-subtitle">
                Upload student response sheets and get comprehensive performance analytics
            </p>
        </div>

        <div class="response-content">
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <strong>Error:</strong> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($warnings)): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Warnings:</strong>
                    <ul style="margin: var(--space-2) 0 0 var(--space-6); padding: 0;">
                        <?php foreach (array_slice($warnings, 0, 5) as $warning): ?>
                            <li><?php echo htmlspecialchars($warning); ?></li>
                        <?php endforeach; ?>
                        <?php if (count($warnings) > 5): ?>
                            <li>... and <?php echo count($warnings) - 5; ?> more warnings</li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if (!$analysisResults): ?>
            <!-- Upload Section -->
            <div class="upload-card">
                <h2 style="font-size: var(--font-size-2xl); margin-bottom: var(--space-4); color: var(--text-primary);">
                    Upload Response Sheet
                </h2>
                <p style="color: var(--text-secondary); margin-bottom: var(--space-6);">
                    Only valid response sheets in CSV format will be accepted.
                    <br>
                    <a href="download_sample.php" class="sample-link">
                        <i class="fas fa-download"></i> Download Sample Format
                    </a>
                </p>
                
                <form method="POST" enctype="multipart/form-data" id="uploadForm">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    
                    <div class="upload-zone" onclick="document.getElementById('fileInput').click()">
                        <div class="upload-icon">
                            <i class="fas fa-cloud-upload-alt"></i>
                        </div>
                        <h3 style="color: var(--text-primary); margin-bottom: var(--space-2);">
                            Click to select CSV file
                        </h3>
                        <p style="color: var(--text-secondary); font-size: var(--font-size-sm);">
                            or drag and drop here
                        </p>
                        <input type="file" name="responseSheet" id="fileInput" accept=".csv" style="display: none;" onchange="showFileName(this)">
                        <p id="fileName" style="color: var(--primary); margin-top: var(--space-4); font-weight: var(--font-weight-medium);"></p>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: var(--space-4); font-size: var(--font-size-lg);">
                        <i class="fas fa-chart-line"></i> Analyze Response Sheet
                    </button>
                </form>
            </div>
            <?php else: 
                // Get additional analytics
                $topBottom = $analyzer->getTopBottomPerformers(5);
                $questionReliability = $analyzer->getQuestionReliability();
            ?>
            
            <!-- Analysis Results -->
            
            <!-- Summary Metrics -->
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-value"><?php echo $analysisResults['summary']['total_students']; ?></div>
                    <div class="metric-label">Total Students</div>
                </div>
                <div class="metric-card">
                    <div class="metric-value"><?php echo $analysisResults['summary']['class_average_percentage']; ?>%</div>
                    <div class="metric-label">Class Average</div>
                </div>
                <div class="metric-card">
                    <div class="metric-value"><?php echo $analysisResults['summary']['highest_score']; ?></div>
                    <div class="metric-label">Highest Score</div>
                </div>
                <div class="metric-card">
                    <div class="metric-value"><?php echo $analysisResults['summary']['lowest_score']; ?></div>
                    <div class="metric-label">Lowest Score</div>
                </div>
                <div class="metric-card">
                    <div class="metric-value"><?php echo $analysisResults['summary']['pass_rate']; ?>%</div>
                    <div class="metric-label">Pass Rate</div>
                </div>
            </div>

            <!-- Export Buttons -->
            <div class="chart-section">
                <div class="chart-header">
                    <h3 class="chart-title">Export Analytics</h3>
                    <div class="export-buttons">
                        <a href="?export=csv" class="btn-export">
                            <i class="fas fa-file-csv"></i> Export CSV
                        </a>
                        <button onclick="window.print()" class="btn-export">
                            <i class="fas fa-print"></i> Print Report
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="switchTab('overview')">Overview</button>
                <button class="tab" onclick="switchTab('leaderboard')">Leaderboard</button>
                <button class="tab" onclick="switchTab('questions')">Question Analysis</button>
                <button class="tab" onclick="switchTab('insights')">Class Insights</button>
            </div>

            <!-- Tab: Overview -->
            <div id="tab-overview" class="tab-content active">
                <!-- Graph Visualization -->
                <div class="chart-section">
                    <div class="chart-header">
                        <h3 class="chart-title">Performance Visualization</h3>
                        <select class="graph-selector" id="graphType" onchange="updateGraph()">
                            <option value="scoreDistribution">Score Distribution</option>
                            <option value="topBottom">Top vs Bottom 5</option>
                            <option value="pie">Class Performance Pie</option>
                            <option value="comparison">Highest/Lowest/Average</option>
                            <option value="difficulty">Difficulty-wise Performance</option>
                        </select>
                    </div>
                    <div class="chart-container">
                        <canvas id="performanceChart"></canvas>
                    </div>
                </div>

                <!-- Student Performance Table -->
                <div class="chart-section">
                    <h3 class="chart-title" style="margin-bottom: var(--space-4);">Student Performance</h3>
                    <div style="overflow-x: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Student ID</th>
                                    <th>Name</th>
                                    <th>Score</th>
                                    <th>Percentage</th>
                                    <th>Correct</th>
                                    <th>Wrong</th>
                                    <th>Skipped</th>
                                    <th>Grade</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($analysisResults['students'] as $student): ?>
                                <tr>
                                    <td><strong><?php echo $student['rank']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($student['id']); ?></td>
                                    <td><?php echo htmlspecialchars($student['name']); ?></td>
                                    <td><?php echo $student['score']; ?> / <?php echo $student['total']; ?></td>
                                    <td><?php echo $student['percentage']; ?>%</td>
                                    <td><span class="badge badge-success"><?php echo $student['correct']; ?></span></td>
                                    <td><span class="badge badge-danger"><?php echo $student['wrong']; ?></span></td>
                                    <td><span class="badge badge-warning"><?php echo $student['skipped']; ?></span></td>
                                    <td><span class="badge badge-info"><?php echo $student['grade']; ?></span></td>
                                    <td>
                                        <span class="badge <?php echo $student['status'] === 'Pass' ? 'badge-success' : 'badge-danger'; ?>">
                                            <?php echo $student['status']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab: Leaderboard -->
            <div id="tab-leaderboard" class="tab-content">
                <div class="chart-section">
                    <h3 class="chart-title" style="margin-bottom: var(--space-4);">
                        <i class="fas fa-trophy" style="color: #ffd700;"></i> Top Performers
                    </h3>
                    <?php foreach ($topBottom['top'] as $index => $student): ?>
                        <div class="leaderboard-item <?php echo $index === 0 ? 'top-performer' : ''; ?>">
                            <div class="rank-badge <?php echo $index === 0 ? 'gold' : ''; ?>">
                                <?php echo $index + 1; ?>
                            </div>
                            <div class="student-info">
                                <div class="student-name"><?php echo htmlspecialchars($student['name']); ?></div>
                                <div class="student-id"><?php echo htmlspecialchars($student['id']); ?></div>
                            </div>
                            <div class="student-score">
                                <div class="score-value"><?php echo $student['score']; ?></div>
                                <div class="score-label"><?php echo $student['percentage']; ?>%</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="chart-section">
                    <h3 class="chart-title" style="margin-bottom: var(--space-4);">
                        <i class="fas fa-chart-line"></i> Needs Improvement
                    </h3>
                    <?php foreach ($topBottom['bottom'] as $index => $student): ?>
                        <div class="leaderboard-item">
                            <div class="rank-badge" style="background: var(--bg-tertiary); color: var(--text-primary);">
                                <?php echo $student['rank']; ?>
                            </div>
                            <div class="student-info">
                                <div class="student-name"><?php echo htmlspecialchars($student['name']); ?></div>
                                <div class="student-id"><?php echo htmlspecialchars($student['id']); ?></div>
                            </div>
                            <div class="student-score">
                                <div class="score-value" style="color: var(--text-secondary);"><?php echo $student['score']; ?></div>
                                <div class="score-label"><?php echo $student['percentage']; ?>%</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Tab: Question Analysis -->
            <div id="tab-questions" class="tab-content">
                <div class="chart-section">
                    <h3 class="chart-title" style="margin-bottom: var(--space-4);">Question Reliability Analysis</h3>
                    <div style="overflow-x: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Q. No</th>
                                    <th>Correct</th>
                                    <th>Wrong</th>
                                    <th>Skipped</th>
                                    <th>Accuracy</th>
                                    <th>Reliability</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($questionReliability as $q): ?>
                                <tr>
                                    <td><strong><?php echo $q['question_no']; ?></strong></td>
                                    <td><span class="badge badge-success"><?php echo $q['correct_count']; ?></span></td>
                                    <td><span class="badge badge-danger"><?php echo $q['wrong_count']; ?></span></td>
                                    <td><span class="badge badge-warning"><?php echo $q['skip_count']; ?></span></td>
                                    <td><?php echo $q['accuracy']; ?>%</td>
                                    <td>
                                        <span class="badge" style="background-color: <?php echo $q['color']; ?>20; color: <?php echo $q['color']; ?>;">
                                            <?php echo $q['reliability_level']; ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Tab: Class Insights -->
            <div id="tab-insights" class="tab-content">
                <div class="chart-section">
                    <h3 class="chart-title" style="margin-bottom: var(--space-4);">Class Performance Insights</h3>
                    
                    <div class="metrics-grid" style="margin-bottom: var(--space-6);">
                        <div class="metric-card">
                            <div class="metric-value" style="color: #10b981;"><?php echo $analysisResults['summary']['highest_score']; ?></div>
                            <div class="metric-label">Class Highest</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value" style="color: #ef4444;"><?php echo $analysisResults['summary']['lowest_score']; ?></div>
                            <div class="metric-label">Class Lowest</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value" style="color: #3b82f6;"><?php echo $analysisResults['summary']['class_average']; ?></div>
                            <div class="metric-label">Class Average</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value" style="color: #8b5cf6;"><?php echo $analysisResults['summary']['median_score']; ?></div>
                            <div class="metric-label">Median Score</div>
                        </div>
                    </div>

                    <h4 style="color: var(--text-primary); margin-bottom: var(--space-4);">Difficulty-wise Performance</h4>
                    <div style="overflow-x: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Difficulty Level</th>
                                    <th>Total Questions</th>
                                    <th>Correct Answers</th>
                                    <th>Accuracy</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($analysisResults['difficulty_stats'] as $difficulty => $stats): ?>
                                <tr>
                                    <td><strong><?php echo ucfirst($difficulty); ?></strong></td>
                                    <td><?php echo $stats['total']; ?></td>
                                    <td><?php echo $stats['correct']; ?></td>
                                    <td>
                                        <span class="badge <?php 
                                            echo $stats['accuracy'] >= 70 ? 'badge-success' : 
                                                ($stats['accuracy'] >= 40 ? 'badge-warning' : 'badge-danger'); 
                                        ?>">
                                            <?php echo $stats['accuracy']; ?>%
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- New Upload Button -->
            <div style="text-align: center; margin-top: var(--space-8);">
                <a href="response_sheet_analysis.php" class="btn btn-glass">
                    <i class="fas fa-upload"></i> Upload Another Sheet
                </a>
            </div>

            <script>
                // Analysis data from PHP
                const analysisData = <?php echo json_encode($analysisResults); ?>;
                const topBottomData = <?php echo json_encode($topBottom); ?>;
                let currentChart = null;

                // Render initial graph
                document.addEventListener('DOMContentLoaded', function() {
                    renderGraph('scoreDistribution');
                });

                function updateGraph() {
                    const graphType = document.getElementById('graphType').value;
                    renderGraph(graphType);
                }

                function renderGraph(type) {
                    const ctx = document.getElementById('performanceChart').getContext('2d');
                    
                    // Destroy existing chart
                    if (currentChart) {
                        currentChart.destroy();
                    }

                    // Prepare data based on graph type
                    let chartData, chartOptions, chartType = 'bar';

                    if (type === 'scoreDistribution') {
                        // Score distribution bar chart
                        const scores = analysisData.students.map(s => s.score);
                        const bins = [0, 10, 20, 30, 40, 50, 60, 70, 80, 90, 100];
                        const distribution = new Array(bins.length - 1).fill(0);
                        
                        scores.forEach(score => {
                            for (let i = 0; i < bins.length - 1; i++) {
                                if (score >= bins[i] && score < bins[i + 1]) {
                                    distribution[i]++;
                                    break;
                                }
                            }
                        });
                        
                        chartData = {
                            labels: bins.slice(0, -1).map((b, i) => `${b}-${bins[i + 1]}`),
                            datasets: [{
                                label: 'Number of Students',
                                data: distribution,
                                backgroundColor: 'rgba(59, 130, 246, 0.8)'
                            }]
                        };
                        chartOptions = {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { labels: { color: '#9ca3af' } } },
                            scales: {
                                y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.1)' }, ticks: { color: '#9ca3af' } },
                                x: { grid: { display: false }, ticks: { color: '#9ca3af' } }
                            }
                        };
                    } else if (type === 'topBottom') {
                        // Top vs Bottom 5 horizontal bar
                        const topNames = topBottomData.top.map(s => s.name);
                        const topScores = topBottomData.top.map(s => s.score);
                        const bottomNames = topBottomData.bottom.map(s => s.name);
                        const bottomScores = topBottomData.bottom.map(s => s.score);
                        
                        chartData = {
                            labels: [...topNames, ...bottomNames],
                            datasets: [{
                                label: 'Score',
                                data: [...topScores, ...bottomScores],
                                backgroundColor: [
                                    ...topScores.map(() => 'rgba(16, 185, 129, 0.8)'),
                                    ...bottomScores.map(() => 'rgba(239, 68, 68, 0.8)')
                                ]
                            }]
                        };
                        chartType = 'bar';
                        chartOptions = {
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { labels: { color: '#9ca3af' } } },
                            scales: {
                                x: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.1)' }, ticks: { color: '#9ca3af' } },
                                y: { grid: { display: false }, ticks: { color: '#9ca3af' } }
                            }
                        };
                    } else if (type === 'pie') {
                        // Class performance pie
                        const grades = { 'A+': 0, 'A': 0, 'B': 0, 'C': 0, 'D': 0, 'F': 0 };
                        analysisData.students.forEach(s => grades[s.grade]++);
                        
                        chartData = {
                            labels: Object.keys(grades),
                            datasets: [{
                                data: Object.values(grades),
                                backgroundColor: [
                                    'rgba(16, 185, 129, 0.8)',
                                    'rgba(59, 130, 246, 0.8)',
                                    'rgba(245, 158, 11, 0.8)',
                                    'rgba(249, 115, 22, 0.8)',
                                    'rgba(239, 68, 68, 0.8)',
                                    'rgba(107, 114, 128, 0.8)'
                                ]
                            }]
                        };
                        chartType = 'pie';
                        chartOptions = {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { position: 'right', labels: { color: '#9ca3af' } }
                            }
                        };
                    } else if (type === 'comparison') {
                        // Highest, Lowest, Average comparison
                        chartData = {
                            labels: ['Highest', 'Average', 'Lowest'],
                            datasets: [{
                                label: 'Score',
                                data: [
                                    analysisData.summary.highest_score,
                                    analysisData.summary.class_average,
                                    analysisData.summary.lowest_score
                                ],
                                backgroundColor: [
                                    'rgba(16, 185, 129, 0.8)',
                                    'rgba(59, 130, 246, 0.8)',
                                    'rgba(239, 68, 68, 0.8)'
                                ]
                            }]
                        };
                        chartOptions = {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { labels: { color: '#9ca3af' } } },
                            scales: {
                                y: { beginAtZero: true, grid: { color: 'rgba(255,255,255,0.1)' }, ticks: { color: '#9ca3af' } },
                                x: { grid: { display: false }, ticks: { color: '#9ca3af' } }
                            }
                        };
                    } else if (type === 'difficulty') {
                        // Difficulty-wise performance
                        const difficulties = analysisData.difficulty_stats;
                        chartData = {
                            labels: Object.keys(difficulties).map(d => d.charAt(0).toUpperCase() + d.slice(1)),
                            datasets: [{
                                label: 'Accuracy (%)',
                                data: Object.values(difficulties).map(d => d.accuracy),
                                backgroundColor: [
                                    'rgba(16, 185, 129, 0.8)',
                                    'rgba(245, 158, 11, 0.8)',
                                    'rgba(239, 68, 68, 0.8)'
                                ]
                            }]
                        };
                        chartOptions = {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { labels: { color: '#9ca3af' } } },
                            scales: {
                                y: { beginAtZero: true, max: 100, grid: { color: 'rgba(255,255,255,0.1)' }, ticks: { color: '#9ca3af' } },
                                x: { grid: { display: false }, ticks: { color: '#9ca3af' } }
                            }
                        };
                    }

                    currentChart = new Chart(ctx, {
                        type: chartType,
                        data: chartData,
                        options: chartOptions
                    });
                }
                
                function switchTab(tabName) {
                    // Hide all tabs
                    document.querySelectorAll('.tab-content').forEach(tab => {
                        tab.classList.remove('active');
                    });
                    document.querySelectorAll('.tab').forEach(tab => {
                        tab.classList.remove('active');
                    });
                    
                    // Show selected tab
                    document.getElementById('tab-' + tabName).classList.add('active');
                    event.target.classList.add('active');
                }
            </script>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function showFileName(input) {
            const fileName = input.files[0]?.name || '';
            document.getElementById('fileName').textContent = fileName ? '📄 ' + fileName : '';
        }

        // Drag and drop functionality
        const uploadZone = document.querySelector('.upload-zone');
        if (uploadZone) {
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                uploadZone.addEventListener(eventName, preventDefaults, false);
            });

            function preventDefaults(e) {
                e.preventDefault();
                e.stopPropagation();
            }

            ['dragenter', 'dragover'].forEach(eventName => {
                uploadZone.addEventListener(eventName, () => {
                    uploadZone.style.borderColor = 'var(--primary)';
                    uploadZone.style.background = 'var(--bg-tertiary)';
                }, false);
            });

            ['dragleave', 'drop'].forEach(eventName => {
                uploadZone.addEventListener(eventName, () => {
                    uploadZone.style.borderColor = 'var(--border)';
                    uploadZone.style.background = 'transparent';
                }, false);
            });

            uploadZone.addEventListener('drop', (e) => {
                const dt = e.dataTransfer;
                const files = dt.files;
                document.getElementById('fileInput').files = files;
                showFileName(document.getElementById('fileInput'));
            }, false);
        }
    </script>
    
    <script src="js/animated-icon.js?v=20250101"></script>
    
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
        
        @media print {
            .nav-bar, .btn, .export-buttons, .tabs, .created-by { display: none !important; }
            .tab-content { display: block !important; }
        }
    </style>
</body>
</html>
