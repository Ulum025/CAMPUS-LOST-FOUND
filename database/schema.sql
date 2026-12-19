-- Schema: Campus Lost & Found (sesuai ERD Figma)
CREATE DATABASE IF NOT EXISTS `campus_lost_found`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `campus_lost_found`;

-- 1. Users
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Categories
CREATE TABLE IF NOT EXISTS `categories` (
  `category_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Reports
CREATE TABLE IF NOT EXISTS `reports` (
  `report_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `category_id` BIGINT UNSIGNED NOT NULL,
  `report_type` ENUM('lost', 'found') NOT NULL,
  `item_name` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `private_details` TEXT NULL,
  `location` VARCHAR(180) NOT NULL,
  `report_date` DATETIME NOT NULL,
  `status` ENUM('pending', 'verified', 'published', 'claim', 'returned', 'closed', 'rejected') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `public_code` VARCHAR(32) NULL,
  `finder_name` VARCHAR(120) NULL,
  `storage_location` VARCHAR(180) NULL,
  PRIMARY KEY (`report_id`),
  UNIQUE KEY `uq_reports_public_code` (`public_code`),
  KEY `idx_reports_user` (`user_id`),
  KEY `idx_reports_category` (`category_id`),
  KEY `idx_reports_status` (`status`),
  CONSTRAINT `fk_reports_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reports_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Report_Photos
CREATE TABLE IF NOT EXISTS `report_photos` (
  `photo_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_id` BIGINT UNSIGNED NOT NULL,
  `photo_url` VARCHAR(500) NOT NULL,
  `uploaded_by` BIGINT UNSIGNED NOT NULL,
  `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `angle` ENUM('front', 'back', 'side', 'detail') NOT NULL DEFAULT 'front',
  PRIMARY KEY (`photo_id`),
  KEY `idx_report_photos_report` (`report_id`),
  KEY `idx_report_photos_uploader` (`uploaded_by`),
  CONSTRAINT `fk_report_photos_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_report_photos_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Claims
CREATE TABLE IF NOT EXISTS `claims` (
  `claim_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `claim_description` TEXT NOT NULL,
  `brand` VARCHAR(100) NULL,
  `color` VARCHAR(60) NULL,
  `serial_number` VARCHAR(120) NULL,
  `proof_of_ownership` JSON NULL,
  `claim_status` ENUM('pending', 'approved', 'rejected', 'returned') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `pickup_at` DATETIME NULL,
  `pickup_location` VARCHAR(180) NULL,
  `returned_at` DATETIME NULL,
  PRIMARY KEY (`claim_id`),
  KEY `idx_claims_report` (`report_id`),
  KEY `idx_claims_user` (`user_id`),
  CONSTRAINT `fk_claims_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_claims_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Notifications
CREATE TABLE IF NOT EXISTS `notifications` (
  `notification_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `report_id` BIGINT UNSIGNED NULL,
  `message` TEXT NOT NULL,
  `is_read` BOOLEAN NOT NULL DEFAULT FALSE,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `idx_notifications_user` (`user_id`),
  KEY `idx_notifications_report` (`report_id`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notifications_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Verifications
CREATE TABLE IF NOT EXISTS `verifications` (
  `verification_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` BIGINT UNSIGNED NOT NULL,
  `report_id` BIGINT UNSIGNED NULL,
  `claim_id` BIGINT UNSIGNED NULL,
  `verification_type` ENUM('report', 'claim') NOT NULL,
  `verification_status` ENUM('approved', 'rejected') NOT NULL,
  `notes` TEXT NULL,
  `verified_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `check_method` ENUM('physical', 'document', 'photo', 'other') NULL,
  PRIMARY KEY (`verification_id`),
  KEY `idx_verifications_admin` (`admin_id`),
  KEY `idx_verifications_report` (`report_id`),
  KEY `idx_verifications_claim` (`claim_id`),
  CONSTRAINT `fk_verifications_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_verifications_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_verifications_claim` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`claim_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
