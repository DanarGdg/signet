BEGIN;
SET LOCAL signet.allow_maintenance = 'on';
SET LOCAL signet.audit_logged = '1';

-- ============================================================================
-- SIGNET Database Seeds — Data Transaksional Demo (PostgreSQL)
-- Berisi dokumen contoh, riwayat versi, tanda tangan, nomor surat, permintaan dosen, notifikasi, & log audit.
-- Prasyarat: database/seeds_master.sql sudah dimuat.
-- ============================================================================

-- ----------------------------------------------------------------------------
-- 10. Dokumen Transaksi Utama (17 Dokumen Preserved dari seeds.sql)
-- ----------------------------------------------------------------------------
INSERT INTO documents (
    id, submission_code, title, subject, document_type_id,
    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
    route_type, status, current_step, is_route_customized, file_path, letter_number, rejection_reason, notes, created_at, updated_at
) VALUES
-- 1. Sedang Diperiksa TU
(1, 'PGJ-2026-0142', 'Surat Pengantar Magang', 'Permohonan magang di PT Nusantara Digital', 2,
 1, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, NULL, 'Surat dibutuhkan sebelum 5 November', '2026-10-20 09:30:00', '2026-10-20 09:30:00'),

-- 2. Menunggu TTD Kajur
(2, 'PGJ-2026-0153', 'Surat Keterangan Mahasiswa Aktif', 'Permohonan beasiswa Bank Indonesia', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Untuk lampiran pendaftaran beasiswa semester genap', '2026-10-22 14:15:00', '2026-10-22 14:15:00'),

-- 3. Ditolak Permanen (dari Dosen)
(3, 'PGJ-2026-0117', 'Surat Pengantar Magang', 'Permohonan magang di PT Solusi Cloud', 2,
 1, 'mahasiswa', 1, 2, 'pejabat', 'rejected', 2, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, 'Nama kompetisi dan tanggal pelaksanaan belum sesuai dengan surat undangan penyelenggara.', 'Format mohon disesuaikan dengan ketentuan terbaru', '2026-10-20 10:00:00', '2026-10-27 15:30:00'),

-- 4. Ditolak Permanen (dari TU/Pejabat)
(4, 'PGJ-2026-0098', 'Surat Keterangan Mahasiswa Aktif', 'Pengajuan kartu mahasiswa internasional', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'rejected', 1, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, 'Berkas yang diunggah berupa foto dan sulit dibaca. Unggah ulang dalam format PDF yang jelas sesuai template.', 'Diperlukan untuk program exchange', '2026-10-22 08:30:00', '2026-10-22 11:20:00'),

-- 5. Ditolak Permanen
(5, 'PGJ-2026-0084', 'Surat Persetujuan MBKM', 'Persetujuan magang riset laboratorium', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'rejected', 2, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', NULL, 'Nama mitra kegiatan belum tercantum lengkap pada bagian perihal.', 'Riset semester ganjil', '2026-10-21 13:00:00', '2026-10-25 16:40:00'),

-- 6. Diperiksa TU
(6, 'PGJ-2026-0232', 'Surat Rekomendasi Lomba', 'Delegasi Lomba Gemastik 2026 Bidang UX Design', 6,
 1, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 0,
 'storage/templates/template_rekomendasi_lomba_jtik.pdf', NULL, NULL, 'Surat delegasi tim kampus', '2026-10-27 16:45:00', '2026-10-27 16:45:00'),

-- 7. Sedang di Meja Kaprodi (in_verification)
(7, 'PGJ-2026-0188', 'Surat Persetujuan MBKM', 'Persetujuan studi independen AI & Cloud', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'in_verification', 1, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', NULL, NULL, 'Program MSIB Batch 7', '2026-10-21 11:00:00', '2026-10-21 11:00:00'),

-- 8. Selesai & Disahkan
(8, 'PGJ-2026-0112', 'Surat Pengantar Magang', 'Permohonan magang di PT Telkom Indonesia', 2,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 'PNJ/TI/2026/0142', NULL, 'Sudah selesai diverifikasi', '2026-10-18 09:00:00', '2026-10-22 16:30:00'),

-- 9. Selesai & Disahkan
(9, 'PGJ-2026-0095', 'Surat Keterangan Mahasiswa Aktif', 'Keperluan pembuatan paspor magang luar negeri', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', 'PNJ/TI/2026/0128', NULL, 'Telah disetujui Kaprodi dan Kajur', '2026-10-15 10:15:00', '2026-10-19 14:00:00'),

-- 10. Selesai & Disahkan
(10, 'PGJ-2026-0081', 'Surat Persetujuan MBKM', 'Persetujuan pertukaran mahasiswa merdeka', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 'PNJ/TI/2026/0115', NULL, 'Disetujui penuh', '2026-10-12 11:30:00', '2026-10-16 15:45:00'),

-- 11. Ditandatangani Sendiri (Mandiri)
(11, 'MND-2026-0041', 'Surat Bebas Perpustakaan Mandiri', 'Pernyataan bebas pinjaman perpustakaan mahasiswa', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'MND-2026-0041', NULL, 'Tanda tangan mandiri', '2026-10-20 14:10:00', '2026-10-20 14:15:00'),

-- 12. Ditandatangani Sendiri (Mandiri)
(12, 'MND-2026-0038', 'Surat Bebas Perpustakaan Mandiri', 'Pernyataan bebas tanggungan perpustakaan', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'MND-2026-0038', NULL, 'Bebas pustaka mandiri', '2026-10-22 16:20:00', '2026-10-22 16:25:00'),

-- 13. Ditandatangani Sendiri (Mandiri)
(13, 'MND-2026-0035', 'Surat Bebas Perpustakaan Mandiri', 'Pernyataan bebas tanggungan pustaka semester akhir', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'MND-2026-0035', NULL, 'Bebas pustaka mandiri', '2026-10-21 10:05:00', '2026-10-21 10:10:00'),

-- 14. Arsip Persetujuan MBKM
(14, 'PGJ-2026-0117-MBKM', 'Surat Persetujuan MBKM', 'Persetujuan MBKM kampus mitra', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 'PNJ/TI/2026/0117', NULL, 'Arsip', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 15. Arsip Tanda Tangan Mandiri
(15, 'MND-2026-0099', 'Surat Bebas Perpustakaan Mandiri', 'Pernyataan bebas tanggungan perpustakaan', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'PNJ/TI/2026/0099', NULL, 'Arsip mandiri', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 16. Surat Rekomendasi Dosen (Jalur Langsung Dosen)
(16, 'PNJ-TI-2026-0118-DOSEN', 'Surat Rekomendasi Dosen', 'Rekomendasi dosen pembimbing akademik', 4,
 1, 'mahasiswa', 1, 2, 'langsung_dosen', 'signed', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', 'PNJ/TI/2026/0118', NULL, 'Dosen wali', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 17. Surat Keterangan Aktif Kuliah (Resmi Selesai)
(17, 'PGJ-2026-0101', 'Surat Keterangan Aktif Kuliah (Resmi)', 'Permohonan tunjangan keluarga PNS', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', '042/PL27.15/KM/2026', NULL, 'Resmi diterbitkan', '2026-10-15 08:00:00', '2026-10-16 14:30:00'),

-- ----------------------------------------------------------------------------
-- Dokumen Transaksi Sampel Lintas Jurusan (Non-TIK)
-- ----------------------------------------------------------------------------
-- 18. Sedang Diperiksa TU Mesin (checking_staff)
(101, 'PGJ-2026-0301', 'Surat Pengantar Magang', 'Permohonan magang di PT Astra Honda Motor', 2,
 4201, 'mahasiswa', 4201, 201, 'pejabat', 'checking_staff', 1, 0,
 'storage/templates/template_pengantar_magang.pdf', NULL, NULL, 'Dibutuhkan segera untuk kelengkapan administrasi industri permesinan', '2026-11-20 08:30:00', '2026-11-20 08:30:00'),

-- 19. Sedang di Meja Kaprodi Mesin (in_verification)
(102, 'PGJ-2026-0302', 'Surat Keterangan Mahasiswa Aktif', 'Permohonan beasiswa PT United Tractors', 1,
 5201, 'mahasiswa', 5201, 201, 'pejabat', 'in_verification', 1, 0,
 'storage/templates/template_surat_aktif.pdf', NULL, NULL, 'Lampiran persyaratan beasiswa semester genap', '2026-11-19 10:15:00', '2026-11-20 09:00:00'),

-- 20. Menunggu TTD Kajur Elektro (waiting_signature)
(103, 'PGJ-2026-0303', 'Surat Keterangan Mahasiswa Aktif', 'Permohonan pembuatan visa lomba robotika internasional', 1,
 4212, 'mahasiswa', 4212, 212, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif.pdf', NULL, NULL, 'Surat pengantar visa untuk kontes robot di Jepang', '2026-11-18 11:20:00', '2026-11-21 13:45:00'),

-- 21. Selesai & Disahkan Resmi di Jurusan Akuntansi (signed)
(104, 'PGJ-2026-0304', 'Surat Pengantar Magang', 'Permohonan magang di Kantor Akuntan Publik', 2,
 4218, 'mahasiswa', 4218, 218, 'pejabat', 'signed', 3, 0,
 'storage/templates/template_pengantar_magang.pdf', '015/PL27.14/PK/2026', NULL, 'Pengajuan magang audit KAP semester 5', '2026-11-15 09:00:00', '2026-11-18 16:30:00'),

-- ----------------------------------------------------------------------------
-- Dokumen Transaksi Sampel Tanda Tangan Massal (Kajur JTIK - User 4)
-- Bersama Dokumen 2 (PGJ-2026-0153), membentuk 4 dokumen SK-AKTIF siap TTD massal
-- ----------------------------------------------------------------------------
-- 22. Menunggu TTD Kajur JTIK (Ahmad Fauzi)
(105, 'PGJ-2026-0305', 'Surat Keterangan Mahasiswa Aktif', 'Permohonan beasiswa unggulan Kemendikbudristek', 1,
 101, 'mahasiswa', 101, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Lampiran seleksi administrasi beasiswa', '2026-10-23 09:10:00', '2026-10-24 10:00:00'),

-- 23. Menunggu TTD Kajur JTIK (Dewi Lestari)
(106, 'PGJ-2026-0306', 'Surat Keterangan Mahasiswa Aktif', 'Keperluan klaim tunjangan anak BPJS/orang tua', 1,
 102, 'mahasiswa', 102, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Diminta bagian HRD instansi orang tua', '2026-10-24 10:20:00', '2026-10-25 11:15:00'),

-- 24. Menunggu TTD Kajur JTIK (Rizki Pratama)
(107, 'PGJ-2026-0307', 'Surat Keterangan Mahasiswa Aktif', 'Persyaratan pendaftaran magang BUMN FHCI', 1,
 103, 'mahasiswa', 103, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Dibutuhkan untuk verifikasi status mahasiswa aktif', '2026-10-25 13:45:00', '2026-10-26 09:30:00')
ON CONFLICT (id) DO UPDATE SET 
    submission_code = EXCLUDED.submission_code, 
    status = EXCLUDED.status, 
    letter_number = EXCLUDED.letter_number;

-- ----------------------------------------------------------------------------
-- 11. Versi Berkas Dokumen (Histori File)
-- ----------------------------------------------------------------------------
INSERT INTO document_versions (id, document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final, created_at) VALUES
(1, 1, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 124500, 1, 'Draf pengajuan awal', 0, '2026-10-20 09:30:00'),
(2, 2, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 115200, 1, 'Draf pengajuan awal beasiswa', 0, '2026-10-22 14:15:00'),
(3, 3, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 120000, 1, 'Pengajuan magang awal', 0, '2026-10-20 10:00:00'),
(4, 3, 2, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 128000, 1, 'Revisi tanggal pelaksanaan dan instansi mitra', 0, '2026-10-27 15:30:00'),
(5, 4, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 98000, 1, 'Draf surat mahasiswa aktif', 0, '2026-10-22 08:30:00'),
(6, 5, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 134000, 1, 'Pengajuan draf MBKM', 0, '2026-10-21 13:00:00'),
(7, 6, 1, 'storage/templates/template_rekomendasi_lomba_jtik.pdf', 110000, 1, 'Draf delegasi lomba Gemastik', 0, '2026-10-27 16:45:00'),
(8, 7, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 142000, 1, 'Draf MSIB Batch 7', 0, '2026-10-21 11:00:00'),
(9, 8, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 130000, 1, 'Pengantar Telkom Indonesia', 1, '2026-10-18 09:00:00'),
(10, 9, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 125000, 1, 'Keterangan aktif paspor magang', 1, '2026-10-15 10:15:00'),
(11, 10, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 138000, 1, 'Persetujuan PMM', 1, '2026-10-12 11:30:00'),
(12, 11, 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', 105000, 1, 'Surat bebas pustaka mandiri', 1, '2026-10-20 14:10:00'),
(13, 12, 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', 108000, 1, 'Surat bebas pustaka mandiri', 1, '2026-10-22 16:20:00'),
(14, 13, 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', 95000, 1, 'Surat bebas pustaka mandiri', 1, '2026-10-21 10:05:00'),
(15, 14, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 140000, 1, 'Arsip MBKM kampus mitra', 1, '2026-10-12 08:30:00'),
(16, 15, 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', 90000, 1, 'Pernyataan bebas tanggungan', 1, '2026-10-12 08:30:00'),
(17, 16, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 112000, 1, 'Rekomendasi dosen wali', 1, '2026-10-12 08:30:00'),
(18, 17, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 126000, 1, 'Surat aktif tunjangan resmi PNS', 1, '2026-10-15 08:00:00'),
-- Versi Dokumen Sampel Multi-Jurusan
(101, 101, 1, 'storage/templates/template_pengantar_magang.pdf', 125000, 4201, 'Draf pengajuan magang industri manufaktur', 0, '2026-11-20 08:30:00'),
(102, 102, 1, 'storage/templates/template_surat_aktif.pdf', 118000, 5201, 'Draf surat aktif kuliah untuk beasiswa', 0, '2026-11-19 10:15:00'),
(103, 103, 1, 'storage/templates/template_surat_aktif.pdf', 132000, 4212, 'Draf surat aktif visa kontes robot', 0, '2026-11-18 11:20:00'),
(104, 104, 1, 'storage/templates/template_pengantar_magang.pdf', 140000, 4218, 'Draf pengajuan magang audit KAP', 1, '2026-11-15 09:00:00'),
-- Versi Dokumen Sampel Tanda Tangan Massal (Kajur JTIK)
(105, 105, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 116400, 101, 'Draf surat aktif kuliah beasiswa unggulan', 0, '2026-10-23 09:10:00'),
(106, 106, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 114800, 102, 'Draf surat aktif kuliah tunjangan orang tua', 0, '2026-10-24 10:20:00'),
(107, 107, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 117200, 103, 'Draf surat aktif kuliah magang BUMN', 0, '2026-10-25 13:45:00')
ON CONFLICT (id) DO UPDATE SET file_path = EXCLUDED.file_path;

-- ----------------------------------------------------------------------------
-- 12. Tahapan Persetujuan Dokumen (Instansiasi Alur Konkret)
-- Approver: user 3 (Kaprodi), user 4 (Kajur), user 5 (Dosen)
-- ----------------------------------------------------------------------------
INSERT INTO document_approval_steps (id, document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, rejection_reason, decision_note, action_at) VALUES
-- Dokumen 1 (PGJ-2026-0142: Sedang Diperiksa TU)
(13, 1, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'pending', NULL, NULL, NULL),
(1, 1, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'pending', NULL, NULL, NULL),
(2, 1, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 2 (PGJ-2026-0153: Menunggu TTD Kajur)
(14, 2, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap, diteruskan ke Kaprodi', '2026-10-22 15:00:00'),
(3, 2, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Dokumen lengkap dan memenuhi syarat beasiswa', '2026-10-23 09:00:00'),
(4, 2, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 3 (PGJ-2026-0117: Perlu Revisi dari Kaprodi)
(15, 3, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Diteruskan ke Kaprodi', '2026-10-20 11:00:00'),
(16, 3, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'rejected', 'Nama kompetisi dan tanggal pelaksanaan belum sesuai dengan surat undangan penyelenggara. Mohon sesuaikan lalu unggah ulang.', NULL, '2026-10-27 15:30:00'),
(17, 3, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 4 (PGJ-2026-0098: Ditolak di Staff TU)
(18, 4, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'rejected', 'Berkas yang diunggah berupa foto dan sulit dibaca. Unggah ulang dalam format PDF yang jelas sesuai template.', NULL, '2026-10-22 11:20:00'),
(19, 4, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'pending', NULL, NULL, NULL),
(20, 4, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 5 (PGJ-2026-0084: Perlu Revisi dari Kaprodi)
(21, 5, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Diteruskan ke Kaprodi', '2026-10-21 14:00:00'),
(22, 5, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'rejected', 'Nama mitra kegiatan belum tercantum lengkap pada bagian perihal.', NULL, '2026-10-25 16:40:00'),
(23, 5, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 6 (PGJ-2026-0232: Diperiksa TU - Rute Default REC-LOMBA: Staff TU -> Kajur, tanpa Kaprodi)
(5, 6, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'pending', NULL, NULL, NULL),
(6, 6, 1, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 7 (PGJ-2026-0188: Sedang di Meja Kaprodi)
(24, 7, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Diteruskan ke Kaprodi', '2026-10-21 12:00:00'),
(7, 7, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'pending', NULL, NULL, NULL),
(8, 7, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 8 (PGJ-2026-0112: Selesai & Disahkan)
(25, 8, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-10-18 10:00:00'),
(26, 8, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui Kaprodi', '2026-10-19 11:00:00'),
(27, 8, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Disahkan Kajur', '2026-10-22 16:30:00'),

-- Dokumen 9 (PGJ-2026-0095: Selesai & Disahkan)
(28, 9, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-10-15 11:00:00'),
(29, 9, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui Kaprodi', '2026-10-16 10:00:00'),
(30, 9, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Disahkan Kajur', '2026-10-19 14:00:00'),

-- Dokumen 10 (PGJ-2026-0081: Selesai & Disahkan)
(31, 10, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-10-12 12:00:00'),
(32, 10, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui Kaprodi', '2026-10-13 09:00:00'),
(33, 10, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Disahkan Kajur', '2026-10-16 15:45:00'),

-- Dokumen 14 (PGJ-2026-0117-MBKM: Selesai & Disahkan)
(34, 14, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-10-12 09:30:00'),
(9, 14, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'ACC Prodi', '2026-10-15 10:05:00'),
(10, 14, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Disahkan', '2026-10-15 14:00:00'),

-- Dokumen 16 (PNJ-TI-2026-0118-DOSEN: Jalur Langsung Dosen)
(35, 16, 1, 5, 'penandatangan', 'Dosen', 'sign', '{{ttd}}', 'approved', NULL, 'Disetujui dosen pembimbing akademik', '2026-10-12 14:00:00'),

-- Dokumen 17 (PGJ-2026-0101: Selesai & Disahkan)
(36, 17, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-10-15 09:00:00'),
(11, 17, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui', '2026-10-15 11:00:00'),
(12, 17, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Ditandatangani secara digital', '2026-10-16 09:15:00'),

-- Dokumen 101 (PGJ-2026-0301: Sedang Diperiksa TU Mesin)
(109, 101, 0, NULL, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'pending', NULL, NULL, NULL),
(101, 101, 1, 2201, 'verifikator', 'Kaprodi', 'verify', NULL, 'pending', NULL, NULL, NULL),
(102, 101, 2, 2101, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 102 (PGJ-2026-0302: Sedang di Meja Kaprodi Mesin)
(110, 102, 0, 1201, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Diteruskan ke Kaprodi Mesin', '2026-11-19 11:00:00'),
(103, 102, 1, 2201, 'verifikator', 'Kaprodi', 'verify', NULL, 'pending', NULL, NULL, NULL),
(104, 102, 2, 2101, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 103 (PGJ-2026-0303: Menunggu TTD Kajur Elektro)
(111, 103, 0, 1212, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Diteruskan ke Kaprodi Elektro', '2026-11-18 12:00:00'),
(105, 103, 1, 2212, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Berkas lengkap dan rekomendasi lomba valid', '2026-11-21 13:45:00'),
(106, 103, 2, 2103, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 104 (PGJ-2026-0304: Selesai Disahkan Kajur Akuntansi)
(112, 104, 0, 1218, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap', '2026-11-15 10:00:00'),
(107, 104, 1, 2218, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui untuk penempatan magang KAP', '2026-11-17 10:15:00'),
(108, 104, 2, 2104, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'approved', NULL, 'Ditandatangani secara digital oleh Kajur Akuntansi', '2026-11-18 16:30:00'),

-- Dokumen 105 (PGJ-2026-0305: Menunggu TTD Kajur JTIK - Sampel TTD Massal)
(113, 105, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap, diteruskan ke Kaprodi', '2026-10-23 10:00:00'),
(114, 105, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Status mahasiswa aktif terverifikasi', '2026-10-24 10:00:00'),
(115, 105, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 106 (PGJ-2026-0306: Menunggu TTD Kajur JTIK - Sampel TTD Massal)
(116, 106, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap, diteruskan ke Kaprodi', '2026-10-24 11:00:00'),
(117, 106, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui untuk keperluan tunjangan keluarga', '2026-10-25 11:15:00'),
(118, 106, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL),

-- Dokumen 107 (PGJ-2026-0307: Menunggu TTD Kajur JTIK - Sampel TTD Massal)
(119, 107, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL, 'approved', NULL, 'Berkas lengkap, diteruskan ke Kaprodi', '2026-10-25 14:30:00'),
(120, 107, 1, 3, 'verifikator', 'Kaprodi', 'verify', NULL, 'approved', NULL, 'Disetujui untuk pendaftaran magang BUMN', '2026-10-26 09:30:00'),
(121, 107, 2, 4, 'penandatangan', 'Kajur', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL)
ON CONFLICT (id) DO UPDATE SET
    step_order = EXCLUDED.step_order,
    approver_user_id = EXCLUDED.approver_user_id,
    role_type = EXCLUDED.role_type,
    role_label = EXCLUDED.role_label,
    action_type = EXCLUDED.action_type,
    signature_marker = EXCLUDED.signature_marker,
    status = EXCLUDED.status,
    rejection_reason = EXCLUDED.rejection_reason,
    decision_note = EXCLUDED.decision_note,
    action_at = EXCLUDED.action_at;

-- ----------------------------------------------------------------------------
-- 13. Bukti Riwayat Tanda Tangan Digital & Mandiri
-- ----------------------------------------------------------------------------
INSERT INTO signatures (id, document_id, user_id, document_approval_step_id, signature_type, signature_hash, signed_at, ip_address, user_agent) VALUES
(1, 14, 5, 10, 'digital', '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08', '2026-10-15 10:05:00', '192.168.1.101', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
(2, 15, 1, NULL, 'self_sign', '5e884898da28047151d0e56f8dc6292773603d0d6aabbdd62a11ef721d1542d8', '2026-10-10 10:15:00', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
(3, 16, 5, NULL, 'digital', '4b227777d4dd1fc61c6f884f48641d02b4d121d3fd328cb08b5531fcacdabf8a', '2026-10-15 10:05:00', '192.168.1.101', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
(4, 17, 4, 12, 'digital', 'ef2d127de37b942baad06145e54b0c619a1f22327b2ebbcfbec78f5564afe39d', '2026-10-16 14:30:00', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
-- Dokumen Legacy 8, 9, 10 (Tiket 00 Integritas Buku Besar Arsip)
(5, 8, 4, NULL, 'digital', 'a1b2c3d4e5f60718293a4b5c6d7e8f90123456789abcdef0123456789abcdef0', '2026-10-22 16:30:00', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
(6, 9, 4, NULL, 'digital', 'b2c3d4e5f60718293a4b5c6d7e8f90123456789abcdef0123456789abcdef01', '2026-10-19 14:00:00', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
(7, 10, 4, NULL, 'digital', 'c3d4e5f60718293a4b5c6d7e8f90123456789abcdef0123456789abcdef012', '2026-10-16 15:45:00', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
-- Bukti Tanda Tangan Sampel Akuntansi
(101, 104, 2104, 108, 'digital', '6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0a1b2c3d4e5f6a7b', '2026-11-18 16:30:00', '192.168.1.120', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)')
ON CONFLICT (id) DO UPDATE SET signature_type = EXCLUDED.signature_type;

-- ----------------------------------------------------------------------------
-- 14. Alokasi Nomor Surat Resmi Instansi
-- ----------------------------------------------------------------------------
INSERT INTO letter_numbers (id, document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by, allocated_at) VALUES
(1, 8, 2, 'PNJ/TI/2026/0142', 142, 2026, 4, '2026-10-22 16:30:00'),
(2, 9, 2, 'PNJ/TI/2026/0128', 128, 2026, 4, '2026-10-19 14:00:00'),
(3, 10, 2, 'PNJ/TI/2026/0115', 115, 2026, 4, '2026-10-16 15:45:00'),
(4, 14, 2, 'PNJ/TI/2026/0117', 117, 2026, 4, '2026-10-12 14:00:00'),
(5, 16, 2, 'PNJ/TI/2026/0118', 118, 2026, 5, '2026-10-12 14:00:00'),
(6, 17, 2, '042/PL27.15/KM/2026', 42, 2026, 4, '2026-10-16 14:30:00'),
-- Alokasi Nomor Surat Resmi Jurusan Akuntansi
(101, 104, 104, '015/PL27.14/PK/2026', 15, 2026, 2104, '2026-11-18 16:30:00')
ON CONFLICT (id) DO UPDATE SET letter_number = EXCLUDED.letter_number;

-- ----------------------------------------------------------------------------
-- 15. Tiket Permintaan Dosen (Preserved dari permintaan_dosen_setup.sql & 6 Skenario Realistis)
-- Skenario 1 (baru): Surat Permohonan Kunjungan Industri (Dr. Rina, ID 7)
-- Skenario 2 (baru - Lainnya): Surat Rekomendasi Hibah Lomba Inovasi (Ir. Hendra, ID 6, Kaprodi)
-- Skenario 3 (diproses): Surat Permohonan Narasumber Kuliah Tamu (Agus, ID 9, Assigned Staff 2)
-- Skenario 4 (ditolak): Surat Pengantar Observasi Riset (Maya, ID 10, Ditolak Staff TU)
-- Skenario 5 (selesai): Surat Tugas Pengabdian Masyarakat (Ratna, ID 8, Kirim Langsung & Bulan Berjalan)
-- Skenario 6 (dibatalkan): Surat Izin Studi Banding (Dr. Rina, ID 7, Alasan Dosen Batalkan)
-- ----------------------------------------------------------------------------
INSERT INTO permintaan_dosen (
    id, request_code, title, document_type_id, document_type_category, 
    requester_id, assigned_staff_id, target_recipient, purpose, needed_by, directed_to, requester_note, 
    status, sent_file_path, sent_file_name, sent_file_size, sent_at, sent_note, is_sent_without_official, related_document_id, cancel_reason, created_at, updated_at
) VALUES
(1, 'PMT-2026-0834', 'Surat Permohonan Kunjungan Industri', 2, 'Kegiatan',
 7, 2, 'PT Nusantara Digital, Jakarta',
 'Kunjungan industri mahasiswa semester 5 ke kantor pusat PT Nusantara Digital',
 '2026-11-25', 'Admin Prodi Teknik Informatika',
 'Mohon surat dibuat atas nama jurusan. Daftar peserta menyusul setelah konfirmasi dari perusahaan.',
 'baru', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-05 08:40:00', '2026-11-05 08:40:00'),

(2, 'PMT-2026-0833', 'Surat Rekomendasi Hibah Lomba Inovasi', 6, 'Lainnya',
 6, NULL, 'Tim Hibah Inovasi Mahasiswa Kemendikbudristek',
 'Rekomendasi tim mahasiswa bimbingan lomba inovasi teknologi nasional dalam hibah pendanaan PKM',
 '2026-11-28', 'Admin Prodi Teknik Informatika',
 'Mohon surat rekomendasi ditandatangani oleh Kaprodi untuk keperluan submit berkas hibah.',
 'baru', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-06 09:15:00', '2026-11-06 09:15:00'),

(3, 'PMT-2026-0831', 'Surat Tugas Pengabdian Masyarakat', 2, 'Pengabdian',
 8, 2, 'Desa Cibeureum, Kabupaten Bogor',
 'Kegiatan pengabdian kepada masyarakat skema kemitraan desa binaan vokasi 2026',
 '2026-11-12', 'Admin Prodi Teknik Informatika',
 'Tolong diprioritaskan karena keberangkatan tim awal pekan depan.',
 'selesai', 'uploads/permintaan_dosen/selesai/Surat_Tugas_Pengabdian_Masyarakat_Final.pdf', 'Surat_Tugas_Pengabdian_Masyarakat_Final.pdf', 214580, (CURRENT_TIMESTAMP - INTERVAL '2 DAY'), 'Surat tugas telah selesai diproses oleh Staff TU dan diserahkan langsung ke dosen pemohon tanpa tanda tangan basah pejabat.', 1, NULL, NULL, (CURRENT_TIMESTAMP - INTERVAL '7 DAY'), (CURRENT_TIMESTAMP - INTERVAL '2 DAY')),

(4, 'PMT-2026-0830', 'Surat Permohonan Narasumber Kuliah Tamu', 1, 'Kegiatan',
 9, 2, 'Bapak/Ibu Pakar AI dari PT Artifisial Intelijen Indonesia',
 'Mengundang narasumber ahli AI untuk kuliah tamu program studi Teknik Informatika',
 '2026-11-22', 'Admin Prodi Teknik Informatika',
 'Sudah berkoordinasi dengan narasumber mengenai jadwal perkuliahan tamu.',
 'diproses', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-02 10:30:00', '2026-11-07 09:00:00'),

(5, 'PMT-2026-0828', 'Surat Pengantar Observasi Riset', 2, 'Penelitian',
 10, 2, 'PT Telkom Indonesia Regional Jawa Barat',
 'Observasi dan pengumpulan data untuk penelitian dosen tentang implementasi AI di BUMN',
 '2026-11-20', 'Admin Prodi Teknik Informatika',
 'Membutuhkan surat resmi bermaterai untuk lampiran proposal penelitian.',
 'ditolak', NULL, NULL, NULL, NULL, NULL, 0, NULL, 'Mohon lengkapi lampiran proposal revisi dan rincian jadwal observasi lapangan sesuai format jurusan.', '2026-10-31 11:00:00', '2026-11-06 14:30:00'),

(6, 'PMT-2026-0820', 'Surat Izin Studi Banding', 2, 'Kegiatan',
 7, NULL, 'Politeknik Elektronika Negeri Surabaya',
 'Studi banding kurikulum vokasi program studi D4 Teknik Informatika',
 '2026-11-30', 'Admin Prodi Teknik Informatika',
 'Rencana studi banding laboratorium bersama dosen prodi.',
 'dibatalkan', NULL, NULL, NULL, NULL, NULL, 0, NULL, 'Dibatalkan oleh dosen pemohon: Agenda studi banding ditunda ke semester depan karena bentrok dengan jadwal akreditasi program studi.', '2026-10-25 09:00:00', '2026-10-26 14:00:00'),

-- Skenario 7 (diproses - Teknik Mesin): Surat Tugas Kunjungan Industri Pabrik Manufaktur (Ir. Tri Mulyono, ID 2601)
(7, 'PMT-2026-0901', 'Surat Tugas Kunjungan Industri Pabrik Manufaktur', 2, 'Kegiatan',
 2601, 1101, 'PT Astra Otoparts Tbk, Cikarang',
 'Pendampingan kunjungan industri mahasiswa D3 Teknik Mesin ke lini produksi manufaktur',
 '2026-12-01', 'Admin Jurusan Teknik Mesin',
 'Mohon diterbitkan surat tugas resmi pendampingan industri atas nama Jurusan Teknik Mesin.',
 'diproses', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-21 08:30:00', '2026-11-22 10:15:00'),

-- Skenario 8 (baru - Akuntansi): Surat Pengantar Observasi Audit Lapangan (Sri Wahyuni, ID 2604)
(8, 'PMT-2026-0902', 'Surat Pengantar Observasi Audit Lapangan', 2, 'Penelitian',
 2604, NULL, 'KAP Tanubrata Sutanto Fahmi Bambang & Rekan (BDO Indonesia)',
 'Riset dan observasi tata kelola audit kepatuhan perpajakan',
 '2026-12-05', 'Admin Jurusan Akuntansi',
 'Surat pengantar riset ditujukan kepada pimpinan KAP untuk izin wawancara auditor senior.',
 'baru', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-22 09:45:00', '2026-11-22 09:45:00')
ON CONFLICT (id) DO UPDATE SET 
    request_code = EXCLUDED.request_code,
    title = EXCLUDED.title,
    document_type_id = EXCLUDED.document_type_id,
    document_type_category = EXCLUDED.document_type_category,
    requester_id = EXCLUDED.requester_id,
    assigned_staff_id = EXCLUDED.assigned_staff_id,
    target_recipient = EXCLUDED.target_recipient,
    purpose = EXCLUDED.purpose,
    needed_by = EXCLUDED.needed_by,
    directed_to = EXCLUDED.directed_to,
    requester_note = EXCLUDED.requester_note,
    status = EXCLUDED.status,
    sent_file_path = EXCLUDED.sent_file_path,
    sent_file_name = EXCLUDED.sent_file_name,
    sent_file_size = EXCLUDED.sent_file_size,
    sent_at = EXCLUDED.sent_at,
    sent_note = EXCLUDED.sent_note,
    is_sent_without_official = EXCLUDED.is_sent_without_official,
    related_document_id = EXCLUDED.related_document_id,
    cancel_reason = EXCLUDED.cancel_reason,
    created_at = EXCLUDED.created_at,
    updated_at = EXCLUDED.updated_at;

-- ----------------------------------------------------------------------------
-- 16. Berkas Lampiran Permintaan Dosen (12 Lampiran Preserved & Realistis)
-- ----------------------------------------------------------------------------
INSERT INTO lampiran_permintaan_dosen (id, request_id, file_name, file_path, file_size, file_type, uploaded_at) VALUES
(1, 1, 'undangan_kunjungan.pdf', 'uploads/permintaan_dosen/undangan_kunjungan.pdf', 319488, 'pdf', '2026-11-05 08:40:00'),
(2, 1, 'rencana_kunjungan.xlsx', 'uploads/permintaan_dosen/rencana_kunjungan.xlsx', 28672, 'xlsx', '2026-11-05 08:40:00'),
(3, 2, 'proposal_hibah_inovasi.pdf', 'uploads/permintaan_dosen/proposal_hibah_inovasi.pdf', 524288, 'pdf', '2026-11-06 09:15:00'),
(4, 2, 'daftar_anggota_tim.xlsx', 'uploads/permintaan_dosen/daftar_anggota_tim.xlsx', 36864, 'xlsx', '2026-11-06 09:15:00'),
(5, 3, 'proposal_pengabdian.pdf', 'uploads/permintaan_dosen/proposal_pengabdian.pdf', 524288, 'pdf', '2026-11-03 14:00:00'),
(6, 3, 'daftar_tim_pengabdian.xlsx', 'uploads/permintaan_dosen/daftar_tim_pengabdian.xlsx', 32768, 'xlsx', '2026-11-03 14:00:00'),
(7, 4, 'profil_narasumber.pdf', 'uploads/permintaan_dosen/profil_narasumber.pdf', 314572, 'pdf', '2026-11-02 10:30:00'),
(8, 4, 'tor_kuliah_tamu.pdf', 'uploads/permintaan_dosen/tor_kuliah_tamu.pdf', 153600, 'pdf', '2026-11-02 10:30:00'),
(9, 5, 'proposal_penelitian.pdf', 'uploads/permintaan_dosen/proposal_penelitian.pdf', 629145, 'pdf', '2026-10-31 11:00:00'),
(10, 5, 'kuesioner_riset.pdf', 'uploads/permintaan_dosen/kuesioner_riset.pdf', 81920, 'pdf', '2026-10-31 11:00:00'),
(11, 6, 'kerangka_acuan_studi_banding.pdf', 'uploads/permintaan_dosen/kerangka_acuan_studi_banding.pdf', 188416, 'pdf', '2026-10-25 09:00:00'),
(12, 6, 'estimasi_biaya_kegiatan.xlsx', 'uploads/permintaan_dosen/estimasi_biaya_kegiatan.xlsx', 45056, 'xlsx', '2026-10-25 09:00:00'),
(13, 7, 'undangan_kunjungan.pdf', 'uploads/permintaan_dosen/undangan_kunjungan.pdf', 319488, 'pdf', '2026-11-21 08:30:00'),
(14, 7, 'rencana_kunjungan.xlsx', 'uploads/permintaan_dosen/rencana_kunjungan.xlsx', 28672, 'xlsx', '2026-11-21 08:30:00'),
(15, 8, 'proposal_penelitian.pdf', 'uploads/permintaan_dosen/proposal_penelitian.pdf', 629145, 'pdf', '2026-11-22 09:45:00'),
(16, 8, 'kuesioner_riset.pdf', 'uploads/permintaan_dosen/kuesioner_riset.pdf', 81920, 'pdf', '2026-11-22 09:45:00')
ON CONFLICT (id) DO UPDATE SET 
    request_id = EXCLUDED.request_id,
    file_name = EXCLUDED.file_name,
    file_path = EXCLUDED.file_path,
    file_size = EXCLUDED.file_size,
    file_type = EXCLUDED.file_type,
    uploaded_at = EXCLUDED.uploaded_at;

-- ----------------------------------------------------------------------------
-- 17. Notifikasi Pengguna Realistis
-- ----------------------------------------------------------------------------
INSERT INTO notifications (id, user_id, document_id, title, message, is_read, created_at) VALUES
(1, 1, 1, 'Pengajuan Terkirim', 'Dokumen Surat Pengantar Magang berhasil diajukan dan sedang menunggu pemeriksaan Staff TU.', 1, '2026-10-20 09:30:00'),
(2, 2, 1, 'Dokumen Masuk', 'Mahasiswa Danar Mahasiswa mengajukan Surat Pengantar Magang baru.', 1, '2026-10-20 09:30:00'),
(3, 1, 3, 'Revisi Diperlukan', 'Pengajuan Surat Pengantar Magang Anda memerlukan perbaikan berkas dari Kaprodi.', 0, '2026-10-27 15:30:00'),
(4, 4, 2, 'Menunggu Tanda Tangan', 'Surat Keterangan Mahasiswa Aktif (PGJ-2026-0153) siap untuk Anda tandatangani.', 0, '2026-10-23 09:05:00'),
(5, 1, 17, 'Dokumen Selesai Disahkan', 'Surat Keterangan Aktif Kuliah Anda telah selesai ditandatangani dengan nomor 042/PL27.15/KM/2026.', 1, '2026-10-16 14:30:00'),
(6, 4201, 101, 'Pengajuan Terkirim', 'Dokumen Surat Pengantar Magang berhasil diajukan dan sedang menunggu pemeriksaan Staff TU Mesin.', 1, '2026-11-20 08:30:00'),
(7, 1101, 101, 'Dokumen Masuk', 'Mahasiswa Arif Rahman mengajukan Surat Pengantar Magang baru ke Jurusan Teknik Mesin.', 1, '2026-11-20 08:30:00'),
(8, 2201, 102, 'Menunggu Verifikasi', 'Draf Surat Keterangan Mahasiswa Aktif dari Bunga Lestari menunggu verifikasi Kaprodi.', 0, '2026-11-20 09:00:00'),
(9, 2103, 103, 'Menunggu Tanda Tangan', 'Surat Keterangan Mahasiswa Aktif Doni Pratama siap untuk Anda tandatangani.', 0, '2026-11-21 13:45:00'),
(10, 4218, 104, 'Dokumen Selesai Disahkan', 'Surat Pengantar Magang Anda telah selesai ditandatangani dengan nomor 015/PL27.14/PK/2026.', 1, '2026-11-18 16:30:00')
ON CONFLICT (id) DO UPDATE SET title = EXCLUDED.title;

-- ----------------------------------------------------------------------------
-- 18. Log Audit Kepatuhan Sistem
-- ----------------------------------------------------------------------------
INSERT INTO audit_logs (id, user_id, document_id, action, description, ip_address, user_agent, created_at) VALUES
(1, 1, 1, 'SUBMIT_DOCUMENT', 'Mahasiswa mengajukan Surat Pengantar Magang baru (PGJ-2026-0142)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 09:30:00'),
(2, 2, 1, 'CHECK_DOCUMENT', 'Staff TU memeriksa kelayakan berkas draf PGJ-2026-0142', '192.168.1.50', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 10:15:00'),
(3, 3, 2, 'APPROVE_VERIFICATION', 'Kaprodi menyetujui verifikasi draf PGJ-2026-0153', '192.168.1.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-23 09:00:00'),
(4, 4, 17, 'SIGN_DIGITAL', 'Kajur membubuhkan tanda tangan digital pada PGJ-2026-0101 dan mengalokasikan nomor 042/PL27.15/KM/2026', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-16 14:30:00'),
(5, 1, 11, 'SELF_SIGN', 'Mahasiswa melakukan tanda tangan mandiri pada dokumen MND-2026-0041', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 14:15:00'),
(6, 4201, 101, 'SUBMIT_DOCUMENT', 'Mahasiswa mengajukan Surat Pengantar Magang ke Jurusan Teknik Mesin (PGJ-2026-0301)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-20 08:30:00'),
(7, 1101, 102, 'CHECK_DOCUMENT', 'Staff TU Mesin memverifikasi kelayakan berkas draf PGJ-2026-0302 dan meneruskan ke Kaprodi', '192.168.1.51', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-20 09:00:00'),
(8, 2212, 103, 'APPROVE_VERIFICATION', 'Kaprodi Elektro menyetujui verifikasi draf PGJ-2026-0303 dan meneruskan ke Kajur', '192.168.1.103', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-21 13:45:00'),
(9, 2104, 104, 'SIGN_DIGITAL', 'Kajur Akuntansi membubuhkan tanda tangan digital pada PGJ-2026-0304 dan mengalokasikan nomor 015/PL27.14/PK/2026', '192.168.1.120', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-11-18 16:30:00')
ON CONFLICT (id) DO UPDATE SET action = EXCLUDED.action;

SELECT setval(pg_get_serial_sequence('audit_logs', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM audit_logs;

-- -- Log Audit Tambahan Master Admin
INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.map_lecturer_affiliations', 'Dr. Rina Wulandari (Afiliasi: 1 → 2 prodi)', '127.0.0.1', 1, '2026-11-09 10:42:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.map_lecturer_affiliations' AND description = 'Dr. Rina Wulandari (Afiliasi: 1 → 2 prodi)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.position_update', 'Menetapkan Plt Kaprodi D3 Teknik Mesin (12 dokumen diteruskan)', '127.0.0.1', 101, '2026-11-09 10:15:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.position_update' AND description = 'Menetapkan Plt Kaprodi D3 Teknik Mesin (12 dokumen diteruskan)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 2, 'staff.document_verify', 'PGJ-2026-0153 (Status: menunggu → terverifikasi)', '127.0.0.1', 2, '2026-11-09 09:38:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'staff.document_verify' AND description = 'PGJ-2026-0153 (Status: menunggu → terverifikasi)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.user_create', 'Membuat akun pengguna: Rina Wulandari (rina.wulandari@politeknik.ac.id)', '127.0.0.1', 2, '2026-11-08 14:20:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.user_create' AND description = 'Membuat akun pengguna: Rina Wulandari (rina.wulandari@politeknik.ac.id)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.jurusan_update', 'Memperbarui format nomor surat Jurusan Teknik Sipil', '127.0.0.1', 102, '2026-11-08 09:05:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.jurusan_update' AND description = 'Memperbarui format nomor surat Jurusan Teknik Sipil');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 911, 'staff.user_update', 'Memperbarui data admin prodi Teknik Multimedia Digital', '127.0.0.1', 3, '2026-11-07 16:48:00'

WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'staff.user_update' AND description = 'Memperbarui data admin prodi Teknik Multimedia Digital');


-- Sinkronisasi Sequence Data Transaksional
SELECT setval(pg_get_serial_sequence('documents', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM documents;
SELECT setval(pg_get_serial_sequence('document_versions', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM document_versions;
SELECT setval(pg_get_serial_sequence('document_approval_steps', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM document_approval_steps;
SELECT setval(pg_get_serial_sequence('signatures', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM signatures;
SELECT setval(pg_get_serial_sequence('letter_numbers', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM letter_numbers;
SELECT setval(pg_get_serial_sequence('permintaan_dosen', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM permintaan_dosen;
SELECT setval(pg_get_serial_sequence('lampiran_permintaan_dosen', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM lampiran_permintaan_dosen;
SELECT setval(pg_get_serial_sequence('notifications', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM notifications;
SELECT setval(pg_get_serial_sequence('audit_logs', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM audit_logs;
COMMIT;
