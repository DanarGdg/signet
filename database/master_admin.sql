-- =====================================================================
-- SIGNET — Master Admin Database Migration
-- File: database/master_admin.sql
-- Sifat: ADDITIVE & IDEMPOTENT (aman dijalankan berulang kali)
-- Tidak menghapus tabel/kolom/data yang sudah ada.
--
-- Urutan pakai di HeidiSQL (pada database db_signet):
--   1. Jalankan file ini.
--   2. Jalankan database/seeds_master_admin.sql.
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. Peran master_admin pada tabel users
--    Nilai lama dipertahankan; 'dosen' ikut ditambahkan karena dipakai
--    beberapa alur aplikasi yang sudah ada.
-- ---------------------------------------------------------------------
ALTER TABLE `users`
    MODIFY COLUMN `role` ENUM('mahasiswa','staff_tu','verifikator','penandatangan','dosen','master_admin')
    NOT NULL;

-- ---------------------------------------------------------------------
-- 2. Profil Master Admin (pola sama dengan students/lecturers/staff)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `nip` VARCHAR(30) NOT NULL UNIQUE,
    `name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(20) NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Kolom tambahan academic_units
--    Ditambahkan kondisional via information_schema + prepared statement
--    supaya aman dijalankan berulang tanpa error "Duplicate column".
-- ---------------------------------------------------------------------
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `academic_units` ADD COLUMN `letter_format` VARCHAR(150) NULL DEFAULT ''{urut}/{code}/{jenis}/{bulan}/{tahun}''',
        'DO 0'
    )
    FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE()
      AND table_name = 'academic_units'
      AND column_name = 'letter_format'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `academic_units` ADD COLUMN `degree_level` VARCHAR(20) NULL DEFAULT ''D4''',
        'DO 0'
    )
    FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE()
      AND table_name = 'academic_units'
      AND column_name = 'degree_level'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `academic_units` ADD COLUMN `admin_user_id` INT NULL',
        'DO 0'
    )
    FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE()
      AND table_name = 'academic_units'
      AND column_name = 'admin_user_id'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `academic_units` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1',
        'DO 0'
    )
    FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE()
      AND table_name = 'academic_units'
      AND column_name = 'is_active'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 4. Kolom tambahan audit_logs (untuk halaman Log Audit)
-- ---------------------------------------------------------------------
SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `audit_logs` ADD COLUMN `academic_unit_id` INT NULL',
        'DO 0'
    )
    FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE()
      AND table_name = 'audit_logs'
      AND column_name = 'academic_unit_id'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `audit_logs` ADD COLUMN `object_label` VARCHAR(255) NULL',
        'DO 0'
    )
    FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE()
      AND table_name = 'audit_logs'
      AND column_name = 'object_label'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @sql = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE `audit_logs` ADD COLUMN `changes_json` TEXT NULL',
        'DO 0'
    )
    FROM information_schema.COLUMNS
    WHERE table_schema = DATABASE()
      AND table_name = 'audit_logs'
      AND column_name = 'changes_json'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 5. Afiliasi dosen ke unit (satu dosen boleh lebih dari satu unit)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `lecturer_affiliations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `lecturer_id` INT NOT NULL,
    `academic_unit_id` INT NOT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`academic_unit_id`) REFERENCES `academic_units`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uq_lecturer_unit` (`lecturer_id`, `academic_unit_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 6. Jabatan (pemegang aktif + masa berlaku)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `positions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `academic_unit_id` INT NOT NULL,
    `lecturer_id` INT NULL,
    `status` ENUM('definitif', 'plt', 'kosong') NOT NULL DEFAULT 'definitif',
    `start_date` DATE NULL,
    `end_date` DATE NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`academic_unit_id`) REFERENCES `academic_units`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 7. Riwayat jabatan + snapshot jumlah dokumen terdampak
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `position_history` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `position_id` INT NOT NULL,
    `previous_lecturer_id` INT NULL,
    `new_lecturer_id` INT NULL,
    `status` ENUM('definitif', 'plt', 'kosong') NOT NULL DEFAULT 'definitif',
    `start_date` DATE NULL,
    `end_date` DATE NULL,
    `affected_documents_count` INT NOT NULL DEFAULT 0,
    `notes` TEXT NULL,
    `changed_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`position_id`) REFERENCES `positions`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`previous_lecturer_id`) REFERENCES `lecturers`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`new_lecturer_id`) REFERENCES `lecturers`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`changed_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 8. Riwayat impor data kampus (validasi + catatan batch)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_import_batches` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `file_name` VARCHAR(255) NOT NULL,
    `total_rows` INT NOT NULL DEFAULT 0,
    `valid_rows` INT NOT NULL DEFAULT 0,
    `invalid_rows` INT NOT NULL DEFAULT 0,
    `status` ENUM('validated','rejected') NOT NULL DEFAULT 'validated',
    `notes` TEXT NULL,
    `created_by` INT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
