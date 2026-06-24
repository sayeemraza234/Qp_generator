<?php
require_once __DIR__ . '/includes/session.php';
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: dashboard.php");
    exit;
}

require_once "includes/config.php";

$error = "";
$email = "";
$success = "";
$email_err = "";
$password_err = "";

// Check for any success message (registration or logout)
// Prefer explicit registration success stored in session
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
} elseif (isset($_SESSION['logout_success'])) {
    $success = $_SESSION['logout_success'];
    unset($_SESSION['logout_success']);
} elseif (isset($_GET['logged_out']) && $_GET['logged_out'] == '1') {
    $success = 'You have been successfully logged out. Please sign in again to continue.';
}

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $email = trim($_POST["email"]);
    $password = trim($_POST["password"]);
    
    if(empty($email_err) && empty($password_err)){
        $sql = "SELECT id, name, email, password FROM users WHERE email = ?";
        
        if($stmt = mysqli_prepare($conn, $sql)){
            mysqli_stmt_bind_param($stmt, "s", $param_email);
            $param_email = $email;
            
            if(mysqli_stmt_execute($stmt)){
                mysqli_stmt_store_result($stmt);
                
                if(mysqli_stmt_num_rows($stmt) == 1){
                    mysqli_stmt_bind_result($stmt, $id, $name, $email, $hashed_password);
                    if(mysqli_stmt_fetch($stmt)){
                        if(password_verify($password, $hashed_password)){
                            session_start();
                            
                            $_SESSION["loggedin"] = true;
                            $_SESSION["id"] = $id;
                            $_SESSION["name"] = $name;
                            $_SESSION["email"] = $email;
                            
                            // Log successful login
                            logActivity($id, 'login', ['timestamp' => time()]);
                            
                            header("location: dashboard.php");
                            exit;
                        } else {
                            $error = "Invalid email or password.";
                        }
                    }
                } else {
                    $error = "Invalid email or password.";
                }
            } else {
                $error = "Oops! Something went wrong. Please try again later.";
            }
            
            mysqli_stmt_close($stmt);
        }
    }
    
    mysqli_close($conn);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <link href="css/animated-components.css?v=20250101" rel="stylesheet">
    <!-- CDN: Lottie Web Animation Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bodymovin/5.10.5/lottie.min.js" integrity="sha512-OEzRM2H1ySW9rKZ7XBKXq59xWfI0TmQdx8lmYrqvLr1CK3YmLLKDFplKKKz2Y4fZVvqmGKUCa06VLsVvjrLhIw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <style>
        .login-container {
            min-height: 100vh;
            background: var(--bg-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--space-4);
        }
        
        .login-card {
            background: var(--bg-glass);
            border-radius: var(--radius-2xl);
            padding: var(--space-12);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: var(--shadow-2xl);
            max-width: 500px;
            width: 100%;
            transform-style: preserve-3d;
            position: relative;
            overflow: hidden;
        }
        
        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
            transform: scaleX(0);
            transition: transform var(--duration-300) var(--ease-out);
        }
        
        .login-card:hover::before {
            transform: scaleX(1);
        }
        
        .login-header {
            text-align: center;
            margin-bottom: var(--space-8);
        }
        
        .login-icon {
            width: 120px;
            height: 120px;
            background: var(--gradient-primary);
            border-radius: var(--radius-2xl);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--font-size-5xl);
            color: white;
            margin: 0 auto var(--space-6);
            transform-style: preserve-3d;
            transition: all var(--duration-300) var(--ease-out);
        }
        
        .login-card:hover .login-icon {
            transform: rotate3d(1, 1, 0, 15deg) scale(1.1);
        }
        
        .login-title {
            font-size: var(--font-size-3xl);
            font-weight: var(--font-weight-bold);
            margin-bottom: var(--space-2);
            color: var(--text-primary);
        }
        
        .login-subtitle {
            color: var(--text-secondary);
            font-size: var(--font-size-lg);
        }
        
        .login-form {
            margin-bottom: var(--space-8);
        }
        
        .form-group {
            margin-bottom: var(--space-6);
        }
        
        .form-label {
            display: block;
            color: var(--text-primary);
            font-weight: var(--font-weight-medium);
            margin-bottom: var(--space-2);
            font-size: var(--font-size-sm);
        }
        
        .form-input {
            width: 100%;
            padding: var(--space-4);
            background: var(--bg-tertiary);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            color: var(--text-primary);
            font-size: var(--font-size-base);
            transition: all var(--duration-200) var(--ease-out);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--border-focus);
            background: var(--bg-quaternary);
        }
        
        .form-input::placeholder {
            color: var(--text-muted);
        }
        
        .input-group {
            position: relative;
        }
        
        .input-icon {
            position: absolute;
            left: var(--space-4);
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: var(--font-size-lg);
            transition: all var(--duration-300) var(--ease-out);
            cursor: pointer;
            z-index: 10;
        }
        
        .toggle-lock {
            position: absolute;
            left: var(--space-4);
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 18px;
            cursor: pointer;
            z-index: 10;
            transition: all var(--duration-300) var(--ease-out);
            transform-style: preserve-3d;
            perspective: 1000px;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 4px;
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
        }

        /* Right-align simple toggle on login page to match register */
        .toggle-lock.right-toggle {
            left: auto;
            right: 12px;
            width: 36px;
            height: 36px;
            background: transparent;
            border: none;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .toggle-lock.right-toggle i {
            font-size: 18px;
            color: var(--text-muted);
        }
        
        .toggle-lock.right-toggle:hover i {
            color: var(--text-primary);
        }
        
        .elegant-lock-btn {
            width: 32px !important;
            height: 32px !important;
            background: linear-gradient(135deg, #6366f1, #8b5cf6) !important;
            border-radius: 8px !important;
            border: 1px solid rgba(255, 255, 255, 0.2) !important;
            box-shadow: 0 2px 8px rgba(99, 102, 241, 0.2) !important;
            transition: all 0.3s ease !important;
        }
        
        .lock-container {
            position: relative;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .lock-body {
            position: relative;
            width: 16px;
            height: 16px;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 3px;
            transition: all 0.3s ease;
        }
        
        .lock-shackle {
            position: absolute;
            top: -4px;
            left: 50%;
            transform: translateX(-50%);
            width: 8px;
            height: 6px;
            border: 2px solid rgba(255, 255, 255, 0.9);
            border-bottom: none;
            border-radius: 8px 8px 0 0;
            transition: all 0.3s ease;
        }
        
        .lock-keyhole {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 3px;
            height: 3px;
            background: #6366f1;
            border-radius: 50%;
            transition: all 0.3s ease;
        }
        
        .lock-glow {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 24px;
            height: 24px;
            background: radial-gradient(circle, rgba(99, 102, 241, 0.3) 0%, transparent 70%);
            border-radius: 50%;
            opacity: 0;
            transition: all 0.3s ease;
        }
        
        .elegant-lock-btn:hover {
            transform: translateY(-50%) scale(1.05) !important;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.4) !important;
        }
        
        .elegant-lock-btn:hover .lock-body {
            background: rgba(255, 255, 255, 1);
            transform: scale(1.1);
        }
        
        .elegant-lock-btn:hover .lock-shackle {
            border-color: rgba(255, 255, 255, 1);
            transform: translateX(-50%) scale(1.1);
        }
        
        .elegant-lock-btn:hover .lock-keyhole {
            background: #4f46e5;
            transform: translate(-50%, -50%) scale(1.2);
        }
        
        .elegant-lock-btn:hover .lock-glow {
            opacity: 1;
            animation: gentlePulse 1.5s ease-in-out infinite;
        }
        
        .elegant-lock-btn.unlocked {
            background: linear-gradient(135deg, #10b981, #059669) !important;
            animation: unlockAnimation 0.6s ease-out !important;
        }
        
        .elegant-lock-btn.unlocked .lock-shackle {
            transform: translateX(-50%) rotate(25deg) scale(1.1) !important;
            border-color: rgba(255, 255, 255, 1) !important;
            animation: shackleUnlock 0.5s ease-out !important;
        }
        
        .elegant-lock-btn.unlocked .lock-keyhole {
            background: #10b981 !important;
            transform: translate(-50%, -50%) scale(1.3) !important;
            animation: keyholeGlow 0.4s ease-out !important;
        }
        
        .elegant-lock-btn.unlocked .lock-body {
            background: rgba(255, 255, 255, 1) !important;
            transform: scale(1.05) !important;
        }
        
        @keyframes unlockAnimation {
            0% {
                background: linear-gradient(135deg, #6366f1, #8b5cf6) !important;
                transform: translateY(-50%) scale(1);
            }
            50% {
                transform: translateY(-50%) scale(1.1);
            }
            100% {
                background: linear-gradient(135deg, #10b981, #059669) !important;
                transform: translateY(-50%) scale(1.05);
            }
        }
        
        @keyframes shackleUnlock {
            0% {
                transform: translateX(-50%) rotate(0deg) scale(1);
            }
            100% {
                transform: translateX(-50%) rotate(25deg) scale(1.1);
            }
        }
        
        @keyframes keyholeGlow {
            0% {
                background: #6366f1;
                transform: translate(-50%, -50%) scale(1);
            }
            100% {
                background: #10b981;
                transform: translate(-50%, -50%) scale(1.3);
            }
        }
        
        @keyframes gentlePulse {
            0%, 100% { 
                transform: translate(-50%, -50%) scale(1);
                opacity: 0.3;
            }
            50% { 
                transform: translate(-50%, -50%) scale(1.1);
                opacity: 0.6;
            }
        }
        
        .toggle-lock:hover {
            color: var(--primary);
            transform: translateY(-50%) scale(1.1) rotateY(10deg);
        }
        
        .toggle-lock.glow {
            color: #3b82f6;
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.1), rgba(59, 130, 246, 0.2));
            box-shadow: 
                0 0 15px rgba(59, 130, 246, 0.3),
                0 0 30px rgba(59, 130, 246, 0.2),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            animation: lockGlow 2s ease-in-out infinite alternate;
        }
        
        .toggle-lock.unlocked {
            color: #10b981;
            transform: translateY(-50%) scale(1.1) rotateY(-10deg);
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(16, 185, 129, 0.2));
            box-shadow: 
                0 0 15px rgba(16, 185, 129, 0.3),
                0 0 30px rgba(16, 185, 129, 0.2),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            animation: lockUnlock 0.6s ease-out;
        }
        
        @keyframes lockGlow {
            0% {
                box-shadow: 
                    0 0 15px rgba(59, 130, 246, 0.3),
                    0 0 30px rgba(59, 130, 246, 0.2),
                    inset 0 1px 0 rgba(255, 255, 255, 0.1);
                transform: translateY(-50%) scale(1);
            }
            100% {
                box-shadow: 
                    0 0 25px rgba(59, 130, 246, 0.4),
                    0 0 40px rgba(59, 130, 246, 0.3),
                    inset 0 1px 0 rgba(255, 255, 255, 0.2);
                transform: translateY(-50%) scale(1.05);
            }
        }
        
        @keyframes lockUnlock {
            0% {
                transform: translateY(-50%) scale(1) rotateY(0deg);
            }
            50% {
                transform: translateY(-50%) scale(1.2) rotateY(-15deg);
            }
            100% {
                transform: translateY(-50%) scale(1.1) rotateY(-10deg);
            }
        }
        
        .form-input:focus + .input-icon {
            color: var(--primary);
        }
        
        .input-with-icon {
            padding-left: calc(var(--space-4) + 32px);
            padding-right: var(--space-4);
        }
        
        /* Password inputs need space on right for toggle, NOT left icon */
        .password-group .form-input {
            padding-left: var(--space-4) !important;
            padding-right: calc(var(--space-4) + 48px) !important;
        }

        .toggle-password {
            position: absolute;
            right: var(--space-4);
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--text-muted);
            font-size: var(--font-size-lg);
            background: transparent;
            border: none;
            padding: var(--space-2);
            line-height: 1;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: var(--radius-md);
            transition: all var(--duration-200) var(--ease-out);
        }
        
        .toggle-password:hover { 
            color: var(--text-primary);
            background: var(--bg-glass);
        }
        
        .form-actions {
            margin-bottom: var(--space-6);
        }
        
        .btn-login {
            width: 100%;
            background: var(--gradient-primary);
            color: white;
            padding: var(--space-4);
            border: none;
            border-radius: var(--radius-lg);
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-medium);
            cursor: pointer;
            transition: all var(--duration-200) var(--ease-out);
            transform-style: preserve-3d;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-2);
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-xl);
        }
        
        .btn-login:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .login-links {
            text-align: center;
            margin-bottom: var(--space-6);
        }
        
        .login-links a {
            color: var(--primary);
            text-decoration: none;
            font-size: var(--font-size-sm);
            transition: color var(--duration-200) var(--ease-out);
        }
        
        .login-links a:hover {
            color: var(--primary-light);
        }
        
        .divider {
            display: flex;
            align-items: center;
            margin: var(--space-6) 0;
            color: var(--text-muted);
            font-size: var(--font-size-sm);
        }
        
        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: var(--border);
        }
        
        .divider span {
            padding: 0 var(--space-4);
        }
        
        .social-login {
            display: flex;
            gap: var(--space-4);
            margin-bottom: var(--space-6);
        }
        
        .btn-social {
            flex: 1;
            background: var(--bg-glass);
            color: var(--text-primary);
            padding: var(--space-3);
            border: 1px solid var(--border);
            border-radius: var(--radius-lg);
            text-decoration: none;
            font-size: var(--font-size-sm);
            font-weight: var(--font-weight-medium);
            transition: all var(--duration-200) var(--ease-out);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-2);
        }
        
        .btn-social:hover {
            background: var(--bg-glass-hover);
            border-color: var(--border-hover);
            transform: translateY(-2px);
        }
        
        .register-link {
            text-align: center;
            padding-top: var(--space-6);
            border-top: 1px solid var(--border);
        }
        
        .register-link p {
            color: var(--text-secondary);
            margin-bottom: var(--space-4);
        }
        
        .btn-register {
            background: var(--gradient-accent);
            color: white;
            padding: var(--space-3) var(--space-6);
            border-radius: var(--radius-lg);
            text-decoration: none;
            font-size: var(--font-size-base);
            font-weight: var(--font-weight-medium);
            transition: all var(--duration-200) var(--ease-out);
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .error-message {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid var(--error);
            color: var(--error);
            padding: var(--space-4);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-6);
            text-align: center;
            display: flex;
            align-items: center;
            gap: var(--space-2);
            justify-content: center;
        }
        
        .success-message {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid var(--success);
            color: var(--success);
            padding: var(--space-4);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-6);
            text-align: center;
            display: flex;
            align-items: center;
            gap: var(--space-2);
            justify-content: center;
        }
        
        .loading {
            position: relative;
            pointer-events: none;
        }
        
        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            margin: -10px 0 0 -10px;
            border: 2px solid transparent;
            border-top: 2px solid currentColor;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }
        
        /* Responsive Design */
        @media (max-width: 768px) {
            .login-card {
                padding: var(--space-8);
            }
            
            .social-login {
                flex-direction: column;
            }
        }
        
        @media (max-width: 480px) {
            .login-card {
                padding: var(--space-6);
            }
            
            .login-icon {
                width: 80px;
                height: 80px;
                font-size: var(--font-size-3xl);
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <div class="animated-bg">
        <div class="floating-shapes">
            <div class="shape shape-1"></div>
            <div class="shape shape-2"></div>
            <div class="shape shape-3"></div>
        </div>
    </div>

    <!-- Login Container -->
    <div class="login-container">
        <div class="login-card" data-aos="fade-up">
            <div class="login-header">
                <div class="login-icon">
                    <i class="fas fa-sign-in-alt"></i>
                </div>
                
                <h1 class="login-title">
                    <span class="text-gradient">Welcome Back</span>
                </h1>
                
                <p class="login-subtitle">
                    Sign in to your AI MCQ Generator account
                </p>
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <?php echo htmlspecialchars($error); ?>
    </div>
    <?php endif; ?>
    
            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <form class="login-form" method="POST" id="loginForm">
                        <div class="form-group">
                    <label for="email" class="form-label">Email Address</label>
                    <div class="input-group">
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                            class="form-input input-with-icon" 
                                placeholder="Enter your email"
                            value="<?php echo htmlspecialchars($email); ?>"
                                required
                            >
                        <i class="fas fa-envelope input-icon"></i>
                    </div>
                        </div>

                        <div class="form-group">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group password-group">
                        <button type="button" class="toggle-lock right-toggle" aria-pressed="false" aria-label="Show password" title="Click to show/hide password">
                            <i class="fas fa-eye"></i>
                        </button>

                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input" 
                            placeholder="Enter your password"
                            aria-describedby="password-hint"
                            required
                        >
                    </div>
                    <small id="password-hint" class="form-hint">Your password is secure and encrypted</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-login" id="loginBtn">
                            <i class="fas fa-sign-in-alt"></i>
                            Sign In
                        </button>
                </div>
                    </form>

            <div class="login-links">
                <a href="forgot_password.php">Forgot your password?</a>
                    </div>

            <div class="divider">
                <span>or continue with</span>
                    </div>

            <div class="social-login">
                <a href="#" class="btn-social">
                    <i class="fab fa-google"></i>
                    Google
                </a>
                
            </div>

            <div class="register-link">
                <p>Don't have an account?</p>
                <a href="register.php" class="btn-register">
                    <i class="fas fa-user-plus"></i>
                    Create Account
                </a>
            </div>
        </div>
    </div>

    <!-- AI Notification -->
    <div class="ai-notification" id="aiNotification">
        <i class="fas fa-robot"></i>
        <span>AI is ready to help you create amazing questions!</span>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            initializeForm();
            initializeAnimations();
            initializeAINotification();
            initializePasswordToggle();
        });

        function initializePasswordToggle() {
            const toggleBtns = document.querySelectorAll('.toggle-password');
            
            toggleBtns.forEach(button => {
                button.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    // Find the password input field
                    const inputGroup = this.closest('.input-group');
                    const input = inputGroup.querySelector('input[type="password"], input[type="text"]');
                    
                    if (!input) return;
                    
                    // Toggle password visibility
                    if (input.type === 'password') {
                        input.type = 'text';
                        this.innerHTML = '<i class="fas fa-eye"></i>';
                        this.classList.add('active');
                        this.setAttribute('aria-pressed', 'true');
                        this.setAttribute('aria-label', 'Hide password');
                    } else {
                        input.type = 'password';
                        this.innerHTML = '<i class="fas fa-eye-slash"></i>';
                        this.classList.remove('active');
                        this.setAttribute('aria-pressed', 'false');
                        this.setAttribute('aria-label', 'Show password');
                    }
                    
                    // Focus back to input after toggle
                    input.focus();
                });
            });
        }

        function initializeForm() {
            const form = document.getElementById('loginForm');
            const loginBtn = document.getElementById('loginBtn');
                
                form.addEventListener('submit', function(e) {
                    // Show loading state
                loginBtn.classList.add('loading');
                loginBtn.innerHTML = '<i class="fas fa-circle-notch fa-spin"></i> Signing In...';
                loginBtn.disabled = true;
                
                // Re-enable after 10 seconds as fallback
                setTimeout(() => {
                    loginBtn.classList.remove('loading');
                    loginBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Sign In';
                    loginBtn.disabled = false;
                }, 10000);
            });
            
            // Add focus effects to inputs
            const inputs = document.querySelectorAll('.form-input');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('focused');
                });
                
                input.addEventListener('blur', function() {
                        this.parentElement.classList.remove('focused');
                });
            });
        }

        // Additional password toggle styles
        document.head.insertAdjacentHTML('beforeend', `
            <style>
                .toggle-password.active {
                    color: var(--primary);
                    background: var(--bg-glass);
                }
                
                .password-input {
                    padding-right: 40px !important;
                }
            </style>
        `);

        function initializeAnimations() {
            // Add entrance animations
            const animatedElements = document.querySelectorAll('[data-aos]');
            
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0)';
                    }
                });
            });
            
            animatedElements.forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(30px)';
                el.style.transition = 'all 0.6s ease-out';
                observer.observe(el);
            });
        }

        function initializeAINotification() {
            // Show AI notification after a delay
            setTimeout(() => {
                const notification = document.getElementById('aiNotification');
                if (notification) {
                    notification.classList.add('show');
                    setTimeout(() => {
                        notification.classList.remove('show');
                    }, 5000);
                }
            }, 2000);
        }

        // Parallax effect for floating shapes
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const shapes = document.querySelectorAll('.shape');
            
            shapes.forEach((shape, index) => {
                const speed = (index + 1) * 0.5;
                shape.style.transform = `translateY(${scrolled * speed}px) rotate(${scrolled * 0.1}deg)`;
            });
        });

        // Enhanced input interactions
        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('input', function() {
                if (this.value.length > 0) {
                    this.classList.add('has-value');
                } else {
                    this.classList.remove('has-value');
                }
            });
        });
    </script>
    
    <!-- Created by attribution -->
    <div class="created-by">Created by: S3P</div>
    
    <style>
        .created-by {
            position: fixed;
            bottom: 10px;
            right: 20px;
            font-size: 14px;
            color: #ccc;
            font-family: Arial, sans-serif;
            opacity: 0.8;
            z-index: 1000;
        }
    </style>

    <!-- Required scripts -->
    <script src="js/animated-icon.js?v=20250101"></script>
    <script src="js/lock-toggle.js?v=20251023"></script>
    <script src="js/password-reveal.js?v=20251023"></script>

    <script>
        // Page init - all modules initialize themselves on DOMContentLoaded
        document.addEventListener('DOMContentLoaded', function() {
            // Ensure legacy right-side toggles still work (lock-toggle.js handles this)
            if (typeof initializePasswordToggle === 'function') {
                try { initializePasswordToggle(); } catch (e) { /* ignore */ }
            }
        });
    </script>
</body>
</html>
