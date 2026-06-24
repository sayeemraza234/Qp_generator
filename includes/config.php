<?php
/**
 * Database Configuration and Connection
 * Secure database setup with proper error handling and schema creation
 */

// Development error reporting (disable display_errors in production)
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/error.log');

// Database configuration
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');
define('DB_PASSWORD', '');
define('DB_NAME', 'mcq_generator');

// Enable mysqli error reporting
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    // Check if MySQL extension is loaded
    if (!extension_loaded('mysqli')) {
        throw new Exception("MySQLi extension is not loaded. Please install/enable it.");
    }
    
    // Connect to MySQL server
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to prevent character encoding issues
    if (!$conn->set_charset('utf8mb4')) {
        throw new Exception("Error setting charset: " . $conn->error);
    }
    
    // Create database if it doesn't exist
    $sql = "CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
    if (!$conn->query($sql)) {
        throw new Exception("Error creating database: " . $conn->error);
    }
    
    // Select the database
    if (!$conn->select_db(DB_NAME)) {
        throw new Exception("Error selecting database: " . $conn->error);
    }
    
    // Create tables with proper schema
    createTables($conn);
    
} catch (Exception $e) {
    error_log("Database connection error: " . $e->getMessage());
    die("Database connection failed. Please check your configuration.<br>Error: " . $e->getMessage());
}

/**
 * Create all required tables with proper schema and constraints
 */
function createTables($conn) {
    $tables = [
        // Users table - must be created first as other tables reference it
        "CREATE TABLE IF NOT EXISTS `users` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(100) NOT NULL,
            `password` VARCHAR(255) NOT NULL,
            `institution` VARCHAR(255),
            `role` VARCHAR(50),
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `email_unique` (`email`),
            INDEX `idx_email` (`email`),
            INDEX `idx_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        // Questions table - references users table
        "CREATE TABLE IF NOT EXISTS `questions` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `faculty_id` INT UNSIGNED NOT NULL,
            `topic` VARCHAR(255) NOT NULL,
            `question_text` TEXT NOT NULL,
            `option_a` TEXT NOT NULL,
            `option_b` TEXT NOT NULL,
            `option_c` TEXT NOT NULL,
            `option_d` TEXT NOT NULL,
            `correct_answer` ENUM('A','B','C','D') NOT NULL,
            `difficulty` ENUM('easy','medium','hard') DEFAULT 'medium',
            `explanation` TEXT,
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_faculty_topic` (`faculty_id`, `topic`),
            INDEX `idx_difficulty` (`difficulty`),
            INDEX `idx_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        // Question sets table - references users table
        "CREATE TABLE IF NOT EXISTS `question_sets` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `faculty_id` INT UNSIGNED NOT NULL,
            `set_name` VARCHAR(255) NOT NULL,
            `description` TEXT,
            `topic` VARCHAR(255) NOT NULL,
            `total_questions` INT UNSIGNED DEFAULT 0,
            `is_active` TINYINT(1) DEFAULT 1,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_faculty_topic` (`faculty_id`, `topic`),
            INDEX `idx_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        // Question set mappings - references both question_sets and questions tables
        "CREATE TABLE IF NOT EXISTS `question_set_mappings` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `set_id` INT UNSIGNED NOT NULL,
            `question_id` INT UNSIGNED NOT NULL,
            `order_index` INT UNSIGNED DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `unique_set_question` (`set_id`, `question_id`),
            INDEX `idx_set_order` (`set_id`, `order_index`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        // Activity log for tracking user actions - references users table
        "CREATE TABLE IF NOT EXISTS `activity_log` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED,
            `action` VARCHAR(100) NOT NULL,
            `details` JSON,
            `ip_address` VARCHAR(45),
            `user_agent` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            INDEX `idx_user_action` (`user_id`, `action`),
            INDEX `idx_created` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Google OAuth tokens per faculty
        "CREATE TABLE IF NOT EXISTS `google_oauth_tokens` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `faculty_id` INT UNSIGNED NOT NULL,
            `access_token` TEXT NOT NULL,
            `refresh_token` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_google_faculty` (`faculty_id`),
            INDEX `idx_google_updated` (`updated_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Generated Google Forms metadata per faculty
        "CREATE TABLE IF NOT EXISTS `generated_forms` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `faculty_id` INT UNSIGNED NOT NULL,
            `form_id` VARCHAR(128) NOT NULL,
            `form_title` TEXT NOT NULL,
            `responder_url` TEXT,
            `editor_url` TEXT,
            `drive_folder_id` VARCHAR(128),
            `response_sheet_id` VARCHAR(128),
            `status` ENUM('success','partial','failed','needs_binding','error') DEFAULT 'success',
            `error_text` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_form_id` (`form_id`),
            INDEX `idx_faculty_created` (`faculty_id`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        // Password reset OTP table intentionally removed to prevent continual recreation.
        // If you need OTP functionality later, implement a one-time migration script
        // or store OTPs using a different mechanism (e.g. cache, separate management process).
    ];
    
    foreach ($tables as $sql) {
        if (!$conn->query($sql)) {
            throw new Exception("Error creating table: " . $conn->error);
        }
    }
    
    // Now add foreign key constraints after all tables are created (MariaDB compatible)
    addForeignKeyConstraints($conn);

    // Ensure phone and country columns exist on users table for registration
    $cols = [];
    $res = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = 'users'");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $cols[$row['COLUMN_NAME']] = true;
        }
    }

    if (!isset($cols['phone'])) {
        // Add phone column
        $conn->query("ALTER TABLE `users` ADD COLUMN `phone` VARCHAR(30) NULL;");
    }

    if (!isset($cols['country'])) {
        // Add country column
        $conn->query("ALTER TABLE `users` ADD COLUMN `country` VARCHAR(8) NULL;");
    }

    if (!isset($cols['pet_name'])) {
        // Add security question column for password recovery
        $conn->query("ALTER TABLE `users` ADD COLUMN `pet_name` VARCHAR(100) NULL AFTER `role`;");
    }

    // Ensure generated_forms table has status tracking columns
    $generatedFormCols = [];
    $res = $conn->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '" . DB_NAME . "' AND TABLE_NAME = 'generated_forms'");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $generatedFormCols[$row['COLUMN_NAME']] = true;
        }
    }

    if (!isset($generatedFormCols['status'])) {
        $conn->query("ALTER TABLE `generated_forms` ADD COLUMN `status` ENUM('success','partial','failed','needs_binding','error') DEFAULT 'success' AFTER `response_sheet_id`;");
    } else {
        $conn->query("ALTER TABLE `generated_forms` MODIFY COLUMN `status` ENUM('success','partial','failed','needs_binding','error') DEFAULT 'success';");
    }

    if (isset($generatedFormCols['error_message']) && !isset($generatedFormCols['error_text'])) {
        $conn->query("ALTER TABLE `generated_forms` CHANGE COLUMN `error_message` `error_text` TEXT NULL;");
        unset($generatedFormCols['error_message']);
        $generatedFormCols['error_text'] = true;
    }

    if (!isset($generatedFormCols['error_text'])) {
        $conn->query("ALTER TABLE `generated_forms` ADD COLUMN `error_text` TEXT NULL AFTER `status`;");
    }

    if (!isset($generatedFormCols['updated_at'])) {
        $conn->query("ALTER TABLE `generated_forms` ADD COLUMN `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER `created_at`;");
    }
}

/**
 * Add foreign key constraints safely for MariaDB
 */
function addForeignKeyConstraints($conn) {
    $constraints = [
        [
            'table' => 'questions',
            'constraint' => 'fk_questions_faculty',
            'sql' => "ALTER TABLE `questions` ADD CONSTRAINT `fk_questions_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE"
        ],
        [
            'table' => 'question_sets',
            'constraint' => 'fk_question_sets_faculty',
            'sql' => "ALTER TABLE `question_sets` ADD CONSTRAINT `fk_question_sets_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE"
        ],
        [
            'table' => 'question_set_mappings',
            'constraint' => 'fk_mappings_set',
            'sql' => "ALTER TABLE `question_set_mappings` ADD CONSTRAINT `fk_mappings_set` FOREIGN KEY (`set_id`) REFERENCES `question_sets`(`id`) ON DELETE CASCADE ON UPDATE CASCADE"
        ],
        [
            'table' => 'question_set_mappings',
            'constraint' => 'fk_mappings_question',
            'sql' => "ALTER TABLE `question_set_mappings` ADD CONSTRAINT `fk_mappings_question` FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE ON UPDATE CASCADE"
        ],
        [
            'table' => 'activity_log',
            'constraint' => 'fk_activity_user',
            'sql' => "ALTER TABLE `activity_log` ADD CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL ON UPDATE CASCADE"
        ],
        [
            'table' => 'google_oauth_tokens',
            'constraint' => 'fk_google_tokens_faculty',
            'sql' => "ALTER TABLE `google_oauth_tokens` ADD CONSTRAINT `fk_google_tokens_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE"
        ],
        [
            'table' => 'generated_forms',
            'constraint' => 'fk_generated_forms_faculty',
            'sql' => "ALTER TABLE `generated_forms` ADD CONSTRAINT `fk_generated_forms_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE"
        ]
    ];
    
    foreach ($constraints as $constraint) {
        try {
            // Check if constraint already exists using a more compatible approach
            $checkSql = "SELECT COUNT(*) as count FROM information_schema.TABLE_CONSTRAINTS 
                        WHERE CONSTRAINT_NAME = ? AND TABLE_NAME = ? AND TABLE_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY'";
            $stmt = $conn->prepare($checkSql);
            if (!$stmt) {
                error_log("Failed to prepare constraint check query: " . $conn->error);
                continue;
            }
            
            $stmt->bind_param('ss', $constraint['constraint'], $constraint['table']);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stmt->close();
            
            if ($row['count'] == 0) {
                // Constraint doesn't exist, so add it
                if (!$conn->query($constraint['sql'])) {
                    // Check if the error is because constraint already exists with different name
                    if (strpos($conn->error, 'Duplicate key name') === false && 
                        strpos($conn->error, 'already exists') === false) {
                        error_log("Warning: Could not add foreign key constraint '{$constraint['constraint']}' on table '{$constraint['table']}': " . $conn->error);
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Error adding foreign key constraint '{$constraint['constraint']}': " . $e->getMessage());
        }
    }
}

/**
 * Get database connection instance
 */
function getDbConnection() {
    global $conn;
    return $conn;
}

/**
 * Test database connection
 */
function testDatabaseConnection() {
    try {
        $test_conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD);
        if ($test_conn->connect_error) {
            return "Connection failed: " . $test_conn->connect_error;
        }
        
        if (!$test_conn->select_db(DB_NAME)) {
            return "Database '" . DB_NAME . "' does not exist or is not accessible";
        }
        
        $test_conn->close();
        return "Database connection successful";
        
    } catch (Exception $e) {
        return "Error: " . $e->getMessage();
    }
}

/**
 * Execute prepared statement safely
 */
function executeQuery($conn, $sql, $types = '', $params = []) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $conn->error);
    }
    
    if (!empty($types) && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    
    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new Exception("Execute failed: " . $error);
    }
    
    return $stmt;
}

/**
 * Log user activity
 */
function logActivity($user_id, $action, $details = null) {
    global $conn;
    
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $details_json = $details ? json_encode($details) : null;
    
    $sql = "INSERT INTO activity_log (user_id, action, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?)";
    try {
        executeQuery($conn, $sql, 'issss', [$user_id, $action, $details_json, $ip_address, $user_agent]);
    } catch (Exception $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}
?>
