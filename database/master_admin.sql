-- ============================================================================
-- SIGNET - Master Admin & Unit Review Routing Migration
-- File: database/master_admin.sql
--
-- Purpose:
--   1. Give every document type an explicit first-review destination.
--   2. Provide an index for active unit/scope lookups.
--   3. Backfill existing rows from the current category + owning unit.
--
-- This file is idempotent and contains no DROP statements. Run it with:
--   SOURCE database/master_admin.sql;
-- or open it in HeidiSQL and execute the whole file.
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 1. document_types.review_scope
--    prodi   = initial review by Staff TU of the student's exact Prodi
--    jurusan = initial review by Staff TU of the student's parent Jurusan
--    dosen   = direct to a chosen Dosen; Staff TU is bypassed
-- ----------------------------------------------------------------------------
SET @has_review_scope := (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'document_types'
      AND COLUMN_NAME = 'review_scope'
);

SET @ddl := IF(
    @has_review_scope = 0,
    'ALTER TABLE `document_types`
        ADD COLUMN `review_scope` ENUM(''prodi'',''jurusan'',''dosen'')
        NOT NULL DEFAULT ''prodi''
        COMMENT ''Unit pemeriksa awal: Prodi, Jurusan, atau Dosen langsung''
        AFTER `category`',
    'SELECT 1'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Backfill only when the column is newly created so later edits are preserved.
SET @backfill := IF(
    @has_review_scope = 0,
    'UPDATE `document_types` dt
       LEFT JOIN `academic_units` au ON au.id = dt.academic_unit_id
        SET dt.review_scope = CASE
            WHEN dt.category = ''langsung_dosen'' THEN ''dosen''
            WHEN au.type = ''prodi'' THEN ''prodi''
            WHEN au.type = ''jurusan'' THEN ''jurusan''
            ELSE ''prodi''
        END',
    'SELECT 1'
);
PREPARE stmt FROM @backfill;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 2. Lookup index for active document types by owning unit and scope.
-- ----------------------------------------------------------------------------
SET @has_nidn_index := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'lecturers'
      AND INDEX_NAME = 'uq_lecturers_nidn'
);

SET @ddl := IF(
    @has_nidn_index = 0,
    'ALTER TABLE `lecturers`
        ADD UNIQUE INDEX `uq_lecturers_nidn` (`nidn`)',
    'SELECT 1'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

SET @has_scope_index := (
    SELECT COUNT(*)
    FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'document_types'
      AND INDEX_NAME = 'idx_document_types_scope_unit'
);

SET @ddl := IF(
    @has_scope_index = 0,
    'ALTER TABLE `document_types`
        ADD INDEX `idx_document_types_scope_unit`
            (`academic_unit_id`, `review_scope`, `is_active`)',
    'SELECT 1'
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 3. Shared system type for the student "Lainnya" direct-to-lecturer flow.
--    It is intentionally hidden from the normal document-type catalogue.
-- ----------------------------------------------------------------------------
INSERT INTO `document_types` (
    `name`, `code`, `category`, `review_scope`, `academic_unit_id`,
    `requires_letter_number`, `description`, `is_active`
) VALUES (
    'Pengajuan Lainnya ke Dosen',
    'SYS-LAINNYA-DOSEN',
    'langsung_dosen',
    'dosen',
    NULL,
    0,
    'Jenis sistem untuk pengajuan mahasiswa langsung kepada dosen tujuan.',
    1
)
ON DUPLICATE KEY UPDATE
    `name` = VALUES(`name`),
    `category` = VALUES(`category`),
    `review_scope` = VALUES(`review_scope`),
    `academic_unit_id` = NULL,
    `requires_letter_number` = 0,
    `description` = VALUES(`description`),
    `is_active` = 1;
