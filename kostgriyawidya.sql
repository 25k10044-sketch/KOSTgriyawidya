-- ========================================================
-- KOS GRIYA WIDYA 2 - PRODUCTION DATABASE DUMP FOR AIVEN
-- Target Database Engine: MySQL 8.0+ / Aiven Cloud
-- Generated At: 2026-11-30 07:52:02
-- Includes: Schemas, Initial Data, and Database Triggers
-- ========================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+00:00';
/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8mb4 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;

-- --------------------------------------------------------
-- Table structure for `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tenant',
  `phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `google_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registration_status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

LOCK TABLES `users` WRITE;
INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `role`, `phone`, `is_active`, `google_id`, `registration_status`, `created_at`, `updated_at`) VALUES (1, 'PEMILIK KOST', 'owner@kosgriyawidya2.com', NULL, '$2y$12$gSswVfDcczaI3TySCbr16erQQKXH81/gi3M3Z4TILuJu8sWw20Lwm', NULL, 'owner', NULL, 1, NULL, 'approved', '2026-11-11 08:14:43', '2026-11-19 07:04:14');
INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `role`, `phone`, `is_active`, `google_id`, `registration_status`, `created_at`, `updated_at`) VALUES (2, 'Pak Prayit', 'warden@kosgriyawidya2.com', NULL, '$2y$12$..jqmlUkNYUjlK60D/YbVeRFkm69ozICmbRoDqdzkrox9IJFQTnp2', 'WFthfJSyjqgMeMoqWcIMR1m8ekDsvP0S0GEKMmNpPkmy936AWhuodfNVFy1Z', 'warden', NULL, 1, NULL, 'approved', '2026-11-11 08:14:44', '2026-11-30 07:17:33');
INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `role`, `phone`, `is_active`, `google_id`, `registration_status`, `created_at`, `updated_at`) VALUES (3, 'CECILIA ROSITA MARTINS FERNAND', '25k10044@student.unika.ac.id', NULL, '$2y$12$0jnqb6iQ1J7k3z2hFef4Leh0sU3mF7z52QKOCKYe1hCf0Dpu1BjZi', NULL, 'tenant', '62851 8480 6448', 1, '100766260152545035856', 'approved', '2026-11-11 10:59:55', '2026-11-11 11:05:14');
INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `role`, `phone`, `is_active`, `google_id`, `registration_status`, `created_at`, `updated_at`) VALUES (6, 'Thalia chelsy vivian', 'thalia@griya.com', NULL, '$2y$12$h.uYsZ4nlL0P15T77f0M6eISLO0D0y5WDoNXOaSB0NhTeLnaCpTQ.', NULL, 'tenant', '6285728874674', 1, NULL, 'approved', '2026-11-24 04:55:31', '2026-11-24 04:56:32');
UNLOCK TABLES;

-- --------------------------------------------------------
-- Table structure for `rooms`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `rooms`;
CREATE TABLE `rooms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `size` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'vacant',
  `monthly_price` int unsigned NOT NULL,
  `photo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tenant_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rooms_name_unique` (`name`),
  KEY `rooms_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `rooms_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

LOCK TABLES `rooms` WRITE;
INSERT INTO `rooms` (`id`, `name`, `type`, `size`, `status`, `monthly_price`, `photo_path`, `tenant_id`, `created_at`, `updated_at`) VALUES (1, '35', 'Standard', '3x3', 'occupied', 700000, NULL, 3, '2026-11-11 10:31:09', '2026-11-11 11:05:14');
INSERT INTO `rooms` (`id`, `name`, `type`, `size`, `status`, `monthly_price`, `photo_path`, `tenant_id`, `created_at`, `updated_at`) VALUES (2, '34', 'Standard', '3x3', 'vacant', 700000, 'rooms/DJL0lHGWr4PwgLVP1FOHDSZngCZha2CYkurbG2Ts.jpg', NULL, '2026-11-14 03:04:53', '2026-11-14 03:04:53');
INSERT INTO `rooms` (`id`, `name`, `type`, `size`, `status`, `monthly_price`, `photo_path`, `tenant_id`, `created_at`, `updated_at`) VALUES (3, 'kamar 19', 'Standard', '3x3', 'occupied', 700000, NULL, 6, '2026-11-24 04:45:06', '2026-11-24 04:56:32');
UNLOCK TABLES;

-- --------------------------------------------------------
-- Table structure for `bills`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `bills`;
CREATE TABLE `bills` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` bigint unsigned NOT NULL,
  `billing_month` date NOT NULL,
  `amount` int unsigned NOT NULL,
  `due_date` date NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bills_tenant_id_billing_month_unique` (`tenant_id`,`billing_month`),
  CONSTRAINT `bills_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

LOCK TABLES `bills` WRITE;
INSERT INTO `bills` (`id`, `tenant_id`, `billing_month`, `amount`, `due_date`, `status`, `created_at`, `updated_at`) VALUES (1, 3, '2026-11-01', 700000, '2026-11-07', 'paid', '2026-11-11 11:42:12', '2026-11-14 02:23:05');
INSERT INTO `bills` (`id`, `tenant_id`, `billing_month`, `amount`, `due_date`, `status`, `created_at`, `updated_at`) VALUES (2, 3, '2026-12-01', 700000, '2026-12-07', 'unpaid', '2026-11-15 06:25:44', '2026-11-15 06:25:44');
UNLOCK TABLES;

-- --------------------------------------------------------
-- Table structure for `payment_proofs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `payment_proofs`;
CREATE TABLE `payment_proofs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `bill_id` bigint unsigned NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mime_type` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_size` bigint unsigned DEFAULT NULL,
  `sha256` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `verified_by` bigint unsigned DEFAULT NULL,
  `review_note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_proofs_bill_id_foreign` (`bill_id`),
  KEY `payment_proofs_verified_by_foreign` (`verified_by`),
  CONSTRAINT `payment_proofs_bill_id_foreign` FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payment_proofs_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

LOCK TABLES `payment_proofs` WRITE;
INSERT INTO `payment_proofs` (`id`, `bill_id`, `file_path`, `original_name`, `mime_type`, `file_size`, `sha256`, `status`, `verified_by`, `review_note`, `created_at`, `updated_at`) VALUES (1, 1, 'payment-proofs/iIg2Vu7Co8DDYoRkCGipjZSINoEC6oXMRW07aM4N.jpg', NULL, NULL, NULL, NULL, 'approved', 2, NULL, '2026-11-14 02:22:28', '2026-11-14 02:23:05');
UNLOCK TABLES;

-- --------------------------------------------------------
-- Table structure for `resident_messages`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `resident_messages`;
CREATE TABLE `resident_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `resident_messages_user_id_foreign` (`user_id`),
  CONSTRAINT `resident_messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

LOCK TABLES `resident_messages` WRITE;
INSERT INTO `resident_messages` (`id`, `user_id`, `title`, `body`, `read_at`, `created_at`, `updated_at`) VALUES (1, 3, 'Pembayaran dikonfirmasi', 'Pembayaran bulan November 2026 telah diterima.', '2026-11-17 04:07:53', '2026-11-14 02:23:05', '2026-11-17 04:07:53');
UNLOCK TABLES;

-- --------------------------------------------------------
-- Table structure for `property_photos`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `property_photos`;
CREATE TABLE `property_photos` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

LOCK TABLES `property_photos` WRITE;
INSERT INTO `property_photos` (`id`, `path`, `created_at`, `updated_at`) VALUES (2, 'property-photos/S7btSUDqDpSbymcDI8cm3iJD8EJ1TdGBy2OfOFGb.jpg', '2026-11-24 04:06:10', '2026-11-24 04:06:10');
UNLOCK TABLES;

-- --------------------------------------------------------
-- Table structure for `database_trigger_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `database_trigger_logs`;
CREATE TABLE `database_trigger_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `table_name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `action` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `record_id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_values` text COLLATE utf8mb4_unicode_ci,
  `new_values` text COLLATE utf8mb4_unicode_ci,
  `performed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `database_trigger_logs_table_name_action_index` (`table_name`,`action`),
  KEY `database_trigger_logs_performed_at_index` (`performed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `error_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `error_logs`;
CREATE TABLE `error_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `severity` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'error',
  `exception_class` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `file` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `line` int DEFAULT NULL,
  `url` varchar(1000) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `method` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `context` json DEFAULT NULL,
  `stack_trace` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `error_logs_severity_created_at_index` (`severity`,`created_at`),
  KEY `error_logs_user_id_foreign` (`user_id`),
  CONSTRAINT `error_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for `migrations`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

LOCK TABLES `migrations` WRITE;
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1, '0001_01_01_000000_create_users_table', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2, '0001_01_01_000001_create_cache_table', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3, '0001_01_01_000002_create_jobs_table', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4, '2026_11_11_000001_add_roles_to_users_table', 2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5, '2026_11_11_000002_create_rooms_table', 2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6, '2026_11_11_000003_create_bills_table', 2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7, '2026_11_11_000004_create_payment_proofs_table', 2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8, '2026_11_11_000005_create_resident_messages_table', 2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9, '2026_11_11_000006_create_property_photos_table', 3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10, '2026_11_11_000007_add_registration_status_to_users_table', 4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11, '2026_11_19_045734_add_verification_metadata_to_payment_proofs_table', 5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13, '2026_11_30_000001_create_error_logs_table', 6);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14, '2026_11_30_000002_create_database_trigger_logs_table', 6);
UNLOCK TABLES;

-- ========================================================
-- DATABASE TRIGGERS FOR AUDIT LOGGING
-- ========================================================
DROP TRIGGER IF EXISTS `trg_bills_after_insert`;
DROP TRIGGER IF EXISTS `trg_bills_after_update`;
DROP TRIGGER IF EXISTS `trg_bills_after_delete`;
DROP TRIGGER IF EXISTS `trg_proofs_after_insert`;
DROP TRIGGER IF EXISTS `trg_proofs_after_update`;
DROP TRIGGER IF EXISTS `trg_proofs_after_delete`;
DROP TRIGGER IF EXISTS `trg_rooms_after_insert`;
DROP TRIGGER IF EXISTS `trg_rooms_after_update`;
DROP TRIGGER IF EXISTS `trg_users_after_update`;

DELIMITER //
CREATE TRIGGER `trg_bills_after_insert` AFTER INSERT ON `bills`
FOR EACH ROW
BEGIN
    INSERT INTO `database_trigger_logs` (`table_name`, `action`, `record_id`, `old_values`, `new_values`, `performed_at`)
    VALUES (
        'bills',
        'INSERT',
        NEW.id,
        NULL,
        JSON_OBJECT('tenant_id', NEW.tenant_id, 'amount', NEW.amount, 'status', NEW.status, 'due_date', NEW.due_date),
        NOW()
    );
END//
CREATE TRIGGER `trg_bills_after_update` AFTER UPDATE ON `bills`
FOR EACH ROW
BEGIN
    INSERT INTO `database_trigger_logs` (`table_name`, `action`, `record_id`, `old_values`, `new_values`, `performed_at`)
    VALUES (
        'bills',
        'UPDATE',
        NEW.id,
        JSON_OBJECT('amount', OLD.amount, 'status', OLD.status),
        JSON_OBJECT('amount', NEW.amount, 'status', NEW.status),
        NOW()
    );
END//
CREATE TRIGGER `trg_bills_after_delete` AFTER DELETE ON `bills`
FOR EACH ROW
BEGIN
    INSERT INTO `database_trigger_logs` (`table_name`, `action`, `record_id`, `old_values`, `new_values`, `performed_at`)
    VALUES (
        'bills',
        'DELETE',
        OLD.id,
        JSON_OBJECT('tenant_id', OLD.tenant_id, 'amount', OLD.amount, 'status', OLD.status),
        NULL,
        NOW()
    );
END//
CREATE TRIGGER `trg_proofs_after_insert` AFTER INSERT ON `payment_proofs`
FOR EACH ROW
BEGIN
    INSERT INTO `database_trigger_logs` (`table_name`, `action`, `record_id`, `old_values`, `new_values`, `performed_at`)
    VALUES (
        'payment_proofs',
        'INSERT',
        NEW.id,
        NULL,
        JSON_OBJECT('bill_id', NEW.bill_id, 'status', NEW.status, 'file_path', NEW.file_path),
        NOW()
    );
END//
CREATE TRIGGER `trg_proofs_after_update` AFTER UPDATE ON `payment_proofs`
FOR EACH ROW
BEGIN
    INSERT INTO `database_trigger_logs` (`table_name`, `action`, `record_id`, `old_values`, `new_values`, `performed_at`)
    VALUES (
        'payment_proofs',
        'UPDATE',
        NEW.id,
        JSON_OBJECT('status', OLD.status, 'review_note', OLD.review_note),
        JSON_OBJECT('status', NEW.status, 'review_note', NEW.review_note, 'verified_by', NEW.verified_by),
        NOW()
    );
END//
CREATE TRIGGER `trg_proofs_after_delete` AFTER DELETE ON `payment_proofs`
FOR EACH ROW
BEGIN
    INSERT INTO `database_trigger_logs` (`table_name`, `action`, `record_id`, `old_values`, `new_values`, `performed_at`)
    VALUES (
        'payment_proofs',
        'DELETE',
        OLD.id,
        JSON_OBJECT('bill_id', OLD.bill_id, 'status', OLD.status),
        NULL,
        NOW()
    );
END//
CREATE TRIGGER `trg_rooms_after_insert` AFTER INSERT ON `rooms`
FOR EACH ROW
BEGIN
    INSERT INTO `database_trigger_logs` (`table_name`, `action`, `record_id`, `old_values`, `new_values`, `performed_at`)
    VALUES (
        'rooms',
        'INSERT',
        NEW.id,
        NULL,
        JSON_OBJECT('name', NEW.name, 'type', NEW.type, 'status', NEW.status, 'monthly_price', NEW.monthly_price),
        NOW()
    );
END//
CREATE TRIGGER `trg_rooms_after_update` AFTER UPDATE ON `rooms`
FOR EACH ROW
BEGIN
    INSERT INTO `database_trigger_logs` (`table_name`, `action`, `record_id`, `old_values`, `new_values`, `performed_at`)
    VALUES (
        'rooms',
        'UPDATE',
        NEW.id,
        JSON_OBJECT('name', OLD.name, 'status', OLD.status, 'tenant_id', OLD.tenant_id),
        JSON_OBJECT('name', NEW.name, 'status', NEW.status, 'tenant_id', NEW.tenant_id),
        NOW()
    );
END//
CREATE TRIGGER `trg_users_after_update` AFTER UPDATE ON `users`
FOR EACH ROW
BEGIN
    INSERT INTO `database_trigger_logs` (`table_name`, `action`, `record_id`, `old_values`, `new_values`, `performed_at`)
    VALUES (
        'users',
        'UPDATE',
        NEW.id,
        JSON_OBJECT('is_active', OLD.is_active, 'registration_status', OLD.registration_status, 'role', OLD.role),
        JSON_OBJECT('is_active', NEW.is_active, 'registration_status', NEW.registration_status, 'role', NEW.role),
        NOW()
    );
END//
DELIMITER ;

SET FOREIGN_KEY_CHECKS = 1;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
-- Dump complete.
