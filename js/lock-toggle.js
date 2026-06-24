(function(){
    'use strict';

    function setIconState(buttonEl, visible){
        // Lightweight variant: swap font-awesome eye / eye-slash icon
        const icon = buttonEl.querySelector('i.fas');
        if(icon){
            if(visible){
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // ARIA updates
        buttonEl.setAttribute('aria-pressed', visible ? 'true' : 'false');
        buttonEl.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
        buttonEl.title = visible ? 'Click to hide password' : 'Click to show password';
    }

    function togglePasswordVisibility(buttonEl){
        // find associated input in same .input-group
        const group = buttonEl.closest('.input-group');
        if(!group) return;
        const input = group.querySelector('input[type="password"], input[type="text"]');
        if(!input) return;

        const isPassword = input.getAttribute('type') === 'password';
        if(isPassword){
            input.setAttribute('type','text');
            setIconState(buttonEl, true);
            // quick highlight
            input.style.boxShadow = '0 0 0 3px rgba(16, 185, 129, 0.06)';
            setTimeout(() => { input.style.boxShadow = ''; }, 600);
        } else {
            input.setAttribute('type','password');
            setIconState(buttonEl, false);
            input.style.boxShadow = '0 0 0 3px rgba(99, 102, 241, 0.06)';
            setTimeout(() => { input.style.boxShadow = ''; }, 600);
        }

        // focus back to input for good UX
        input.focus();
    }

    function onIconKey(event){
        if(event.key === 'Enter' || event.key === ' '){
            event.preventDefault();
            togglePasswordVisibility(event.currentTarget);
        }
    }

    function addHoverEffects(buttonEl){
        buttonEl.addEventListener('mouseenter', function(){
            const lockIcon = buttonEl.querySelector('.lock-icon');
            if(!lockIcon || !lockIcon.classList.contains('unlocked')){
                buttonEl.style.transform = 'translateY(-50%) scale(1.06) rotateY(6deg)';
                buttonEl.style.color = 'var(--primary)';
            }
        });

        buttonEl.addEventListener('mouseleave', function(){
            const lockIcon = buttonEl.querySelector('.lock-icon');
            if(!lockIcon || !lockIcon.classList.contains('unlocked')){
                buttonEl.style.transform = 'translateY(-50%) scale(1)';
                buttonEl.style.color = '';
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function(){
        // Initialize all known lock buttons (both modern .toggle-lock and legacy .elegant-lock-btn)
        const buttons = document.querySelectorAll('.toggle-lock, .elegant-lock-btn');
        buttons.forEach(buttonEl => {
            // initial state: ensure simple icon is eye (hidden)
            const icon = buttonEl.querySelector('i.fas');
            if(icon){
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
            // set ARIA and title correctly
            buttonEl.setAttribute('aria-pressed', 'false');
            buttonEl.setAttribute('aria-label', 'Show password');
            buttonEl.title = 'Click to show password';
            buttonEl.classList.add('glow');
            addHoverEffects(buttonEl);
        });

        // Use event delegation for clicks so we handle both current and future buttons
        document.addEventListener('click', function(e){
            const btn = e.target.closest('.toggle-lock, .elegant-lock-btn');
            if(!btn) return;
            e.preventDefault();
            e.stopPropagation();
            // small click animation
            btn.style.transform = 'translateY(-50%) scale(0.95)';
            setTimeout(() => { btn.style.transform = ''; }, 150);
            togglePasswordVisibility(btn);
        }, true);

        // Keyboard activation when button focused
        document.addEventListener('keydown', function(e){
            if(e.key !== 'Enter' && e.key !== ' ') return;
            const btn = document.activeElement && document.activeElement.closest ? document.activeElement.closest('.toggle-lock, .elegant-lock-btn') : null;
            if(!btn) return;
            e.preventDefault();
            togglePasswordVisibility(btn);
        });
    });
})();
