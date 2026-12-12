-- ============================================================================
-- Migrasi Inkremental: Penambahan kolom preview_pdf_path pada
-- document_templates dan document_template_versions untuk mendukung
-- pratinjau PDF terpisah dari berkas template DOCX yang dapat diunduh.
-- ============================================================================

ALTER TABLE document_templates
    ADD COLUMN IF NOT EXISTS preview_pdf_path VARCHAR(500) NULL;

ALTER TABLE document_template_versions
    ADD COLUMN IF NOT EXISTS preview_pdf_path VARCHAR(500) NULL;

COMMENT ON COLUMN document_templates.preview_pdf_path IS 'Path berkas pratinjau PDF aktif (opsional, untuk preview saat file_path berformat DOCX)';
COMMENT ON COLUMN document_template_versions.preview_pdf_path IS 'Path berkas pratinjau PDF versi ini (opsional)';
