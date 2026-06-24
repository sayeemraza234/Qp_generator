<?php
session_start();
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}
require_once "includes/config.php";

$faculty_id = $_SESSION["id"];

// Get question counts by topic
$sql = "SELECT topic, COUNT(*) as count FROM questions WHERE faculty_id = ? GROUP BY topic ORDER BY topic";
$topics = [];

if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $faculty_id);
    if(mysqli_stmt_execute($stmt)){
        $result = mysqli_stmt_get_result($stmt);
        while($row = mysqli_fetch_assoc($result)){
            $topics[] = $row;
        }
    }
    mysqli_stmt_close($stmt);
}

// Get total question count
$total_questions = 0;
$sql = "SELECT COUNT(*) as total FROM questions WHERE faculty_id = ?";
if($stmt = mysqli_prepare($conn, $sql)){
    mysqli_stmt_bind_param($stmt, "i", $faculty_id);
    if(mysqli_stmt_execute($stmt)){
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        $total_questions = $row['total'];
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Question Statistics - MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250827" rel="stylesheet">
</head>
<body class="dashboard">
    <nav class="nav-bar" role="navigation">
        <div class="nav-content">
            <div class="brand">
                <div class="logo">QG</div>
                <div>MCQ Generator</div>
            </div>
            <div class="nav-actions">
                <div>Welcome, <strong><?php echo htmlspecialchars($_SESSION["name"]); ?></strong></div>
                <a href="dashboard.php" class="btn">Dashboard</a>
                <a href="includes/logout.php" class="btn">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-md-8 mx-auto">
                <div class="panel">
                    <h2><i class="fas fa-chart-bar me-2"></i>Question Statistics</h2>
                    <p class="text-muted">Overview of your generated questions by topic</p>
                    
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="glass-container p-3 text-center">
                                <h3 class="text-gradient"><?php echo $total_questions; ?></h3>
                                <p class="mb-0">Total Questions</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="glass-container p-3 text-center">
                                <h3 class="text-gradient"><?php echo count($topics); ?></h3>
                                <p class="mb-0">Topics Covered</p>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="glass-container p-3 text-center">
                                <h3 class="text-gradient"><?php echo $total_questions > 0 ? round($total_questions / max(count($topics), 1), 1) : 0; ?></h3>
                                <p class="mb-0">Avg per Topic</p>
                            </div>
                        </div>
                    </div>

                    <?php if(empty($topics)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            No questions generated yet. <a href="dashboard.php">Start creating questions</a>
                        </div>
                    <?php else: ?>
                        <h4>Questions by Topic</h4>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Topic</th>
                                        <th>Question Count</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($topics as $topic): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($topic['topic']); ?></td>
                                        <td>
                                            <span class="badge bg-primary"><?php echo $topic['count']; ?></span>
                                        </td>
                                        <td>
                                            <a href="view_questions.php?topic=<?php echo urlencode($topic['topic']); ?>" class="btn btn-sm">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                            <a href="generate_pdf.php?topic=<?php echo urlencode($topic['topic']); ?>" class="btn btn-sm btn-success">
                                                <i class="fas fa-file-pdf"></i> PDF
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <div class="mt-4">
                        <a href="dashboard.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
                        </a>
                        <a href="generate_questions.php" class="btn btn-success">
                            <i class="fas fa-plus me-2"></i>Generate More Questions
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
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
