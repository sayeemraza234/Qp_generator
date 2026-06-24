<?php
require_once __DIR__ . '/includes/session.php';
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}
require_once "includes/config.php";

$faculty_id = $_SESSION["id"];
$topic = isset($_GET['topic']) ? trim($_GET['topic']) : '';

// Fetch questions
$sql = "SELECT question_text, option_a, option_b, option_c, option_d, correct_answer, topic FROM questions WHERE faculty_id = ?";
$params = [$faculty_id];
$types = "i";

if(!empty($topic)){
    $sql .= " AND topic = ?";
    $params[] = $topic;
    $types .= "s";
}

$sql .= " ORDER BY topic, id";

$questions = [];
try {
    $conn = getDbConnection();
    $stmt = executeQuery($conn, $sql, $types, $params);
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()){
        $questions[] = $row;
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("CSV Export Error: " . $e->getMessage());
    $_SESSION['error'] = "An error occurred while fetching questions for CSV export.";
    header("location: dashboard.php");
    exit;
}

if(empty($questions)){
    $_SESSION['error'] = "No questions found for the selected topic to export.";
    header("location: dashboard.php");
    exit;
}

// Set headers for CSV download
$filename = !empty($topic) ? "questions_" . preg_replace('/[^a-zA-Z0-9]/', '_', $topic) . ".csv" : "all_questions.csv";
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create file pointer
$output = fopen('php://output', 'w');

// Add CSV headers
fputcsv($output, ['Topic', 'Question', 'Option A', 'Option B', 'Option C', 'Option D', 'Correct Answer']);

// Add data rows
foreach($questions as $question){
    fputcsv($output, [
        $question['topic'],
        $question['question_text'],
        $question['option_a'],
        $question['option_b'],
        $question['option_c'],
        $question['option_d'],
        $question['correct_answer']
    ]);
}

fclose($output);
exit;
?>
