USE `campus_lost_found`;

-- 1. Tambah kolom keamanan berlapis pada tabel admins
ALTER TABLE `admins`
  ADD COLUMN `admin_role` ENUM('super_admin', 'officer') NOT NULL DEFAULT 'officer' AFTER `jabatan`,
  ADD COLUMN `must_change_password` TINYINT(1) NOT NULL DEFAULT 0 AFTER `admin_role`,
  ADD COLUMN `failed_login_attempts` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `status`,
  ADD COLUMN `locked_until` DATETIME NULL AFTER `failed_login_attempts`,
  ADD COLUMN `last_login_at` DATETIME NULL AFTER `locked_until`;

-- Set admin utama pertama sebagai super_admin
UPDATE `admins` SET `admin_role` = 'super_admin', `must_change_password` = 0 WHERE `admin_id` = 1;

-- 2. Tabel pembatasan percobaan login (anti brute force tanpa membocorkan akun)
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `attempt_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ip_address` VARCHAR(45) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `failed_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME NULL,
  `last_attempt_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`attempt_id`),
  UNIQUE KEY `uq_login_attempt_ip_email` (`ip_address`, `email`),
  KEY `idx_login_attempts_locked` (`locked_until`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel audit log aktivitas admin (append-only, tidak dapat diubah/dihapus dari dashboard)
CREATE TABLE IF NOT EXISTS `admin_activity_logs` (
  `log_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` BIGINT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `target_type` VARCHAR(60) NULL,
  `target_id` BIGINT UNSIGNED NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `user_agent` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_audit_admin` (`admin_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_created` (`created_at`),
  CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
