<?php
require_once __DIR__ . '/includes/session.php';
if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

require_once __DIR__ . '/includes/config.php';

header('Content-Type: application/json');

$facultyId = intval($_SESSION['id']);

// Initialize defaults
$data = [
    'total_questions' => 0,
    'total_topics' => 0,
    'ai_questions' => 0,
    'recent_questions' => 0,
];

try {
    // Total questions
    $sql = "SELECT COUNT(*) AS c FROM questions WHERE faculty_id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $facultyId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($res);
        $data['total_questions'] = intval($row['c'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    // Total topics (distinct)
    $sql = "SELECT COUNT(DISTINCT topic) AS c FROM questions WHERE faculty_id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $facultyId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($res);
        $data['total_topics'] = intval($row['c'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    // AI generated questions count
    // Strategy: Count questions from activity_log where action = 'questions_generated' 
    // and details contains 'used_ai' => true or 'source' => 'ai' or similar indicators
    // This is more reliable than trying to parse JSON in the questions table
    
    // First, try to get from activity log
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
    
    $aiCount = 0;
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $facultyId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($res);
        $aiCount = intval($row['ai_count'] ?? 0);
        mysqli_stmt_close($stmt);
    }
    
    // If activity log doesn't have enough data, assume all questions are AI-generated
    // (since this is an AI MCQ Generator)
    if ($aiCount == 0 && $data['total_questions'] > 0) {
        // Fallback: assume all questions are AI-generated
        $data['ai_questions'] = $data['total_questions'];
    } else {
        $data['ai_questions'] = $aiCount;
    }

    // Questions in the last 7 days
    $sql = "SELECT COUNT(*) AS c FROM questions WHERE faculty_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $facultyId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($res);
        $data['recent_questions'] = intval($row['c'] ?? 0);
        mysqli_stmt_close($stmt);
    }

    echo json_encode(['ok' => true, 'data' => $data]);
} catch (Throwable $e) {
    error_log("Dashboard stats error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to load stats', 'debug' => $e->getMessage()]);
}
?>
