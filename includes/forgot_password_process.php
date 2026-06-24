<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/app_secrets.php'; // optional SMTP config
require_once __DIR__ . '/mailer.php'; // lightweight SMTP sender

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: ../forgot_password.php");
    exit;
}

$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$full_name = trim($_POST['full_name'] ?? '');
$pet_name = trim($_POST['pet_name'] ?? '');

// Validate inputs
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['error'] = "Please enter a valid email address.";
    header("location: ../forgot_password.php");
    exit;
}
if ($full_name === '' || $pet_name === '') {
    $_SESSION['error'] = "Please enter your full name and favorite pet name.";
    header("location: ../forgot_password.php");
    exit;
}

try {
    $conn = getDbConnection();

    // Verify email exists and case-sensitive match for full name and pet name
    $sql = "SELECT id, name, pet_name FROM users WHERE email = ? AND is_active = 1";
    $stmt = executeQuery($conn, $sql, 's', [$email]);
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if (!$user) {
        $_SESSION['error'] = "No account found with this email.";
        header("location: ../forgot_password.php");
        exit;
    }

    // Case-sensitive comparisons
    $matchName = strcmp($user['name'] ?? '', $full_name) === 0;
    $matchPet = strcmp($user['pet_name'] ?? '', $pet_name) === 0;

    if (!$matchName || !$matchPet) {
        $_SESSION['error'] = "Details do not match our records. Please ensure your FULL NAME (case-sensitive) and pet name are correct.";
        header("location: ../forgot_password.php");
        exit;
    }

    // Verified -> allow password reset
    $_SESSION['reset_email'] = $email;
    $_SESSION['name_pet_verified'] = true;
    $_SESSION['success'] = "Verified successfully. You can now reset your password.";
    header("location: ../reset_password.php");
    exit;

} catch (Exception $e) {
    error_log("Forgot Password (name/pet) Error: " . $e->getMessage());
    $_SESSION['error'] = "An unexpected error occurred. Please try again later.";
    header("location: ../forgot_password.php");
    exit;
}
