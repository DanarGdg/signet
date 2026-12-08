-- ============================================================================
-- Migrasi Inkremental Idempoten: Penolakan Dokumen Permanen Tanpa Siklus Revisi (ADR-0020)
-- 1. Mengubah seluruh baris dokumen eksisting berstatus 'revision_needed' menjadi 'rejected'.
-- 2. Menghapus 'revision_needed' dari CHECK constraint kolom documents.status.
-- ============================================================================

BEGIN;

-- 1. Migrasikan dokumen lama berstatus revision_needed menjadi rejected (alasan lama dipertahankan)
UPDATE documents
SET status = 'rejected',
    updated_at = NOW()
WHERE status = 'revision_needed';

-- 2. Hapus CHECK constraint lama pada documents.status (apapun nama constraint-nya) dan pasang constraint baru
DO $$
DECLARE
    v_constraint_name TEXT;
BEGIN
    FOR v_constraint_name IN
        SELECT c.conname
        FROM pg_constraint c
        JOIN pg_class t ON t.oid = c.conrelid
        JOIN pg_namespace n ON n.oid = t.relnamespace
        WHERE n.nspname = current_schema()
          AND t.relname = 'documents'
          AND c.contype = 'c'
          AND pg_get_constraintdef(c.oid) ILIKE '%status%'
          AND pg_get_constraintdef(c.oid) ILIKE '%checking_staff%'
    LOOP
        EXECUTE format('ALTER TABLE documents DROP CONSTRAINT IF EXISTS %I', v_constraint_name);
    END LOOP;

    ALTER TABLE documents
        ADD CONSTRAINT documents_status_check CHECK (status IN (
            'draft',
            'checking_staff',
            'in_verification',
            'waiting_signature',
            'signed',
            'rejected',
            'withdrawn'
        ));
END;
$$;

COMMIT;
