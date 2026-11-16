-- =====================================================================
-- SIGNET Master Admin Database Schema Migration
-- File: database/master_admin.sql
-- Karakteristik: ADDITIVE & IDEMPOTENT (Aman dijalankan berulang kali)
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Tambahkan 'master_admin' dan 'dosen' ke ENUM users.role
ALTER TABLE `users` MODIFY COLUMN `role` ENUM('mahasiswa','staff_tu','verifikator','penandatangan','dosen','master_admin') NOT NULL;

-- 2. Tabel Profil Master Admin (Pola sama dengan students/lecturers/staff)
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

-- 3. Tambahkan kolom pendukung ke academic_units & audit_logs
DROP PROCEDURE IF EXISTS add_signet_master_columns;
DELIMITER //
CREATE PROCEDURE add_signet_master_columns()
BEGIN
    -- letter_format di academic_units
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS 
        WHERE table_schema = DATABASE() AND table_name = 'academic_units' AND column_name = 'letter_format'
    ) THEN
        ALTER TABLE `academic_units` ADD COLUMN `letter_format` VARCHAR(150) NULL DEFAULT '{urut}/{code}/{jenis}/{bulan}/{tahun}';
    END IF;

    -- degree_level di academic_units
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS 
        WHERE table_schema = DATABASE() AND table_name = 'academic_units' AND column_name = 'degree_level'
    ) THEN
        ALTER TABLE `academic_units` ADD COLUMN `degree_level` VARCHAR(20) NULL DEFAULT 'D4';
    END IF;

    -- admin_user_id di academic_units
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS 
        WHERE table_schema = DATABASE() AND table_name = 'academic_units' AND column_name = 'admin_user_id'
    ) THEN
        ALTER TABLE `academic_units` ADD COLUMN `admin_user_id` INT NULL;
    END IF;

    -- is_active di academic_units
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS 
        WHERE table_schema = DATABASE() AND table_name = 'academic_units' AND column_name = 'is_active'
    ) THEN
        ALTER TABLE `academic_units` ADD COLUMN `is_active` TINYINT(1) DEFAULT 1;
    END IF;

    -- academic_unit_id di audit_logs
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS 
        WHERE table_schema = DATABASE() AND table_name = 'audit_logs' AND column_name = 'academic_unit_id'
    ) THEN
        ALTER TABLE `audit_logs` ADD COLUMN `academic_unit_id` INT NULL;
    END IF;
END //
DELIMITER ;

CALL add_signet_master_columns();
DROP PROCEDURE IF EXISTS add_signet_master_columns;

-- 4. Tabel Afiliasi Dosen (Lecturer Affiliations - multi unit per dosen)
CREATE TABLE IF NOT EXISTS `lecturer_affiliations` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `lecturer_id` INT NOT NULL,
    `academic_unit_id` INT NOT NULL,
    `is_primary` TINYINT(1) DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`academic_unit_id`) REFERENCES `academic_units`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uq_lecturer_unit` (`lecturer_id`, `academic_unit_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Jabatan (Positions)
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

-- 6. Tabel Riwayat Jabatan & Dampak Dokumen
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

SET FOREIGN_KEY_CHECKS = 1;
