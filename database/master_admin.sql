-- ============================================================================
-- SIGNET - Master Admin & Unit Review Routing Migration (PostgreSQL)
-- File: database/master_admin.sql
--
-- Purpose:
--   1. Give every document type an explicit first-review destination.
--   2. Provide an index for active unit/scope lookups.
--   3. Backfill existing rows from the current category + owning unit.
--
-- This file is idempotent and contains no DROP statements.
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 1. document_types.review_scope
--    prodi   = initial review by Staff TU of the student's exact Prodi
--    jurusan = initial review by Staff TU of the student's parent Jurusan
--    none    = no Staff TU review
--    dosen   = direct to a chosen Dosen; Staff TU is bypassed
-- ----------------------------------------------------------------------------
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'document_types'
          AND column_name = 'review_scope'
    ) THEN
        ALTER TABLE document_types
            ADD COLUMN review_scope VARCHAR(20) NOT NULL DEFAULT 'prodi'
            CHECK (review_scope IN ('prodi', 'jurusan', 'none', 'dosen'));

        COMMENT ON COLUMN document_types.review_scope
            IS 'Unit pemeriksa awal: Prodi, Jurusan, Tanpa TU (none), atau Dosen langsung';

        -- Backfill only when the column is newly created so later edits are preserved.
        UPDATE document_types dt
        SET review_scope = CASE
            WHEN dt.category = 'langsung_dosen' THEN 'dosen'
            WHEN au.type = 'prodi' THEN 'prodi'
            WHEN au.type = 'jurusan' THEN 'jurusan'
            ELSE 'prodi'
        END
        FROM academic_units au
        WHERE au.id = dt.academic_unit_id;
    END IF;
END $$;

-- ----------------------------------------------------------------------------
-- 2. Lookup indexes
-- ----------------------------------------------------------------------------
CREATE UNIQUE INDEX IF NOT EXISTS uq_lecturers_nidn
    ON lecturers (nidn);

CREATE INDEX IF NOT EXISTS idx_document_types_scope_unit
    ON document_types (academic_unit_id, review_scope, is_active);

-- ----------------------------------------------------------------------------
-- 3. Shared system type for the student "Lainnya" direct-to-lecturer flow.
--    It is intentionally hidden from the normal document-type catalogue.
-- ----------------------------------------------------------------------------
INSERT INTO document_types (
    name, code, category, review_scope, academic_unit_id,
    requires_letter_number, description, system_placeholders, is_active
) VALUES (
    'Pengajuan Lainnya ke Dosen',
    'SYS-LAINNYA-DOSEN',
    'langsung_dosen',
    'dosen',
    NULL,
    0,
    'Jenis sistem untuk pengajuan mahasiswa langsung kepada dosen tujuan.',
    '["{{ttd}}"]',
    1
)
ON CONFLICT (code) DO UPDATE SET
    name = EXCLUDED.name,
    category = EXCLUDED.category,
    review_scope = EXCLUDED.review_scope,
    academic_unit_id = NULL,
    requires_letter_number = 0,
    description = EXCLUDED.description,
    system_placeholders = EXCLUDED.system_placeholders,
    is_active = 1;

-- ----------------------------------------------------------------------------
-- 4. Shared system type for the student "Lainnya" flow via Staff TU review.
--    It is intentionally hidden from the normal document-type catalogue.
-- ----------------------------------------------------------------------------
SELECT setval(pg_get_serial_sequence('document_types', 'id'), COALESCE((SELECT MAX(id) FROM document_types), 1), (SELECT MAX(id) IS NOT NULL FROM document_types));

INSERT INTO document_types (
    name, code, category, review_scope, academic_unit_id,
    requires_letter_number, description, system_placeholders, is_active
) VALUES (
    'Pengajuan Bebas Template (Lainnya)',
    'SYS-LAINNYA',
    'pejabat',
    'prodi',
    NULL,
    0,
    'Jenis sistem untuk pengajuan bebas template (Lainnya) melalui pemeriksaan Staff TU.',
    '["{{ttd_1}}"]',
    1
)
ON CONFLICT (code) DO UPDATE SET
    name = EXCLUDED.name,
    category = EXCLUDED.category,
    review_scope = EXCLUDED.review_scope,
    academic_unit_id = NULL,
    requires_letter_number = 0,
    description = EXCLUDED.description,
    system_placeholders = EXCLUDED.system_placeholders,
    is_active = 1;

-- ----------------------------------------------------------------------------
-- 5. documents.has_letter_number_marker
--    1 = active PDF contains {{nomor_surat}} marker (for conditional numbering)
-- ----------------------------------------------------------------------------
DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1
        FROM information_schema.columns
        WHERE table_schema = 'public'
          AND table_name = 'documents'
          AND column_name = 'has_letter_number_marker'
    ) THEN
        ALTER TABLE documents
            ADD COLUMN has_letter_number_marker SMALLINT NOT NULL DEFAULT 0
            CHECK (has_letter_number_marker IN (0, 1));

        COMMENT ON COLUMN documents.has_letter_number_marker
            IS '1 jika berkas PDF aktif memuat penanda {{nomor_surat}}';
    END IF;
END $$;
