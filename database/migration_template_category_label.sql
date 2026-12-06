-- ============================================================================
-- Migrasi Inkremental: Penambahan kolom category_label pada document_templates
-- Menyimpan kategori fungsional pilihan Staff TU secara eksplisit tanpa bentrok
-- dengan kolom document_types.category (enum jalur persetujuan).
-- ============================================================================

ALTER TABLE document_templates
    ADD COLUMN IF NOT EXISTS category_label VARCHAR(50) NULL;

ALTER TABLE document_templates
    DROP CONSTRAINT IF EXISTS chk_document_templates_category_label;

ALTER TABLE document_templates
    ADD CONSTRAINT chk_document_templates_category_label
    CHECK (
        category_label IS NULL
        OR category_label IN ('Magang', 'Undangan', 'Peminjaman', 'Kegiatan', 'Internal', 'Keterangan', 'Akademik', 'Umum')
    );

COMMENT ON COLUMN document_templates.category_label IS 'Kategori fungsional katalog template (Magang, Undangan, Peminjaman, Kegiatan, Internal, Keterangan, Akademik, Umum)';
