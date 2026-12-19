USE `campus_lost_found`;

-- 1. Buat tabel admins
CREATE TABLE IF NOT EXISTS `admins` (
  `admin_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `jabatan` VARCHAR(120) NOT NULL DEFAULT 'Petugas Lost & Found',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Migrasi akun admin yang sudah ada dari tabel users
INSERT IGNORE INTO `admins` (`admin_id`, `name`, `email`, `password_hash`, `jabatan`, `created_at`, `status`)
SELECT `user_id`, `name`, `email`, `password_hash`, 'Administrator Kampus', `created_at`, 'active'
FROM `users`
WHERE `role` = 'admin';

-- 3. Sesuaikan FK verifications.admin_id -> admins.admin_id
ALTER TABLE `verifications` DROP FOREIGN KEY `fk_verifications_admin`;
ALTER TABLE `verifications`
  ADD CONSTRAINT `fk_verifications_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE CASCADE;

-- 4. Sesuaikan reports agar mendukung user_id (mahasiswa) & admin_id (petugas)
ALTER TABLE `reports` DROP FOREIGN KEY `fk_reports_user`;
ALTER TABLE `reports` MODIFY `user_id` BIGINT UNSIGNED NULL;
ALTER TABLE `reports` ADD COLUMN `admin_id` BIGINT UNSIGNED NULL AFTER `user_id`;

UPDATE `reports` r
INNER JOIN `admins` a ON r.`user_id` = a.`admin_id`
SET r.`admin_id` = a.`admin_id`, r.`user_id` = NULL;

ALTER TABLE `reports`
  ADD KEY `idx_reports_admin` (`admin_id`),
  ADD CONSTRAINT `fk_reports_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reports_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL;

-- 5. Sesuaikan report_photos agar mendukung uploaded_by (mahasiswa) & uploaded_by_admin (petugas)
ALTER TABLE `report_photos` DROP FOREIGN KEY `fk_report_photos_user`;
ALTER TABLE `report_photos` MODIFY `uploaded_by` BIGINT UNSIGNED NULL;
ALTER TABLE `report_photos` ADD COLUMN `uploaded_by_admin` BIGINT UNSIGNED NULL AFTER `uploaded_by`;

UPDATE `report_photos` rp
INNER JOIN `admins` a ON rp.`uploaded_by` = a.`admin_id`
SET rp.`uploaded_by_admin` = a.`admin_id`, rp.`uploaded_by` = NULL;

ALTER TABLE `report_photos`
  ADD KEY `idx_report_photos_admin` (`uploaded_by_admin`),
  ADD CONSTRAINT `fk_report_photos_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_report_photos_admin` FOREIGN KEY (`uploaded_by_admin`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL;

-- 6. Sesuaikan notifications agar mendukung user_id (mahasiswa) & admin_id (petugas)
ALTER TABLE `notifications` DROP FOREIGN KEY `fk_notifications_user`;
ALTER TABLE `notifications` MODIFY `user_id` BIGINT UNSIGNED NULL;
ALTER TABLE `notifications` ADD COLUMN `admin_id` BIGINT UNSIGNED NULL AFTER `user_id`;

UPDATE `notifications` n
INNER JOIN `admins` a ON n.`user_id` = a.`admin_id`
SET n.`admin_id` = a.`admin_id`, n.`user_id` = NULL;

ALTER TABLE `notifications`
  ADD KEY `idx_notifications_admin` (`admin_id`),
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_notifications_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE CASCADE;

-- 7. Sesuaikan tabel users khusus mahasiswa (tambah nim, hapus akun admin & kolom role)
ALTER TABLE `users` ADD COLUMN `nim` VARCHAR(30) NULL AFTER `name`;
UPDATE `users` SET `nim` = 'L300240001' WHERE `user_id` = 2 AND `nim` IS NULL;
UPDATE `users` SET `nim` = 'L300240011' WHERE `user_id` = 3 AND `nim` IS NULL;
UPDATE `users` SET `nim` = 'L400240004' WHERE `user_id` = 4 AND `nim` IS NULL;

DELETE FROM `users` WHERE `role` = 'admin';
ALTER TABLE `users` DROP COLUMN `role`;
