<?php
/**
 * Secure Session Management
 * Centralized session initialization with security best practices
 */

if (session_status() === PHP_SESSION_NONE) {
    $sessionDir = __DIR__ . '/../uploads/sessions';
    if (!is_dir($sessionDir)) {
        mkdir($sessionDir, 0777, true);
    }
    if (is_dir($sessionDir)) {
        session_save_path($sessionDir);
    }

    // Detect HTTPS
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') 
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

    // Secure session configuration
    $sessionConfig = [
        'lifetime' => 0,                    // Session cookie until browser close
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,               // Only transmit cookie over HTTPS in production
        'httponly' => true,                 // Inaccessible to JavaScript
    'samesite' => 'Lax',                // Allow OAuth redirects while preventing CSRF
    ];

    // Set session cookie parameters
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params($sessionConfig);
    } else {
        // Fallback for older PHP versions
        session_set_cookie_params(
            $sessionConfig['lifetime'], 
            $sessionConfig['path'] . '; samesite=' . $sessionConfig['samesite'], 
            $sessionConfig['domain'], 
            $sessionConfig['secure'], 
            $sessionConfig['httponly']
        );
    }

    // Enhanced session security settings
    ini_set('session.use_strict_mode', '1');        // Prevent session fixation
    ini_set('session.use_only_cookies', '1');       // Only use cookies for session ID
    ini_set('session.cookie_httponly', '1');        // HTTP only cookies
    ini_set('session.entropy_length', '32');        // Strong entropy for session IDs
    ini_set('session.hash_function', 'sha256');     // Strong hash function
    
    // Custom session name
    session_name('MCQ_SESSID');
    
    // Start session
    session_start();

    if (!isset($_SESSION['faculty_id']) && isset($_SESSION['id'])) {
        $_SESSION['faculty_id'] = (int) $_SESSION['id'];
    }
    
    // Generate CSRF token if not exists
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    // Ensure CSRF token is always available
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    
    // Regenerate session ID periodically to prevent fixation attacks
    if (!isset($_SESSION['last_regeneration'])) {
        $_SESSION['last_regeneration'] = time();
    } elseif (time() - $_SESSION['last_regeneration'] > 300) { // 5 minutes
        session_regenerate_id(true);
        $_SESSION['last_regeneration'] = time();
    }
}

/**
 * Check if user is authenticated
 */
function isAuthenticated() {
    return isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true && isset($_SESSION['id']);
}

/**
 * Require authentication - redirect to login if not authenticated
 */
function requireAuth() {
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $action = $_GET['action'] ?? '';
    $exemptActions = ['google_auth', 'google_callback', 'create_form'];
    if ($script === 'google_integration.php' && in_array($action, $exemptActions, true)) {
        return;
    }

    if (!isAuthenticated()) {
        // Store the requested page for redirect after login
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . getBaseUrl() . 'login.php');
        exit;
    }
    
    // Update last activity timestamp
    $_SESSION['last_activity'] = time();
}

/**
 * Get current user ID
 */
function getCurrentUserId() {
    return $_SESSION['id'] ?? null;
}

/**
 * Get current user data
 */
function getCurrentUser() {
    if (!isAuthenticated()) {
        return null;
    }
    
    return [
        'id' => $_SESSION['id'] ?? null,
        'name' => $_SESSION['name'] ?? null,
        'email' => $_SESSION['email'] ?? null
    ];
}

/**
 * Set user session data after successful login
 */
function setUserSession($user_data) {
    // Regenerate session ID to prevent session fixation
    session_regenerate_id(true);
    
    $_SESSION['loggedin'] = true;
    $_SESSION['user_id'] = $user_data['id'];
    $_SESSION['user_name'] = $user_data['name'];
    $_SESSION['user_email'] = $user_data['email'];
    $_SESSION['login_time'] = time();
    $_SESSION['last_activity'] = time();
    $_SESSION['last_regeneration'] = time();
}

/**
 * Clear user session data
 */
function clearUserSession() {
    $_SESSION = array();
    
    // Delete the session cookie
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    
    session_destroy();
}

/**
 * Get base URL for redirects
 */
function getBaseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'];
    $path = dirname($_SERVER['SCRIPT_NAME']);
    return $protocol . $host . $path . '/';
}

/**
 * Validate session timeout (30 minutes of inactivity)
 */
function validateSessionTimeout() {
    if (isAuthenticated() && isset($_SESSION['last_activity'])) {
        $timeout = 1800; // 30 minutes
        if (time() - $_SESSION['last_activity'] > $timeout) {
            clearUserSession();
            return false;
        }
        $_SESSION['last_activity'] = time();
    }
    return true;
}

// Automatically validate session timeout
validateSessionTimeout();
