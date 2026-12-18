-- ============================================================================
-- BioCraft Studio - Online Bio-data Creation, Customization & Management System
-- Course: Web Development Lab (24CSL54)
-- Import this file into phpMyAdmin (http://localhost/phpmyadmin)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `biocraft_studio`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `biocraft_studio`;

-- ----------------------------------------------------------------------------
-- 1. Users Table
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `last_login` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Bio-data Content Table (One-to-One per user)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `biodata` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `full_name` VARCHAR(120) NOT NULL DEFAULT '',
  `dob` DATE NULL DEFAULT NULL,
  `gender` VARCHAR(30) NOT NULL DEFAULT '',
  `phone` VARCHAR(20) NOT NULL DEFAULT '',
  `contact_email` VARCHAR(150) NOT NULL DEFAULT '',
  `address` TEXT NULL,
  `objective` TEXT NULL,
  `skills` TEXT NULL,
  `hobbies` TEXT NULL,
  `languages_known` VARCHAR(255) NOT NULL DEFAULT '',
  `portfolio_url` VARCHAR(255) NOT NULL DEFAULT '',
  `other_info` TEXT NULL,
  `achievements` TEXT NULL,
  `education_json` LONGTEXT NULL,
  `projects_json` LONGTEXT NULL,
  `photo_path` MEDIUMTEXT NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_biodata_user_id` (`user_id`),
  CONSTRAINT `fk_biodata_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Bio-data Customization Styles Table (One-to-One per user)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `biodata_styles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `template_name` VARCHAR(40) NOT NULL DEFAULT 'classic',
  `font_family` VARCHAR(80) NOT NULL DEFAULT 'Inter, Arial, sans-serif',
  `font_size` TINYINT UNSIGNED NOT NULL DEFAULT 13,
  `font_color` VARCHAR(20) NOT NULL DEFAULT '#1e293b',
  `bg_color` VARCHAR(20) NOT NULL DEFAULT '#ffffff',
  `heading_style` VARCHAR(30) NOT NULL DEFAULT 'underline',
  `text_align` VARCHAR(20) NOT NULL DEFAULT 'left',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_styles_user_id` (`user_id`),
  CONSTRAINT `fk_styles_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Sessions Table (Used for serverless deployments like Vercel)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` VARCHAR(128) NOT NULL,
  `data` MEDIUMTEXT NOT NULL,
  `last_accessed` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_last_accessed` (`last_accessed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
