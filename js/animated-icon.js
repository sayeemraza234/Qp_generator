/**
 * Animated Icon Module
 * Provides Lottie-based animated icon with SVG fallback
 * 
 * ACCEPTANCE CRITERIA:
 * - When password input receives focus, animation plays (subtle loop/pulse)
 * - On blur, animation fades to idle state (still visible)
 * - Icons relate to AI/question paper (paper with AI-brain stamp, checkmark + question mark, pencil+AI)
 * - Keyboard accessible and screen-reader friendly
 * - Respects prefers-reduced-motion preference
 * - Fallback to inline SVG if Lottie fails or unavailable
 * 
 * USAGE:
 *   initAnimatedIcon('icon-container-id', 'path/to/animation.json', {
 *       focusAnimation: true,
 *       loop: true,
 *       autoplay: false
 *   });
 */

(function() {
    // Inline SVG fallback - Professional lock icon
    const FALLBACK_SVG = `
    <svg width="18" height="18" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" class="animated-icon-fallback">
        <!-- Lock body -->
        <rect x="6" y="11" width="12" height="9" rx="2" ry="2" fill="none" stroke="currentColor" stroke-width="1.5"/>
        
        <!-- Lock shackle -->
        <path d="M8 11V7a4 4 0 0 1 8 0v4" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
        
        <!-- Keyhole -->
        <circle cx="12" cy="16" r="1" fill="currentColor"/>
        
        <!-- Security dots animation -->
        <circle cx="4" cy="6" r="0.5" fill="currentColor" opacity="0.4">
            <animate attributeName="opacity" values="0.4;0.8;0.4" dur="3s" repeatCount="indefinite"/>
        </circle>
        <circle cx="20" cy="6" r="0.5" fill="currentColor" opacity="0.4">
            <animate attributeName="opacity" values="0.4;0.8;0.4" dur="3s" begin="1s" repeatCount="indefinite"/>
        </circle>
        <circle cx="4" cy="18" r="0.5" fill="currentColor" opacity="0.4">
            <animate attributeName="opacity" values="0.4;0.8;0.4" dur="3s" begin="2s" repeatCount="indefinite"/>
        </circle>
        <circle cx="20" cy="18" r="0.5" fill="currentColor" opacity="0.4">
            <animate attributeName="opacity" values="0.4;0.8;0.4" dur="3s" begin="0.5s" repeatCount="indefinite"/>
        </circle>
        
        <style>
            .animated-icon-fallback {
                color: currentColor;
            }
            
            .animated-icon-fallback.focused {
                filter: drop-shadow(0 0 4px currentColor);
            }
            
            @media (prefers-reduced-motion: reduce) {
                .animated-icon-fallback animate {
                    animation-play-state: paused;
                }
            }
        </style>
    </svg>
    `;

    /**
     * Initialize Lottie animation with lazy loading on focus
     * @param {string} containerId - ID of container element
     * @param {string} jsonPath - Path to Lottie JSON animation
     * @param {object} options - Configuration options
     */
    function initAnimatedIcon(containerId, jsonPath, options = {}) {
        const container = document.getElementById(containerId);
        if (!container) {
            console.warn(`[AnimatedIcon] Container not found: ${containerId}`);
            return;
        }

        const defaults = {
            focusAnimation: true,
            loop: true,
            autoplay: false,
            speed: 1,
            fallbackOnError: true,
            ariaLabel: 'Password protection - AI powered'
        };

        const config = { ...defaults, ...options };
        let animation = null;
        let isAnimationLoaded = false;

        // Set aria attributes
        container.setAttribute('role', 'status');
        container.setAttribute('aria-label', config.ariaLabel);

        // Check if Lottie is available
        const hasLottie = typeof lottie !== 'undefined';

        /**
         * Load and initialize Lottie animation
         */
        function loadLottieAnimation() {
            if (!hasLottie) {
                console.warn('[AnimatedIcon] Lottie library not loaded');
                loadFallbackSVG();
                return;
            }

            if (isAnimationLoaded) return;

            lottie.loadAnimation({
                container: container,
                renderer: 'svg',
                loop: config.loop,
                autoplay: config.autoplay,
                path: jsonPath,
                speed: config.speed,
                onComplete: () => {
                    // Animation complete
                    if (!config.loop) {
                        container.classList.add('animation-complete');
                    }
                },
                onError: () => {
                    console.warn(`[AnimatedIcon] Failed to load animation: ${jsonPath}`);
                    if (config.fallbackOnError) {
                        loadFallbackSVG();
                    }
                }
            }).then(anim => {
                animation = anim;
                isAnimationLoaded = true;
                attachEventListeners(animation);
            }).catch(err => {
                console.error('[AnimatedIcon] Lottie error:', err);
                if (config.fallbackOnError) {
                    loadFallbackSVG();
                }
            });
        }

        /**
         * Load SVG fallback animation
         */
        function loadFallbackSVG() {
            container.innerHTML = FALLBACK_SVG;
            container.classList.add('fallback-active');
            attachSVGEventListeners();
        }

        /**
         * Attach event listeners to Lottie animation
         */
        function attachEventListeners(anim) {
            if (!config.focusAnimation) return;

            // Find associated password input
            const formGroup = container.closest('.form-group') || container.closest('.input-group');
            if (!formGroup) return;

            const passwordInput = formGroup.querySelector('input[type="password"], input[type="text"]');
            if (!passwordInput) return;

            // Play animation on input focus
            passwordInput.addEventListener('focus', () => {
                container.classList.add('focused');
                if (anim && typeof anim.play === 'function') {
                    anim.goToAndPlay(0, true);
                }
            });

            // Pause animation on input blur
            passwordInput.addEventListener('blur', () => {
                container.classList.remove('focused');
                if (anim && typeof anim.pause === 'function') {
                    anim.pause();
                }
            });

            // Sync animation when password visibility toggles
            const toggleBtn = formGroup.querySelector('.toggle-password');
            if (toggleBtn) {
                toggleBtn.addEventListener('click', () => {
                    if (passwordInput === document.activeElement) {
                        if (anim) {
                            anim.goToAndPlay(anim.currentFrame + 5, true);
                        }
                    }
                });
            }
        }

        /**
         * Attach event listeners to SVG fallback
         */
        function attachSVGEventListeners() {
            const formGroup = container.closest('.form-group') || container.closest('.input-group');
            if (!formGroup) return;

            const passwordInput = formGroup.querySelector('input[type="password"], input[type="text"]');
            if (!passwordInput) return;

            const svg = container.querySelector('.animated-icon-fallback');
            if (!svg) return;

            passwordInput.addEventListener('focus', () => {
                svg.classList.add('focused');
            });

            passwordInput.addEventListener('blur', () => {
                svg.classList.remove('focused');
            });
        }

        /**
         * Public API: Play animation
         */
        this.play = function() {
            if (animation && typeof animation.play === 'function') {
                animation.play();
            }
        };

        /**
         * Public API: Pause animation
         */
        this.pause = function() {
            if (animation && typeof animation.pause === 'function') {
                animation.pause();
            }
        };

        /**
         * Public API: Stop animation
         */
        this.stop = function() {
            if (animation && typeof animation.stop === 'function') {
                animation.stop();
            }
        };

        /**
         * Public API: Destroy animation
         */
        this.destroy = function() {
            if (animation && typeof animation.destroy === 'function') {
                animation.destroy();
            }
            container.innerHTML = '';
            isAnimationLoaded = false;
        };

        // Initialize on DOM ready or after a short delay
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                // Lazy load: defer until first interaction
                const triggerLoad = () => {
                    if (!isAnimationLoaded) {
                        loadLottieAnimation();
                    }
                    document.removeEventListener('mousemove', triggerLoad);
                    document.removeEventListener('touchstart', triggerLoad);
                    document.removeEventListener('keydown', triggerLoad);
                };

                document.addEventListener('mousemove', triggerLoad);
                document.addEventListener('touchstart', triggerLoad);
                document.addEventListener('keydown', triggerLoad);

                // Fallback: load after 3 seconds
                setTimeout(() => {
                    if (!isAnimationLoaded) {
                        loadLottieAnimation();
                    }
                }, 3000);
            });
        } else {
            // Lazy load: defer until first interaction
            const triggerLoad = () => {
                if (!isAnimationLoaded) {
                    loadLottieAnimation();
                }
                document.removeEventListener('mousemove', triggerLoad);
                document.removeEventListener('touchstart', triggerLoad);
                document.removeEventListener('keydown', triggerLoad);
            };

            document.addEventListener('mousemove', triggerLoad);
            document.addEventListener('touchstart', triggerLoad);
            document.addEventListener('keydown', triggerLoad);

            // Fallback: load after 3 seconds
            setTimeout(() => {
                if (!isAnimationLoaded) {
                    loadLottieAnimation();
                }
            }, 3000);
        }

        return this;
    }

    // Export to global scope
    window.initAnimatedIcon = initAnimatedIcon;
    
    /**
     * Inject an animated brand logo into the top-left navigation .logo element.
     * The SVG is local and uses CSS/SVG animations to avoid external dependencies.
     */
    function initAnimatedBrandLogo() {
        // Respect reduced motion preference
        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // Find all .logo containers across pages
        const containers = Array.from(document.querySelectorAll('.logo'));
        if (!containers.length) return;

        containers.forEach(container => {
            // Avoid double-initialization
            if (container.dataset.animatedBrand === '1') return;
            container.dataset.animatedBrand = '1';

            // Build SVG markup: rotating cube with orbiting symbols and glowing gradient
            const svg = `
        <svg class="brand-anim" width="44" height="44" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
            <defs>
                <linearGradient id="g1" x1="0" x2="1">
                    <stop offset="0%" stop-color="#6EE7B7" />
                    <stop offset="50%" stop-color="#60A5FA" />
                    <stop offset="100%" stop-color="#C084FC" />
                </linearGradient>
                <filter id="glow" x="-50%" y="-50%" width="200%" height="200%">
                    <feGaussianBlur stdDeviation="3.5" result="coloredBlur" />
                    <feMerge>
                        <feMergeNode in="coloredBlur" />
                        <feMergeNode in="SourceGraphic" />
                    </feMerge>
                </filter>
            </defs>

            <!-- base rounded square background -->
            <rect x="4" y="4" rx="10" ry="10" width="56" height="56" fill="#0b1220" opacity="0.85" />

            <!-- rotating cube made of three faces -->
            <g transform="translate(32,32)" class="cube-group">
                <g class="cube" transform="rotate(0)">
                    <polygon class="face face-back" points="-8,-10 8,-10 12,0 0,8 -12,0" fill="url(#g1)" opacity="0.95" />
                    <polygon class="face face-left" points="-8,-10 0,8 -12,0" fill="#1E293B" opacity="0.9" />
                    <polygon class="face face-right" points="8,-10 12,0 0,8" fill="#0f172a" opacity="0.9" />
                </g>
            </g>

            <!-- orbiting symbols (question mark, A, Σ) -->
            <g class="orbits">
                <text class="sym q" x="40" y="14">?</text>
                <text class="sym a" x="50" y="36">AI</text>
                <text class="sym s" x="20" y="50">Σ</text>
            </g>

            <!-- subtle halo -->
            <circle class="halo" cx="32" cy="32" r="20" fill="none" stroke="url(#g1)" stroke-opacity="0.18" stroke-width="6" filter="url(#glow)" />
        </svg>
            `;

            // Insert SVG and styles
            container.innerHTML = svg + '<style class="brand-anim-style">' + `
            .brand-anim { display: block; }
            .brand-anim .cube-group { transform-origin: 0 0; }
            .brand-anim .cube { transform-origin: 0 0; }
            .brand-anim .face { transition: opacity 300ms ease; }
            .brand-anim .orbits .sym { font-family: Inter, system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial; font-weight: 700; fill: white; font-size: 9px; opacity: 0.95; }
            .brand-anim .orbits .q { transform-origin: 32px 32px; }
            .brand-anim .orbits .a { transform-origin: 32px 32px; }
            .brand-anim .orbits .s { transform-origin: 32px 32px; }

            /* Animations */
            @keyframes cube-rotate { 0% { transform: rotate(0deg) } 100% { transform: rotate(360deg) } }
            @keyframes orbit-q { 0% { transform: rotate(0deg) } 100% { transform: rotate(360deg) } }
            @keyframes orbit-a { 0% { transform: rotate(120deg) } 100% { transform: rotate(480deg) } }
            @keyframes orbit-s { 0% { transform: rotate(240deg) } 100% { transform: rotate(600deg) } }
            @keyframes halo-pulse { 0% { stroke-opacity: 0.12; transform: scale(0.98); } 50% { stroke-opacity: 0.28; transform: scale(1.06); } 100% { stroke-opacity: 0.12; transform: scale(0.98); } }

            /* fast color cycling for gradient stops (2s) */
            @keyframes gradient-cycle {
                0% { stop-color: #6EE7B7; }
                25% { stop-color: #60A5FA; }
                50% { stop-color: #C084FC; }
                75% { stop-color: #FDE68A; }
                100% { stop-color: #6EE7B7; }
            }

            /* state-change keyframes (2s) for dynamic behavior */
            @keyframes state-pulse { 0% { transform: scale(1); filter: drop-shadow(0 0 0px rgba(124,58,237,0)); } 50% { transform: scale(1.06); filter: drop-shadow(0 0 10px rgba(124,58,237,0.45)); } 100% { transform: scale(1); filter: drop-shadow(0 0 0px rgba(124,58,237,0)); } }
            @keyframes state-rotate { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
            @keyframes state-shift { 0% { transform: translateY(0px); } 50% { transform: translateY(-1px) translateX(1px); } 100% { transform: translateY(0px); } }

            .brand-anim .cube { animation: cube-rotate 8s linear infinite; transform-box: fill-box; }
            .brand-anim .orbits .q { animation: orbit-q 6s linear infinite; transform-origin: 32px 32px; }
            .brand-anim .orbits .a { animation: orbit-a 8s linear infinite; transform-origin: 32px 32px; }
            .brand-anim .orbits .s { animation: orbit-s 10s linear infinite; transform-origin: 32px 32px; }
            .brand-anim .halo { transform-origin: 32px 32px; animation: halo-pulse 4s ease-in-out infinite; filter: url(#glow); }

            /* apply gradient-cycle to gradient stops for quick color morph */
            #g1 stop { animation: gradient-cycle 2s linear infinite; }

            /* default lively state (pulse) */
            .brand-anim { will-change: transform, filter; animation: state-pulse 2s ease-in-out infinite; }
            .brand-anim.state-rotate { animation: state-rotate 2s linear infinite; }
            .brand-anim.state-shift { animation: state-shift 2s ease-in-out infinite; }

            /* Hover glow */
            .logo:hover .brand-anim .halo { stroke-opacity: 0.45; transform: scale(1.08); }

            /* Respect reduced motion */
            @media (prefers-reduced-motion: reduce) {
                .brand-anim .cube, .brand-anim .orbits .q, .brand-anim .orbits .a, .brand-anim .orbits .s, .brand-anim .halo { animation: none !important; }
                .brand-anim { animation: none !important; }
                #g1 stop { animation: none !important; }
            }
            ` + '</style>';

            // Add small entrance effect and interaction
            container.style.transition = 'transform 220ms ease';
            container.addEventListener('mouseenter', () => { container.style.transform = 'scale(1.06)'; });
            container.addEventListener('mouseleave', () => { container.style.transform = 'scale(1)'; });

            // If reduced motion is preferred, do not start state cycling
            if (!prefersReduced) {
                let stateIndex = 0;
                const states = ['state-rotate', 'state-pulse', 'state-shift'];
                const svgEl = container.querySelector('.brand-anim');
                const toggleState = () => {
                    if (!svgEl) return;
                    svgEl.classList.remove(...states);
                    svgEl.classList.add(states[stateIndex % states.length]);
                    stateIndex++;
                };
                // Start immediately and then every 2 seconds
                toggleState();
                const intervalId = setInterval(toggleState, 2000);
                // store interval id so it can be cleared later if needed
                container.dataset.brandStateInterval = String(intervalId);
            }
        });
    }

    // Initialize animated brand logo after DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAnimatedBrandLogo);
    } else {
        initAnimatedBrandLogo();
    }

    // Export for manual control
    window.initAnimatedBrandLogo = initAnimatedBrandLogo;
})();
