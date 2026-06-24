/**
 * Advanced Question Editor with 3D Effects and Modern Interactions
 * Enhanced with animations, drag-and-drop, and real-time validation
 */

// Initialize when DOM is loaded
$(document).ready(function() {
    initializeQuestionEditor();
    initializeAnimations();
    initializeDragAndDrop();
    initializeRealTimeValidation();
    initializeAdvancedFeatures();
});

/**
 * Main initialization function
 */
function initializeQuestionEditor() {
    // Make questions sortable with enhanced animations
    $("#questionsContainer").sortable({
        handle: ".card-header",
        placeholder: "question-placeholder",
        tolerance: "pointer",
        start: function(event, ui) {
            ui.item.addClass('sorting');
            ui.placeholder.addClass('question-placeholder-active');
        },
        stop: function(event, ui) {
            ui.item.removeClass('sorting');
            renumberQuestionsWithAnimation();
        },
        update: function() {
            showNotification('Questions reordered successfully!', 'success');
        }
    });

    // Enhanced question management
    initializeQuestionEvents();
}

/**
 * Initialize question-related events
 */
function initializeQuestionEvents() {
    // Enhanced edit functionality
    $(document).on('click', '.edit-question', function(e) {
        e.preventDefault();
        const card = $(this).closest('.card');
        const button = $(this);
        
        toggleQuestionEdit(card, button);
    });

    // Enhanced delete with confirmation modal
    $(document).on('click', '.delete-question', function(e) {
        e.preventDefault();
        const card = $(this).closest('.col-md-6');
        
        showConfirmationModal(
            'Delete Question',
            'Are you sure you want to delete this question? This action cannot be undone.',
            function() {
                deleteQuestionWithAnimation(card);
            }
        );
    });

    // Enhanced add question
    $('#addQuestion').click(function(e) {
        e.preventDefault();
        addNewQuestionWithAnimation();
    });

    // Auto-save functionality
    $(document).on('input', '.question-input', debounce(function() {
        autoSaveQuestion($(this).closest('.card'));
    }, 1000));

    // Enhanced answer selection
    $(document).on('change', '.correct-answer-select', function() {
        highlightCorrectAnswer($(this));
    });
}

/**
 * Toggle question edit mode with animations
 */
function toggleQuestionEdit(card, button) {
    const inputs = card.find('.question-input');
    const selects = card.find('.correct-answer-select');
    const isEditing = inputs.first().prop('readonly');
    
    if (isEditing) {
        // Enable editing
        inputs.prop('readonly', false).addClass('editing-active');
        selects.prop('disabled', false);
        button.html('<i class="fas fa-save"></i> Save');
        card.addClass('editing-mode');
        
        // Add glow effect
        card.addClass('glow-effect');
        
        // Focus on first input
        setTimeout(() => {
            inputs.first().focus();
        }, 200);
        
        showNotification('Edit mode enabled', 'info');
    } else {
        // Save and disable editing
        inputs.prop('readonly', true).removeClass('editing-active');
        selects.prop('disabled', true);
        button.html('<i class="fas fa-edit"></i> Edit');
        card.removeClass('editing-mode glow-effect');
        
        // Validate question
        if (validateQuestion(card)) {
            showNotification('Question saved successfully!', 'success');
            card.addClass('save-success');
            setTimeout(() => card.removeClass('save-success'), 2000);
        } else {
            showNotification('Please fill all required fields', 'error');
            // Re-enable editing
            toggleQuestionEdit(card, button);
        }
    }
}

/**
 * Delete question with smooth animation
 */
function deleteQuestionWithAnimation(questionElement) {
    questionElement.addClass('deleting');
    
    setTimeout(() => {
        questionElement.slideUp(500, function() {
            $(this).remove();
            renumberQuestionsWithAnimation();
            showNotification('Question deleted', 'success');
        });
    }, 200);
}

/**
 * Add new question with enhanced animation
 */
function addNewQuestionWithAnimation() {
    const questionCount = $('.question-card').length;
    const newQuestionHtml = generateQuestionHTML(questionCount);
    
    const newQuestion = $(newQuestionHtml);
    newQuestion.css({
        opacity: 0,
        transform: 'translateY(30px) scale(0.95)'
    });
    
    $('#questionsContainer').append(newQuestion);
    
    // Animate in
    newQuestion.animate({
        opacity: 1
    }, {
        duration: 500,
        step: function(now, tween) {
            if (tween.prop === 'opacity') {
                const progress = now;
                $(this).css('transform', `translateY(${30 * (1 - progress)}px) scale(${0.95 + 0.05 * progress})`);
            }
        },
        complete: function() {
            $(this).css('transform', '');
            renumberQuestionsWithAnimation();
            showNotification('New question added!', 'success');
            
            // Focus on the question text input
            $(this).find('.question-text-input').focus();
        }
    });
}

/**
 * Generate enhanced question HTML
 */
function generateQuestionHTML(index) {
    return `
        <div class="col-md-6 mb-4 question-card" data-question-id="${index}">
            <div class="card question-card-inner shadow-lg">
                <div class="card-header bg-gradient d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 text-white">
                        <i class="fas fa-question-circle me-2"></i>
                        Question ${index + 1}
                    </h5>
                    <div class="btn-group">
                        <button type="button" class="btn btn-sm btn-glass edit-question" title="Edit Question">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-error delete-question" title="Delete Question">
                            <i class="fas fa-trash"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-glass duplicate-question" title="Duplicate Question">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <input type="hidden" name="questions[${index}][id]" value="${index}">
                    
                    <!-- Question Text -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-question me-2 text-primary"></i>
                            Question Text:
                        </label>
                        <textarea class="form-control question-input question-text-input glass-input" 
                                name="questions[${index}][question]" 
                                rows="3"
                                placeholder="Enter your question here..."
                                readonly required></textarea>
                        <div class="invalid-feedback">Please enter a question.</div>
                    </div>
                    
                    <!-- Answer Options -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-list me-2 text-accent"></i>
                            Answer Options:
                        </label>
                        ${['A', 'B', 'C', 'D'].map(letter => `
                            <div class="mb-2 option-group">
                                <div class="input-group">
                                    <span class="input-group-text option-label">${letter}</span>
                                    <input type="text" 
                                           class="form-control question-input option-input glass-input" 
                                           name="questions[${index}][options][]" 
                                           placeholder="Enter option ${letter}..."
                                           readonly required>
                                    <div class="invalid-feedback">Please enter option ${letter}.</div>
                                </div>
                            </div>
                        `).join('')}
                    </div>
                    
                    <!-- Correct Answer -->
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-check-circle me-2 text-success"></i>
                                Correct Answer:
                            </label>
                            <select class="form-select correct-answer-select glass-input" 
                                    name="questions[${index}][correct]" 
                                    disabled required>
                                ${['A', 'B', 'C', 'D'].map(letter => `
                                    <option value="${letter}">${letter}</option>
                                `).join('')}
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">
                                <i class="fas fa-signal me-2 text-warning"></i>
                                Difficulty:
                            </label>
                            <select class="form-select difficulty-select glass-input" 
                                    name="questions[${index}][difficulty]" 
                                    disabled>
                                <option value="easy">Easy</option>
                                <option value="medium" selected>Medium</option>
                                <option value="hard">Hard</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Explanation (Optional) -->
                    <div class="mt-3">
                        <label class="form-label fw-semibold">
                            <i class="fas fa-info-circle me-2 text-info"></i>
                            Explanation (Optional):
                        </label>
                        <textarea class="form-control question-input explanation-input glass-input" 
                                name="questions[${index}][explanation]" 
                                rows="2"
                                placeholder="Provide an explanation for the correct answer..."
                                readonly></textarea>
                    </div>
                </div>
                <div class="card-footer text-muted">
                    <small>
                        <i class="fas fa-clock me-1"></i>
                        Created: ${new Date().toLocaleDateString()}
                    </small>
                </div>
            </div>
        </div>
    `;
}

/**
 * Renumber questions with smooth animations
 */
function renumberQuestionsWithAnimation() {
    $('.question-card').each(function(index) {
        const card = $(this);
        const oldIndex = parseInt(card.attr('data-question-id'));
        
        if (oldIndex !== index) {
            // Animate number change
            card.addClass('updating');
            
            setTimeout(() => {
                card.attr('data-question-id', index);
                card.find('.card-header h5').html(`
                    <i class="fas fa-question-circle me-2"></i>
                    Question ${index + 1}
                `);
                
                // Update input names
                updateInputNames(card, index);
                
                card.removeClass('updating');
            }, 150);
        }
    });
}

/**
 * Update input names for proper form submission
 */
function updateInputNames(card, index) {
    card.find('input[name^="questions["], select[name^="questions["], textarea[name^="questions["]').each(function() {
        const oldName = $(this).attr('name');
        const newName = oldName.replace(/questions\[\d+\]/, `questions[${index}]`);
        $(this).attr('name', newName);
    });
}

/**
 * Validate question data
 */
function validateQuestion(card) {
    let isValid = true;
    
    // Validate question text
    const questionText = card.find('.question-text-input');
    if (!questionText.val().trim()) {
        questionText.addClass('is-invalid');
        isValid = false;
    } else {
        questionText.removeClass('is-invalid');
    }
    
    // Validate all options
    card.find('.option-input').each(function() {
        if (!$(this).val().trim()) {
            $(this).addClass('is-invalid');
            isValid = false;
        } else {
            $(this).removeClass('is-invalid');
        }
    });
    
    return isValid;
}

/**
 * Auto-save question data
 */
function autoSaveQuestion(card) {
    const questionData = extractQuestionData(card);
    
    // Save to localStorage as backup
    const questionId = card.attr('data-question-id');
    localStorage.setItem(`question_${questionId}`, JSON.stringify(questionData));
    
    // Show auto-save indicator
    showAutoSaveIndicator(card);
}

/**
 * Extract question data from card
 */
function extractQuestionData(card) {
    return {
        question: card.find('.question-text-input').val(),
        options: card.find('.option-input').map(function() { return $(this).val(); }).get(),
        correct: card.find('.correct-answer-select').val(),
        difficulty: card.find('.difficulty-select').val(),
        explanation: card.find('.explanation-input').val()
    };
}

/**
 * Show auto-save indicator
 */
function showAutoSaveIndicator(card) {
    const indicator = $('<div class="auto-save-indicator"><i class="fas fa-check"></i> Saved</div>');
    card.find('.card-body').append(indicator);
    
    setTimeout(() => {
        indicator.fadeOut(300, function() {
            $(this).remove();
        });
    }, 2000);
}

/**
 * Highlight correct answer option
 */
function highlightCorrectAnswer(selectElement) {
    const card = selectElement.closest('.card');
    const selectedValue = selectElement.val();
    
    // Remove previous highlights
    card.find('.option-group').removeClass('correct-option');
    
    // Add highlight to selected option
    const optionIndex = ['A', 'B', 'C', 'D'].indexOf(selectedValue);
    if (optionIndex >= 0) {
        card.find('.option-group').eq(optionIndex).addClass('correct-option');
    }
}

/**
 * Initialize animations
 */
function initializeAnimations() {
    // Add entrance animations
    $('.question-card').each(function(index) {
        $(this).css({
            'animation-delay': `${index * 0.1}s`
        }).addClass('fade-in');
    });
    
    // Add hover animations
    $(document).on('mouseenter', '.question-card', function() {
        $(this).addClass('hover-lift');
    }).on('mouseleave', '.question-card', function() {
        $(this).removeClass('hover-lift');
    });
}

/**
 * Initialize drag and drop functionality
 */
function initializeDragAndDrop() {
    // Enhanced sortable with better visual feedback
    $("#questionsContainer").sortable({
        handle: ".card-header",
        placeholder: "question-placeholder",
        tolerance: "pointer",
        cursor: "grabbing",
        opacity: 0.8,
        start: function(event, ui) {
            ui.item.addClass('sorting');
            $('.question-placeholder').html('<div class="placeholder-content"><i class="fas fa-plus"></i> Drop here</div>');
        },
        stop: function(event, ui) {
            ui.item.removeClass('sorting');
        }
    });
}

/**
 * Initialize real-time validation
 */
function initializeRealTimeValidation() {
    $(document).on('input', '.question-input', function() {
        const input = $(this);
        
        if (input.val().trim()) {
            input.removeClass('is-invalid').addClass('is-valid');
        } else {
            input.removeClass('is-valid');
        }
    });
}

/**
 * Initialize advanced features
 */
function initializeAdvancedFeatures() {
    // Question duplication
    $(document).on('click', '.duplicate-question', function() {
        const card = $(this).closest('.question-card');
        duplicateQuestion(card);
    });
    
    // Bulk operations
    initializeBulkOperations();
    
    // Keyboard shortcuts
    initializeKeyboardShortcuts();
}

/**
 * Duplicate question
 */
function duplicateQuestion(originalCard) {
    const questionData = extractQuestionData(originalCard);
    const questionCount = $('.question-card').length;
    
    const newQuestionHtml = generateQuestionHTML(questionCount);
    const newCard = $(newQuestionHtml);
    
    // Populate with original data
    newCard.find('.question-text-input').val(questionData.question + ' (Copy)');
    newCard.find('.option-input').each(function(index) {
        $(this).val(questionData.options[index]);
    });
    newCard.find('.correct-answer-select').val(questionData.correct);
    newCard.find('.difficulty-select').val(questionData.difficulty);
    newCard.find('.explanation-input').val(questionData.explanation);
    
    // Add after original
    originalCard.after(newCard);
    
    // Animate in
    newCard.hide().slideDown(500);
    
    renumberQuestionsWithAnimation();
    showNotification('Question duplicated successfully!', 'success');
}

/**
 * Initialize bulk operations
 */
function initializeBulkOperations() {
    // Add bulk action buttons if they don't exist
    if (!$('#bulkActions').length) {
        const bulkActionsHtml = `
            <div id="bulkActions" class="mb-4">
                <div class="card glass-effect">
                    <div class="card-body">
                        <h5 class="card-title"><i class="fas fa-tasks me-2"></i>Bulk Actions</h5>
                        <div class="d-flex gap-2 flex-wrap">
                            <button class="btn btn-sm btn-primary" id="selectAllQuestions">
                                <i class="fas fa-check-square me-1"></i>Select All
                            </button>
                            <button class="btn btn-sm btn-secondary" id="deselectAllQuestions">
                                <i class="fas fa-square me-1"></i>Deselect All
                            </button>
                            <button class="btn btn-sm btn-warning" id="duplicateSelectedQuestions">
                                <i class="fas fa-copy me-1"></i>Duplicate Selected
                            </button>
                            <button class="btn btn-sm btn-error" id="deleteSelectedQuestions">
                                <i class="fas fa-trash me-1"></i>Delete Selected
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        $('#questionsContainer').before(bulkActionsHtml);
    }
}

/**
 * Initialize keyboard shortcuts
 */
function initializeKeyboardShortcuts() {
    $(document).on('keydown', function(e) {
        // Ctrl+N: Add new question
        if (e.ctrlKey && e.which === 78) {
            e.preventDefault();
            addNewQuestionWithAnimation();
        }
        
        // Ctrl+S: Save all questions
        if (e.ctrlKey && e.which === 83) {
            e.preventDefault();
            saveAllQuestions();
        }
        
        // Escape: Cancel edit mode
        if (e.which === 27) {
            $('.editing-mode .edit-question').click();
        }
    });
}

/**
 * Save all questions
 */
function saveAllQuestions() {
    const questions = [];
    
    $('.question-card').each(function() {
        const questionData = extractQuestionData($(this));
        questions.push(questionData);
    });
    
    // Save to localStorage
    localStorage.setItem('all_questions', JSON.stringify(questions));
    
    showNotification('All questions saved successfully!', 'success');
}

/**
 * Utility function: Debounce
 */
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

/**
 * Show notification
 */
function showNotification(message, type = 'info') {
    const notification = $(`
        <div class="notification notification-${type}">
            <div class="notification-content">
                <i class="fas fa-${getNotificationIcon(type)} me-2"></i>
                ${message}
            </div>
        </div>
    `);
    
    $('body').append(notification);
    
    // Animate in
    setTimeout(() => notification.addClass('show'), 100);
    
    // Auto remove
    setTimeout(() => {
        notification.removeClass('show');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

/**
 * Get notification icon based on type
 */
function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

/**
 * Show confirmation modal
 */
function showConfirmationModal(title, message, onConfirm) {
    const modal = $(`
        <div class="modal fade" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content glass-effect">
                    <div class="modal-header">
                        <h5 class="modal-title">${title}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>${message}</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="button" class="btn btn-error" id="confirmAction">Confirm</button>
                    </div>
                </div>
            </div>
        </div>
    `);
    
    $('body').append(modal);
    
    modal.find('#confirmAction').on('click', function() {
        onConfirm();
        modal.modal('hide');
    });
    
    modal.on('hidden.bs.modal', function() {
        $(this).remove();
    });
    
    modal.modal('show');
}
