# AI MCQ Generator 🧠

A modern, AI-powered web application for generating intelligent multiple-choice questions from text content and PDF documents. Built with cutting-edge technology and featuring a stunning 3D animated interface.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=flat&logo=php)
![MySQL](https://img.shields.io/badge/MySQL-8.x-4479A1?style=flat&logo=mysql)
![JavaScript](https://img.shields.io/badge/JavaScript-ES6+-F7DF1E?style=flat&logo=javascript)
![Gemini AI](https://img.shields.io/badge/Gemini-AI%20Powered-4285F4?style=flat&logo=google)

## ✨ Features

### 🤖 **AI-Powered Generation**
- **Gemini 1.5 Flash Integration** - Advanced AI for intelligent question creation
- **Smart Content Analysis** - Automatic extraction of key concepts
- **Multiple Difficulty Levels** - Easy, Medium, Hard, or Mixed complexity
- **Fallback System** - Continues working even when AI is unavailable

### 📄 **Content Processing**
- **PDF Upload & Processing** - Extract text from PDF documents automatically
- **Direct Text Input** - Paste content directly for instant processing  
- **Multi-format Support** - Handle various document types and text formats
- **Content Validation** - Ensures quality input for better question generation

### 🎯 **Question Management**
- **Interactive Question Editor** - Modern drag-and-drop interface
- **Real-time Validation** - Instant feedback on question quality
- **Auto-save Functionality** - Never lose your work
- **Bulk Operations** - Duplicate, edit, or delete multiple questions
- **Topic Organization** - Categorize questions by subject matter

### 📊 **Analytics & Insights**
- **Comprehensive Dashboard** - Track question creation statistics
- **Performance Analytics** - Monitor usage patterns and trends
- **Difficulty Distribution** - Visual breakdown of question complexity
- **Activity Logging** - Complete audit trail of user actions

### 📤 **Export & Sharing**
- **Multiple PDF Formats** - Questions only, answers only, or combined
- **CSV Export** - Import into other systems or spreadsheets
- **Print-Friendly** - Optimized layouts for physical distribution
- **Exam Mode** - Create randomized tests from question banks

### 🎨 **Modern Interface**
- **3D Animated UI** - Stunning visual effects and smooth transitions
- **Glass Morphism Design** - Contemporary frosted glass aesthetics
- **Responsive Layout** - Perfect on desktop, tablet, and mobile
- **Dark/Light Themes** - Comfortable viewing in any environment
- **Accessibility Features** - WCAG compliant with keyboard shortcuts

### 🔐 **Security & User Management**
- **Secure Authentication** - Registration and login system with session management
- **CSRF Protection** - Advanced security against cross-site attacks
- **Data Validation** - Comprehensive input sanitization
- **Activity Monitoring** - Track user behavior and system usage

## 🚀 Quick Start

### Prerequisites
- **Web Server** - Apache/Nginx with PHP 7.4+
- **Database** - MySQL 5.7+ or MariaDB 10.3+
- **Composer** - PHP dependency management
- **Gemini API Key** - For AI-powered features

### Installation

1. **Clone the Repository**
   ```bash
   git clone https://github.com/yourusername/ai-mcq-generator.git
   cd ai-mcq-generator
   ```

2. **Install Dependencies**
   ```bash
   composer install
   ```

3. **Database Setup**
   ```bash
   # Create database (auto-created on first run)
   # Tables are automatically generated
   ```

4. **Configuration**
   ```php
   # Update includes/app_secrets.php
   define('GEMINI_API_KEY', 'your_actual_gemini_api_key_here');
   
   # Update includes/config.php (if needed)
   define('DB_SERVER', 'localhost');
   define('DB_USERNAME', 'your_username');
   define('DB_PASSWORD', 'your_password');
   ```

5. **Launch Application**
   - Place files in your web server directory
   - Visit `http://localhost/your-project-folder`
   - Register a new account or login

### Google Forms Integration

1. **Create OAuth Client** in Google Cloud Console (Web application) and download the `credentials.json` file. Place this file at the project root (`credentials.json`).
2. **Add Redirect URI** `http://localhost/project/QP_generator/google_integration.php?action=google_callback` (adjust host/path for your environment).
3. **Install Dependencies** by running `composer install` (or `composer require google/apiclient:^2.18` if upgrading an existing setup).
4. **Scopes Used**: `https://www.googleapis.com/auth/forms.body`, `https://www.googleapis.com/auth/drive.file`, `https://www.googleapis.com/auth/drive`.
5. **Authorize per Faculty**: After saving questions, open the topic in `view_questions.php` and click the new **Create Google Form** button. First-time users will be prompted to connect their Google account; tokens are stored in `google_oauth_tokens`.
6. **Generated Assets**: Forms and response sheets are saved inside each faculty's Drive at `/MCQ-Exams/<faculty_email_or_id>/`. Metadata is recorded in the `generated_forms` table.

#### OAuth flow & state resume

- The OAuth redirect URI must exactly match `http://localhost/project/QP_generator/google_integration.php?action=google_callback` (update for remote hosts if needed).
- When a faculty clicks **Create Google Form** without a stored token, the app encodes the next step in `state` so the callback immediately resumes form creation.
- Tokens (including refresh tokens) are saved in `google_oauth_tokens`; expired access tokens refresh automatically and updates persist to MySQL.
- Success and error messages surface in `view_questions.php` via flash alerts that include the responder link when available.
- Detailed OAuth activity is appended to `uploads/oauth.log` for troubleshooting.

## 🛠️ Technology Stack

### Backend
- **PHP 7.4+** - Server-side logic and API integration
- **MySQL** - Robust database with foreign key constraints
- **Composer** - Dependency management and autoloading

### Frontend
- **Modern CSS3** - Advanced animations, gradients, and effects
- **Vanilla JavaScript** - High-performance client-side interactions
- **CSS Grid & Flexbox** - Responsive and flexible layouts
- **Font Awesome** - Comprehensive icon library

### AI & Libraries
- **Google Gemini 1.5 Flash** - State-of-the-art language model
- **TCPDF** - Professional PDF generation
- **PDF Parser** - Reliable document text extraction

### UI/UX Features
- **3D Transformations** - Hardware-accelerated visual effects
- **Particle System** - Dynamic background animations  
- **Intersection Observer** - Smooth scroll-triggered animations
- **Drag & Drop API** - Intuitive file upload experience

## 📁 Project Structure

```
ai-mcq-generator/
├── 📂 css/
│   └── modern.css              # 3D animations & glass morphism styles
├── 📂 js/
│   ├── dashboard.js           # Interactive dashboard features
│   └── question-editor.js     # Advanced question editing tools
├── 📂 includes/
│   ├── ai.php                 # Gemini AI integration & fallback logic
│   ├── config.php             # Database connection & schema creation
│   ├── app_config.php         # Application settings
│   ├── app_secrets.php        # API keys & sensitive configuration
│   ├── session.php            # User session management
│   └── pdf_generator.php      # PDF export functionality
├── 📂 vendor/                  # Composer dependencies
├── 📄 dashboard.php            # Main user dashboard
├── 📄 analytics.php            # Statistics and insights
├── 📄 generate_questions.php   # AI question generation interface
├── 📄 view_questions.php       # Question library management
├── 📄 start_exam.php          # Exam creation and preview
├── 📄 upload_pdf.php          # PDF processing interface
├── 📄 export_csv.php          # CSV export functionality
├── 📄 index.php               # Landing page & authentication
└── 📄 composer.json           # PHP dependencies
```

## 🎯 Usage Guide

### 1. **Getting Started**
- Register for a new account or login with existing credentials
- Configure your Gemini API key for AI features
- Explore the intuitive dashboard interface

### 2. **Creating Questions**
- **From PDF**: Upload document → Review extracted text → Generate questions
- **From Text**: Paste content directly → Configure settings → Generate questions
- **Manual Creation**: Use the question editor for custom questions

### 3. **Managing Content**
- **Organize by Topics**: Group related questions for easy access
- **Set Difficulty Levels**: Choose appropriate complexity for your audience
- **Review & Edit**: Use the interactive editor with real-time validation

### 4. **Exporting & Sharing**
- **PDF Generation**: Create professional question papers and answer keys
- **CSV Export**: Import questions into other educational platforms
- **Print Mode**: Generate printer-friendly versions for offline use

## 🔧 Advanced Features

### API Integration
- **Gemini 1.5 Flash** for intelligent content analysis
- **Fallback Mechanisms** ensure continuous operation
- **Rate Limiting** and error handling for reliability

### Database Architecture
- **Normalized Schema** with proper relationships
- **Foreign Key Constraints** for data integrity  
- **Activity Logging** for comprehensive audit trails
- **Automatic Migrations** for seamless updates

### Performance Optimization
- **Lazy Loading** for improved page speed
- **Throttled Animations** for smooth performance
- **Efficient Queries** with proper indexing
- **Client-side Caching** for better user experience

## 🤝 Contributing

We welcome contributions! Please feel free to submit issues, feature requests, or pull requests.

### Development Setup
1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## 📄 License

This project is open source and available under the [MIT License](LICENSE).

## 👨‍💻 Developer

**Created by [Sayeem Raza](https://github.com/sayeemraza)**

Passionate full-stack developer focused on creating innovative educational technology solutions with modern web technologies and AI integration.

---

<div align="center">
  <strong>🌟 Star this repository if you found it helpful! 🌟</strong>
  <br>
  <sub>Built with ❤️ for educators and learners worldwide</sub>
</div>

## Troubleshooting OAuth

If you click "Create Google Form" and are returned to the homepage or the flow does not continue, use the built-in diagnostic endpoint to inspect state and logs.

1. Open the diagnostic URL in your browser (while logged in):

    http://localhost/project/QP_generator/google_integration.php?action=diag

    The diagnostic page shows:
    - current faculty_id (from session)
    - computed redirect URI the app uses for Google
    - whether a token exists for this faculty
    - a tail of recent lines from uploads/oauth.log

2. Common causes and fixes

- Redirect URI mismatch: Ensure the redirect URI registered in Google Cloud exactly matches:
   `http://localhost/project/QP_generator/google_integration.php?action=google_callback`

- Missing Test User / Consent: If your OAuth client is in testing mode, add the faculty Google account as a test user in Google Cloud Console or publish the app.

- Session cookie path: The app sets the session cookie path to `/` to keep the session across pages; if your setup overrides PHP session settings, ensure PHP session cookies are available to the callback URL.

- File permissions: Ensure the webserver can write to `uploads/` so `uploads/oauth.log` can be created and appended.

- If the diagnostic page shows `token exists: no` then attempting `action=create_form` should redirect you to the Google consent screen. If it instead sends you to the homepage, check `uploads/oauth.log` for lines indicating a forced app redirect.

3. If anything fails during OAuth, the error pages will print recent oauth log lines. You can also manually view

    - `uploads/oauth.log` (check last 50 lines)

If you need help after this, paste the diagnostic output and the last 50 lines of `uploads/oauth.log` (redact any tokens).

