<?php
require_once __DIR__ . '/includes/session.php';
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: dashboard.php");
    exit;
}

require_once "includes/config.php";

$error = "";
$success = "";

// Get error/success messages from session
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <link href="css/animated-components.css?v=20250101" rel="stylesheet">
    <style>
        .registration-form {
            max-width: 600px;
            margin: 0 auto;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }

        .password-requirements {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-top: 0.5rem;
            padding: 0.75rem;
            background: rgba(var(--accent-rgb), 0.1);
            border-radius: 8px;
        }

        .password-requirements ul {
            margin: 0.5rem 0 0 0;
            padding-left: 1.5rem;
        }

        .password-requirements li {
            margin: 0.25rem 0;
        }

        .select-wrapper {
            position: relative;
        }

        .select-wrapper select {
            appearance: none;
            cursor: pointer;
            padding-right: 2.5rem;
        }

        .select-wrapper::after {
            content: '\f107';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            color: var(--text-secondary);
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

    <!-- Navigation -->
    <nav class="nav-bar" role="navigation">
        <div class="nav-content">
            <div class="brand">
                <div class="logo">
                    <i class="fas fa-brain"></i>
                </div>
                <div class="brand-text">
                    <span class="brand-title">AI MCQ</span>
                    <span class="brand-subtitle">Generator</span>
                </div>
            </div>
            
            <div class="nav-actions">
                <a href="index.php" class="btn btn-glass btn-sm">
                    <i class="fas fa-home"></i>
                    Home
                </a>
                <a href="login.php" class="btn btn-3d btn-primary btn-sm">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In
                </a>
            </div>
        </div>
    </nav>

    <!-- Registration Form Section -->
    <main class="auth-section">
        <div class="container">
            <div class="auth-card registration-form">
                <div class="auth-header">
                    <div class="auth-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h1 class="auth-title">Create Account</h1>
                    <p class="auth-subtitle">Join AI MCQ Generator and start creating intelligent questions</p>
                </div>
                <div class="alert alert-info" role="note" style="margin-top:-8px;">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        <strong>Important:</strong> Please remember your Full Name and your Pet Name. You may be asked for these to securely restore your password.
                    </div>
                </div>

                <?php if(!empty($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i>
                    <div><?php echo $error; ?></div>
                </div>
                <?php endif; ?>

                <?php if(!empty($success)): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i>
                    <div><?php echo $success; ?></div>
                </div>
                <?php endif; ?>

                <form action="includes/register_process.php" method="post" class="auth-form">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="firstName" class="form-label">
                                <i class="fas fa-user"></i>
                                First Name
                            </label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="firstName" 
                                name="firstName" 
                                placeholder="Enter your first name"
                                required
                                autocomplete="given-name"
                            >
                        </div>

                        <div class="form-group">
                            <label for="lastName" class="form-label">
                                <i class="fas fa-user"></i>
                                Last Name
                            </label>
                            <input 
                                type="text" 
                                class="form-control" 
                                id="lastName" 
                                name="lastName" 
                                placeholder="Enter your last name"
                                required
                                autocomplete="family-name"
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="petName" class="form-label">
                            <i class="fas fa-paw"></i>
                            Pet Name
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="petName" 
                            name="petName" 
                            placeholder="Enter your pet name"
                            required
                            autocomplete="off"
                        >
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">
                            <i class="fas fa-envelope"></i>
                            Email Address
                        </label>
                        <input 
                            type="email" 
                            class="form-control" 
                            id="email" 
                            name="email" 
                            placeholder="your.email@example.com"
                            required
                            autocomplete="email"
                        >
                    </div>

                    <div class="form-group">
                        <label for="institution" class="form-label">
                            <i class="fas fa-building"></i>
                            Institution / Organization
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="institution" 
                            name="institution" 
                            placeholder="Your school, college, or organization"
                            required
                            autocomplete="organization"
                        >
                    </div>

                    <div class="form-group">
                        <label for="role" class="form-label">
                            <i class="fas fa-user-tag"></i>
                            Role
                        </label>
                        <div class="select-wrapper">
                            <select 
                                class="form-control" 
                                id="role" 
                                name="role" 
                                required
                            >
                                <option value="">Select your role</option>
                                <option value="teacher">Teacher</option>
                                <option value="student">Student</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password" class="form-label">
                            <i class="fas fa-lock"></i>
                            Password
                        </label>
                        <div class="input-group password-group">
                            <input 
                                type="password" 
                                class="form-control form-input password-input" 
                                id="password" 
                                name="password" 
                                placeholder="Create a strong password"
                                required
                                autocomplete="new-password"
                                minlength="8"
                            >
                            <button type="button" class="toggle-lock right-toggle" aria-pressed="false" aria-label="Show password" title="Click to show/hide password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                        <div class="password-requirements">
                            <strong>Password must contain:</strong>
                            <ul>
                                <li>At least 8 characters</li>
                                <li>Use upper & lower case letters</li>
                                <li>Include numbers or a special character</li>
                            </ul>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password" class="form-label">
                            <i class="fas fa-lock"></i>
                            Confirm Password
                        </label>
                        <div class="input-group password-group">
                            <input 
                                type="password" 
                                class="form-control form-input password-input" 
                                id="confirm_password" 
                                name="confirm_password" 
                                placeholder="Re-enter your password"
                                required
                                autocomplete="new-password"
                                minlength="8"
                            >
                            <button type="button" class="toggle-lock right-toggle" aria-pressed="false" aria-label="Show password" title="Click to show/hide password">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-3d btn-primary btn-lg btn-wide">
                        <i class="fas fa-user-plus"></i>
                        Create Account
                    </button>

                    <div class="auth-footer">
                        <p>Already have an account? <a href="login.php" class="text-accent">Sign In</a></p>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script src="js/lock-toggle.js?v=20251023"></script>
    <script src="js/password-reveal.js?v=20251023"></script>
    <script src="js/animated-icon.js?v=20250101"></script>
    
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
</body>
</html>
