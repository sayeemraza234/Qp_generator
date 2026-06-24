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

// Fetch analytics data
$user_id = $_SESSION['id'];

// Total questions by difficulty
$difficulty_stats = [];
$stmt = $conn->prepare("SELECT difficulty, COUNT(*) as count FROM questions WHERE faculty_id = ? GROUP BY difficulty");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $difficulty_stats[$row['difficulty']] = $row['count'];
    }
}

// Questions by topic (top 10)
$topic_stats = [];
$stmt = $conn->prepare("SELECT topic, COUNT(*) as count FROM questions WHERE faculty_id = ? GROUP BY topic ORDER BY count DESC LIMIT 10");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $topic_stats[] = $row;
    }
}

// All topics for Manage Topics section
$all_topics = [];
$stmt = $conn->prepare("SELECT topic, COUNT(*) as total FROM questions WHERE faculty_id = ? GROUP BY topic ORDER BY topic ASC");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $all_topics[] = $row;
    }
}

// Recent activity
$recent_activity = [];
$stmt = $conn->prepare("SELECT action, details, created_at FROM activity_log WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $recent_activity[] = $row;
    }
}

// Monthly question creation trend (last 6 months)
$monthly_trend = [];
$stmt = $conn->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as count FROM questions WHERE faculty_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month");
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $monthly_trend[] = $row;
    }
}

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
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <style>
        .analytics-container {
            padding-top: 80px;
            min-height: 100vh;
            background: var(--bg-primary);
            padding-bottom: var(--space-8);
        }
        
        .analytics-header {
            text-align: center;
            margin-bottom: var(--space-8);
            padding: var(--space-8);
        }
        
        .analytics-title {
            font-size: var(--font-size-4xl);
            font-weight: var(--font-weight-bold);
            margin-bottom: var(--space-4);
            color: var(--text-primary);
        }
        
        .analytics-subtitle {
            color: var(--text-secondary);
            font-size: var(--font-size-lg);
            max-width: 600px;
            margin: 0 auto;
        }
        
        .analytics-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 var(--space-4);
        }
        
        .analytics-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(280px, 1fr));
            gap: var(--space-6);
            margin-bottom: var(--space-6);
        }
        /* Allow page to scroll normally; remove inner scroll on cards */
        .analytics-card{height:auto; overflow:visible}
        /* Make Manage Topics auto-size to its content and avoid inner scroll */
        .manage-topics-card{max-height:none; overflow:visible}
        @media (max-width: 1200px){
            .analytics-grid{grid-template-columns: 1fr 1fr}
        }
        @media (max-width: 768px){
            .analytics-grid{grid-template-columns: 1fr}
        }
        
        .analytics-card {
            background: var(--bg-glass);
            border-radius: var(--radius-2xl);
            padding: var(--space-6);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: var(--shadow-2xl);
            transform-style: preserve-3d;
            position: relative;
            overflow: hidden;
            transition: all var(--duration-300) var(--ease-out);
        }
        
        .analytics-card:hover {
            transform: translateY(-8px) rotate3d(1, 1, 0, 2deg);
            box-shadow: var(--shadow-3xl);
        }
        
        .analytics-card::before {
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
        
        .analytics-card:hover::before {
            transform: scaleX(1);
        }
        
        .card-header {
            display: flex;
            align-items: center;
            gap: var(--space-3);
            margin-bottom: var(--space-4);
        }
        
        .card-icon {
            width: 48px;
            height: 48px;
            background: var(--gradient-primary);
            border-radius: var(--radius-lg);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: var(--font-size-xl);
        }
        
        .card-title {
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-semibold);
            color: var(--text-primary);
        }
        
        .stat-number {
            font-size: var(--font-size-3xl);
            font-weight: var(--font-weight-bold);
            color: var(--primary);
            margin-bottom: var(--space-2);
        }
        
        .stat-label {
            font-size: var(--font-size-sm);
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        
        .chart-container {
            height: 200px;
            margin-top: var(--space-4);
            position: relative;
        }
        
        .bar-chart {
            display: flex;
            align-items: end;
            justify-content: space-around;
            height: 100%;
            gap: var(--space-2);
        }
        
        .bar {
            background: var(--gradient-primary);
            border-radius: var(--radius-md) var(--radius-md) 0 0;
            min-width: 30px;
            transition: all var(--duration-300) var(--ease-out);
            position: relative;
        }
        
        .bar:hover {
            transform: scaleY(1.1);
            box-shadow: var(--shadow-lg);
        }
        
        .bar-label {
            position: absolute;
            bottom: -25px;
            left: 50%;
            transform: translateX(-50%);
            font-size: var(--font-size-xs);
            color: var(--text-secondary);
            white-space: nowrap;
        }
        
        .bar-value {
            position: absolute;
            top: -25px;
            left: 50%;
            transform: translateX(-50%);
            font-size: var(--font-size-sm);
            font-weight: var(--font-weight-medium);
            color: var(--text-primary);
        }
        
        .difficulty-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(80px, 1fr));
            gap: var(--space-3);
        }
        
        .difficulty-item {
            text-align: center;
            padding: var(--space-3);
            background: var(--bg-tertiary);
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
        }
        
        .difficulty-name {
            font-size: var(--font-size-sm);
            font-weight: var(--font-weight-medium);
            color: var(--text-primary);
            margin-bottom: var(--space-2);
            text-transform: capitalize;
        }
        
        .difficulty-count {
            font-size: var(--font-size-xl);
            font-weight: var(--font-weight-bold);
            color: var(--primary);
        }
        
        .topic-list {
            max-height: 200px;
            overflow-y: auto;
        }
        
        .topic-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: var(--space-3);
            background: var(--bg-tertiary);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-2);
            border: 1px solid var(--border);
        }
        
        .topic-name {
            font-weight: var(--font-weight-medium);
            color: var(--text-primary);
        }
        
        .topic-count {
            background: var(--gradient-primary);
            color: white;
            padding: var(--space-1) var(--space-2);
            border-radius: var(--radius-md);
            font-size: var(--font-size-sm);
            font-weight: var(--font-weight-bold);
        }
        
        .activity-list {
            max-height: 200px;
            overflow-y: auto;
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            gap: var(--space-3);
            padding: var(--space-3);
            background: var(--bg-tertiary);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-2);
            border: 1px solid var(--border);
        }
        
        .activity-icon {
            width: 32px;
            height: 32px;
            background: var(--gradient-accent);
            border-radius: var(--radius-md);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: var(--font-size-sm);
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-text {
            font-size: var(--font-size-sm);
            color: var(--text-primary);
            margin-bottom: var(--space-1);
        }
        
        .activity-time {
            font-size: var(--font-size-xs);
            color: var(--text-secondary);
        }
        
        .back-button {
            text-align: center;
            margin-top: var(--space-8);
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
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
        }
        
        .btn-back:hover {
            background: var(--bg-glass-hover);
            border-color: var(--border-hover);
            transform: translateY(-2px);
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .analytics-grid {
                grid-template-columns: 1fr;
                gap: var(--space-4);
            }
            
            .analytics-card {
                padding: var(--space-4);
            }
            
            .difficulty-stats {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 480px) {
            .analytics-header {
                padding: var(--space-4);
            }
            
            .analytics-title {
                font-size: var(--font-size-3xl);
            }
            
            .analytics-card {
                padding: var(--space-3);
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

    <!-- Analytics Container -->
    <div class="analytics-container">
        <div class="analytics-header">
            <h1 class="analytics-title">
                <span class="text-gradient">Analytics Dashboard</span>
            </h1>
            <p class="analytics-subtitle">
                Track your question performance and get insights into your progress
            </p>
        </div>

        <div class="analytics-content" style="max-width: 1400px;">
            <!-- Analytics Grid -->
            <div class="analytics-grid" style="grid-template-columns: 1.2fr 1fr 1fr; align-items: start;">
                <!-- Total Questions -->
                <div class="analytics-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="fas fa-question-circle"></i>
                        </div>
                        <h3 class="card-title">Total Questions</h3>
                    </div>
                    <div class="stat-number"><?php echo array_sum($difficulty_stats); ?></div>
                    <div class="stat-label">Questions Created</div>
                </div>

                <!-- Difficulty Breakdown -->
                <div class="analytics-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                        <h3 class="card-title">Difficulty Breakdown</h3>
                    </div>
                    <div class="difficulty-stats">
                        <div class="difficulty-item">
                            <div class="difficulty-name">Easy</div>
                            <div class="difficulty-count"><?php echo $difficulty_stats['easy'] ?? 0; ?></div>
                        </div>
                        <div class="difficulty-item">
                            <div class="difficulty-name">Medium</div>
                            <div class="difficulty-count"><?php echo $difficulty_stats['medium'] ?? 0; ?></div>
                        </div>
                        <div class="difficulty-item">
                            <div class="difficulty-name">Hard</div>
                            <div class="difficulty-count"><?php echo $difficulty_stats['hard'] ?? 0; ?></div>
                        </div>
                    </div>
                </div>

                <!-- Top Topics -->
                <div class="analytics-card" data-aos="fade-up" data-aos-delay="300">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="fas fa-tags"></i>
                        </div>
                        <h3 class="card-title">Top Topics</h3>
                    </div>
                    <div class="topic-list">
                        <?php if (!empty($topic_stats)): ?>
                            <?php foreach (array_slice($topic_stats, 0, 5) as $topic): ?>
                                <div class="topic-item">
                                    <span class="topic-name"><?php echo htmlspecialchars($topic['topic']); ?></span>
                                    <span class="topic-count"><?php echo $topic['count']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: var(--text-secondary); text-align: center; padding: var(--space-4);">
                                No topics yet. Start creating questions!
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Manage Topics -->
                <div class="analytics-card manage-topics-card" data-aos="fade-up" data-aos-delay="350">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="fas fa-folder-tree"></i>
                        </div>
                        <h3 class="card-title">Manage Topics</h3>
                    </div>
                    <div class="table-responsive" style="overflow-x:auto;">
                        <?php if (!empty($all_topics)): ?>
                            <table class="table" id="topicsTable" style="min-width: 720px; width:100%; color: var(--text-primary); border-collapse: separate; border-spacing: 0 8px;">
                                <thead style="position: sticky; top: 0; background: var(--bg-glass); z-index: 1;">
                                    <tr>
                                        <th style="min-width: 280px; padding: 12px 16px;">Topic Name</th>
                                        <th style="min-width: 160px; padding: 12px 16px;">Total Questions</th>
                                        <th style="min-width: 260px; padding: 12px 16px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($all_topics as $t): ?>
                                        <tr data-topic="<?php echo htmlspecialchars($t['topic']); ?>" style="background: var(--bg-tertiary); border: 1px solid var(--border); border-radius: 10px;">
                                            <td style="padding: 12px 16px; vertical-align: middle;">
                                                <?php echo htmlspecialchars($t['topic']); ?>
                                            </td>
                                            <td style="padding: 12px 16px; vertical-align: middle;">
                                                <span class="topic-count"><?php echo (int)$t['total']; ?></span>
                                            </td>
                                            <td style="padding: 10px 16px; vertical-align: middle;">
                                                <div class="d-flex flex-wrap gap-2">
                                                    <a class="btn btn-glass btn-sm" href="view_questions.php?topic=<?php echo urlencode($t['topic']); ?>" title="View">
                                                        <i class="fas fa-eye"></i> View
                                                    </a>
                                                    <button class="btn btn-glass btn-sm btn-delete-topic" data-topic="<?php echo htmlspecialchars($t['topic']); ?>" title="Delete">
                                                        <i class="fas fa-trash-alt"></i> Delete
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <p style="color: var(--text-secondary); text-align: center; padding: var(--space-4);">
                                No topics found. Create questions to manage topics here.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Monthly Trend -->
                <div class="analytics-card" data-aos="fade-up" data-aos-delay="400">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3 class="card-title">Monthly Trend</h3>
                    </div>
                    <div class="chart-container">
                        <?php if (!empty($monthly_trend)): ?>
                            <div class="bar-chart">
                                <?php foreach ($monthly_trend as $data): ?>
                                    <?php 
                                    $month = date('M', strtotime($data['month'] . '-01'));
                                    $maxCount = max(array_column($monthly_trend, 'count'));
                                    $height = $maxCount > 0 ? ($data['count'] / $maxCount) * 100 : 0;
                                    ?>
                                    <div class="bar" style="height: <?php echo $height; ?>%">
                                        <div class="bar-value"><?php echo $data['count']; ?></div>
                                        <div class="bar-label"><?php echo $month; ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p style="color: var(--text-secondary); text-align: center; padding: var(--space-4);">
                                No data available yet
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="analytics-card" data-aos="fade-up" data-aos-delay="500">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="fas fa-history"></i>
                        </div>
                        <h3 class="card-title">Recent Activity</h3>
                    </div>
                    <div class="activity-list">
                        <?php if (!empty($recent_activity)): ?>
                            <?php foreach (array_slice($recent_activity, 0, 5) as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-icon">
                                        <i class="fas fa-<?php echo getActivityIcon($activity['action']); ?>"></i>
                                    </div>
                                    <div class="activity-content">
                                        <div class="activity-text"><?php echo htmlspecialchars($activity['action']); ?></div>
                                        <div class="activity-time"><?php echo timeAgo($activity['created_at']); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p style="color: var(--text-secondary); text-align: center; padding: var(--space-4);">
                                No recent activity
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Performance Insights -->
                <div class="analytics-card" data-aos="fade-up" data-aos-delay="600">
                    <div class="card-header">
                        <div class="card-icon">
                            <i class="fas fa-lightbulb"></i>
                        </div>
                        <h3 class="card-title">Insights</h3>
                    </div>
                    <div style="color: var(--text-secondary); line-height: 1.6;">
                        <?php 
                        $totalQuestions = array_sum($difficulty_stats);
                        if ($totalQuestions > 0):
                            $easyPercent = round(($difficulty_stats['easy'] ?? 0) / $totalQuestions * 100);
                            $mediumPercent = round(($difficulty_stats['medium'] ?? 0) / $totalQuestions * 100);
                            $hardPercent = round(($difficulty_stats['hard'] ?? 0) / $totalQuestions * 100);
                        ?>
                            <p>• <?php echo $easyPercent; ?>% of your questions are easy</p>
                            <p>• <?php echo $mediumPercent; ?>% are medium difficulty</p>
                            <p>• <?php echo $hardPercent; ?>% are challenging</p>
                        <?php else: ?>
                            <p>Start creating questions to see insights here!</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Back Button -->
            <div class="back-button">
                <a href="dashboard.php" class="btn-back">
                    <i class="fas fa-home"></i>
                    Back to Dashboard
                </a>
            </div>
        </div>
    </div>

    <script>
        const CSRF_TOKEN = '<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>';
        document.addEventListener('DOMContentLoaded', function() {
            initializeAnalytics();
            initializeAnimations();

            // Manage Topics: delete topic via AJAX
            const table = document.getElementById('topicsTable');
            if (table) {
                table.addEventListener('click', async (e) => {
                    const btn = e.target.closest('.btn-delete-topic');
                    if (!btn) return;
                    const topic = btn.getAttribute('data-topic');
                    if (!topic) return;
                    if (!confirm('Are you sure you want to delete this topic and all related questions?')) return;
                    try {
                        const resp = await fetch('delete_topic.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: new URLSearchParams({ topic, csrf_token: CSRF_TOKEN })
                        });
                        const json = await resp.json();
                        if (json && json.success) {
                            const row = table.querySelector(`tr[data-topic="${CSS.escape(topic)}"]`);
                            if (row) row.remove();
                            if (!table.querySelector('tbody tr')) {
                                table.outerHTML = '<p style="color: var(--text-secondary); text-align: center; padding: var(--space-4);">No topics found. Create questions to manage topics here.</p>';
                            }
                            alert('Topic deleted successfully');
                        } else {
                            alert(json.message || 'Failed to delete topic.');
                        }
                    } catch (err) {
                        alert('Network error: ' + err.message);
                    }
                });
            }
        });

        function initializeAnalytics() {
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
            
            // Add hover effects to analytics cards
            const analyticsCards = document.querySelectorAll('.analytics-card');
            analyticsCards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) rotate3d(1, 1, 0, 2deg)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) rotate3d(0, 0, 0, 0deg)';
                });
            });
        }

        function initializeAnimations() {
            // Parallax effect for floating shapes
            window.addEventListener('scroll', function() {
                const scrolled = window.pageYOffset;
                const shapes = document.querySelectorAll('.shape');
                
                shapes.forEach((shape, index) => {
                    const speed = (index + 1) * 0.5;
                    shape.style.transform = `translateY(${scrolled * speed}px) rotate(${scrolled * 0.1}deg)`;
                });
            });
        }

        // Helper functions
        function getActivityIcon(action) {
            const icons = {
                'dashboard_access': 'home',
                'question_created': 'plus',
                'question_updated': 'edit',
                'question_deleted': 'trash',
                'pdf_uploaded': 'file-pdf',
                'questions_generated': 'robot',
                'export_downloaded': 'download',
                'login': 'sign-in-alt',
                'logout': 'sign-out-alt'
            };
            
            return icons[action] || 'info-circle';
        }

        function timeAgo(datetime) {
            const time = new Date(datetime).getTime();
            const now = new Date().getTime();
            const diff = now - time;
            
            if (diff < 60000) {
                return 'Just now';
            } else if (diff < 3600000) {
                const minutes = Math.floor(diff / 60000);
                return minutes + ' minute' + (minutes > 1 ? 's' : '') + ' ago';
            } else if (diff < 86400000) {
                const hours = Math.floor(diff / 3600000);
                return hours + ' hour' + (hours > 1 ? 's' : '') + ' ago';
            } else {
                const days = Math.floor(diff / 86400000);
                return days + ' day' + (days > 1 ? 's' : '') + ' ago';
            }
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
    </style>
</body>
</html>
