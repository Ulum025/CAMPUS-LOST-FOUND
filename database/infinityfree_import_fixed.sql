/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.20-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: campus_lost_found
-- ------------------------------------------------------
-- Server version	10.11.20-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `admin_activity_logs`
--

DROP TABLE IF EXISTS `admin_activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin_activity_logs` (
  `log_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint(20) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `target_type` varchar(60) DEFAULT NULL,
  `target_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`log_id`),
  KEY `idx_audit_admin` (`admin_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_created` (`created_at`),
  CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_activity_logs`
--

LOCK TABLES `admin_activity_logs` WRITE;
/*!40000 ALTER TABLE `admin_activity_logs` DISABLE KEYS */;
INSERT INTO `admin_activity_logs` VALUES
(1,NULL,'LOGIN_FAILED','Percobaan login admin gagal untuk email bruteforce_test@ums.ac.id (percobaan ke-1).','auth',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:43:54'),
(2,NULL,'LOGIN_FAILED','Percobaan login admin gagal untuk email bruteforce_test@ums.ac.id (percobaan ke-2).','auth',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:43:54'),
(3,NULL,'LOGIN_FAILED','Percobaan login admin gagal untuk email bruteforce_test@ums.ac.id (percobaan ke-3).','auth',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:43:55'),
(4,NULL,'LOGIN_FAILED','Percobaan login admin gagal untuk email bruteforce_test@ums.ac.id (percobaan ke-4).','auth',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:43:57'),
(5,NULL,'LOGIN_FAILED','Percobaan login admin gagal untuk email bruteforce_test@ums.ac.id (percobaan ke-5).','auth',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:01'),
(6,NULL,'LOGIN_FAILED','Percobaan login admin gagal untuk email admin@ums.ac.id\' or \'1\'=\'1 (percobaan ke-1).','auth',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:04'),
(7,1,'LOGIN_SUCCESS','Admin Admin Kampus berhasil masuk ke sistem.','admin',1,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:04'),
(8,1,'CREATE_ADMIN','Menambahkan admin baru: Petugas Uji (petugas.uji@ums.ac.id) dengan peran officer.','admin',2,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:05'),
(9,NULL,'LOGIN_SUCCESS','Admin Petugas Uji berhasil masuk ke sistem.','admin',2,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:06'),
(10,NULL,'UNAUTHORIZED_ACCESS','Percobaan akses halaman khusus super_admin: manajemen-admin.php','page',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:06'),
(11,1,'DEACTIVATE_ADMIN','Mengubah status admin Petugas Uji (#2) menjadi inactive.','admin',2,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:07'),
(12,NULL,'LOGIN_FAILED_INACTIVE','Percobaan login pada akun admin berstatus inactive (petugas.uji@ums.ac.id).','admin',2,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:07'),
(13,1,'LOGIN_SUCCESS','Admin Admin Kampus berhasil masuk ke sistem.','admin',1,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:24'),
(14,1,'CREATE_ADMIN','Menambahkan admin baru: Petugas Uji2 (petugas.uji2@ums.ac.id) dengan peran officer.','admin',3,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:25'),
(15,NULL,'LOGIN_SUCCESS','Admin Petugas Uji2 berhasil masuk ke sistem.','admin',3,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:26'),
(16,NULL,'UNAUTHORIZED_ACCESS','Percobaan akses halaman khusus super_admin: manajemen-admin.php','page',NULL,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:44:26'),
(17,1,'LOGIN_SUCCESS','Admin Admin Kampus berhasil masuk ke sistem.','admin',1,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 10:48:01'),
(18,1,'LOGIN_SUCCESS','Admin Admin Kampus berhasil masuk ke sistem.','admin',1,'::1','Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.10248','2026-12-19 11:47:09'),
(20,1,'LOGIN_FAILED','Percobaan login gagal ke-1 untuk email admin admin@ums.ac.id.','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:18:12'),
(21,1,'LOGIN_FAILED','Percobaan login gagal ke-2 untuk email admin admin@ums.ac.id.','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:18:24'),
(22,1,'LOGIN_FAILED','Percobaan login gagal ke-3 untuk email admin admin@ums.ac.id.','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:18:28'),
(23,1,'LOGIN_FAILED','Percobaan login gagal ke-4 untuk email admin admin@ums.ac.id.','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:18:30'),
(24,1,'LOGIN_FAILED','Percobaan login gagal ke-5 untuk email admin admin@ums.ac.id.','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:18:33'),
(25,1,'LOGIN_BLOCKED','Percobaan login ditolak karena akun/IP sedang terkunci (admin@ums.ac.id).','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:18:36'),
(26,1,'LOGIN_BLOCKED','Percobaan login ditolak karena akun/IP sedang terkunci (admin@ums.ac.id).','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:18:36'),
(27,1,'LOGIN_BLOCKED','Percobaan login ditolak karena akun/IP sedang terkunci (admin@ums.ac.id).','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:18:36'),
(28,1,'LOGIN_BLOCKED','Percobaan login ditolak karena akun/IP sedang terkunci (admin@ums.ac.id).','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:19:42'),
(29,1,'LOGIN_BLOCKED','Percobaan login ditolak karena akun/IP sedang terkunci (admin@ums.ac.id).','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:29:10'),
(30,1,'LOGIN_BLOCKED','Percobaan login ditolak karena akun/IP sedang terkunci (admin@ums.ac.id).','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:29:17'),
(31,1,'LOGIN_BLOCKED','Percobaan login ditolak karena akun/IP sedang terkunci (admin@ums.ac.id).','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:29:40'),
(32,1,'LOGIN_BLOCKED','Percobaan login ditolak karena akun/IP sedang terkunci (admin@ums.ac.id).','admin',1,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','2026-12-20 10:30:19');
/*!40000 ALTER TABLE `admin_activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins` (
  `admin_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `jabatan` varchar(120) NOT NULL DEFAULT 'Petugas Lost & Found',
  `admin_role` enum('super_admin','officer') NOT NULL DEFAULT 'officer',
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `failed_login_attempts` int(10) unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  PRIMARY KEY (`admin_id`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES
(1,'Admin Kampus','admin@ums.ac.id','$argon2id$v=19$m=65536,t=4,p=1$bkFtL1kuNU4ubWRPLzhsWQ$k8R8Ovo0CjknpqF1Ra3NROH2lcrpuA4efWEpxMmiOuA','Satpam Senior','super_admin',0,'2026-12-19 10:03:26','active',0,NULL,'2026-12-19 11:47:09');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `category_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_categories_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES
(1,'Aksesoris'),
(3,'Dokumen'),
(2,'Elektronik'),
(6,'Lainnya'),
(4,'Perlengkapan'),
(5,'Tas');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `claims`
--

DROP TABLE IF EXISTS `claims`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `claims` (
  `claim_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `report_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `claim_description` text NOT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `color` varchar(60) DEFAULT NULL,
  `serial_number` varchar(120) DEFAULT NULL,
  `proof_of_ownership` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`proof_of_ownership`)),
  `claim_status` enum('pending','approved','rejected','returned') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `pickup_at` datetime DEFAULT NULL,
  `pickup_location` varchar(180) DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  PRIMARY KEY (`claim_id`),
  KEY `idx_claims_report` (`report_id`),
  KEY `idx_claims_user` (`user_id`),
  CONSTRAINT `fk_claims_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_claims_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `claims`
--

LOCK TABLES `claims` WRITE;
/*!40000 ALTER TABLE `claims` DISABLE KEYS */;
INSERT INTO `claims` VALUES
(1,8,3,'Earbuds putih milik saya yang tertinggal di lobi Gedung C setelah seminar.','SoundCore','Putih','TW-88412-ID','{\"file\":\"nota-earbuds.pdf\",\"size\":\"238 KB\",\"note\":\"Pembelian resmi April 2025\"}','pending','2026-12-19 10:03:26','2025-05-26 10:00:00','Pos Induk Lost & Found (Gedung Rektorat)',NULL),
(2,1,2,'Dompet hitam berisi KTM dan 2 kartu ATM atas nama Raka Pratama.','Eiger','Hitam','-','{\"file\":\"ktm-raka.jpg\",\"size\":\"145 KB\",\"note\":\"Foto KTM dan kartu identitas\"}','approved','2026-12-19 10:03:26','2026-01-14 09:30:00','Pos Induk Lost & Found (Gedung Rektorat)',NULL);
/*!40000 ALTER TABLE `claims` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `attempt_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `email` varchar(190) NOT NULL,
  `failed_count` int(10) unsigned NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `last_attempt_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`attempt_id`),
  UNIQUE KEY `uq_login_attempt_ip_email` (`ip_address`,`email`),
  KEY `idx_login_attempts_locked` (`locked_until`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `notification_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `admin_id` bigint(20) unsigned DEFAULT NULL,
  `report_id` bigint(20) unsigned DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `idx_notifications_user` (`user_id`),
  KEY `idx_notifications_report` (`report_id`),
  KEY `idx_notifications_admin` (`admin_id`),
  CONSTRAINT `fk_notifications_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_notifications_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES
(1,2,NULL,6,'Laporan kehilangan Laptop ASUS Zenbook (LST-0248) sedang menunggu verifikasi petugas.',0,'2026-12-19 10:03:26'),
(2,2,NULL,9,'Laporan kehilangan Dompet kulit coklat (LST-0245) telah dipublikasikan.',0,'2026-12-19 10:03:26'),
(3,3,NULL,8,'Pengajuan klaim untuk Earbuds putih (FND-0246) sedang diperiksa oleh petugas.',0,'2026-12-19 10:03:26'),
(4,NULL,1,6,'Laporan kehilangan baru LST-0248 (Laptop ASUS Zenbook) menunggu verifikasi.',0,'2026-12-19 10:03:26'),
(5,NULL,1,7,'Laporan penemuan baru FND-0247 (Botol minum biru) menunggu verifikasi.',0,'2026-12-19 10:03:26'),
(6,NULL,1,8,'Klaim baru masuk dari Alya Maheswari untuk Earbuds putih (FND-0246).',0,'2026-12-19 10:03:26'),
(7,5,NULL,12,'Laporan kehilangan STNK (LST-0251) berhasil dikirim dan menunggu verifikasi petugas.',0,'2026-12-20 10:13:44'),
(8,NULL,1,12,'Laporan kehilangan baru LST-0251 (STNK) dari Umi Sari Fatchul Ulum menunggu verifikasi.',0,'2026-12-20 10:13:44');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `report_photos`
--

DROP TABLE IF EXISTS `report_photos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `report_photos` (
  `photo_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `report_id` bigint(20) unsigned NOT NULL,
  `photo_url` varchar(500) NOT NULL,
  `uploaded_by` bigint(20) unsigned DEFAULT NULL,
  `uploaded_by_admin` bigint(20) unsigned DEFAULT NULL,
  `uploaded_at` datetime NOT NULL DEFAULT current_timestamp(),
  `angle` enum('front','back','side','detail') NOT NULL DEFAULT 'front',
  PRIMARY KEY (`photo_id`),
  KEY `idx_report_photos_report` (`report_id`),
  KEY `idx_report_photos_uploader` (`uploaded_by`),
  KEY `idx_report_photos_admin` (`uploaded_by_admin`),
  CONSTRAINT `fk_report_photos_admin` FOREIGN KEY (`uploaded_by_admin`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_report_photos_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_report_photos_user` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `report_photos`
--

LOCK TABLES `report_photos` WRITE;
/*!40000 ALTER TABLE `report_photos` DISABLE KEYS */;
INSERT INTO `report_photos` VALUES
(1,1,'assets/images/items/Dompet.jpg',NULL,1,'2026-12-19 10:03:26','front'),
(2,1,'assets/images/items/Dompet.jpg',NULL,1,'2026-12-19 10:03:26','back'),
(3,1,'assets/images/items/Dompet.jpg',NULL,1,'2026-12-19 10:03:26','side'),
(4,2,'assets/images/imgFotoBotolMinum.png',NULL,1,'2026-12-19 10:03:26','front'),
(5,2,'assets/images/imgFotoBotolMinum.png',NULL,1,'2026-12-19 10:03:26','back'),
(6,2,'assets/images/imgFotoBotolMinum.png',NULL,1,'2026-12-19 10:03:26','side'),
(7,3,'assets/images/imgFotoKunci.png',NULL,1,'2026-12-19 10:03:26','front'),
(8,3,'assets/images/imgFotoKunci.png',NULL,1,'2026-12-19 10:03:26','back'),
(9,3,'assets/images/imgFotoKunci.png',NULL,1,'2026-12-19 10:03:26','side'),
(10,4,'assets/images/imgFotoHeadset.png',NULL,1,'2026-12-19 10:03:26','front'),
(11,4,'assets/images/imgFotoHeadset.png',NULL,1,'2026-12-19 10:03:26','back'),
(12,4,'assets/images/imgFotoHeadset.png',NULL,1,'2026-12-19 10:03:26','side'),
(13,5,'assets/images/imgFotoTasRansel.png',NULL,1,'2026-12-19 10:03:26','front'),
(14,5,'assets/images/imgFotoTasRansel.png',NULL,1,'2026-12-19 10:03:26','back'),
(15,5,'assets/images/imgFotoTasRansel.png',NULL,1,'2026-12-19 10:03:26','side'),
(16,7,'assets/images/imgFotoBotolMinum.png',NULL,1,'2026-12-19 10:03:26','front'),
(17,8,'assets/images/imgFotoHeadset.png',NULL,1,'2026-12-19 10:03:26','front'),
(21,13,'assets/images/items/Helm.jpg',NULL,1,'2026-12-20 10:57:07','front'),
(22,13,'assets/images/items/Helm.jpg',NULL,1,'2026-12-20 10:57:07','back'),
(23,13,'assets/images/items/Helm.jpg',NULL,1,'2026-12-20 10:57:07','side'),
(24,14,'assets/images/items/Jam Tangan.jpg',NULL,1,'2026-12-20 10:57:07','front'),
(25,14,'assets/images/items/Jam Tangan.jpg',NULL,1,'2026-12-20 10:57:07','back'),
(26,14,'assets/images/items/Jam Tangan.jpg',NULL,1,'2026-12-20 10:57:07','side'),
(27,15,'assets/images/items/Kunci kos.jpg',NULL,1,'2026-12-20 10:57:07','front'),
(28,15,'assets/images/items/Kunci kos.jpg',NULL,1,'2026-12-20 10:57:07','back'),
(29,15,'assets/images/items/Kunci kos.jpg',NULL,1,'2026-12-20 10:57:07','side'),
(30,16,'assets/images/items/stnk.jpg',NULL,1,'2026-12-20 10:57:07','front'),
(31,16,'assets/images/items/stnk.jpg',NULL,1,'2026-12-20 10:57:07','back'),
(32,16,'assets/images/items/stnk.jpg',NULL,1,'2026-12-20 10:57:07','side');
/*!40000 ALTER TABLE `report_photos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reports`
--

DROP TABLE IF EXISTS `reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reports` (
  `report_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `admin_id` bigint(20) unsigned DEFAULT NULL,
  `category_id` bigint(20) unsigned NOT NULL,
  `report_type` enum('lost','found') NOT NULL,
  `item_name` varchar(180) NOT NULL,
  `description` text NOT NULL,
  `private_details` text DEFAULT NULL,
  `location` varchar(180) NOT NULL,
  `report_date` datetime NOT NULL,
  `status` enum('pending','verified','published','claim','returned','closed','rejected') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `public_code` varchar(32) DEFAULT NULL,
  `finder_name` varchar(120) DEFAULT NULL,
  `storage_location` varchar(180) DEFAULT NULL,
  PRIMARY KEY (`report_id`),
  UNIQUE KEY `uq_reports_public_code` (`public_code`),
  KEY `idx_reports_user` (`user_id`),
  KEY `idx_reports_category` (`category_id`),
  KEY `idx_reports_status` (`status`),
  KEY `idx_reports_admin` (`admin_id`),
  CONSTRAINT `fk_reports_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL,
  CONSTRAINT `fk_reports_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  CONSTRAINT `fk_reports_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reports`
--

LOCK TABLES `reports` WRITE;
/*!40000 ALTER TABLE `reports` DISABLE KEYS */;
INSERT INTO `reports` VALUES
(1,NULL,1,1,'found','Dompet Hitam','Dompet berwarna hitam bahan kulit sintetis ditemukan di area ruang kelas.','Berisi 2 kartu ATM dan kartu mahasiswa atas nama inisial R.P., ada stiker kecil di lipatan dalam.','Ruang Kelas A3','2026-01-12 10:15:00','published','2026-12-19 10:03:26','FND-0101','Mahasiswa UMS','Pos Induk Â· Loker A1'),
(2,NULL,1,4,'found','Botol Minum','Botol minum warna biru metalik dengan tutup ulir.','Ada goresan halus di bagian bawah botol dan stiker nama pudar.','Perpustakaan','2026-01-12 13:20:00','published','2026-12-19 10:03:26','FND-0102','Petugas Perpus','Pos Induk Â· Rak B2'),
(3,NULL,1,1,'found','Kunci','Seikat kunci motor dengan gantungan kulit berwarna hitam.','Terdiri dari 1 kunci motor Honda dan 2 kunci gembok kecil.','Gedung A','2026-01-11 15:45:00','published','2026-12-19 10:03:26','FND-0103','Satpam Gedung A','Pos Keamanan Â· Papan Kunci'),
(4,NULL,1,2,'found','Headset','Headset nirkabel warna putih dengan bantalan telinga empuk.','Ada goresan kecil di engsel kiri dan baterai tersisa 40%.','Lobby','2026-01-10 09:30:00','published','2026-12-19 10:03:26','FND-0104','Dian Saras','Pos Induk Â· Lemari Elektronik'),
(5,NULL,1,5,'found','Tas Ransel','Tas ransel hitam berbahan kanvas dengan tali bahu empuk.','Di saku depan terdapat charger type-C dan buku catatan kecil.','Gedung B','2026-01-09 16:10:00','published','2026-12-19 10:03:26','FND-0105','Petugas Kebersihan','Pos Induk Â· Rak Tas'),
(6,2,NULL,2,'lost','Laptop ASUS Zenbook','Laptop tipis warna silver ukuran 14 inci tertinggal setelah praktikum.','Terdapat stiker fakultas di pojok kanan bawah dan sleeve abu-abu.','Lab Komputer B','2025-05-24 11:00:00','pending','2026-12-19 10:03:26','LST-0248',NULL,NULL),
(7,4,NULL,4,'found','Botol minum biru','Botol minum biru ukuran 750ml tertinggal di meja baca lantai 2.','Tutup botol berwarna hitam dengan tali pegangan.','Perpustakaan Pusat','2025-05-24 14:20:00','pending','2026-12-19 10:03:26','FND-0247','Dewi Anggraini','Pos Perpustakaan'),
(8,NULL,1,2,'found','Earbuds putih','Earbuds TWS warna putih lengkap dengan charging case.','Nomor seri bagian dalam tutup case: TW-88412-ID.','Gedung C - Lobi','2025-05-23 10:05:00','claim','2026-12-19 10:03:26','FND-0246','Petugas Lobi C','Pos Induk Â· Lemari Elektronik'),
(9,2,NULL,1,'lost','Dompet kulit coklat','Dompet kulit warna coklat tua hilang saat jam istirahat siang.','Berisi KTM, SIM C, dan beberapa struk belanja.','Kantin Pusat','2025-05-23 12:30:00','published','2026-12-19 10:03:26','LST-0245',NULL,NULL),
(10,3,NULL,3,'lost','Kartu Mahasiswa (KTM)','Kartu Tanda Mahasiswa UMS terjatuh di sekitar area parkir motor.','NIM L300240011 atas nama Umi Sari.','Area Parkir FEB','2025-05-22 08:45:00','returned','2026-12-19 10:03:26','LST-0244',NULL,NULL),
(12,5,NULL,3,'lost','STNK','Stnk dengan AA 08123 ADedjhgsdjgs','Stnk dengan AA 08123 AD','Kampus 2','2026-12-20 04:11:00','pending','2026-12-20 10:13:44','LST-0251',NULL,NULL),
(13,NULL,1,1,'found','Helm','Helm half-face ditemukan tertinggal di atas spion motor area parkiran.','Tali pengait sedikit tergores dan terdapat stiker kecil di sisi kanan.','Kampus 2 (Pabelan) - Pos Satpam | Area parkiran motor sebelah barat','2026-12-20 10:57:07','published','2026-12-20 10:57:07','FND-0106','Petugas Pos','Pos Induk Lost & Found'),
(14,NULL,1,1,'found','Jam Tangan','Jam tangan analog tali strap ditemukan di meja mahasiswa setelah perkuliahan.','Bagian belakang casing terdapat goresan tipis dan jarum detik aktif.','Kampus 1 (Pabelan) - Gedung D (FIK) | Ruang kelas lantai 2 meja depan','2026-12-20 10:57:07','published','2026-12-20 10:57:07','FND-0107','Petugas Pos','Pos Induk Lost & Found'),
(15,NULL,1,1,'found','Kunci Kos','Seikat kunci kos dengan gantungan kunci ditemukan di bangku selasar.','Terdiri dari 2 anak kunci pintu dan 1 kunci gembok kecil.','Kampus 2 (Pabelan) - Gedung G (FEB) | Selasar lantai 1 dekat ruang baca','2026-12-20 10:57:07','published','2026-12-20 10:57:07','FND-0108','Petugas Pos','Pos Induk Lost & Found'),
(16,NULL,1,3,'found','STNK Motor','Lembar STNK kendaraan bermotor dalam plastik pelindung ditemukan di area parkir.','Nomor polisi dan nama pemilik tercetak di lembar STNK untuk dicocokkan dengan KTP/KTM.','Kampus 1 (Pabelan) - Gedung O (Auditorium) | Halaman parkir utara','2026-12-20 10:57:07','published','2026-12-20 10:57:07','FND-0109','Petugas Pos','Pos Induk Lost & Found');
/*!40000 ALTER TABLE `reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `nim` varchar(30) DEFAULT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(2,'Raka Pratama','L300240001','mahasiswa@ums.ac.id','$argon2id$v=19$m=65536,t=4,p=1$LmsybEx4VVhaNkZGSFJsdw$9dyNPgw11ZJ/YIPrEvHFe8b+Ui9/7alspQvwBcg4gzs','2026-12-19 10:03:26'),
(3,'Alya Maheswari','L300240011','alya@ums.ac.id','$argon2id$v=19$m=65536,t=4,p=1$LmsybEx4VVhaNkZGSFJsdw$9dyNPgw11ZJ/YIPrEvHFe8b+Ui9/7alspQvwBcg4gzs','2026-12-19 10:03:26'),
(4,'Dewi Anggraini','L400240004','dewi@ums.ac.id','$argon2id$v=19$m=65536,t=4,p=1$LmsybEx4VVhaNkZGSFJsdw$9dyNPgw11ZJ/YIPrEvHFe8b+Ui9/7alspQvwBcg4gzs','2026-12-19 10:03:26'),
(5,'Umi Sari Fatchul Ulum','L3002400001','l300240011@student.ums.ac.id','$argon2id$v=19$m=65536,t=4,p=1$LmsybEx4VVhaNkZGSFJsdw$9dyNPgw11ZJ/YIPrEvHFe8b+Ui9/7alspQvwBcg4gzs','2026-12-20 10:10:31');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `verifications`
--

DROP TABLE IF EXISTS `verifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `verifications` (
  `verification_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint(20) unsigned NOT NULL,
  `report_id` bigint(20) unsigned DEFAULT NULL,
  `claim_id` bigint(20) unsigned DEFAULT NULL,
  `verification_type` enum('report','claim') NOT NULL,
  `verification_status` enum('approved','rejected') NOT NULL,
  `notes` text DEFAULT NULL,
  `verified_at` datetime NOT NULL DEFAULT current_timestamp(),
  `check_method` enum('physical','document','photo','other') DEFAULT NULL,
  PRIMARY KEY (`verification_id`),
  KEY `idx_verifications_admin` (`admin_id`),
  KEY `idx_verifications_report` (`report_id`),
  KEY `idx_verifications_claim` (`claim_id`),
  CONSTRAINT `fk_verifications_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_verifications_claim` FOREIGN KEY (`claim_id`) REFERENCES `claims` (`claim_id`) ON DELETE CASCADE,
  CONSTRAINT `fk_verifications_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `verifications`
--

LOCK TABLES `verifications` WRITE;
/*!40000 ALTER TABLE `verifications` DISABLE KEYS */;
INSERT INTO `verifications` VALUES
(1,1,1,NULL,'report','approved','Barang diterima lengkap dengan 3 foto sudut dan disimpan di Loker A1.','2026-12-19 10:03:26','physical'),
(2,1,9,NULL,'report','approved','Laporan kehilangan valid dan dipublikasikan ke papan informasi.','2026-12-19 10:03:26','document');
/*!40000 ALTER TABLE `verifications` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-20 10:57:28
