<?php
require_once __DIR__ . '/includes/session.php';
require_once "includes/config.php";
require_once "includes/question_sanitizer.php";

if (!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true) {
    header("location: index.php");
    exit;
}

if (!isset($_SESSION["generated_questions"]) || !isset($_SESSION["question_topic"])) {
    $_SESSION['error'] = "No questions to save. Please generate some first.";
    header("location: dashboard.php");
    exit;
}

$faculty_id = $_SESSION["id"];
$topic = $_SESSION["question_topic"];
$questions = $_SESSION["generated_questions"];

$conn = getDbConnection();

try {
    $conn->begin_transaction();

    $sql = "INSERT INTO questions (faculty_id, topic, question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, explanation) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    foreach ($questions as $q) {
        $q = sanitize_question_payload($q);
        // Convert AI format to database format
        if (isset($q['options']) && is_array($q['options'])) {
            // AI-generated question format
            $options = array_values($q['options']); // Ensure indexed array
            
            // Pad with empty options if less than 4
            while (count($options) < 4) {
                $options[] = '';
            }
            
            // Find correct answer letter (A, B, C, D)
            $correct_letter = 'A';
            $correct_answer_text = $q['correct_answer'] ?? '';
            
            for ($i = 0; $i < 4; $i++) {
                if (isset($options[$i]) && trim($options[$i]) === trim($correct_answer_text)) {
                    $correct_letter = chr(65 + $i); // A=65, B=66, C=67, D=68
                    break;
                }
            }
            
            $question_text = $q['question'] ?? '';
            $option_a = $options[0] ?? '';
            $option_b = $options[1] ?? '';
            $option_c = $options[2] ?? '';
            $option_d = $options[3] ?? '';
            $correct = $correct_letter;
            $explanation = $q['explanation'] ?? '';
            
        } else {
            // Legacy format (from manual entry)
            if (
                !isset($q['question']) || !isset($q['options']) || count($q['options']) !== 4 ||
                !isset($q['correct']) || !in_array($q['correct'], ['A', 'B', 'C', 'D'])
            ) {
                continue; // Skip invalid question data
            }
            
            $question_text = $q['question'];
            $option_a = $q['options'][0];
            $option_b = $q['options'][1];
            $option_c = $q['options'][2];
            $option_d = $q['options'][3];
            $correct = $q['correct'];
            $explanation = $q['explanation'] ?? '';
        }
        
        // Validate required fields
        if (empty($question_text) || empty($option_a)) {
            continue; // Skip invalid questions
        }

        $difficulty = isset($q['difficulty']) && in_array($q['difficulty'], ['easy', 'medium', 'hard']) ? $q['difficulty'] : 'medium';

        executeQuery($conn, $sql, "isssssssss", [
            $faculty_id,
            $topic,
            $question_text,
            $option_a,
            $option_b,
            $option_c,
            $option_d,
            $correct,
            $difficulty,
            $explanation
        ]);
    }

    $conn->commit();

    // Log the activity
    logActivity($faculty_id, 'questions_saved', ['topic' => $topic, 'count' => count($questions)]);

    // Clear session data and set success message
    unset(
        $_SESSION["generated_questions"],
        $_SESSION["question_topic"],
        $_SESSION["extracted_text"],
        $_SESSION["extracted_text_full"],
        $_SESSION["extracted_text_preview"]
    );
    $_SESSION["success"] = "Questions saved successfully!";

    header("location: view_questions.php?topic=" . urlencode($topic));
    exit;

} catch (Exception $e) {
    $conn->rollback();
    error_log("Save Questions Error: " . $e->getMessage());
    $_SESSION['error'] = "An unexpected error occurred while saving the questions. Please try again.";
    header("location: generate_questions.php"); // Redirect back to review page
    exit;
}
?>