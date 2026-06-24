<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/config.php';

// Only accept POST requests
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("location: ../reset_password.php");
    exit;
}

// Check if name+pet verification passed
if (!isset($_SESSION['reset_email']) || !isset($_SESSION['name_pet_verified']) || $_SESSION['name_pet_verified'] !== true) {
    $_SESSION['error'] = "Invalid access. Please verify your details first.";
    header("location: ../forgot_password.php");
    exit;
}

$password = $_POST['password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';
$email = $_SESSION['reset_email'];

// Validate inputs
if (empty($password) || empty($confirm_password)) {
    $_SESSION['error'] = "Please fill in all fields.";
    header("location: ../reset_password.php");
    exit;
}

if ($password !== $confirm_password) {
    $_SESSION['error'] = "Passwords do not match.";
    header("location: ../reset_password.php");
    exit;
}

// Validate password strength
if (strlen($password) < 8) {
    $_SESSION['error'] = "Password must be at least 8 characters long.";
    header("location: ../reset_password.php");
    exit;
}

if (!preg_match('/[A-Z]/', $password)) {
    $_SESSION['error'] = "Password must contain at least one uppercase letter.";
    header("location: ../reset_password.php");
    exit;
}

if (!preg_match('/[a-z]/', $password)) {
    $_SESSION['error'] = "Password must contain at least one lowercase letter.";
    header("location: ../reset_password.php");
    exit;
}

if (!preg_match('/\d/', $password)) {
    $_SESSION['error'] = "Password must contain at least one number.";
    header("location: ../reset_password.php");
    exit;
}

try {
    $conn = getDbConnection();
    
    // Hash the new password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Update the password
    $sql = "UPDATE users SET password = ?, updated_at = NOW() WHERE email = ?";
    $stmt = executeQuery($conn, $sql, 'ss', [$hashed_password, $email]);
    $stmt->close();
    
    // Clear reset session variables
    unset($_SESSION['reset_email']);
    unset($_SESSION['name_pet_verified']);
    
    // Set success message
    $_SESSION['success'] = "Password reset successfully. You can now login with your new password.";
    header("location: ../login.php");
    exit;
    
} catch (Exception $e) {
    error_log("Password Reset Error: " . $e->getMessage());
    $_SESSION['error'] = "An unexpected error occurred. Please try again later.";
    header("location: ../reset_password.php");
    exit;
}
