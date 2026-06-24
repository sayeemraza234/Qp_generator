<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$userId = $_SESSION['id'];
$action = $_POST['action'] ?? '';

// CSRF validation
$postedToken = $_POST['csrf_token'] ?? '';
if (empty($postedToken) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $postedToken)) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

try {
    $conn = getDbConnection();

    if ($action === 'delete') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($id <= 0) throw new Exception('Invalid id');

        // Verify ownership
        $stmt = executeQuery($conn, 'SELECT topic FROM questions WHERE id = ? AND faculty_id = ?', 'ii', [$id, $userId]);
        $res = $stmt->get_result();
        if ($res->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Question not found']);
            exit;
        }
        $row = $res->fetch_assoc();
        $topic = $row['topic'];
        $stmt->close();

        // Delete
        $del = executeQuery($conn, 'DELETE FROM questions WHERE id = ? AND faculty_id = ?', 'ii', [$id, $userId]);

        // If display_order exists, resequence remaining questions for this topic
        $colRes = $conn->query("SHOW COLUMNS FROM `questions` LIKE 'display_order'");
        if ($colRes && $colRes->num_rows > 0) {
            $rows = [];
            $s2 = executeQuery($conn, 'SELECT id FROM questions WHERE faculty_id = ? AND topic = ? ORDER BY COALESCE(display_order,0) ASC, created_at DESC', 'is', [$userId, $topic]);
            $r2 = $s2->get_result();
            $i = 1;
            while ($r = $r2->fetch_assoc()) {
                $rows[] = $r['id'];
            }
            $s2->close();
            $uStmt = $conn->prepare('UPDATE questions SET display_order = ? WHERE id = ?');
            foreach ($rows as $rid) {
                $uStmt->bind_param('ii', $i, $rid);
                $uStmt->execute();
                $i++;
            }
            $uStmt->close();
        }

        echo json_encode(['success' => true]);
        exit;
    }

    if ($action === 'move') {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $direction = $_POST['direction'] ?? 'up';
        if ($id <= 0) throw new Exception('Invalid id');

        // Verify ownership and get topic
        $stmt = executeQuery($conn, 'SELECT topic FROM questions WHERE id = ? AND faculty_id = ?', 'ii', [$id, $userId]);
        $res = $stmt->get_result();
        if ($res->num_rows === 0) {
            echo json_encode(['success' => false, 'message' => 'Question not found']);
            exit;
        }
        $row = $res->fetch_assoc();
        $topic = $row['topic'];
        $stmt->close();

        // Ensure display_order column exists
        $colRes = $conn->query("SHOW COLUMNS FROM `questions` LIKE 'display_order'");
        if (!($colRes && $colRes->num_rows > 0)) {
            // add column
            $conn->query("ALTER TABLE questions ADD COLUMN display_order INT DEFAULT 0");
        }

        // Initialize display_order for this user's topic if needed
        $check = executeQuery($conn, 'SELECT COUNT(*) as c FROM questions WHERE faculty_id = ? AND topic = ? AND (display_order IS NULL OR display_order = 0)', 'is', [$userId, $topic]);
        $cc = $check->get_result()->fetch_assoc()['c'] ?? 0;
        $check->close();
        if ($cc > 0) {
            // populate based on created_at DESC to preserve previous ordering
            $s = executeQuery($conn, 'SELECT id FROM questions WHERE faculty_id = ? AND topic = ? ORDER BY created_at DESC', 'is', [$userId, $topic]);
            $r = $s->get_result();
            $i = 1;
            $uStmt = $conn->prepare('UPDATE questions SET display_order = ? WHERE id = ?');
            while ($rw = $r->fetch_assoc()) {
                $uStmt->bind_param('ii', $i, $rw['id']);
                $uStmt->execute();
                $i++;
            }
            $uStmt->close();
            $s->close();
        }

        // Get current order
        $cur = executeQuery($conn, 'SELECT display_order FROM questions WHERE id = ? AND faculty_id = ?', 'ii', [$id, $userId]);
        $curRow = $cur->get_result()->fetch_assoc();
        $cur->close();
        $curOrder = (int)($curRow['display_order'] ?? 0);

        if ($direction === 'up') {
            $otherStmt = executeQuery($conn, 'SELECT id, display_order FROM questions WHERE faculty_id = ? AND topic = ? AND display_order < ? ORDER BY display_order DESC LIMIT 1', 'isi', [$userId, $topic, $curOrder]);
        } else {
            $otherStmt = executeQuery($conn, 'SELECT id, display_order FROM questions WHERE faculty_id = ? AND topic = ? AND display_order > ? ORDER BY display_order ASC LIMIT 1', 'isi', [$userId, $topic, $curOrder]);
        }
        $otherRow = $otherStmt->get_result()->fetch_assoc();
        $otherStmt->close();

        if (empty($otherRow)) {
            echo json_encode(['success' => false, 'message' => 'Cannot move further']);
            exit;
        }

        // swap
        $swapStmt = $conn->prepare('UPDATE questions SET display_order = ? WHERE id = ?');
        $swapStmt->bind_param('ii', $otherRow['display_order'], $id);
        $swapStmt->execute();
        $swapStmt->bind_param('ii', $curOrder, $otherRow['id']);
        $swapStmt->execute();
        $swapStmt->close();

        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    exit;
}

?>
