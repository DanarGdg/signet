-- ============================================================================
-- Migration: Invariant Dosen Tingkat Jurusan & Target Unit Permintaan Dosen
-- Rujukan: docs/adr/0017-afiliasi-dosen-tingkat-jurusan-dan-multi-jurusan.md
-- Idempoten — aman dijalankan berulang pada basis data eksisting PostgreSQL.
-- ============================================================================

BEGIN;

-- 1. Tambah kolom target_academic_unit_id pada permintaan_dosen
ALTER TABLE permintaan_dosen
    ADD COLUMN IF NOT EXISTS target_academic_unit_id INT NULL;

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_constraint
        WHERE conname = 'fk_permintaan_dosen_target_unit'
    ) THEN
        ALTER TABLE permintaan_dosen
            ADD CONSTRAINT fk_permintaan_dosen_target_unit
            FOREIGN KEY (target_academic_unit_id)
            REFERENCES academic_units(id) ON DELETE SET NULL ON UPDATE CASCADE;
    END IF;
END $$;

CREATE INDEX IF NOT EXISTS idx_permintaan_dosen_target_unit
    ON permintaan_dosen (target_academic_unit_id);

-- 2. Migrasikan dosen yang academic_unit_id-nya masih berupa Prodi ke Jurusan induknya
UPDATE lecturers l
SET academic_unit_id = au.parent_id
FROM academic_units au
WHERE l.academic_unit_id = au.id
  AND au.type = 'prodi'
  AND au.parent_id IS NOT NULL;

-- 3. Migrasikan / bersihkan lecturer_affiliations yang masih menunjuk Prodi
INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
SELECT DISTINCT la.lecturer_id, au.parent_id, la.is_primary
FROM lecturer_affiliations la
JOIN academic_units au ON au.id = la.academic_unit_id
WHERE au.type = 'prodi'
  AND au.parent_id IS NOT NULL
ON CONFLICT (lecturer_id, academic_unit_id) DO UPDATE
    SET is_primary = GREATEST(lecturer_affiliations.is_primary, EXCLUDED.is_primary);

DELETE FROM lecturer_affiliations la
USING academic_units au
WHERE la.academic_unit_id = au.id
  AND au.type <> 'jurusan';

-- Pastikan setiap dosen memiliki baris primary affiliation sesuai lecturers.academic_unit_id
INSERT INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
SELECT l.id, l.academic_unit_id, 1
FROM lecturers l
ON CONFLICT (lecturer_id, academic_unit_id) DO UPDATE
    SET is_primary = 1;

-- 4. Pasang trigger penjagaan level database
CREATE OR REPLACE FUNCTION fn_enforce_lecturer_jurusan_only()
RETURNS TRIGGER
LANGUAGE plpgsql
AS $$
DECLARE
    v_unit_type VARCHAR(20);
BEGIN
    IF NEW.academic_unit_id IS NULL THEN
        RETURN NEW;
    END IF;

    SELECT type INTO v_unit_type
    FROM academic_units
    WHERE id = NEW.academic_unit_id;

    IF v_unit_type IS DISTINCT FROM 'jurusan' THEN
        RAISE EXCEPTION 'Unit akademik dosen wajib bertipe jurusan (unit_id=%, type=%).',
            NEW.academic_unit_id, COALESCE(v_unit_type, 'NULL')
            USING ERRCODE = '23514';
    END IF;

    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_lecturers_jurusan_only ON lecturers;
CREATE TRIGGER trg_lecturers_jurusan_only
    BEFORE INSERT OR UPDATE OF academic_unit_id ON lecturers
    FOR EACH ROW EXECUTE FUNCTION fn_enforce_lecturer_jurusan_only();

DROP TRIGGER IF EXISTS trg_lecturer_affiliations_jurusan_only ON lecturer_affiliations;
CREATE TRIGGER trg_lecturer_affiliations_jurusan_only
    BEFORE INSERT OR UPDATE OF academic_unit_id ON lecturer_affiliations
    FOR EACH ROW EXECUTE FUNCTION fn_enforce_lecturer_jurusan_only();

COMMIT;
