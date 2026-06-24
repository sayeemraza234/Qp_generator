/**
 * Modern Dashboard JavaScript with 3D Animations
 * Enhanced user experience with smooth gestures and professional interactions
 */

// Global configuration
const DashboardConfig = {
    animations: {
        enabled: true,
        duration: 300,
        easing: 'cubic-bezier(0.4, 0, 0.2, 1)',
        stagger: 100
    },
    features: {
        realTimeUpdates: true,
        autoSave: true,
        notifications: true,
        particles: true,
        smoothScrolling: true
    },
    performance: {
        throttleDelay: 100,
        debounceDelay: 300,
        maxParticles: 50
    }
};

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Initializing Modern Dashboard...');
    
    initializeDashboard();
    initializeParticleSystem();
    initializeRealTimeFeatures();
    initializeAdvancedAnimations();
    initializeKeyboardShortcuts();
    
    console.log('✅ Dashboard initialized successfully!');
});

/**
 * Main dashboard initialization
 */
function initializeDashboard() {
    // Initialize core components
    initializeNavigation();
    initializeCards();
    initializeButtons();
    initializeFormEnhancements();
    initializeFileUpload();
    
    // Add entrance animations
    addEntranceAnimations();
    
    // Initialize 3D effects
    initialize3DEffects();
    
    // Initialize smooth scrolling
    initializeSmoothScrolling();
}

/**
 * Initialize navigation enhancements
 */
function initializeNavigation() {
    const navbar = document.querySelector('.nav-bar');
    if (!navbar) return;
    
    // Scroll behavior with smooth transitions
    let lastScrollTop = 0;
    let scrollTimeout;
    
    window.addEventListener('scroll', throttle(() => {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        
        // Add scrolled class for styling
        if (scrollTop > 100) {
            navbar.classList.add('scrolled');
        } else {
            navbar.classList.remove('scrolled');
        }
        
        // Hide/show navbar on scroll with smooth transitions
        if (scrollTop > lastScrollTop && scrollTop > 200) {
            navbar.style.transform = 'translateY(-100%)';
        } else {
            navbar.style.transform = 'translateY(0)';
        }
        
        lastScrollTop = scrollTop;
        
        // Clear previous timeout
        clearTimeout(scrollTimeout);
        
        // Show navbar after scrolling stops
        scrollTimeout = setTimeout(() => {
            navbar.style.transform = 'translateY(0)';
        }, 1000);
    }, DashboardConfig.performance.throttleDelay));
    
    // Logo animation with 3D effects
    const logo = navbar.querySelector('.logo');
    if (logo) {
        logo.addEventListener('mouseenter', () => {
            logo.style.transform = 'scale(1.1) rotate3d(1, 1, 0, 15deg)';
            logo.style.boxShadow = '0 0 30px var(--primary-glow)';
        });
        
        logo.addEventListener('mouseleave', () => {
            logo.style.transform = 'scale(1) rotate3d(0, 0, 0, 0deg)';
            logo.style.boxShadow = 'none';
        });
    }
}

/**
 * Initialize card enhancements with 3D effects
 */
function initializeCards() {
    const cards = document.querySelectorAll('.stat-card-3d, .action-card, .feature-card');
    
    cards.forEach((card, index) => {
        // Add entrance animation delay
        card.style.animationDelay = `${index * DashboardConfig.animations.stagger}ms`;
        
        // Add 3D tilt effect
        add3DTiltEffect(card);
        
        // Add hover animations
        addHoverAnimations(card);
        
        // Add click effects
        addClickEffects(card);
    });
}

/**
 * Add 3D tilt effect to cards
 */
function add3DTiltEffect(card) {
    card.addEventListener('mousemove', (e) => {
        if (!DashboardConfig.animations.enabled) return;
    
        const rect = card.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        
        const centerX = rect.width / 2;
        const centerY = rect.height / 2;
        
        const rotateX = (y - centerY) / 15;
        const rotateY = (centerX - x) / 15;
        
        card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateZ(20px)`;
        card.style.boxShadow = `0 20px 40px rgba(0, 0, 0, 0.3)`;
    });
    
    card.addEventListener('mouseleave', () => {
        card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateZ(0px)';
        card.style.boxShadow = '';
    });
}

/**
 * Add hover animations to cards
 */
function addHoverAnimations(card) {
    card.addEventListener('mouseenter', () => {
        if (!DashboardConfig.animations.enabled) return;
        
        card.style.transform = 'translateY(-8px) scale(1.02)';
        card.style.boxShadow = '0 25px 50px rgba(0, 0, 0, 0.25)';
        
        // Add glow effect
        card.style.boxShadow += ', 0 0 30px var(--primary-glow)';
    });
    
    card.addEventListener('mouseleave', () => {
        card.style.transform = 'translateY(0) scale(1)';
        card.style.boxShadow = '';
    });
}

/**
 * Add click effects to cards
 */
function addClickEffects(card) {
    card.addEventListener('mousedown', () => {
        card.style.transform = 'translateY(-4px) scale(0.98)';
    });
    
    card.addEventListener('mouseup', () => {
        card.style.transform = 'translateY(-8px) scale(1.02)';
    });
}

/**
 * Initialize button enhancements
 */
function initializeButtons() {
    const buttons = document.querySelectorAll('.btn, .btn-3d, .btn-glass');
    
    buttons.forEach(button => {
        // Add ripple effect
        addRippleEffect(button);
        
        // Add 3D press effect
        add3DPressEffect(button);
        
        // Add hover animations
        addButtonHoverEffects(button);
    });
}

/**
 * Add ripple effect to buttons
 */
function addRippleEffect(button) {
    // Skip logout button to prevent interference
    if (button.id === 'logoutBtn') return;
    
    button.addEventListener('click', (e) => {
        const ripple = document.createElement('div');
    const rect = button.getBoundingClientRect();
    const size = Math.max(rect.width, rect.height);
    const x = e.clientX - rect.left - size / 2;
    const y = e.clientY - rect.top - size / 2;
    
    ripple.style.cssText = `
        position: absolute;
        width: ${size}px;
        height: ${size}px;
        left: ${x}px;
        top: ${y}px;
        background: rgba(255, 255, 255, 0.3);
        border-radius: 50%;
        transform: scale(0);
            animation: ripple 0.6s linear;
        pointer-events: none;
        z-index: 1;
    `;
    
    if (getComputedStyle(button).position === 'static') {
        button.style.position = 'relative';
    }
        button.style.overflow = 'hidden';
    
    button.appendChild(ripple);
    
        setTimeout(() => ripple.remove(), 600);
    });
}

/**
 * Add 3D press effect to buttons
 */
function add3DPressEffect(button) {
    // Skip logout button to prevent interference
    if (button.id === 'logoutBtn') return;
    
    button.addEventListener('mousedown', () => {
        button.style.transform = 'translateY(2px) scale(0.98)';
    });
    
    button.addEventListener('mouseup', () => {
        button.style.transform = 'translateY(0) scale(1)';
    });
    
    button.addEventListener('mouseleave', () => {
        button.style.transform = 'translateY(0) scale(1)';
    });
}

/**
 * Add hover effects to buttons
 */
function addButtonHoverEffects(button) {
    button.addEventListener('mouseenter', () => {
        button.style.transform = 'translateY(-2px) scale(1.05)';
        button.style.boxShadow = '0 10px 20px rgba(0, 0, 0, 0.2)';
    });
    
    button.addEventListener('mouseleave', () => {
        button.style.transform = 'translateY(0) scale(1)';
        button.style.boxShadow = '';
    });
}

/**
 * Initialize form enhancements
 */
function initializeFormEnhancements() {
    const forms = document.querySelectorAll('form');
    
    forms.forEach(form => {
        // Add floating labels
        addFloatingLabels(form);
        
        // Add input animations
        addInputAnimations(form);
        
        // Add form validation feedback
        addFormValidation(form);
    });
}

/**
 * Add floating labels to form inputs
 */
function addFloatingLabels(form) {
    const inputs = form.querySelectorAll('input, textarea, select');
    
    inputs.forEach(input => {
        const label = input.previousElementSibling;
        if (label && label.tagName === 'LABEL') {
        input.addEventListener('focus', () => {
                label.classList.add('floating');
        });
        
        input.addEventListener('blur', () => {
                if (!input.value) {
                    label.classList.remove('floating');
                }
            });
            
            // Check if input has value on load
        if (input.value) {
            label.classList.add('floating');
            }
        }
    });
}

/**
 * Add animations to form inputs
 */
function addInputAnimations(form) {
    const inputs = form.querySelectorAll('input, textarea, select');
    
    inputs.forEach(input => {
        input.addEventListener('focus', () => {
            input.parentElement.classList.add('focused');
            input.style.transform = 'scale(1.02)';
        });
        
        input.addEventListener('blur', () => {
            input.parentElement.classList.remove('focused');
            input.style.transform = 'scale(1)';
        });
        
        input.addEventListener('input', () => {
            if (input.value.length > 0) {
                input.classList.add('has-value');
    } else {
                input.classList.remove('has-value');
            }
        });
    });
}

/**
 * Add form validation feedback
 */
function addFormValidation(form) {
    form.addEventListener('submit', (e) => {
        const submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.classList.add('loading');
            submitBtn.disabled = true;
            
            // Re-enable after timeout
            setTimeout(() => {
                submitBtn.classList.remove('loading');
                submitBtn.disabled = false;
            }, 10000);
        }
    });
}

/**
 * Initialize file upload enhancements
 */
function initializeFileUpload() {
    const fileInputs = document.querySelectorAll('input[type="file"]');
    
    fileInputs.forEach(input => {
        const dropZone = input.closest('.file-upload-area');
        if (dropZone) {
            // Drag and drop functionality
            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
                dropZone.addEventListener(eventName, preventDefaults);
            });
            
            ['dragenter', 'dragover'].forEach(eventName => {
                dropZone.addEventListener(eventName, () => {
                    dropZone.classList.add('drag-over');
                });
            });
            
            ['dragleave', 'drop'].forEach(eventName => {
                dropZone.addEventListener(eventName, () => {
                    dropZone.classList.remove('drag-over');
                });
            });
            
            dropZone.addEventListener('drop', (e) => {
                if (e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    input.dispatchEvent(new Event('change'));
                }
            });
        }
        
        // File selection feedback
        input.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                const file = e.target.files[0];
                displayFilePreview(file, input);
            }
        });
    });
}

/**
 * Display file preview
 */
function displayFilePreview(file, input) {
    const dropZone = input.closest('.file-upload-area');
    if (!dropZone) return;
    
    const preview = dropZone.querySelector('.file-preview');
    if (preview) {
        const fileName = preview.querySelector('.file-name');
        const fileSize = preview.querySelector('.file-size');
        
        if (fileName) fileName.textContent = file.name;
        if (fileSize) fileSize.textContent = formatFileSize(file.size);
        
        preview.classList.add('show');
        dropZone.classList.add('file-selected');
    }
}

/**
 * Format file size
 */
function formatFileSize(bytes) {
    if (bytes === 0) return '0 Bytes';
    const k = 1024;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

/**
 * Initialize particle system
 */
function initializeParticleSystem() {
    if (!DashboardConfig.features.particles) return;
    
    const canvas = document.createElement('canvas');
    canvas.id = 'particleCanvas';
    canvas.style.cssText = `
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: -1;
        opacity: 0.3;
    `;
    
    document.body.appendChild(canvas);
    
    const ctx = canvas.getContext('2d');
    let particles = [];
    
    function resizeCanvas() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    
    function createParticle() {
        return {
            x: Math.random() * canvas.width,
            y: Math.random() * canvas.height,
            vx: (Math.random() - 0.5) * 0.5,
            vy: (Math.random() - 0.5) * 0.5,
            size: Math.random() * 2 + 1,
            opacity: Math.random() * 0.5 + 0.2
        };
    }
    
    function initParticles() {
        particles = [];
        for (let i = 0; i < DashboardConfig.performance.maxParticles; i++) {
            particles.push(createParticle());
        }
    }
    
    function updateParticles() {
        particles.forEach(particle => {
            particle.x += particle.vx;
            particle.y += particle.vy;
            
            if (particle.x < 0 || particle.x > canvas.width) particle.vx *= -1;
            if (particle.y < 0 || particle.y > canvas.height) particle.vy *= -1;
        });
    }
    
    function drawParticles() {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        
        particles.forEach(particle => {
            ctx.beginPath();
            ctx.arc(particle.x, particle.y, particle.size, 0, Math.PI * 2);
            ctx.fillStyle = `rgba(99, 102, 241, ${particle.opacity})`;
            ctx.fill();
        });
    }
    
    function animate() {
        updateParticles();
        drawParticles();
        requestAnimationFrame(animate);
    }
    
    resizeCanvas();
    initParticles();
    animate();
    
    window.addEventListener('resize', () => {
        resizeCanvas();
        initParticles();
    });
}

/**
 * Initialize real-time features
 */
function initializeRealTimeFeatures() {
    if (!DashboardConfig.features.realTimeUpdates) return;
    
    // Simulate real-time updates
    setInterval(() => {
        updateStats();
    }, 30000); // Update every 30 seconds
}

/**
 * Update dashboard statistics
 */
function updateStats() {
    const statCards = document.querySelectorAll('.stat-card-3d');
    
    statCards.forEach(card => {
        // Add subtle glow effect randomly
        if (Math.random() < 0.1) {
            card.style.boxShadow = '0 0 30px var(--primary-glow)';
    setTimeout(() => {
                card.style.boxShadow = '';
    }, 2000);
        }
    });
}

/**
 * Initialize advanced animations
 */
function initializeAdvancedAnimations() {
    if (!DashboardConfig.animations.enabled) return;
    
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
        el.style.transition = `all ${DashboardConfig.animations.duration}ms ${DashboardConfig.animations.easing}`;
        observer.observe(el);
    });
}

/**
 * Initialize keyboard shortcuts
 */
function initializeKeyboardShortcuts() {
    document.addEventListener('keydown', (e) => {
        // Ctrl/Cmd + K for search
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            // Implement search functionality
            console.log('Search shortcut triggered');
        }
        
        // Escape to close modals
        if (e.key === 'Escape') {
            // Close any open modals
            const modals = document.querySelectorAll('.modal.show');
            modals.forEach(modal => {
                modal.classList.remove('show');
            });
        }
    });
}



/**
 * Initialize smooth scrolling
 */
function initializeSmoothScrolling() {
    if (!DashboardConfig.features.smoothScrolling) return;
    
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

/**
 * Add entrance animations
 */
function addEntranceAnimations() {
    const elements = document.querySelectorAll('.stat-card-3d, .action-card, .feature-card');
    
    elements.forEach((el, index) => {
        el.style.opacity = '0';
        el.style.transform = 'translateY(30px)';
        el.style.transition = `all ${DashboardConfig.animations.duration}ms ${DashboardConfig.animations.easing}`;
        
        setTimeout(() => {
            el.style.opacity = '1';
            el.style.transform = 'translateY(0)';
        }, index * DashboardConfig.animations.stagger);
    });
}

/**
 * Initialize 3D effects
 */
function initialize3DEffects() {
    // Add parallax effect to floating shapes
    window.addEventListener('scroll', throttle(() => {
        const scrolled = window.pageYOffset;
        const shapes = document.querySelectorAll('.shape');
        
        shapes.forEach((shape, index) => {
            const speed = (index + 1) * 0.5;
            shape.style.transform = `translateY(${scrolled * speed}px) rotate(${scrolled * 0.1}deg)`;
        });
    }, DashboardConfig.performance.throttleDelay));
}

/**
 * Utility functions
 */
function throttle(func, limit) {
    let inThrottle;
    return function() {
        const args = arguments;
        const context = this;
        if (!inThrottle) {
            func.apply(context, args);
            inThrottle = true;
            setTimeout(() => inThrottle = false, limit);
        }
    }
}

function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

function preventDefaults(e) {
    e.preventDefault();
    e.stopPropagation();
}

// Add CSS animations
const style = document.createElement('style');
style.textContent = `
    @keyframes ripple {
        to {
            transform: scale(4);
            opacity: 0;
        }
    }
    
    @keyframes float {
        0%, 100% {
            transform: translateY(0px);
        }
        50% {
            transform: translateY(-20px);
        }
    }
    
    @keyframes pulse {
        0%, 100% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.05);
        }
    }
    
    .floating {
        transform: translateY(-20px) scale(0.8);
        color: var(--primary);
    }
    
    .focused {
        border-color: var(--primary);
    }
    
    .has-value {
        border-color: var(--success);
    }
    
    .loading {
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
`;

document.head.appendChild(style);

// Export for global access
window.DashboardConfig = DashboardConfig;