<?php
// Robust logout: fully clear session and destroy it using the same session name as the app

// Ensure we target the correct session cookie name used by the app
if (session_status() === PHP_SESSION_NONE) {
    // Match the custom session name set in includes/session.php
    session_name('MCQ_SESSID');
}

session_start();

// Clear all session data
$_SESSION = array();

// Delete the session cookie if it exists
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

// Destroy the session
session_destroy();

// Prevent caching
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// Redirect to login page with success indicator
header('Location: ../login.php?logged_out=1');
exit;
?>
