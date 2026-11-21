-- Extend existing installations to support Admin Keuangan and routes without TU review.
ALTER TABLE document_types
    MODIFY review_scope ENUM('prodi', 'jurusan', 'keuangan', 'none', 'dosen')
    NOT NULL DEFAULT 'prodi'
    COMMENT 'Pemeriksa awal: Admin Prodi, Jurusan, Keuangan, tanpa pemeriksaan TU, atau Dosen langsung';
