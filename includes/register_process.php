<?php
require_once "config.php"; // Provides $conn, executeQuery(), and logActivity()
require_once "session.php"; // This will start the session and generate CSRF token

// Debug logging
error_log("Register process started");
error_log("Request method: " . $_SERVER["REQUEST_METHOD"]);
error_log("POST data: " . print_r($_POST, true));
error_log("Session data: " . print_r($_SESSION, true));

// Redirect if the request method is not POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    error_log("Invalid request method: " . $_SERVER["REQUEST_METHOD"]);
    header("location: ../register.php");
    exit();
}

// --- CSRF Protection ---
if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    error_log("CSRF validation failed");
    error_log("POST csrf_token: " . ($_POST['csrf_token'] ?? 'NOT_SET'));
    error_log("SESSION csrf_token: " . ($_SESSION['csrf_token'] ?? 'NOT_SET'));
    $_SESSION['error'] = "Security validation failed. Please refresh the page and try again.";
    logActivity(null, 'register_fail', ['reason' => 'Invalid CSRF token']);
    header("location: ../register.php");
    exit();
}

// --- Input Validation ---
$firstName = trim($_POST["firstName"] ?? '');
$lastName = trim($_POST["lastName"] ?? '');
$petName = trim($_POST["petName"] ?? '');
$email = trim($_POST["email"] ?? '');
$institution = trim($_POST["institution"] ?? '');
$role = trim($_POST["role"] ?? '');
$password = $_POST["password"] ?? '';
$confirm_password = $_POST["confirm_password"] ?? '';

error_log("Processing registration for: $firstName $lastName, email: $email, institution: $institution, role: $role");

$errors = [];

if (empty($firstName)) {
    $errors[] = "First name is required.";
}

if (empty($lastName)) {
    $errors[] = "Last name is required.";
}

if (empty($petName)) {
    $errors[] = "Pet name is required.";
}

if (empty($institution)) {
    $errors[] = "Institution/Organization is required.";
}

if (empty($role)) {
    $errors[] = "Role is required.";
}

$name = $firstName . ' ' . $lastName;

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "A valid email address is required.";
}

if (strlen($password) < 8) {
    $errors[] = "Password must be at least 8 characters long.";
} elseif ($password !== $confirm_password) {
    $errors[] = "Passwords do not match.";
}

if (!empty($errors)) {
    error_log("Validation errors: " . implode(", ", $errors));
    $_SESSION["error"] = implode("<br>", $errors);
    header("location: ../register.php");
    exit();
}

// --- Database Interaction ---
try {
    error_log("Attempting database connection");
    $conn = getDbConnection();
    error_log("Database connection successful");

    // Check if email already exists
    $sql = "SELECT id FROM users WHERE email = ?";
    error_log("Executing SQL: " . $sql);
    
    $stmt = executeQuery($conn, $sql, 's', [$email]);
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        error_log("Email already exists: " . $email);
        $_SESSION["error"] = "This email address is already registered.";
        logActivity(null, 'register_fail', ['email' => $email, 'reason' => 'Email exists']);
        header("location: ../register.php");
        exit();
    }
    $stmt->close();

    // Hash the password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    if ($hashed_password === false) {
        throw new Exception("Password hashing failed.");
    }

    // Insert new user with additional fields, including pet_name for future recovery flows
    $sql = "INSERT INTO users (name, pet_name, email, password, institution, role) VALUES (?, ?, ?, ?, ?, ?)";
    error_log("Executing INSERT SQL: " . $sql);
    
    $stmt = executeQuery($conn, $sql, 'ssssss', [$name, $petName, $email, $hashed_password, $institution, $role]);
    $new_user_id = $stmt->insert_id;
    $stmt->close();

    error_log("User created successfully with ID: " . $new_user_id);

    // Log successful registration
    logActivity($new_user_id, 'register_success', ['email' => $email]);

    $_SESSION["success"] = "🎉 Account created successfully! Welcome to AI MCQ Generator. You can now log in with your credentials.";
    header("location: ../login.php");
    exit();

} catch (Exception $e) {
    error_log("Registration Error: " . $e->getMessage());
    logActivity(null, 'register_fail', ['email' => $email, 'reason' => $e->getMessage()]);
    
    $_SESSION["error"] = "An unexpected error occurred. Please try again later.";
    header("location: ../register.php");
    exit();
}
?>
