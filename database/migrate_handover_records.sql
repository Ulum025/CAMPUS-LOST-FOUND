USE `campus_lost_found`;

-- Tabel dokumentasi serah terima barang di Pos Lost & Found
CREATE TABLE IF NOT EXISTS `handover_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_id` BIGINT UNSIGNED NOT NULL,
  `claim_id` BIGINT UNSIGNED NOT NULL,
  `recipient_id` BIGINT UNSIGNED NOT NULL,
  `admin_id` BIGINT UNSIGNED NOT NULL,
  `identity_type` ENUM('KTM', 'KTP') NOT NULL,
  `identity_verified` TINYINT(1) NOT NULL DEFAULT 1,
  `handover_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `handover_photo` VARCHAR(500) NOT NULL,
  `admin_notes` TEXT NULL,
  `status` ENUM('returned', 'closed') NOT NULL DEFAULT 'returned',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_handover_claim` (`claim_id`),
  KEY `idx_handover_item` (`item_id`),
  KEY `idx_handover_recipient` (`recipient_id`),
  KEY `idx_handover_admin` (`admin_id`),
  KEY `idx_handover_date` (`handover_date`),
  CONSTRAINT `fk_handover_item` FOREIGN KEY (`item_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_handover_claim` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`claim_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_handover_recipient` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_handover_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
