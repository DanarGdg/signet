-- ===================================================
-- SIGNET Database Update Script
-- Update Data Dokumen untuk Format No. Dokumen Sah
-- Tanggal: 2026-11-05
-- ===================================================

-- Update format letter_number untuk dokumen yang sudah signed
-- Format: PNJ/[KODE_PRODI]/[TAHUN]/[4_DIGIT_ID]
-- Kode prodi diambil dari academic_unit user yang submit dokumen

UPDATE documents d
JOIN users u ON d.submitted_by = u.id
LEFT JOIN academic_units au ON u.academic_unit_id = au.id
SET d.letter_number = CONCAT('PNJ/', COALESCE(au.code, 'TI'), '/', YEAR(d.updated_at), '/', LPAD(d.id, 4, '0'))
WHERE d.status = 'signed' 
  AND d.route_type = 'pejabat'
  AND d.letter_number IS NOT NULL;

-- Update untuk dokumen tanda tangan mandiri (format berbeda)
UPDATE documents d
SET d.letter_number = CONCAT('MND/', YEAR(d.updated_at), '/', LPAD(d.id, 4, '0'))
WHERE d.status = 'signed' 
  AND d.route_type = 'tanda_tangan_mandiri'
  AND d.letter_number IS NOT NULL;

-- Verifikasi hasil update
SELECT 
    id,
    submission_code,
    title,
    status,
    route_type,
    letter_number,
    updated_at
FROM documents 
WHERE status = 'signed'
ORDER BY id;
