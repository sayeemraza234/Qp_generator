<?php
require_once "config.php"; // Provides $conn, executeQuery(), and logActivity()
require_once "session.php"; // This will start the session and generate CSRF token

// Debug logging
error_log("Login process started");
error_log("Request method: " . $_SERVER["REQUEST_METHOD"]);
error_log("POST data: " . print_r($_POST, true));
error_log("Session data: " . print_r($_SESSION, true));

// Redirect if the request method is not POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    error_log("Invalid request method: " . $_SERVER["REQUEST_METHOD"]);
    header("location: ../login.php");
    exit();
}

// --- CSRF Protection ---
if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    error_log("CSRF validation failed");
    error_log("POST csrf_token: " . ($_POST['csrf_token'] ?? 'NOT_SET'));
    error_log("SESSION csrf_token: " . ($_SESSION['csrf_token'] ?? 'NOT_SET'));
    $_SESSION['error'] = "Security validation failed. Please refresh the page and try again.";
    logActivity(null, 'login_fail', ['reason' => 'Invalid CSRF token']);
    header("location: ../login.php");
    exit();
}

// --- Input Validation ---
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$password = $_POST['password'] ?? '';

error_log("Processing login for email: " . $email);

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($password)) {
    error_log("Input validation failed - email: '$email', password length: " . strlen($password));
    $_SESSION['error'] = "Invalid email or password.";
    logActivity(null, 'login_fail', ['email' => $email, 'reason' => 'Invalid input']);
    header("location: ../login.php");
    exit();
}

// --- Database Interaction ---
try {
    error_log("Attempting database connection");
    $conn = getDbConnection();
    error_log("Database connection successful");

    $sql = "SELECT id, name, email, password, institution, role FROM users WHERE email = ? AND is_active = 1";
    error_log("Executing SQL: " . $sql);
    
    $stmt = executeQuery($conn, $sql, 's', [$email]);
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    error_log("User query result: " . ($user ? "User found with ID: " . $user['id'] : "No user found"));

    if ($user && password_verify($password, $user['password'])) {
        error_log("Password verification successful for user: " . $user['id']);
        
        // Password is correct, start a new session
        session_regenerate_id(true);

        // Store data in session variables
        $_SESSION["loggedin"] = true;
        $_SESSION["id"] = $user['id'];
        $_SESSION["name"] = $user['name'];
        $_SESSION["email"] = $user['email'];
        $_SESSION["institution"] = $user['institution'];
        $_SESSION["role"] = $user['role'];
        $_SESSION["success"] = "🎉 Welcome back, " . $user['name'] . "! You're now logged in.";
        
        error_log("Session data set successfully");
        error_log("Final session data: " . print_r($_SESSION, true));
        
        logActivity($user['id'], 'login_success');

        header("location: ../dashboard.php");
        exit();
    } else {
        error_log("Password verification failed for email: " . $email);
        $_SESSION["error"] = "Invalid email or password.";
        logActivity(null, 'login_fail', ['email' => $email, 'reason' => 'Incorrect credentials']);
        header("location: ../login.php");
        exit();
    }

} catch (Exception $e) {
    error_log("Login Error: " . $e->getMessage());
    logActivity(null, 'login_fail', ['email' => $email, 'reason' => $e->getMessage()]);
    
    $_SESSION["error"] = "An unexpected error occurred. Please try again later.";
    header("location: ../login.php");
    exit();
}
?>