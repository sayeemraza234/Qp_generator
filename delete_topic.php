<?php
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/config.php';
header('Content-Type: application/json');

try {
    if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
        throw new Exception('Unauthorized');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid method');
    }
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        throw new Exception('Invalid CSRF token');
    }

    $topic = trim($_POST['topic'] ?? '');
    if ($topic === '') throw new Exception('Topic is required');

    $faculty_id = $_SESSION['id'];

    // Delete all questions for this faculty and topic
    $sql = "DELETE FROM questions WHERE faculty_id = ? AND topic = ?";
    $stmt = executeQuery($conn, $sql, 'is', [ $faculty_id, $topic ]);
    $stmt->close();

    // Attempt to delete matching topic from a topics table if it exists
    // Detect existence and column names dynamically
    $res = $conn->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'topics'");
    if ($res && $res->num_rows > 0) {
        // Determine column for name
        $cols = [];
        $cRes = $conn->query("SHOW COLUMNS FROM topics");
        while ($c = $cRes->fetch_assoc()) { $cols[$c['Field']] = true; }
        $nameCol = isset($cols['name']) ? 'name' : (isset($cols['topic']) ? 'topic' : null);
        if ($nameCol) {
            if (isset($cols['faculty_id'])) {
                $stmt = executeQuery($conn, "DELETE FROM topics WHERE $nameCol = ? AND faculty_id = ?", 'si', [ $topic, $faculty_id ]);
            } else {
                $stmt = executeQuery($conn, "DELETE FROM topics WHERE $nameCol = ?", 's', [ $topic ]);
            }
            $stmt->close();
        }
    }

    echo json_encode([ 'success' => true ]);
} catch (Exception $e) {
    http_response_code(200);
    echo json_encode([ 'success' => false, 'message' => $e->getMessage() ]);
}
