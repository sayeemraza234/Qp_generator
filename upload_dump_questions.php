<?php
require_once __DIR__ . '/includes/session.php';
if(!isset($_SESSION["loggedin"]) || $_SESSION["loggedin"] !== true){
    header("location: index.php");
    exit;
}

require_once "includes/config.php";

// CSRF Protection
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$faculty_id = $_SESSION['id'];
$faculty_name = $_SESSION['name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Direct Upload (Dump Questions) - AI MCQ Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="css/modern.css?v=20250101" rel="stylesheet">
    <style>
        .upload-container {
            padding-top: 80px;
            min-height: 100vh;
            background: var(--bg-primary);
            padding-bottom: var(--space-8);
        }
        
        .upload-header {
            text-align: center;
            margin-bottom: var(--space-8);
            padding: var(--space-8);
        }
        
        .upload-title {
            font-size: var(--font-size-4xl);
            font-weight: var(--font-weight-bold);
            margin-bottom: var(--space-4);
            color: var(--text-primary);
        }
        
        .upload-subtitle {
            color: var(--text-secondary);
            font-size: var(--font-size-lg);
            max-width: 700px;
            margin: 0 auto;
        }
        
        .upload-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 var(--space-4);
        }
        
        .upload-card {
            background: var(--bg-glass);
            border-radius: var(--radius-2xl);
            padding: var(--space-8);
            border: 1px solid var(--border);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: var(--shadow-2xl);
            margin-bottom: var(--space-6);
        }
        
        .dropzone {
            border: 2px dashed var(--border);
            border-radius: var(--radius-xl);
            padding: var(--space-12);
            text-align: center;
            cursor: pointer;
            transition: all var(--duration-300) var(--ease-out);
            background: var(--bg-tertiary);
        }
        
        .dropzone:hover, .dropzone.dragover {
            border-color: var(--primary);
            background: var(--bg-quaternary);
            transform: scale(1.02);
        }
        
        .dropzone-icon {
            font-size: 4rem;
            color: var(--primary);
            margin-bottom: var(--space-4);
        }
        
        .dropzone-text {
            font-size: var(--font-size-lg);
            color: var(--text-primary);
            margin-bottom: var(--space-2);
        }
        
        .dropzone-hint {
            font-size: var(--font-size-sm);
            color: var(--text-secondary);
        }
        
        .file-info {
            display: none;
            align-items: center;
            gap: var(--space-3);
            padding: var(--space-4);
            background: var(--bg-tertiary);
            border-radius: var(--radius-lg);
            margin-top: var(--space-4);
        }
        
        .file-info.show {
            display: flex;
        }
        
        .btn-upload {
            background: var(--gradient-primary);
            color: white;
            padding: var(--space-4) var(--space-8);
            border-radius: var(--radius-lg);
            border: none;
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-medium);
            cursor: pointer;
            transition: all var(--duration-200) var(--ease-out);
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
            margin-top: var(--space-4);
        }
        
        .btn-upload:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .btn-upload:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .preview-section {
            display: none;
        }
        
        .preview-section.show {
            display: block;
        }
        
        .preview-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0 var(--space-2);
        }
        
        .preview-table th {
            background: var(--bg-tertiary);
            padding: var(--space-3);
            text-align: left;
            color: var(--text-primary);
            font-weight: var(--font-weight-semibold);
            position: sticky;
            top: 0;
        }
        
        .preview-table td {
            background: var(--bg-tertiary);
            padding: var(--space-3);
            color: var(--text-primary);
            border-top: 1px solid var(--border);
        }
        
        .preview-table tr:hover td {
            background: var(--bg-quaternary);
        }
        
        .question-input, .option-input {
            width: 100%;
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: var(--space-2);
            color: var(--text-primary);
            font-size: var(--font-size-sm);
        }
        
        .question-input {
            min-height: 60px;
            resize: vertical;
        }
        
        select.form-select {
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            padding: var(--space-2);
            color: var(--text-primary);
            width: 100%;
        }
        
        .btn-delete {
            background: var(--gradient-error);
            color: white;
            border: none;
            padding: var(--space-2) var(--space-3);
            border-radius: var(--radius-md);
            cursor: pointer;
            font-size: var(--font-size-sm);
        }
        
        .btn-delete:hover {
            opacity: 0.8;
        }
        
        .btn-save {
            background: var(--gradient-accent);
            color: white;
            padding: var(--space-4) var(--space-8);
            border-radius: var(--radius-lg);
            border: none;
            font-size: var(--font-size-lg);
            font-weight: var(--font-weight-medium);
            cursor: pointer;
            margin-top: var(--space-6);
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .loading {
            display: none;
            text-align: center;
            padding: var(--space-6);
            color: var(--primary);
        }
        
        .loading.show {
            display: block;
        }
        
        .alert {
            padding: var(--space-4);
            border-radius: var(--radius-lg);
            margin-bottom: var(--space-4);
        }
        
        .alert-success {
            background: rgba(34, 197, 94, 0.1);
            border: 1px solid rgba(34, 197, 94, 0.3);
            color: #22c55e;
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
        }
        
        .form-link {
            display: inline-flex;
            align-items: center;
            gap: var(--space-2);
            background: var(--gradient-primary);
            color: white;
            padding: var(--space-3) var(--space-6);
            border-radius: var(--radius-lg);
            text-decoration: none;
            margin-left: var(--space-3);
        }
        
        .form-link:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .checkbox-wrapper {
            display: flex;
            align-items: center;
            gap: var(--space-2);
            margin-top: var(--space-4);
        }
        
        .checkbox-wrapper input[type="checkbox"] {
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .checkbox-wrapper label {
            color: var(--text-primary);
            font-size: var(--font-size-base);
            cursor: pointer;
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
                <a href="dashboard.php" class="btn btn-glass">
                    <i class="fas fa-arrow-left"></i>
                    Back to Dashboard
                </a>
            </div>
        </div>
    </nav>

    <!-- Upload Container -->
    <div class="upload-container">
        <div class="upload-header">
            <h1 class="upload-title">
                <span class="text-gradient">Direct Upload (Dump Questions)</span>
            </h1>
            <p class="upload-subtitle">
                Upload a PDF containing MCQ questions with options. We'll extract, preview, and save them to your database.
            </p>
        </div>

        <div class="upload-content">
            <!-- Alert Messages -->
            <div id="alertContainer"></div>

            <!-- Upload Card -->
            <div class="upload-card">
                <h3 style="margin-bottom: var(--space-4); color: var(--text-primary);">
                    <i class="fas fa-upload"></i> Step 1: Upload PDF
                </h3>
                
                <div class="dropzone" id="dropzone">
                    <div class="dropzone-icon">
                        <i class="fas fa-cloud-upload-alt"></i>
                    </div>
                    <div class="dropzone-text">Click to upload or drag and drop</div>
                    <div class="dropzone-hint">PDF files only (Max 10MB)</div>
                    <input type="file" id="fileInput" accept=".pdf" style="display: none;">
                </div>
                
                <div class="file-info" id="fileInfo">
                    <i class="fas fa-file-pdf" style="font-size: 2rem; color: var(--error);"></i>
                    <div style="flex: 1;">
                        <div id="fileName" style="color: var(--text-primary); font-weight: var(--font-weight-medium);"></div>
                        <div id="fileSize" style="color: var(--text-secondary); font-size: var(--font-size-sm);"></div>
                    </div>
                    <button onclick="removeFile()" style="background: var(--gradient-error); color: white; border: none; padding: var(--space-2) var(--space-3); border-radius: var(--radius-md); cursor: pointer;">
                        <i class="fas fa-times"></i> Remove
                    </button>
                </div>
                
                <button class="btn-upload" id="extractBtn" onclick="extractQuestions()" disabled>
                    <i class="fas fa-magic"></i>
                    Extract Questions
                </button>
            </div>

            <!-- Loading -->
            <div class="loading" id="loading">
                <i class="fas fa-spinner fa-spin" style="font-size: 3rem;"></i>
                <p style="margin-top: var(--space-4); font-size: var(--font-size-lg);">Extracting questions from PDF...</p>
            </div>

            <!-- Preview Card -->
            <div class="upload-card preview-section" id="previewSection">
                <h3 style="margin-bottom: var(--space-4); color: var(--text-primary);">
                    <i class="fas fa-eye"></i> Step 2: Preview & Edit Questions
                </h3>
                
                <div style="overflow-x: auto;">
                    <table class="preview-table" id="previewTable">
                        <thead>
                            <tr>
                                <th style="min-width: 50px;">#</th>
                                <th style="min-width: 300px;">Question</th>
                                <th style="min-width: 150px;">Option A</th>
                                <th style="min-width: 150px;">Option B</th>
                                <th style="min-width: 150px;">Option C</th>
                                <th style="min-width: 150px;">Option D</th>
                                <th style="min-width: 100px;">Answer</th>
                                <th style="min-width: 120px;">Difficulty</th>
                                <th style="min-width: 150px;">Topic</th>
                                <th style="min-width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="previewBody">
                            <!-- Questions will be inserted here -->
                        </tbody>
                    </table>
                </div>
                
                <div class="checkbox-wrapper">
                    <input type="checkbox" id="generateFormCheckbox" checked>
                    <label for="generateFormCheckbox">
                        <i class="fas fa-google"></i> Auto-generate Google Form after saving
                    </label>
                </div>
                
                <button class="btn-save" onclick="saveQuestions()">
                    <i class="fas fa-save"></i>
                    Save Questions to Database
                </button>
            </div>
        </div>
    </div>

    <input type="hidden" id="csrfToken" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

    <script>
        let selectedFile = null;
        let extractedQuestions = [];

        const dropzone = document.getElementById('dropzone');
        const fileInput = document.getElementById('fileInput');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const extractBtn = document.getElementById('extractBtn');
        const loading = document.getElementById('loading');
        const previewSection = document.getElementById('previewSection');
        const previewBody = document.getElementById('previewBody');
        const alertContainer = document.getElementById('alertContainer');

        // Dropzone events
        dropzone.addEventListener('click', () => fileInput.click());
        
        dropzone.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzone.classList.add('dragover');
        });
        
        dropzone.addEventListener('dragleave', () => {
            dropzone.classList.remove('dragover');
        });
        
        dropzone.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzone.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFileSelect(files[0]);
            }
        });
        
        fileInput.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFileSelect(e.target.files[0]);
            }
        });

        function handleFileSelect(file) {
            if (!file.name.endsWith('.pdf')) {
                showAlert('Please select a PDF file.', 'error');
                return;
            }
            
            if (file.size > 10 * 1024 * 1024) {
                showAlert('File size must be less than 10MB.', 'error');
                return;
            }
            
            selectedFile = file;
            fileName.textContent = file.name;
            fileSize.textContent = formatFileSize(file.size);
            fileInfo.classList.add('show');
            extractBtn.disabled = false;
        }

        function removeFile() {
            selectedFile = null;
            fileInput.value = '';
            fileInfo.classList.remove('show');
            extractBtn.disabled = true;
        }

        function formatFileSize(bytes) {
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(2) + ' KB';
            return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
        }

        async function extractQuestions() {
            if (!selectedFile) return;
            
            loading.classList.add('show');
            previewSection.classList.remove('show');
            extractBtn.disabled = true;
            
            const formData = new FormData();
            formData.append('pdf_file', selectedFile);
            formData.append('action', 'extract');
            formData.append('csrf_token', document.getElementById('csrfToken').value);
            
            try {
                const response = await fetch('process_dump_questions.php', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    extractedQuestions = result.questions;
                    displayQuestions();
                    showAlert(`Successfully extracted ${result.questions.length} questions!`, 'success');
                } else {
                    showAlert(result.message || 'Failed to extract questions.', 'error');
                    extractBtn.disabled = false;
                }
            } catch (error) {
                showAlert('Error: ' + error.message, 'error');
                extractBtn.disabled = false;
            } finally {
                loading.classList.remove('show');
            }
        }

        function displayQuestions() {
            previewBody.innerHTML = '';
            
            extractedQuestions.forEach((q, index) => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td>${index + 1}</td>
                    <td><textarea class="question-input" data-index="${index}" data-field="question_text">${escapeHtml(q.question_text)}</textarea></td>
                    <td><input type="text" class="option-input" data-index="${index}" data-field="option_a" value="${escapeHtml(q.option_a)}"></td>
                    <td><input type="text" class="option-input" data-index="${index}" data-field="option_b" value="${escapeHtml(q.option_b)}"></td>
                    <td><input type="text" class="option-input" data-index="${index}" data-field="option_c" value="${escapeHtml(q.option_c)}"></td>
                    <td><input type="text" class="option-input" data-index="${index}" data-field="option_d" value="${escapeHtml(q.option_d)}"></td>
                    <td>
                        <select class="form-select" data-index="${index}" data-field="correct_answer">
                            <option value="A" ${q.correct_answer === 'A' ? 'selected' : ''}>A</option>
                            <option value="B" ${q.correct_answer === 'B' ? 'selected' : ''}>B</option>
                            <option value="C" ${q.correct_answer === 'C' ? 'selected' : ''}>C</option>
                            <option value="D" ${q.correct_answer === 'D' ? 'selected' : ''}>D</option>
                        </select>
                    </td>
                    <td>
                        <select class="form-select" data-index="${index}" data-field="difficulty">
                            <option value="easy" ${q.difficulty === 'easy' ? 'selected' : ''}>Easy</option>
                            <option value="medium" ${q.difficulty === 'medium' ? 'selected' : ''}>Medium</option>
                            <option value="hard" ${q.difficulty === 'hard' ? 'selected' : ''}>Hard</option>
                        </select>
                    </td>
                    <td><input type="text" class="option-input" data-index="${index}" data-field="topic" value="${escapeHtml(q.topic)}"></td>
                    <td><button class="btn-delete" onclick="deleteQuestion(${index})"><i class="fas fa-trash"></i></button></td>
                `;
                previewBody.appendChild(row);
            });
            
            // Add event listeners for input changes
            document.querySelectorAll('.question-input, .option-input, .form-select').forEach(input => {
                input.addEventListener('change', (e) => {
                    const index = parseInt(e.target.dataset.index);
                    const field = e.target.dataset.field;
                    extractedQuestions[index][field] = e.target.value;
                });
            });
            
            previewSection.classList.add('show');
        }

        function deleteQuestion(index) {
            if (confirm('Are you sure you want to delete this question?')) {
                extractedQuestions.splice(index, 1);
                displayQuestions();
                
                if (extractedQuestions.length === 0) {
                    previewSection.classList.remove('show');
                    extractBtn.disabled = false;
                    showAlert('All questions deleted. Upload a new PDF to start over.', 'error');
                }
            }
        }

        async function saveQuestions() {
            console.log('=== SAVE FUNCTION CALLED ===');
            alert('Save function started! Check console for details.');
            
            if (extractedQuestions.length === 0) {
                showAlert('No questions to save.', 'error');
                alert('ERROR: No questions to save');
                return;
            }
            
            console.log('Starting save operation...');
            console.log('Questions to save:', extractedQuestions.length);
            
            // Validate all questions have required fields
            for (let q of extractedQuestions) {
                if (!q.question_text || !q.option_a || !q.option_b || !q.option_c || !q.option_d || !q.correct_answer || !q.topic) {
                    showAlert('Please fill all fields for each question.', 'error');
                    console.error('Validation failed for question:', q);
                    alert('ERROR: Validation failed - check console');
                    return;
                }
            }
            
            loading.classList.add('show');
            alert('Loading shown, about to fetch...');
            
            const generateForm = document.getElementById('generateFormCheckbox').checked;
            console.log('Generate form checked:', generateForm);
            
            const payload = {
                action: 'save',
                questions: extractedQuestions,
                generate_form: generateForm,
                csrf_token: document.getElementById('csrfToken').value
            };
            
            console.log('Sending payload:', payload);
            
            try {
                console.log('About to fetch...');
                const response = await fetch('process_dump_questions.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                
                console.log('Response received');
                console.log('Response status:', response.status);
                console.log('Response OK:', response.ok);
                alert('Got response! Status: ' + response.status);
                
                // Get response text first to see what we're getting
                const responseText = await response.text();
                console.log('Response text:', responseText);
                alert('Response text length: ' + responseText.length);
                
                // Try to parse as JSON
                let result;
                try {
                    result = JSON.parse(responseText);
                    console.log('Parsed result:', result);
                    alert('JSON parsed successfully!');
                } catch (parseError) {
                    console.error('JSON parse error:', parseError);
                    showAlert('Server returned invalid response: ' + responseText.substring(0, 100), 'error');
                    alert('JSON PARSE ERROR: ' + parseError.message);
                    loading.classList.remove('show');
                    return;
                }
                
                alert('About to check result.success: ' + result.success);
                
                if (result.success) {
                    let message = `Successfully saved ${result.count} questions!`;
                    console.log('Save successful:', message);
                    
                    if (generateForm && result.form_url === 'pending') {
                        // Questions saved, show option to create Google Form
                        const topic = extractedQuestions[0].topic;
                        console.log('Form generation enabled for topic:', topic);
                        
                        // Create custom success message with buttons
                        const successHTML = `
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> ${message}
                                <br><br>
                                <button id="createFormBtn" class="btn-save" style="margin-top: 20px;">
                                    <i class="fas fa-google"></i> Create Google Form Now
                                </button>
                                <a href="analytics.php" class="form-link" style="margin-left: 10px;">
                                    <i class="fas fa-chart-line"></i> View Analytics
                                </a>
                            </div>
                        `;
                        
                        alertContainer.innerHTML = successHTML;
                        
                        // Attach click handler to the button
                        document.getElementById('createFormBtn').addEventListener('click', function() {
                            loading.classList.add('show');
                            alertContainer.innerHTML = '<div class="alert alert-success"><i class="fas fa-spinner fa-spin"></i> Redirecting to Google Form creation...</div>';
                            
                            setTimeout(() => {
                                const form = document.createElement('form');
                                form.method = 'GET';
                                form.action = 'google_integration.php';
                                
                                const actionInput = document.createElement('input');
                                actionInput.type = 'hidden';
                                actionInput.name = 'action';
                                actionInput.value = 'create_form';
                                
                                const topicInput = document.createElement('input');
                                topicInput.type = 'hidden';
                                topicInput.name = 'topic';
                                topicInput.value = topic;
                                
                                form.appendChild(actionInput);
                                form.appendChild(topicInput);
                                document.body.appendChild(form);
                                console.log('Submitting form to google_integration.php');
                                form.submit();
                            }, 500);
                        });
                        
                    } else if (result.form_url && result.form_url !== 'pending') {
                        message += ' Google Form created successfully.';
                        showAlert(message, 'success');
                        alertContainer.querySelector('.alert-success').innerHTML += `
                            <br><br>
                            <a href="${escapeHtml(result.form_url)}" target="_blank" class="form-link">
                                <i class="fas fa-external-link-alt"></i>
                                Open Google Form
                            </a>
                        `;
                        
                        setTimeout(() => {
                            window.location.href = 'analytics.php';
                        }, 3000);
                    } else {
                        console.log('No form generation requested');
                        
                        // Show success with View Analytics button
                        const successHTML = `
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> ${message}
                                <br><br>
                                <a href="analytics.php" class="form-link" style="margin-top: 20px; display: inline-flex;">
                                    <i class="fas fa-chart-line"></i> View Questions in Analytics
                                </a>
                            </div>
                        `;
                        
                        alertContainer.innerHTML = successHTML;
                    }
                } else {
                    console.error('Save failed:', result.message);
                    showAlert(result.message || 'Failed to save questions.', 'error');
                }
            } catch (error) {
                console.error('Fetch error:', error);
                showAlert('Error: ' + error.message, 'error');
            } finally {
                loading.classList.remove('show');
            }
        }

        function showAlert(message, type) {
            const alertClass = type === 'success' ? 'alert-success' : 'alert-error';
            const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
            
            let debugLink = '';
            if (type === 'error' && message.includes('No questions found')) {
                debugLink = '<br><br><a href="view_pdf_debug.php" style="color: inherit; text-decoration: underline;">' +
                           '<i class="fas fa-bug"></i> View Debug Log</a> to see what was extracted from your PDF.';
            }
            
            alertContainer.innerHTML = `
                <div class="alert ${alertClass}">
                    <i class="fas ${icon}"></i> ${message}${debugLink}
                </div>
            `;
            
            setTimeout(() => {
                if (type === 'error') {
                    alertContainer.innerHTML = '';
                }
            }, 10000); // Show errors longer
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    </script>
</body>
</html>
