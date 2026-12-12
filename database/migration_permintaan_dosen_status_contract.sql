-- ============================================================================
-- Migrasi Inkremental Idempoten (Fase Contract):
-- Kontraksi Skema Status Tiket Permintaan Dosen (permintaan_dosen.status)
-- Memetakan seluruh data historis lama ke status kanonik baru:
--   1. 'dialihkan' dengan assigned_staff_id IS NOT NULL -> 'ditolak'
--   2. 'dialihkan' dengan assigned_staff_id IS NULL     -> 'dibatalkan'
--   3. 'menunggu_info'                                  -> 'baru'
-- Lalu memperketat CHECK constraint menjadi murni:
--   ('baru', 'diproses', 'selesai', 'ditolak', 'dibatalkan')
-- ============================================================================

BEGIN;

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
          AND t.relname = 'permintaan_dosen'
          AND c.contype = 'c'
          AND pg_get_constraintdef(c.oid) ILIKE '%status%'
          AND pg_get_constraintdef(c.oid) NOT ILIKE '%is_sent_without_official%'
    LOOP
        EXECUTE format('ALTER TABLE permintaan_dosen DROP CONSTRAINT IF EXISTS %I', v_constraint_name);
    END LOOP;

    UPDATE permintaan_dosen
    SET status = 'ditolak'
    WHERE status = 'dialihkan'
      AND assigned_staff_id IS NOT NULL;

    UPDATE permintaan_dosen
    SET status = 'dibatalkan'
    WHERE status = 'dialihkan'
      AND assigned_staff_id IS NULL;

    UPDATE permintaan_dosen
    SET status = 'baru'
    WHERE status = 'menunggu_info';

    ALTER TABLE permintaan_dosen
        ADD CONSTRAINT permintaan_dosen_status_check CHECK (status IN (
            'baru',
            'diproses',
            'selesai',
            'ditolak',
            'dibatalkan'
        ));
END;
$$;

COMMIT;
