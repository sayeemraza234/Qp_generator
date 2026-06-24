<?php
// ajax_generate_from_selection.php - returns a single MCQ generated from selected text
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/ai.php';

header('Content-Type: application/json');

try {
    if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
        throw new Exception('Unauthorized');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid method');
    }
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        throw new Exception('Invalid CSRF token');
    }
    $text = trim($_POST['selected_text'] ?? '');
    if (strlen($text) < 10) {
        throw new Exception('Selection too short');
    }

    // Use existing AI wrapper (with fallback) to generate 1 question from selected text
    $result = generate_questions_with_fallback($text, 'Selection', 1, 'mixed', 'en');

    // Normalize structure
    $q = null;
    if (is_array($result) && isset($result[0])) { $q = $result[0]; }
    elseif (isset($result['questions'][0])) { $q = $result['questions'][0]; }

    if (!$q || empty($q['question']) || empty($q['options'])) {
        throw new Exception('AI returned no question');
    }

    $options = array_values(array_slice($q['options'], 0, 4));
    while (count($options) < 4) { $options[] = 'None of the above'; }

    // Move correct answer to index 0
    $correct = $q['correct_answer'] ?? $options[0];
    $idx = array_search($correct, $options, true);
    if ($idx !== false && $idx !== 0) { $tmp = $options[0]; $options[0] = $options[$idx]; $options[$idx] = $tmp; }

    echo json_encode([
        'success' => true,
        'question' => [
            'question' => $q['question'],
            'options' => $options,
            'correct_answer_index' => 0,
        ]
    ]);
} catch (Exception $e) {
    http_response_code(200);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
