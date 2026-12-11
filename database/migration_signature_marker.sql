-- ============================================================================
-- Migrasi Inkremental Idempoten: Penambahan kolom signature_marker
-- Menyimpan slot penanda tanda tangan eksplisit (mis. {{ttd_1}}, {{ttd_2}}, {{ttd}})
-- pada blueprint rute persetujuan dan tahapan persetujuan dokumen transaksi (ADR-0016).
-- ============================================================================

ALTER TABLE approval_routes
    ADD COLUMN IF NOT EXISTS signature_marker VARCHAR(50) NULL;

COMMENT ON COLUMN approval_routes.signature_marker IS 'Slot penanda tanda tangan eksplisit untuk langkah sign (mis. {{ttd_1}}, {{ttd_2}}, {{ttd}})';

ALTER TABLE document_approval_steps
    ADD COLUMN IF NOT EXISTS signature_marker VARCHAR(50) NULL;

COMMENT ON COLUMN document_approval_steps.signature_marker IS 'Slot penanda tanda tangan eksplisit untuk langkah sign (mis. {{ttd_1}}, {{ttd_2}}, {{ttd}})';
