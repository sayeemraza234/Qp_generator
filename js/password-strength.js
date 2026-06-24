/**
 * Password Strength Validator Module
 * Real-time password strength validation with zxcvbn integration
 * 
 * REQUIREMENTS:
 * - Minimum 8 characters
 * - At least 1 uppercase letter
 * - At least 1 lowercase letter
 * - At least 1 number
 * - At least 1 special character
 * - No common passwords (zxcvbn detection)
 * - Colored progress bar and textual strength indicator
 * - Icons and aria descriptions for accessibility
 * 
 * ACCEPTANCE CRITERIA:
 * - Real-time update of checklist with ✅/❌ icons
 * - Strength meter updates as user types
 * - zxcvbn detects common/weak passwords and shows suggestions
 * - All interactive elements keyboard accessible and screen-reader friendly
 * - Graceful fallback if zxcvbn unavailable
 * - Respects prefers-reduced-motion for animations
 * 
 * USAGE:
 *   initPasswordStrength('password-input-id', 'checklist-container-id', 'strength-meter-id');
 */

(function() {
    // Password strength levels
    const STRENGTH_LEVELS = {
        0: { label: 'Very Weak', color: '#ef4444', percentage: 20 },
        1: { label: 'Weak', color: '#f97316', percentage: 40 },
        2: { label: 'Medium', color: '#eab308', percentage: 60 },
        3: { label: 'Strong', color: '#84cc16', percentage: 80 },
        4: { label: 'Very Strong', color: '#22c55e', percentage: 100 }
    };

    // Validation rules with regex patterns
    const VALIDATION_RULES = {
        minLength: {
            regex: /.{8,}/,
            label: 'At least 8 characters',
            icon: '🔐'
        },
        uppercase: {
            regex: /[A-Z]/,
            label: 'At least 1 uppercase letter (A-Z)',
            icon: '🔤'
        },
        lowercase: {
            regex: /[a-z]/,
            label: 'At least 1 lowercase letter (a-z)',
            icon: '📝'
        },
        number: {
            regex: /[0-9]/,
            label: 'At least 1 number (0-9)',
            icon: '🔢'
        },
        special: {
            regex: /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/,
            label: 'At least 1 special character (!@#$%...)',
            icon: '⚡'
        }
    };

    /**
     * Initialize password strength validator
     * @param {string} passwordInputId - ID of password input element
     * @param {string} checklistContainerId - ID of checklist container
     * @param {string} meterContainerId - ID of strength meter container
     * @param {object} options - Configuration options
     */
    function initPasswordStrength(passwordInputId, checklistContainerId, meterContainerId, options = {}) {
        const passwordInput = document.getElementById(passwordInputId);
        const checklistContainer = document.getElementById(checklistContainerId);
        const meterContainer = document.getElementById(meterContainerId);

        if (!passwordInput) {
            console.warn(`[PasswordStrength] Password input not found: ${passwordInputId}`);
            return;
        }

        const config = {
            useZxcvbn: typeof zxcvbn !== 'undefined',
            showChecklist: !!checklistContainer,
            showMeter: !!meterContainer,
            debounceMs: 100,
            ariaLiveRegionId: 'password-strength-live'
        };

        Object.assign(config, options);

        let debounceTimer = null;
        let currentRules = {};
        let currentStrength = 0;

        // Create or get aria-live region for announcements
        let ariaLiveRegion = document.getElementById(config.ariaLiveRegionId);
        if (!ariaLiveRegion) {
            ariaLiveRegion = document.createElement('div');
            ariaLiveRegion.id = config.ariaLiveRegionId;
            ariaLiveRegion.setAttribute('role', 'status');
            ariaLiveRegion.setAttribute('aria-live', 'polite');
            ariaLiveRegion.setAttribute('aria-atomic', 'true');
            ariaLiveRegion.className = 'sr-only'; // Screen reader only
            document.body.appendChild(ariaLiveRegion);
        }

        /**
         * Calculate password strength score
         * Combines regex validation + zxcvbn score
         */
        function calculateStrength(password) {
            // Reset rules
            Object.keys(VALIDATION_RULES).forEach(rule => {
                currentRules[rule] = VALIDATION_RULES[rule].regex.test(password);
            });

            // Count passed rules
            const passedRules = Object.values(currentRules).filter(Boolean).length;
            let score = Math.floor((passedRules / Object.keys(VALIDATION_RULES).length) * 4);

            // Apply zxcvbn penalty if available and password is not empty
            if (config.useZxcvbn && password.length > 0) {
                try {
                    const result = zxcvbn(password);
                    const zxcvbnScore = result.score; // 0-4
                    score = Math.min(score, zxcvbnScore);

                    // Return additional metadata for suggestions
                    return {
                        score: score,
                        feedback: result.feedback,
                        suggestions: result.feedback.suggestions || [],
                        warning: result.feedback.warning || ''
                    };
                } catch (err) {
                    console.warn('[PasswordStrength] zxcvbn error:', err);
                }
            }

            return { score: score, feedback: {}, suggestions: [], warning: '' };
        }

        /**
         * Update checklist UI
         */
        function updateChecklist(password) {
            if (!config.showChecklist || !checklistContainer) return;

            // Clear or create checklist
            if (!checklistContainer.querySelector('[data-checklist-initialized]')) {
                checklistContainer.innerHTML = createChecklistHTML();
                checklistContainer.setAttribute('data-checklist-initialized', 'true');
            }

            const items = checklistContainer.querySelectorAll('.strength-item');
            items.forEach(item => {
                const ruleKey = item.getAttribute('data-rule');
                const isValid = currentRules[ruleKey] || false;
                const icon = item.querySelector('.strength-item-icon');
                const status = item.querySelector('.strength-item-status');

                if (isValid) {
                    item.classList.add('valid');
                    item.classList.remove('invalid');
                    icon.textContent = '✅';
                    status.textContent = 'Passed';
                } else {
                    item.classList.add('invalid');
                    item.classList.remove('valid');
                    icon.textContent = '❌';
                    status.textContent = 'Required';
                }

                // Set aria-label
                item.setAttribute('aria-label', 
                    `${VALIDATION_RULES[ruleKey].label}: ${isValid ? 'passed' : 'required'}`);
            });
        }

        /**
         * Create checklist HTML structure
         */
        function createChecklistHTML() {
            return `
            <div class="strength-checklist" role="list" aria-label="Password requirements">
                ${Object.entries(VALIDATION_RULES).map(([key, rule]) => `
                    <div class="strength-item invalid" data-rule="${key}" role="listitem">
                        <span class="strength-item-icon" aria-hidden="true">❌</span>
                        <span class="strength-item-label">${rule.label}</span>
                        <span class="strength-item-status" aria-hidden="true">Required</span>
                    </div>
                `).join('')}
            </div>
            `;
        }

        /**
         * Update strength meter UI
         */
        function updateMeter(password, strengthData) {
            if (!config.showMeter || !meterContainer) return;

            const score = strengthData.score;
            const level = STRENGTH_LEVELS[score];

            // Create or update meter HTML
            if (!meterContainer.querySelector('[data-meter-initialized]')) {
                meterContainer.innerHTML = `
                    <div class="strength-meter-container">
                        <div class="strength-meter-bar">
                            <div class="strength-meter-fill" role="progressbar" 
                                 aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" 
                                 aria-label="Password strength"></div>
                        </div>
                        <div class="strength-meter-text">
                            <span class="strength-meter-label" role="status">Password strength:</span>
                            <span class="strength-meter-level" id="strength-level-text" aria-live="polite">
                                ${password.length === 0 ? 'Enter a password' : 'Calculating...'}
                            </span>
                        </div>
                        <div class="strength-suggestions" id="strength-suggestions" role="region" aria-label="Password suggestions"></div>
                    </div>
                `;
                meterContainer.setAttribute('data-meter-initialized', 'true');
            }

            const fill = meterContainer.querySelector('.strength-meter-fill');
            const levelText = meterContainer.querySelector('.strength-meter-level');
            const suggestionsContainer = document.getElementById('strength-suggestions');

            if (password.length === 0) {
                fill.style.width = '0%';
                fill.style.backgroundColor = '#d1d5db';
                levelText.textContent = 'Enter a password';
                levelText.className = 'strength-meter-level neutral';
                suggestionsContainer.innerHTML = '';
            } else {
                fill.style.width = `${level.percentage}%`;
                fill.style.backgroundColor = level.color;
                levelText.textContent = level.label;
                levelText.className = `strength-meter-level level-${score}`;

                // Update aria attributes
                fill.setAttribute('aria-valuenow', level.percentage);
                fill.setAttribute('aria-label', `Password strength: ${level.label}`);

                // Show suggestions from zxcvbn if available
                if (strengthData.warning || strengthData.suggestions.length > 0) {
                    let suggestionsHTML = '';
                    if (strengthData.warning) {
                        suggestionsHTML += `<p class="suggestion-warning">⚠️ ${strengthData.warning}</p>`;
                    }
                    if (strengthData.suggestions.length > 0) {
                        suggestionsHTML += '<ul class="suggestions-list">';
                        strengthData.suggestions.forEach(suggestion => {
                            suggestionsHTML += `<li>💡 ${suggestion}</li>`;
                        });
                        suggestionsHTML += '</ul>';
                    }
                    suggestionsContainer.innerHTML = suggestionsHTML;
                } else {
                    suggestionsContainer.innerHTML = '';
                }
            }

            // Announce strength change to screen readers
            ariaLiveRegion.textContent = `Password strength: ${levelText.textContent}`;
        }

        /**
         * Validate common passwords with zxcvbn
         */
        function checkCommonPassword(password) {
            if (!config.useZxcvbn || password.length === 0) return false;

            try {
                const result = zxcvbn(password);
                return result.score === 0 && result.sequence.length === 1;
            } catch (err) {
                return false;
            }
        }

        /**
         * Handle password input event (with debounce)
         */
        function handlePasswordInput(e) {
            const password = e.target.value;

            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                // Calculate strength
                const strengthData = calculateStrength(password);
                currentStrength = strengthData.score;

                // Update UI
                updateChecklist(password);
                updateMeter(password, strengthData);

                // Update input aria-invalid state
                const isWeak = currentStrength < 2 && password.length > 0;
                passwordInput.setAttribute('aria-invalid', isWeak);

                // Emit custom event for external listeners
                const event = new CustomEvent('passwordStrengthChanged', {
                    detail: {
                        password: password,
                        score: currentStrength,
                        rules: currentRules,
                        isValid: currentStrength >= 2
                    }
                });
                passwordInput.dispatchEvent(event);
            }, config.debounceMs);
        }

        /**
         * Validate all rules are passed
         */
        function areAllRulesPassed() {
            return Object.values(currentRules).every(Boolean);
        }

        /**
         * Public API: Get current strength score
         */
        this.getScore = function() {
            return currentStrength;
        };

        /**
         * Public API: Get validation rules status
         */
        this.getRules = function() {
            return { ...currentRules };
        };

        /**
         * Public API: Check if password is valid
         */
        this.isValid = function() {
            return areAllRulesPassed() && currentStrength >= 2;
        };

        /**
         * Public API: Validate external password
         */
        this.validate = function(password) {
            const strengthData = calculateStrength(password);
            return {
                isValid: areAllRulesPassed() && strengthData.score >= 2,
                score: strengthData.score,
                rules: currentRules,
                feedback: strengthData
            };
        };

        // Attach event listener
        passwordInput.addEventListener('input', handlePasswordInput);

        // Optional: Trigger validation on submit
        const form = passwordInput.closest('form');
        if (form) {
            form.addEventListener('submit', function(e) {
                if (!this.isValid()) {
                    e.preventDefault();
                    passwordInput.setAttribute('aria-invalid', 'true');
                    ariaLiveRegion.textContent = 'Password does not meet all requirements. Please review the checklist.';
                }
            }.bind(this));
        }

        return this;
    }

    // Export to global scope
    window.initPasswordStrength = initPasswordStrength;
})();
