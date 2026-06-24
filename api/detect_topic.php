<?php
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/ai.php';
require_once __DIR__ . '/../vendor/autoload.php';

header('Content-Type: application/json');

// Helper function to send JSON response
function sendResponse($success, $data = null, $message = null) {
    echo json_encode([
        'success' => $success,
        'data' => $data,
        'message' => $message
    ]);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $text = '';

    // Case 1: Text Input
    if (isset($_POST['text'])) {
        $text = trim($_POST['text']);
    }
    // Case 2: File Upload (PDF)
    elseif (isset($_FILES['file'])) {
        if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('File upload failed with error code: ' . $_FILES['file']['error']);
        }

        $tmpPath = $_FILES['file']['tmp_name'];
        $fileType = mime_content_type($tmpPath);
        
        if ($fileType !== 'application/pdf') {
            throw new Exception('Invalid file type. Only PDF files are allowed.');
        }

        // Parse PDF
        try {
            $parser = new \Smalot\PdfParser\Parser();
            $pdf = $parser->parseFile($tmpPath);
            $text = $pdf->getText();
        } catch (Exception $e) {
            throw new Exception('Failed to extract text from PDF: ' . $e->getMessage());
        }
    }

    if (empty($text)) {
        sendResponse(false, null, 'No text content found to analyze.');
    }

    // Detect Topic
    // We'll use a smaller chunk for detection to be fast
    $sampleText = substr($text, 0, 3000);
    
    // Use the AI detection function
    $topic = detect_topic_from_text($sampleText);
    
    sendResponse(true, ['topic' => $topic]);

} catch (Exception $e) {
    sendResponse(false, null, $e->getMessage());
}
