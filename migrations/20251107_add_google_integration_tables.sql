-- Google integration support tables
CREATE TABLE IF NOT EXISTS `google_oauth_tokens` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `faculty_id` INT UNSIGNED NOT NULL,
    `access_token` TEXT NOT NULL,
    `refresh_token` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_google_faculty` (`faculty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `generated_forms` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE `google_oauth_tokens`
    ADD CONSTRAINT `fk_google_tokens_faculty`
    FOREIGN KEY (`faculty_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `generated_forms`
    ADD CONSTRAINT `fk_generated_forms_faculty`
    FOREIGN KEY (`faculty_id`) REFERENCES `users`(`id`)
    ON DELETE CASCADE ON UPDATE CASCADE;
