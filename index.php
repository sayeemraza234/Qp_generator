<?php
require_once __DIR__ . '/includes/session.php';
if(isset($_SESSION["loggedin"]) && $_SESSION["loggedin"] === true){
    header("location: dashboard.php");
    exit;
}
require_once "includes/config.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI MCQ Generator - Next Generation Question Creation</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="css/modern.css?v=20251102" rel="stylesheet">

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
            
            <div class="nav-actions" style="display:flex; gap:10px; align-items:center;">
                <a href="register.php" class="btn btn-3d btn-primary btn-sm">
                    <i class="fas fa-user-plus"></i>
                    Register
                </a>
                <a href="login.php" class="btn btn-glass btn-sm">
                    <i class="fas fa-sign-in-alt"></i>
                    Sign In
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <main class="hero-section">
        <div class="container">
            <div class="hero-content">
                <div class="hero-text">
                    <h1 class="hero-title">
                        <span class="text-gradient">Revolutionize</span> Your
                        <br>Question Creation
                    </h1>
                    <p class="hero-description">
                        Experience the future of education with our AI-powered MCQ generator. 
                        Transform any content into engaging, intelligent questions in seconds.
                    </p>
                    
                    <div class="hero-features">
                        <div class="feature-item">
                            <i class="fas fa-robot text-accent"></i>
                            <span>AI-Powered Generation</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-bolt text-warning"></i>
                            <span>Lightning Fast</span>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-shield-alt text-success"></i>
                            <span>100% Secure</span>
                        </div>
                    </div>

                    <div class="hero-actions">
                        <!-- Primary action kept visually here but links are available in the top-right -->
                        <a href="register.php" class="btn btn-3d btn-primary btn-lg">
                            <i class="fas fa-rocket"></i>
                            Get Started
                        </a>
                    </div>
                </div>
                
                <div class="hero-visual">
                    <div class="floating-card">
                        <div class="card-content">
                            <div class="ai-indicator">
                                <i class="fas fa-brain"></i>
                                <span>AI Active</span>
                            </div>
                            <div class="question-preview">
                                <h4>Sample Question</h4>
                                <p>What is the primary function of mitochondria in eukaryotic cells?</p>
                                <div class="options-preview">
                                    <div class="option">A. Protein synthesis</div>
                                    <div class="option correct">B. Energy production</div>
                                    <div class="option">C. DNA replication</div>
                                    <div class="option">D. Cell division</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Features Section -->
    <section id="features" class="features-section">
        <div class="container">
            <div class="section-header">
                <h2 class="text-gradient">Why Choose AI MCQ Generator?</h2>
                <p>Discover the features that make us the leading choice for educators worldwide</p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card" data-aos="fade-up">
                    <div class="feature-icon">
                        <i class="fas fa-magic"></i>
                    </div>
                    <h3>AI-Powered Generation</h3>
                    <p>Advanced AI algorithms create intelligent, contextually relevant questions from your content.</p>
                    <div class="feature-highlight">
                        <i class="fas fa-check"></i>
                        <span>Uses Google's Gemini AI</span>
                    </div>
                </div>
                
                <div class="feature-card" data-aos="fade-up" data-aos-delay="100">
                    <div class="feature-icon">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <h3>Smart PDF Processing</h3>
                    <p>Upload any PDF and let our AI extract key concepts to generate targeted questions.</p>
                    <div class="feature-highlight">
                        <i class="fas fa-check"></i>
                        <span>OCR & Text Extraction</span>
                    </div>
                </div>
                
                <div class="feature-card" data-aos="fade-up" data-aos-delay="200">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
					<h3>View Analytics</h3>
					<p>Track performance insights, usage stats, and question generation trends in one dashboard.</p>
					<div class="feature-highlight">
						<i class="fas fa-check"></i>
						<span>Real-time Insights</span>
					</div>
                </div>
                
				<!-- Collaborative Learning card removed previously -->
                
                <div class="feature-card" data-aos="fade-up" data-aos-delay="400">
                    <div class="feature-icon">
                        <i class="fas fa-download"></i>
                    </div>
                    <h3>Multiple Export Formats</h3>
                    <p>Export questions in PDF, CSV, or integrate directly with your LMS platform.</p>
                    <div class="feature-highlight">
                        <i class="fas fa-check"></i>
                        <span>LMS Compatible</span>
                    </div>
                </div>
				<!-- Removed Mobile First Design card -->
            </div>
        </div>
    </section>

    

    <!-- Stats Section removed for a cleaner, faster page -->

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-content">
                <h2>Ready to Transform Your Teaching?</h2>
                <p>Join thousands of educators who are already saving time and improving student engagement</p>
                <div class="cta-actions">
                    <!-- Links moved to top-right nav to avoid duplication on page -->
                    <a href="register.php" class="btn btn-3d btn-primary btn-lg">
                        <i class="fas fa-rocket"></i>
                        Register Now
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <div class="logo">
                        <i class="fas fa-brain"></i>
                    </div>
                    <div class="brand-text">
                        <span class="brand-title">AI MCQ Generator</span>
                        <span class="brand-subtitle">Empowering Education with AI</span>
                    </div>
                </div>
                
                <div class="footer-links">
                    <div class="footer-section">
                        <h4>Features</h4>
                        <a href="#features">AI Question Generation</a>
                        <a href="#ai-powered">PDF Processing</a>
                        <a href="#analytics">Analytics Dashboard</a>
                    </div>
                    
                   
                </div>
            </div>
            
            <div class="footer-bottom">
                <div class="footer-tech">
                    <span>Powered by Google Gemini AI</span>
                    <span>•</span>
                    <span>Secure & Reliable</span>
                    <span>•</span>
                    <span>Created by <strong>S3P </strong></span>
                </div>
            </div>
        </div>
    </footer>

    <!-- AI Notification (hidden by default) -->
    <div class="ai-notification" id="aiNotification">
        <i class="fas fa-robot"></i>
        <span>AI is actively generating your questions!</span>
    </div>

    <script>
        // Enhanced animations and interactions
        document.addEventListener('DOMContentLoaded', function() {
            // Initialize animations
            initializeAnimations();
            
            // Initialize floating cards
            initializeFloatingCards();
            
            // Initialize smooth scrolling
            initializeSmoothScrolling();
            
            // Initialize AI notification
            initializeAINotification();
        });
        
        function initializeAINotification() {
            // Show AI notification only once per session and less frequently
            const notification = document.getElementById('aiNotification');
            if (notification) {
                // Check if notification has been shown this session
                if (!sessionStorage.getItem('aiNotificationShown')) {
                    // Random delay between 3-8 seconds
                    const randomDelay = Math.random() * 5000 + 3000;
                    setTimeout(() => {
                        notification.classList.add('show');
                        setTimeout(() => {
                            notification.classList.remove('show');
                        }, 5000); // Display time
                        // Mark as shown for this session
                        sessionStorage.setItem('aiNotificationShown', 'true');
                    }, randomDelay);
                }
            }
        }

        function initializeAnimations() {
            // Add entrance animations with delays
            const animatedElements = document.querySelectorAll('[data-aos]');
            animatedElements.forEach((el, index) => {
                el.style.animationDelay = `${index * 0.1}s`;
                el.classList.add('fade-in');
            });
        }

        function initializeFloatingCards() {
            // Add floating animation to hero visual
            const floatingCard = document.querySelector('.floating-card');
            if (floatingCard) {
                floatingCard.classList.add('float');
            }
        }

        function initializeSmoothScrolling() {
            // Smooth scroll for anchor links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        }

        // AI notification function removed to prevent auto-showing

        // Parallax effect for floating shapes
        window.addEventListener('scroll', function() {
            const scrolled = window.pageYOffset;
            const shapes = document.querySelectorAll('.shape');
            
            shapes.forEach((shape, index) => {
                const speed = (index + 1) * 0.5;
                shape.style.transform = `translateY(${scrolled * speed}px)`;
            });
        });

        // Interactive hover effects
        document.querySelectorAll('.feature-card').forEach(card => {
            card.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-10px) scale(1.02)';
            });
            
            card.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0) scale(1)';
            });
        });

        // Enhanced button interactions
        document.querySelectorAll('.btn-3d').forEach(btn => {
            btn.addEventListener('mousedown', function() {
                this.style.transform = 'translateY(2px)';
            });
            
            btn.addEventListener('mouseup', function() {
                this.style.transform = 'translateY(-2px)';
            });
            
            btn.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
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
<script src="js/animated-icon.js?v=20250101"></script>
