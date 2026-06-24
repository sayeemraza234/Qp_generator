<?php
require_once __DIR__ . '/includes/session.php';
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once "includes/config.php";

// Load PDF parser
require_once __DIR__ . '/vendor/autoload.php';
use Smalot\PdfParser\Parser as PdfParser;

// Determine action first
$action = $_POST['action'] ?? '';

// For JSON requests, parse the body
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (empty($action) && (strpos($contentType, 'application/json') !== false)) {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
}

// CSRF Protection
if ($action === 'extract') {
    // For file upload (multipart/form-data)
    $csrf_token = $_POST['csrf_token'] ?? '';
} else {
    // For JSON requests
    $input = $input ?? json_decode(file_get_contents('php://input'), true);
    $csrf_token = $input['csrf_token'] ?? '';
}

if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf_token)) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$faculty_id = $_SESSION['id'];

if ($action === 'extract') {
    handleExtractAction();
} elseif ($action === 'save') {
    handleSaveAction();
} else {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
}

function handleExtractAction() {
    global $faculty_id;
    
    if (!isset($_FILES['pdf_file']) || $_FILES['pdf_file']['error'] !== UPLOAD_ERR_OK) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'No file uploaded or upload error']);
        exit;
    }
    
    $file = $_FILES['pdf_file'];
    
    // Validate file type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if ($mimeType !== 'application/pdf') {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid file type. Please upload a PDF.']);
        exit;
    }
    
    // Parse PDF
    try {
        $parser = new PdfParser();
        $pdf = $parser->parseFile($file['tmp_name']);
        $text = $pdf->getText();
        
        // Extract questions
        $questions = extractQuestionsFromText($text);
        
        if (empty($questions)) {
            header('Content-Type: application/json');
            
            // Check if debug log exists
            $debugLog = __DIR__ . '/uploads/pdf_debug.log';
            $debugInfo = '';
            if (file_exists($debugLog)) {
                $debugInfo = ' Debug log created at: uploads/pdf_debug.log - Check this file for details about what was found in your PDF.';
            }
            
            echo json_encode([
                'success' => false, 
                'message' => 'No questions found in the PDF. Please ensure the PDF contains properly formatted MCQ questions with options marked as A), B), C), D) or similar.' . $debugInfo
            ]);
            exit;
        }
        
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'questions' => $questions,
            'count' => count($questions)
        ]);
        
    } catch (Exception $e) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Error parsing PDF: ' . $e->getMessage()]);
        exit;
    }
}

function extractQuestionsFromText($text) {
    $questions = [];
    $debug_info = [];
    
    // Save original text for debugging
    $originalText = $text;
    $debug_info['original_length'] = strlen($text);
    
    // Normalize line breaks first (important for PDF text)
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    
    // Try to split by question numbers with various formats
    // More aggressive patterns to catch real-world PDFs
    $patterns = [
        // Pattern 1: "1." or "1)" at start of line or after whitespace
        '/(?:^|\n)\s*(\d+)\s*[\.\)]\s*([^\n]+(?:\n(?!\s*\d+\s*[\.\)]).*)*)/m',
        // Pattern 2: "Q1." or "Q.1" or "Q 1"
        '/(?:^|\n)\s*Q\.?\s*(\d+)\s*[\.\)]?\s*([^\n]+(?:\n(?!\s*Q\.?\s*\d+).*)*)/im',
        // Pattern 3: "Question 1" or "QUESTION 1"
        '/(?:^|\n)\s*Question\s+(\d+)\s*[:\.\)]?\s*([^\n]+(?:\n(?!\s*Question\s+\d+).*)*)/im',
    ];
    
    $questionBlocks = [];
    $usedPattern = null;
    
    foreach ($patterns as $idx => $pattern) {
        preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);
        if (!empty($matches) && count($matches) > 0) {
            foreach ($matches as $match) {
                if (strlen(trim($match[2])) > 10) { // Minimum question length
                    $questionBlocks[] = trim($match[2]);
                }
            }
            $usedPattern = "Pattern " . ($idx + 1);
            $debug_info['pattern_used'] = $usedPattern;
            $debug_info['blocks_found'] = count($questionBlocks);
            break;
        }
    }
    
    // If still no blocks found, try more aggressive splitting
    if (empty($questionBlocks)) {
        // Try splitting by multiple newlines
        $potentialBlocks = preg_split('/\n\s*\n/', $text);
        foreach ($potentialBlocks as $block) {
            $block = trim($block);
            if (strlen($block) > 30 && containsOptions($block)) {
                $questionBlocks[] = $block;
            }
        }
        $debug_info['fallback_blocks'] = count($questionBlocks);
    }
    
    $debug_info['total_blocks'] = count($questionBlocks);
    
    // Parse each block
    foreach ($questionBlocks as $idx => $block) {
        $question = parseQuestionBlock($block);
        if ($question) {
            $questions[] = $question;
            $debug_info['parsed_questions'][] = substr($question['question_text'], 0, 50) . '...';
        } else {
            $debug_info['failed_blocks'][] = substr($block, 0, 100) . '...';
        }
    }
    
    // Log debug info to file for troubleshooting
    $debugFile = __DIR__ . '/uploads/pdf_debug.log';
    file_put_contents($debugFile, 
        date('Y-m-d H:i:s') . "\n" .
        "Debug Info:\n" . 
        print_r($debug_info, true) . 
        "\n\nFirst 1000 chars of text:\n" . 
        substr($originalText, 0, 1000) . 
        "\n\n---\n\n", 
        FILE_APPEND
    );
    
    return $questions;
}

function containsOptions($text) {
    // Check if text contains option markers
    $patterns = [
        '/[A-D]\)/',
        '/\([A-D]\)/',
        '/[a-d]\)/',
        '/\([a-d]\)/'
    ];
    
    foreach ($patterns as $pattern) {
        if (preg_match_all($pattern, $text) >= 3) {
            return true;
        }
    }
    return false;
}

function parseQuestionBlock($block) {
    $question = [
        'question_text' => '',
        'option_a' => '',
        'option_b' => '',
        'option_c' => '',
        'option_d' => '',
        'correct_answer' => 'A',
        'difficulty' => 'medium',
        'topic' => 'Direct Upload'
    ];
    
    // Normalize the block
    $block = trim($block);
    
    // Try different option patterns - more flexible
    $optionPatterns = [
        // Pattern 1: A) option or A. option
        '/([A-Da-d])[\.\)]\s*([^\n\r]+?)(?=\s*[A-Da-d][\.\)]|\s*$)/im',
        // Pattern 2: (A) option
        '/\(([A-Da-d])\)\s*([^\n\r]+?)(?=\s*\([A-Da-d]\)|\s*$)/im',
        // Pattern 3: A: option or a: option
        '/([A-Da-d]):\s*([^\n\r]+?)(?=\s*[A-Da-d]:|\s*$)/im',
        // Pattern 4: [A] option
        '/\[([A-Da-d])\]\s*([^\n\r]+?)(?=\s*\[[A-Da-d]\]|\s*$)/im',
    ];
    
    $optionsFound = false;
    $extractedOptions = [];
    
    foreach ($optionPatterns as $pattern) {
        preg_match_all($pattern, $block, $matches, PREG_SET_ORDER);
        
        if (count($matches) >= 4) {
            // Extract question text (everything before first option)
            $firstOptionPos = strpos($block, $matches[0][0]);
            if ($firstOptionPos !== false) {
                $questionText = trim(substr($block, 0, $firstOptionPos));
                
                // Clean up question text - remove question number if present
                $questionText = preg_replace('/^(?:Q\.?\s*\d+[\.\):]?\s*|Question\s+\d+[\.\):]?\s*|\d+[\.\)]\s*)/i', '', $questionText);
                $question['question_text'] = trim($questionText);
            }
            
            // Extract options
            foreach ($matches as $match) {
                $optionLetter = strtoupper(trim($match[1]));
                $optionText = trim($match[2]);
                
                // Clean up option text
                $optionText = preg_replace('/\s+/', ' ', $optionText);
                
                if (in_array($optionLetter, ['A', 'B', 'C', 'D'])) {
                    $extractedOptions[$optionLetter] = $optionText;
                }
            }
            
            // Only accept if we found all 4 options
            if (count($extractedOptions) >= 4) {
                $question['option_a'] = $extractedOptions['A'] ?? '';
                $question['option_b'] = $extractedOptions['B'] ?? '';
                $question['option_c'] = $extractedOptions['C'] ?? '';
                $question['option_d'] = $extractedOptions['D'] ?? '';
                $optionsFound = true;
                break;
            }
        }
    }
    
    // If no question text extracted yet, try to find it
    if (empty($question['question_text']) && $optionsFound && !empty($extractedOptions)) {
        // Split by first option marker
        $firstOption = array_key_first($extractedOptions);
        $parts = preg_split('/[(\[' . $firstOption . '][\.\):\]]/', $block, 2);
        if (count($parts) > 0) {
            $questionText = trim($parts[0]);
            $questionText = preg_replace('/^(?:Q\.?\s*\d+[\.\):]?\s*|Question\s+\d+[\.\):]?\s*|\d+[\.\)]\s*)/i', '', $questionText);
            $question['question_text'] = trim($questionText);
        }
    }
    
    // Validate extracted question
    if ($optionsFound && 
        !empty($question['question_text']) && 
        strlen($question['question_text']) > 5 &&
        !empty($question['option_a']) && 
        !empty($question['option_b']) && 
        !empty($question['option_c']) && 
        !empty($question['option_d'])) {
        
        // Try to detect correct answer from various markers
        $answerPatterns = [
            '/(?:answer|correct|ans)[:\s]*([A-D])/im',
            '/\(([A-D])\)\s*(?:is\s+)?correct/im',
            '/correct\s+(?:answer|option)[:\s]*([A-D])/im',
        ];
        
        foreach ($answerPatterns as $ansPattern) {
            if (preg_match($ansPattern, $block, $answerMatch)) {
                $question['correct_answer'] = strtoupper($answerMatch[1]);
                break;
            }
        }
        
        return $question;
    }
    
    return null;
}

function handleSaveAction() {
    global $faculty_id, $conn;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['questions']) || !is_array($input['questions']) || empty($input['questions'])) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'No questions provided']);
        exit;
    }
    
    $questions = $input['questions'];
    $generateForm = $input['generate_form'] ?? false;
    $savedCount = 0;
    $topic = '';
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        $stmt = $conn->prepare("INSERT INTO questions (faculty_id, topic, question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        
        foreach ($questions as $q) {
            // Validate required fields
            if (empty($q['question_text']) || empty($q['option_a']) || empty($q['option_b']) || 
                empty($q['option_c']) || empty($q['option_d']) || empty($q['correct_answer']) || empty($q['topic'])) {
                continue;
            }
            
            $topic = $q['topic']; // Store topic for form generation
            $difficulty = $q['difficulty'] ?? 'medium';
            
            // Sanitize inputs
            $question_text = trim($q['question_text']);
            $option_a = trim($q['option_a']);
            $option_b = trim($q['option_b']);
            $option_c = trim($q['option_c']);
            $option_d = trim($q['option_d']);
            $correct_answer = strtoupper($q['correct_answer']);
            
            // Validate correct answer
            if (!in_array($correct_answer, ['A', 'B', 'C', 'D'])) {
                $correct_answer = 'A';
            }
            
            // Validate difficulty
            if (!in_array($difficulty, ['easy', 'medium', 'hard'])) {
                $difficulty = 'medium';
            }
            
            $stmt->bind_param('issssssss', 
                $faculty_id, 
                $topic, 
                $question_text, 
                $option_a, 
                $option_b, 
                $option_c, 
                $option_d, 
                $correct_answer, 
                $difficulty
            );
            
            if ($stmt->execute()) {
                $savedCount++;
            }
        }
        
        $stmt->close();
        $conn->commit();
        
        $response = [
            'success' => true,
            'count' => $savedCount,
            'message' => "Successfully saved $savedCount questions"
        ];
        
        // Generate Google Form if requested
        if ($generateForm && !empty($topic)) {
            // Store topic in session for Google integration
            $_SESSION['google_form_topic'] = $topic;
            $_SESSION['pending_form_generation'] = true;
            
            $response['form_url'] = 'pending';
            $response['topic'] = $topic;
        }
        
        header('Content-Type: application/json');
        echo json_encode($response);
        
    } catch (Exception $e) {
        $conn->rollback();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
