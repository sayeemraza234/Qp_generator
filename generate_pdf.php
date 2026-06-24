<?php
require_once __DIR__ . '/includes/session.php';
require_once "includes/config.php";
require_once('vendor/autoload.php'); // Assumes TCPDF or compatible PDF lib installed
require_once __DIR__ . '/includes/pdf_generator.php';

if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}

if(!isset($_GET["topic"])){
    $_SESSION['error'] = "No topic specified for PDF generation.";
    header("location: dashboard.php");
    exit;
}

$topic = trim($_GET["topic"]);
$mode = isset($_GET['mode']) ? strtolower(trim($_GET['mode'])) : 'both'; // both|questions|answers
if (!in_array($mode, ['both','questions','answers'])) { $mode = 'both'; }
$faculty_id = $_SESSION["id"];

$questions = [];
try {
    $conn = getDbConnection();
    $sql = "SELECT * FROM questions WHERE faculty_id = ? AND topic = ? ORDER BY id";
    $stmt = executeQuery($conn, $sql, "is", [$faculty_id, $topic]);
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()){
        $questions[] = $row;
    }
    $stmt->close();
} catch (Exception $e) {
    error_log("PDF Generation Error: " . $e->getMessage());
    $_SESSION['error'] = "An error occurred while fetching questions for PDF generation.";
    header("location: view_questions.php?topic=" . urlencode($topic));
    exit;
}

if (empty($questions)) {
    $_SESSION['error'] = "No questions found for the selected topic to generate PDF.";
    header("location: view_questions.php?topic=" . urlencode($topic));
    exit;
}

// Create PDF using the PDFGenerator class
$pdfGenerator = new PDFGenerator($topic, $questions, $mode);
$pdfGenerator->download();
exit;
?>