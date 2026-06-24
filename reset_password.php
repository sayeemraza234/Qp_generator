<?php
require_once __DIR__ . '/includes/session.php';
require_once "includes/config.php";

// Check if name+pet verification passed
if (!isset($_SESSION['reset_email']) || !isset($_SESSION['name_pet_verified']) || $_SESSION['name_pet_verified'] !== true) {
    $_SESSION['error'] = "Invalid access. Please verify your details first.";
    header("location: forgot_password.php");
    exit;
}

$error = "";
$success = "";

// Check for messages
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

$email = $_SESSION['reset_email'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <link href="css/animated-components.css?v=20250101" rel="stylesheet">
    <style>
        .reset-container {
            min-height: 100vh;
            background: var(--bg-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: var(--space-4);
        }
        
        .reset-card {
            background: var(--bg-glass);
            border-radius: var(--radius-2xl);
            padding: var(--space-12);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: var(--shadow-2xl);
            max-width: 550px;
            width: 100%;
            position: relative;
            overflow: hidden;
        }
        
        .reset-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #10b981, #06b6d4, #3b82f6);
            background-size: 200% 100%;
            animation: gradientShift 3s ease infinite;
        }
        
        @keyframes gradientShift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        .reset-header {
            text-align: center;
            margin-bottom: var(--space-8);
        }
        
        .reset-icon {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #10b981, #06b6d4);
            border-radius: var(--radius-2xl);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            margin: 0 auto var(--space-6);
            animation: bounce 2s ease-in-out infinite;
            box-shadow: 0 10px 40px rgba(16, 185, 129, 0.3);
        }
        
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
        
        .reset-title {
            font-size: var(--font-size-3xl);
            font-weight: var(--font-weight-bold);
            margin-bottom: var(--space-2);
            color: var(--text-primary);
        }
        
        .reset-subtitle {
            color: var(--text-secondary);
            font-size: var(--font-size-base);
            line-height: 1.6;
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
        
        .input-group {
            position: relative;
        }
        
        .form-input {
            width: 100%;
            padding: var(--space-4) calc(var(--space-4) + 40px) var(--space-4) var(--space-4);
            background: var(--bg-tertiary);
            border: 2px solid var(--border);
            border-radius: var(--radius-lg);
            color: var(--text-primary);
            font-size: var(--font-size-base);
            transition: all var(--duration-300) var(--ease-out);
        }
        
        .form-input:focus {
            outline: none;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
            background: var(--bg-quaternary);
        }
        
        .toggle-password {
            position: absolute;
            right: var(--space-4);
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: var(--font-size-lg);
            cursor: pointer;
            transition: color var(--duration-200) var(--ease-out);
        }
        
        .toggle-password:hover {
            color: var(--text-primary);
        }
        
        .password-strength {
            margin-top: var(--space-3);
        }
        
        .strength-bar {
            height: 6px;
            background: var(--bg-tertiary);
            border-radius: var(--radius-full);
            overflow: hidden;
            margin-bottom: var(--space-2);
        }
        
        .strength-fill {
            height: 100%;
            width: 0%;
            transition: all var(--duration-300) var(--ease-out);
            border-radius: var(--radius-full);
        }
        
        .strength-fill.weak {
            width: 33%;
            background: #ef4444;
        }
        
        .strength-fill.medium {
            width: 66%;
            background: #f59e0b;
        }
        
        .strength-fill.strong {
            width: 100%;
            background: #10b981;
        }
        
        .strength-text {
            font-size: var(--font-size-xs);
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: var(--space-2);
        }
        
        .strength-text.weak {
            color: #ef4444;
        }
        
        .strength-text.medium {
            color: #f59e0b;
        }
        
        .strength-text.strong {
            color: #10b981;
        }
        
        .password-requirements {
            margin-top: var(--space-3);
            padding: var(--space-3);
            background: rgba(59, 130, 246, 0.05);
            border: 1px solid rgba(59, 130, 246, 0.2);
            border-radius: var(--radius-lg);
            font-size: var(--font-size-xs);
        }
        
        .requirement {
            display: flex;
            align-items: center;
            gap: var(--space-2);
            color: var(--text-secondary);
            margin-bottom: var(--space-1);
        }
        
        .requirement:last-child {
            margin-bottom: 0;
        }
        
        .requirement.met {
            color: #10b981;
        }
        
        .requirement i {
            font-size: 0.75rem;
        }
        
        .btn-reset {
            width: 100%;
            background: linear-gradient(135deg, #10b981, #06b6d4);
            color: white;
            padding: var(--space-4);
            border: none;
            border-radius: var(--radius-lg);
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-medium);
            cursor: pointer;
            transition: all var(--duration-200) var(--ease-out);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: var(--space-2);
            position: relative;
            overflow: hidden;
        }
        
        .btn-reset::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }
        
        .btn-reset:hover::before {
            left: 100%;
        }
        
        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.4);
        }
        
        .btn-reset:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .error-message {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid var(--error);
            color: var(--error);
            padding: var(--space-4);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-6);
            display: flex;
            align-items: center;
            gap: var(--space-2);
            animation: slideIn 0.3s ease;
        }
        
        .success-message {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid var(--success);
            color: var(--success);
            padding: var(--space-4);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-6);
            display: flex;
            align-items: center;
            gap: var(--space-2);
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .spinner {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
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

    <!-- Reset Password Container -->
    <div class="reset-container">
        <div class="reset-card">
            <div class="reset-header">
                <div class="reset-icon">
                    <i class="fas fa-lock"></i>
                </div>
                
                <h1 class="reset-title">
                    <span class="text-gradient">Reset Password</span>
                </h1>
                
                <p class="reset-subtitle">
                    Create a strong new password for your account
                </p>
            </div>

            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="includes/reset_password_process.php" id="resetForm">
                <div class="form-group">
                    <label for="password" class="form-label">New Password</label>
                    <div class="input-group">
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input" 
                            placeholder="Enter your new password"
                            required
                            minlength="8"
                        >
                        <i class="fas fa-eye toggle-password" id="togglePassword"></i>
                    </div>
                    
                    <div class="password-strength" id="passwordStrength" style="display: none;">
                        <div class="strength-bar">
                            <div class="strength-fill" id="strengthFill"></div>
                        </div>
                        <div class="strength-text" id="strengthText">
                            <i class="fas fa-circle"></i>
                            <span></span>
                        </div>
                    </div>
                    
                    <div class="password-requirements">
                        <div class="requirement" id="req-length">
                            <i class="fas fa-circle"></i>
                            <span>At least 8 characters</span>
                        </div>
                        <div class="requirement" id="req-upper">
                            <i class="fas fa-circle"></i>
                            <span>One uppercase letter</span>
                        </div>
                        <div class="requirement" id="req-lower">
                            <i class="fas fa-circle"></i>
                            <span>One lowercase letter</span>
                        </div>
                        <div class="requirement" id="req-number">
                            <i class="fas fa-circle"></i>
                            <span>One number</span>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="form-input" 
                            placeholder="Re-enter your new password"
                            required
                        >
                        <i class="fas fa-eye toggle-password" id="toggleConfirm"></i>
                    </div>
                </div>

                <button type="submit" class="btn-reset" id="resetBtn">
                    <i class="fas fa-check"></i>
                    <span>Reset Password</span>
                </button>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const passwordInput = document.getElementById('password');
            const confirmInput = document.getElementById('confirm_password');
            const resetBtn = document.getElementById('resetBtn');
            const resetForm = document.getElementById('resetForm');
            const strengthFill = document.getElementById('strengthFill');
            const strengthText = document.getElementById('strengthText');
            const passwordStrength = document.getElementById('passwordStrength');
            
            const togglePassword = document.getElementById('togglePassword');
            const toggleConfirm = document.getElementById('toggleConfirm');
            
            // Password visibility toggle
            togglePassword.addEventListener('click', function() {
                const type = passwordInput.type === 'password' ? 'text' : 'password';
                passwordInput.type = type;
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
            
            toggleConfirm.addEventListener('click', function() {
                const type = confirmInput.type === 'password' ? 'text' : 'password';
                confirmInput.type = type;
                this.classList.toggle('fa-eye');
                this.classList.toggle('fa-eye-slash');
            });
            
            // Password strength checker
            passwordInput.addEventListener('input', function() {
                const password = this.value;
                
                if (password.length === 0) {
                    passwordStrength.style.display = 'none';
                    return;
                }
                
                passwordStrength.style.display = 'block';
                
                // Check requirements
                const hasLength = password.length >= 8;
                const hasUpper = /[A-Z]/.test(password);
                const hasLower = /[a-z]/.test(password);
                const hasNumber = /\d/.test(password);
                
                // Update requirement indicators
                updateRequirement('req-length', hasLength);
                updateRequirement('req-upper', hasUpper);
                updateRequirement('req-lower', hasLower);
                updateRequirement('req-number', hasNumber);
                
                // Calculate strength
                let strength = 0;
                if (hasLength) strength++;
                if (hasUpper) strength++;
                if (hasLower) strength++;
                if (hasNumber) strength++;
                
                // Update strength bar
                strengthFill.className = 'strength-fill';
                strengthText.className = 'strength-text';
                
                if (strength <= 2) {
                    strengthFill.classList.add('weak');
                    strengthText.classList.add('weak');
                    strengthText.querySelector('span').textContent = 'Weak password';
                } else if (strength === 3) {
                    strengthFill.classList.add('medium');
                    strengthText.classList.add('medium');
                    strengthText.querySelector('span').textContent = 'Medium password';
                } else {
                    strengthFill.classList.add('strong');
                    strengthText.classList.add('strong');
                    strengthText.querySelector('span').textContent = 'Strong password';
                }
            });
            
            function updateRequirement(id, met) {
                const req = document.getElementById(id);
                if (met) {
                    req.classList.add('met');
                    req.querySelector('i').className = 'fas fa-check-circle';
                } else {
                    req.classList.remove('met');
                    req.querySelector('i').className = 'fas fa-circle';
                }
            }
            
            // Form validation
            resetForm.addEventListener('submit', function(e) {
                const password = passwordInput.value;
                const confirm = confirmInput.value;
                
                if (password !== confirm) {
                    e.preventDefault();
                    alert('Passwords do not match!');
                    return;
                }
                
                if (password.length < 8) {
                    e.preventDefault();
                    alert('Password must be at least 8 characters long!');
                    return;
                }
                
                // Show loading state
                resetBtn.disabled = true;
                resetBtn.innerHTML = '<i class="fas fa-circle-notch spinner"></i><span>Resetting...</span>';
                
                // Re-enable after 10 seconds as fallback
                setTimeout(() => {
                    resetBtn.disabled = false;
                    resetBtn.innerHTML = '<i class="fas fa-check"></i><span>Reset Password</span>';
                }, 10000);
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
</body>
</html>
