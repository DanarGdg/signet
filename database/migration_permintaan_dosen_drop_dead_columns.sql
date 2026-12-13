-- ============================================================================
-- SIGNET Schema Migration: Kontraksi Kolom Entitas Mati permintaan_dosen
-- Referensi: ADR-0007 (Tiket Permintaan Dosen dan Integrasi Antrean Dokumen Resmi)
-- Idempoten: aman dijalankan berulang kali (DROP COLUMN IF EXISTS).
-- ============================================================================

BEGIN;

ALTER TABLE permintaan_dosen
    DROP COLUMN IF EXISTS activity_date,
    DROP COLUMN IF EXISTS signer_role;

COMMIT;
