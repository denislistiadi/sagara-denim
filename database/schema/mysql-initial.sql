-- ============================================================================
-- Sagara Denim - skema awal MySQL 8.0 / MariaDB 10.6+
-- ============================================================================
-- Impor file ini melalui phpMyAdmin ke database kosong sebelum aplikasi
-- dijalankan. Skema dibuat manual agar deployment shared hosting tidak
-- membutuhkan SSH/Artisan. Tabel framework Laravel ikut disertakan supaya
-- session database, cache database, queue sync, dan rate limit login bekerja.
--
-- Catatan:
-- - Seluruh primary key tabel domain memakai CHAR(36) berisi UUID.
-- - Tabel framework (migrations, sessions, cache, jobs) mengikuti konvensi
--   Laravel dan boleh memakai auto-increment.
-- - File ini tidak menjalankan DROP TABLE. Gunakan database kosong saat impor.
-- - Baris migrations di bawah menandai migration sebagai sudah dijalankan.
--   Dengan begitu `php artisan migrate` di masa depan hanya menjalankan
--   migration baru.
-- ============================================================================

SET NAMES utf8mb4;
SET SESSION explicit_defaults_for_timestamp = ON;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- Framework Laravel
-- ----------------------------------------------------------------------------

CREATE TABLE `migrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration` VARCHAR(255) NOT NULL,
    `batch` INT NOT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`) VALUES
    ('0001_01_01_000000_create_users_table', 1),
    ('0001_01_01_000001_create_cache_table', 1),
    ('0001_01_01_000002_create_jobs_table', 1),
    ('2026_12_09_000001_create_customers_table', 1),
    ('2026_12_09_000002_create_products_table', 1),
    ('2026_12_09_000003_create_materials_table', 1),
    ('2026_12_09_000004_create_order_code_sequences_table', 1),
    ('2026_12_09_000005_create_production_orders_table', 1),
    ('2026_12_09_000006_create_production_order_items_table', 1),
    ('2026_12_09_000007_create_order_status_history_table', 1),
    ('2026_12_09_000008_create_production_logs_table', 1),
    ('2026_12_09_000009_create_stock_movements_table', 1),
    ('2026_12_09_000010_create_login_attempts_table', 1);

CREATE TABLE `users` (
    `id` CHAR(36) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` VARCHAR(32) NOT NULL DEFAULT 'operator',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `remember_token` VARCHAR(100) NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `users_email_unique` (`email`),
    KEY `ix_users_active_name` (`is_active`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
    `email` VARCHAR(255) NOT NULL,
    `token` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
    `id` VARCHAR(255) NOT NULL,
    `user_id` CHAR(36) NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` TEXT NULL,
    `payload` LONGTEXT NOT NULL,
    `last_activity` INT NOT NULL,
    PRIMARY KEY (`id`),
    KEY `sessions_user_id_index` (`user_id`),
    KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
    `key` VARCHAR(255) NOT NULL,
    `value` MEDIUMTEXT NOT NULL,
    `expiration` INT NOT NULL,
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
    `key` VARCHAR(255) NOT NULL,
    `owner` VARCHAR(255) NOT NULL,
    `expiration` INT NOT NULL,
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `queue` VARCHAR(255) NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `attempts` TINYINT UNSIGNED NOT NULL,
    `reserved_at` INT UNSIGNED NULL,
    `available_at` INT UNSIGNED NOT NULL,
    `created_at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
    `id` VARCHAR(255) NOT NULL,
    `name` VARCHAR(255) NOT NULL,
    `total_jobs` INT NOT NULL,
    `pending_jobs` INT NOT NULL,
    `failed_jobs` INT NOT NULL,
    `failed_job_ids` LONGTEXT NOT NULL,
    `options` MEDIUMTEXT NULL,
    `cancelled_at` INT NULL,
    `created_at` INT NOT NULL,
    `finished_at` INT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `uuid` VARCHAR(255) NOT NULL,
    `connection` TEXT NOT NULL,
    `queue` TEXT NOT NULL,
    `payload` LONGTEXT NOT NULL,
    `exception` LONGTEXT NOT NULL,
    `failed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Data master
-- ----------------------------------------------------------------------------

CREATE TABLE `customers` (
    `id` CHAR(36) NOT NULL,
    `code` VARCHAR(32) NOT NULL,
    `name` VARCHAR(160) NOT NULL,
    `phone` VARCHAR(32) NULL,
    `email` VARCHAR(255) NULL,
    `address` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `customers_code_unique` (`code`),
    KEY `ix_customers_active_name` (`is_active`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
    `id` CHAR(36) NOT NULL,
    `code` VARCHAR(32) NOT NULL,
    `name` VARCHAR(160) NOT NULL,
    `size` VARCHAR(16) NULL,
    `color` VARCHAR(64) NULL,
    `description` TEXT NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `products_code_unique` (`code`),
    KEY `ix_products_active_name` (`is_active`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `materials` (
    `id` CHAR(36) NOT NULL,
    `sku` VARCHAR(32) NOT NULL,
    `name` VARCHAR(160) NOT NULL,
    `category` VARCHAR(80) NOT NULL,
    `unit` VARCHAR(16) NOT NULL,
    `stock_qty` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `minimum_stock` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `materials_sku_unique` (`sku`),
    KEY `ix_materials_active_name` (`is_active`, `name`),
    KEY `ix_materials_category_name` (`category`, `name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_code_sequences` (
    `period` VARCHAR(4) NOT NULL,
    `last_number` INT UNSIGNED NOT NULL DEFAULT 0,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Perintah produksi dan workflow
-- ----------------------------------------------------------------------------

CREATE TABLE `production_orders` (
    `id` CHAR(36) NOT NULL,
    `code` VARCHAR(32) NOT NULL,
    `customer_id` CHAR(36) NULL,
    `pic_id` CHAR(36) NULL,
    `created_by_id` CHAR(36) NULL,
    `status` VARCHAR(32) NOT NULL DEFAULT 'menunggu',
    `priority` VARCHAR(32) NOT NULL DEFAULT 'normal',
    `deadline` DATE NULL,
    `total_quantity` INT UNSIGNED NOT NULL DEFAULT 0,
    `notes` TEXT NULL,
    `started_at` TIMESTAMP NULL DEFAULT NULL,
    `completed_at` TIMESTAMP NULL DEFAULT NULL,
    `deleted_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `production_orders_code_unique` (`code`),
    KEY `production_orders_customer_id_index` (`customer_id`),
    KEY `production_orders_pic_id_index` (`pic_id`),
    KEY `production_orders_created_by_id_index` (`created_by_id`),
    KEY `ix_production_orders_status_deadline` (`status`, `deadline`),
    KEY `ix_production_orders_status_completed` (`status`, `completed_at`),
    KEY `ix_production_orders_deleted_at` (`deleted_at`),
    CONSTRAINT `production_orders_customer_id_foreign`
        FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
    CONSTRAINT `production_orders_pic_id_foreign`
        FOREIGN KEY (`pic_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `production_orders_created_by_id_foreign`
        FOREIGN KEY (`created_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `production_order_items` (
    `id` CHAR(36) NOT NULL,
    `production_order_id` CHAR(36) NOT NULL,
    `product_id` CHAR(36) NOT NULL,
    `quantity` INT UNSIGNED NOT NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `production_order_items_production_order_id_index` (`production_order_id`),
    KEY `production_order_items_product_id_index` (`product_id`),
    CONSTRAINT `production_order_items_production_order_id_foreign`
        FOREIGN KEY (`production_order_id`) REFERENCES `production_orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `production_order_items_product_id_foreign`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_status_history` (
    `id` CHAR(36) NOT NULL,
    `production_order_id` CHAR(36) NOT NULL,
    `from_status` VARCHAR(32) NULL,
    `to_status` VARCHAR(32) NOT NULL,
    `changed_by_id` CHAR(36) NULL,
    `notes` TEXT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `order_status_history_production_order_id_index` (`production_order_id`),
    KEY `order_status_history_changed_by_id_index` (`changed_by_id`),
    CONSTRAINT `order_status_history_production_order_id_foreign`
        FOREIGN KEY (`production_order_id`) REFERENCES `production_orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `order_status_history_changed_by_id_foreign`
        FOREIGN KEY (`changed_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `production_logs` (
    `id` CHAR(36) NOT NULL,
    `production_order_id` CHAR(36) NOT NULL,
    `stage` VARCHAR(32) NOT NULL,
    `log_date` DATE NOT NULL,
    `output_qty` INT UNSIGNED NOT NULL DEFAULT 0,
    `reject_qty` INT UNSIGNED NOT NULL DEFAULT 0,
    `scrap_qty` INT UNSIGNED NOT NULL DEFAULT 0,
    `notes` TEXT NULL,
    `created_by_id` CHAR(36) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `production_logs_created_by_id_index` (`created_by_id`),
    KEY `ix_production_logs_order_date` (`production_order_id`, `log_date`),
    KEY `ix_production_logs_log_date` (`log_date`),
    CONSTRAINT `production_logs_production_order_id_foreign`
        FOREIGN KEY (`production_order_id`) REFERENCES `production_orders` (`id`) ON DELETE CASCADE,
    CONSTRAINT `production_logs_created_by_id_foreign`
        FOREIGN KEY (`created_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `stock_movements` (
    `id` CHAR(36) NOT NULL,
    `material_id` CHAR(36) NOT NULL,
    `movement_type` VARCHAR(32) NOT NULL,
    `quantity` DECIMAL(12, 2) NOT NULL,
    `stock_before` DECIMAL(12, 2) NULL,
    `stock_after` DECIMAL(12, 2) NULL,
    `note` TEXT NULL,
    `production_order_id` CHAR(36) NULL,
    `created_by_id` CHAR(36) NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `ix_stock_movements_material_created` (`material_id`, `created_at`),
    KEY `stock_movements_production_order_id_index` (`production_order_id`),
    KEY `stock_movements_created_by_id_index` (`created_by_id`),
    CONSTRAINT `stock_movements_material_id_foreign`
        FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON DELETE CASCADE,
    CONSTRAINT `stock_movements_production_order_id_foreign`
        FOREIGN KEY (`production_order_id`) REFERENCES `production_orders` (`id`) ON DELETE SET NULL,
    CONSTRAINT `stock_movements_created_by_id_foreign`
        FOREIGN KEY (`created_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Keamanan login
-- ----------------------------------------------------------------------------

CREATE TABLE `login_attempts` (
    `id` CHAR(36) NOT NULL,
    `scope` VARCHAR(16) NOT NULL,
    `key_hash` VARCHAR(64) NOT NULL,
    `failures` INT NOT NULL DEFAULT 0,
    `first_failure_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `last_failure_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `blocked_until` TIMESTAMP NULL DEFAULT NULL,
    `expires_at` TIMESTAMP NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_login_attempts_scope_key_hash` (`scope`, `key_hash`),
    KEY `ix_login_attempts_expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- OPSIONAL - akun admin pertama
-- ============================================================================
-- Seeder demo tidak dijalankan di produksi. Jika tidak memiliki akses SSH,
-- buka komentar blok INSERT di bawah melalui phpMyAdmin, lalu segera ganti
-- sandi setelah login pertama.
--
-- Email    : admin@sagara.co.id
-- Sandi    : Admin#2026
-- Hash     : bcrypt cost 12 (kompatibel dengan HASH_DRIVER=bcrypt maupun
--            argon2id karena Laravel mendeteksi algoritma dari hash).
--
-- INSERT INTO `users`
--     (`id`, `email`, `name`, `password`, `role`, `is_active`, `created_at`, `updated_at`)
-- VALUES
--     (
--         '9a7e4f2b-6c1d-4a3e-8f5b-2d1c0e9a8b7f',
--         'admin@sagara.co.id',
--         'Admin Sagara',
--         '$2y$12$88J4mdGS3yakoUYt/0yAFeCJcRXVWnYqHuuPQoOiZIBs2NJ0xGsp6',
--         'admin',
--         1,
--         NOW(),
--         NOW()
--     );
-- ============================================================================
