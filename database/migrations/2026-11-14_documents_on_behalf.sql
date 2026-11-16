-- ===================================================
-- Migrasi: Dokumen "Atas Nama" (mahasiswa / dosen / internal)
-- Tanggal: 2026-11-14
-- Berkas: database/migrations/2026-11-14_documents_on_behalf.sql
--
-- Perubahan:
--   1. documents.student_id boleh NULL (dokumen atas nama dosen / internal)
--   2. documents.on_behalf_type ENUM('student','lecturer','internal')
--   3. documents.on_behalf_lecturer_id -> lecturers.id (khusus atas nama dosen)
--
-- Catatan: idempotent. Aman dijalankan berulang dan aman dijalankan
-- setelah schema.sql yang sudah memuat kolom-kolom ini.
-- ===================================================

SET @db := DATABASE();

-- 1. student_id -> NULLABLE
SET @sql := (
    SELECT IF(IS_NULLABLE = 'NO',
        'ALTER TABLE documents MODIFY COLUMN student_id INT NULL',
        'DO 0')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'documents' AND COLUMN_NAME = 'student_id'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. on_behalf_type
SET @sql := (
    SELECT IF(COUNT(*) = 0,
        "ALTER TABLE documents ADD COLUMN on_behalf_type ENUM('student','lecturer','internal') NOT NULL DEFAULT 'student' AFTER signer_id",
        'DO 0')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'documents' AND COLUMN_NAME = 'on_behalf_type'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3. on_behalf_lecturer_id
SET @sql := (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE documents ADD COLUMN on_behalf_lecturer_id INT NULL AFTER on_behalf_type',
        'DO 0')
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = @db AND TABLE_NAME = 'documents' AND COLUMN_NAME = 'on_behalf_lecturer_id'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 4. Foreign key on_behalf_lecturer_id -> lecturers.id
SET @sql := (
    SELECT IF(COUNT(*) = 0,
        'ALTER TABLE documents ADD CONSTRAINT fk_documents_on_behalf_lecturer FOREIGN KEY (on_behalf_lecturer_id) REFERENCES lecturers(id) ON DELETE SET NULL',
        'DO 0')
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = @db
      AND TABLE_NAME = 'documents'
      AND CONSTRAINT_NAME = 'fk_documents_on_behalf_lecturer'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
