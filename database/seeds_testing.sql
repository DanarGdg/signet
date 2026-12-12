-- ============================================================================
-- SIGNET - DUMMY SEEDS KHUSUS TESTING END-TO-END (NON-PRODUCTION)
-- ============================================================================
-- File ini bersifat TAMBAHAN & IDEMPOTEN untuk menguji seluruh alur bisnis,
-- peran pengguna, dan fitur antarmuka secara menyeluruh tanpa menimpa data
-- dasar pada database/seeds.sql.
--
-- Prasyarat:
--   database/schema.sql dan database/seeds.sql sudah diimpor terlebih dahulu.
--
-- Cara impor / reset data testing:
--   mysql -u root signet_db < database/seeds_testing.sql
--
-- Akun Uji & Kredensial (Password: password123 | PIN TTD/ACC: 123456):
--   - Kaprodi TI (User 3)    : verifikator@politeknik.ac.id
--   - Kajur JTIK (User 4)    : dosen@politeknik.ac.id
--   - Dosen Pembimbing (U 5) : budi.santoso@politeknik.ac.id
--   - Sekretaris Jurusan (U6): hendra.wijaya@politeknik.ac.id
--   - Staff TU (User 2)      : stafftu@politeknik.ac.id
--   - Mahasiswa (User 1)     : mahasiswa@politeknik.ac.id
--   - Mahasiswa Demo (101-3) : demo1@politeknik.ac.id / demo2@ / demo3@
--
-- Ringkasan Skenario Data (ID >= 5001, Kode TEST-*):
--   1. Perlu Tindakan > Tanda Tangan (Kaprodi TI - User 3):
--      - 6 dokumen Surat Pengantar Magang (uji pagination "> 4 baris",
--        Tanda Tangan Massal, pencarian, sorting, dan badge Mendesak >= 5 hari).
--      - 2 dokumen Surat Rekomendasi Lomba (uji multi-grup).
--   2. Perlu Tindakan > Tanda Tangan (Kajur JTIK - User 4):
--      - 5 dokumen Surat Keterangan Mahasiswa Aktif (step 1 Kaprodi approved,
--        step 2 Kajur pending -> uji "> 4 baris", TTD Massal, Mendesak).
--      - 2 dokumen Surat Persetujuan MBKM (multi-grup).
--   3. Perlu Tindakan > ACC (Kaprodi TI - User 3 & Kajur JTIK - User 4):
--      - Kaprodi: 5 dokumen MBKM + 2 dokumen SK Aktif (saat di-ACC di step 1,
--        dokumen otomatis mengalir ke antrean Tanda Tangan Kajur step 2).
--      - Kajur: 2 dokumen Surat Rekomendasi Lomba menunggu ACC step 2.
--   4. Perlu Tindakan > Dari Mahasiswa (route_type = 'langsung_dosen', 12 Dokumen):
--      - Kaprodi (User 3): 4 dokumen (5025, 5026, 5039, 5040 - uji Tinjau, TTD langsung, Tolak, & Alihkan ke TU).
--      - Kajur (User 4): 4 dokumen (5027, 5028, 5041, 5042).
--      - Dosen Biasa (User 5 - Dr. Budi Santoso): 4 dokumen (5029, 5030, 5031, 5043 - tanpa jabatan
--        struktural Kaprodi/Kajur, uji dropdown jabatan & Dari Mahasiswa).
--   5. Staff TU (User 2):
--      - 2 dokumen status checking_staff (uji verifikasi/teruskan & ubah rute).
--   6. Mahasiswa & Verifikasi Publik (/verification):
--      - signed + letter_number + signature hash (TEST-PGJ-5034 / PNJ/TI/2026/0143)
--      - tanda_tangan_mandiri signed (TEST-MND-5035)
--      - rejected oleh Staff TU (TEST-PGJ-5036)
--      - rejected (TEST-PGJ-5037)
--      - draft (TEST-PGJ-5038 -> uji kirim draf mahasiswa)
--   7. Minta Surat Dosen (permintaan_dosen IDs 5001..5005):
--      - Status baru, diproses, selesai (berkas siap unduh), dibatalkan, ditolak.
--   8. Notifikasi & Audit Logs (Riwayat Dosen 30 hari & Log Aktivitas Staff).
-- ============================================================================

BEGIN;
SET LOCAL signet.allow_maintenance = 'on';
SET LOCAL signet.audit_logged = '1';

-- ----------------------------------------------------------------------------
-- 0. Pembersihan Data Testing Sebelumnya (Idempoten, tidak menyentuh data < 5000)
-- ----------------------------------------------------------------------------
DELETE FROM lampiran_permintaan_dosen WHERE id >= 5000 OR request_id >= 5000;
DELETE FROM permintaan_dosen WHERE id >= 5000 OR request_code LIKE 'TEST-%';
DELETE FROM audit_logs WHERE id >= 5000 OR document_id >= 5000;
DELETE FROM notifications WHERE id >= 5000 OR document_id >= 5000;
DELETE FROM letter_numbers WHERE id >= 5000 OR document_id >= 5000;
DELETE FROM signatures WHERE id >= 5000 OR document_id >= 5000;
DELETE FROM document_approval_steps WHERE id >= 5000 OR document_id >= 5000;
DELETE FROM document_versions WHERE id >= 5000 OR document_id >= 5000;
DELETE FROM documents WHERE id >= 5000 OR submission_code LIKE 'TEST-%';

-- ----------------------------------------------------------------------------
-- 1. Pastikan Kredensial Tanda Tangan & PIN ('123456') Lengkap untuk Akun Uji
--    Hash bcrypt di bawah valid untuk PIN: 123456
-- ----------------------------------------------------------------------------
INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash) VALUES
(1,   'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(2,   'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(3,   'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(4,   'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(5,   'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(6,   'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(7,   'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(8,   'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(9,   'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(10,  'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(101, 'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(102, 'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm'),
(103, 'assets/images/contoh-tanda-tangan-resmi.png', '$2y$10$gdOqW7WX03H8r/eBC4WktufxyyfAGBNMbmjGJFjX/mzxuqHiPPHmm')
ON CONFLICT (user_id) DO UPDATE SET
    signature_image = COALESCE(NULLIF(user_signature_credentials.signature_image, ''), EXCLUDED.signature_image),
    pin_hash        = COALESCE(NULLIF(user_signature_credentials.pin_hash, ''), EXCLUDED.pin_hash);

-- ----------------------------------------------------------------------------
-- 2. Dokumen Testing Transaksional (ID 5001 .. 5038)
--    Timestamp memakai DATE_SUB(NOW(), ...) agar umur dokumen selalu akurat.
-- ----------------------------------------------------------------------------
INSERT INTO documents (
    id, submission_code, title, subject, document_type_id,
    created_by, applicant_type, applicant_user_id, applicant_academic_unit_id,
    route_type, status, current_step, is_route_customized, file_path,
    letter_number, rejection_reason, notes, created_at, updated_at
) VALUES
-- === A. KAPRODI TI (User 3) -> PERLU TINDAKAN: TANDA TANGAN (8 Dokumen) ===
-- Grup 1: Surat Pengantar Magang (dt=2) - 6 baris (> 4 untuk uji "Tampilkan 2 lainnya" & TTD Massal)
(5001, 'TEST-PGJ-5001', 'Surat Pengantar Magang', 'Magang Industri di PT Telkom Indonesia Tbk', 2,
 101, 'mahasiswa', 101, 2, 'pejabat', 'waiting_signature', 1, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, NULL, 'Mohon TTD segera, batas registrasi mitra pekan ini',
 (NOW() - INTERVAL '7 DAY'), (NOW() - INTERVAL '7 DAY')),

(5002, 'TEST-PGJ-5002', 'Surat Pengantar Magang', 'Magang Back-End Engineer di PT GoTo Gojek Tokopedia', 2,
 102, 'mahasiswa', 102, 2, 'pejabat', 'waiting_signature', 1, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, NULL, 'Periode magang Februari - Juli',
 (NOW() - INTERVAL '5 DAY'), (NOW() - INTERVAL '5 DAY')),

(5003, 'TEST-PGJ-5003', 'Surat Pengantar Magang', 'Magang Cloud Infrastructure di PT Bank Mandiri', 2,
 103, 'mahasiswa', 103, 2, 'pejabat', 'waiting_signature', 1, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, NULL, 'Berkas persetujuan dosen wali terlampir',
 (NOW() - INTERVAL '3 DAY'), (NOW() - INTERVAL '3 DAY')),

(5004, 'TEST-PGJ-5004', 'Surat Pengantar Magang', 'Magang UI/UX Designer di PT Traveloka Indonesia', 2,
 1, 'mahasiswa', 1, 2, 'pejabat', 'waiting_signature', 1, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, NULL, 'Lampiran CV dan portofolio lengkap',
 (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '2 DAY')),

(5005, 'TEST-PGJ-5005', 'Surat Pengantar Magang', 'Magang QA Automation di PT Bukalapak.com Tbk', 2,
 101, 'mahasiswa', 101, 2, 'pejabat', 'waiting_signature', 1, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, NULL, 'Lanjut ke TTD Kajur setelah Kaprodi',
 (NOW() - INTERVAL '1 DAY'), (NOW() - INTERVAL '1 DAY')),

(5006, 'TEST-PGJ-5006', 'Surat Pengantar Magang', 'Magang Data Analyst di PT Astra International Tbk', 2,
 102, 'mahasiswa', 102, 2, 'pejabat', 'waiting_signature', 1, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, NULL, 'Lanjut ke TTD Kajur setelah Kaprodi',
 (NOW() - INTERVAL '6 HOUR'), (NOW() - INTERVAL '6 HOUR')),

-- Grup 2: Surat Rekomendasi Lomba (dt=6) - 2 baris untuk Kaprodi TI
(5007, 'TEST-PGJ-5007', 'Surat Rekomendasi Lomba', 'Delegasi Kompetisi Cyber Security Capture The Flag', 6,
 103, 'mahasiswa', 103, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_rekomendasi_lomba_jtik.pdf', NULL, NULL, 'Sudah diverifikasi tahap 1',
 (NOW() - INTERVAL '6 DAY'), (NOW() - INTERVAL '5 DAY')),

(5008, 'TEST-PGJ-5008', 'Surat Rekomendasi Lomba', 'Delegasi LIDM Nasional Divisi Inovasi Teknologi', 6,
 1, 'mahasiswa', 1, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_rekomendasi_lomba_jtik.pdf', NULL, NULL, 'Tim beranggotakan 3 mahasiswa TI',
 (NOW() - INTERVAL '10 HOUR'), (NOW() - INTERVAL '8 HOUR')),

-- === B. KAJUR JTIK (User 4) -> PERLU TINDAKAN: TANDA TANGAN (7 Dokumen) ===
-- Grup 1: Surat Keterangan Mahasiswa Aktif (dt=1) - 5 baris (> 4 untuk uji "Tampilkan 1 lainnya" & TTD Massal Kajur)
(5009, 'TEST-PGJ-5009', 'Surat Keterangan Mahasiswa Aktif', 'Persyaratan Beasiswa Unggulan Kemendikbudristek', 1,
 101, 'mahasiswa', 101, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Disetujui Kaprodi TI, menunggu TTD Kajur',
 (NOW() - INTERVAL '8 DAY'), (NOW() - INTERVAL '6 DAY')),

(5010, 'TEST-PGJ-5010', 'Surat Keterangan Mahasiswa Aktif', 'Keperluan Tunjangan Gaji Orang Tua ASN', 1,
 102, 'mahasiswa', 102, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Disetujui Kaprodi TI',
 (NOW() - INTERVAL '6 DAY'), (NOW() - INTERVAL '5 DAY')),

(5011, 'TEST-PGJ-5011', 'Surat Keterangan Mahasiswa Aktif', 'Pengurusan Visa Student Exchange Program', 1,
 103, 'mahasiswa', 103, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Disetujui Kaprodi TI',
 (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '2 DAY')),

(5012, 'TEST-PGJ-5012', 'Surat Keterangan Mahasiswa Aktif', 'Administrasi BPJS Kesehatan Mahasiswa', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Disetujui Kaprodi TI',
 (NOW() - INTERVAL '1 DAY'), (NOW() - INTERVAL '1 DAY')),

(5013, 'TEST-PGJ-5013', 'Surat Keterangan Mahasiswa Aktif', 'Persyaratan Magang BUMN Generasi Bertalenta', 1,
 101, 'mahasiswa', 101, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Disetujui Kaprodi TI',
 (NOW() - INTERVAL '4 HOUR'), (NOW() - INTERVAL '3 HOUR')),

-- Grup 2: Surat Persetujuan MBKM (dt=3) - 2 baris untuk Kajur JTIK
(5014, 'TEST-PGJ-5014', 'Surat Persetujuan MBKM', 'Program Bangkit Academy Machine Learning Path', 3,
 102, 'mahasiswa', 102, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', NULL, NULL, 'Konversi 20 SKS disetujui Kaprodi',
 (NOW() - INTERVAL '5 DAY'), (NOW() - INTERVAL '4 DAY')),

(5015, 'TEST-PGJ-5015', 'Surat Persetujuan MBKM', 'Studi Independen Bersertifikat Dicoding Indonesia', 3,
 103, 'mahasiswa', 103, 2, 'pejabat', 'waiting_signature', 2, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', NULL, NULL, 'Konversi 20 SKS disetujui Kaprodi',
 (NOW() - INTERVAL '14 HOUR'), (NOW() - INTERVAL '12 HOUR')),

-- === C. KAPRODI TI (User 3) -> PERLU TINDAKAN: ACC / VERIFIKASI (7 Dokumen) ===
-- Grup 1: Surat Persetujuan MBKM (dt=3) - 5 baris (> 4 untuk uji pagination & Setujui Massal)
(5016, 'TEST-PGJ-5016', 'Surat Persetujuan MBKM', 'Magang Bersertifikat PT Ruang Raya Indonesia', 3,
 101, 'mahasiswa', 101, 2, 'pejabat', 'in_verification', 1, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', NULL, NULL, 'Jika di-ACC Kaprodi, lanjut ke TTD Kajur',
 (NOW() - INTERVAL '6 DAY'), (NOW() - INTERVAL '6 DAY')),

(5017, 'TEST-PGJ-5017', 'Surat Persetujuan MBKM', 'Pertukaran Mahasiswa Merdeka Universitas Gadjah Mada', 3,
 102, 'mahasiswa', 102, 2, 'pejabat', 'in_verification', 1, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', NULL, NULL, 'Rencana studi konversi terlampir',
 (NOW() - INTERVAL '4 DAY'), (NOW() - INTERVAL '4 DAY')),

(5018, 'TEST-PGJ-5018', 'Surat Persetujuan MBKM', 'Proyek Kemanusiaan Kampus Mengajar Angkatan 9', 3,
 103, 'mahasiswa', 103, 2, 'pejabat', 'in_verification', 1, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', NULL, NULL, 'Surat rekomendasi dosen wali lengkap',
 (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '2 DAY')),

(5019, 'TEST-PGJ-5019', 'Surat Persetujuan MBKM', 'Wirausaha Merdeka Politeknik Negeri Jakarta', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'in_verification', 1, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', NULL, NULL, 'Proposal bisnis terlampir',
 (NOW() - INTERVAL '1 DAY'), (NOW() - INTERVAL '1 DAY')),

(5020, 'TEST-PGJ-5020', 'Surat Persetujuan MBKM', 'Riset Kolaborasi BRIN - JTIK', 3,
 101, 'mahasiswa', 101, 2, 'pejabat', 'in_verification', 1, 0,
 'storage/templates/template_persetujuan_mbkm_jtik.pdf', NULL, NULL, 'Pembimbing riset sudah menyetujui',
 (NOW() - INTERVAL '5 HOUR'), (NOW() - INTERVAL '5 HOUR')),

-- Grup 2: Surat Keterangan Mahasiswa Aktif (dt=1) - 2 baris ACC Kaprodi TI
(5021, 'TEST-PGJ-5021', 'Surat Keterangan Mahasiswa Aktif', 'Pengajuan Beasiswa Yayasan Karya Salemba Empat', 1,
 102, 'mahasiswa', 102, 2, 'pejabat', 'in_verification', 1, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Dapat dipakai untuk uji ACC maupun Tolak/Revisi',
 (NOW() - INTERVAL '5 DAY'), (NOW() - INTERVAL '5 DAY')),

(5022, 'TEST-PGJ-5022', 'Surat Keterangan Mahasiswa Aktif', 'Keringanan UKT Semester Genap', 1,
 103, 'mahasiswa', 103, 2, 'pejabat', 'in_verification', 1, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Transkrip nilai sementara terlampir',
 (NOW() - INTERVAL '3 HOUR'), (NOW() - INTERVAL '3 HOUR')),

-- === D. KAJUR JTIK (User 4) -> PERLU TINDAKAN: ACC / VERIFIKASI (2 Dokumen) ===
(5023, 'TEST-PGJ-5023', 'Surat Rekomendasi Lomba', 'Kompetisi Robotik & IoT Tingkat Nasional', 6,
 1, 'mahasiswa', 1, 2, 'pejabat', 'in_verification', 2, 0,
 'storage/templates/template_rekomendasi_lomba_jtik.pdf', NULL, NULL, 'Lolos seleksi tahap awal, menunggu ACC Kajur',
 (NOW() - INTERVAL '5 DAY'), (NOW() - INTERVAL '4 DAY')),

(5024, 'TEST-PGJ-5024', 'Surat Rekomendasi Lomba', 'Hackathon FinTech Bank Indonesia 2026', 6,
 101, 'mahasiswa', 101, 2, 'pejabat', 'in_verification', 2, 0,
 'storage/templates/template_rekomendasi_lomba_jtik.pdf', NULL, NULL, 'Menunggu ACC Kajur',
 (NOW() - INTERVAL '18 HOUR'), (NOW() - INTERVAL '16 HOUR')),

-- === E. DARI MAHASISWA (route_type = 'langsung_dosen' - 12 Dokumen Uji) ===
-- Kaprodi TI (User 3) - 4 dokumen (uji Tinjau, TTD langsung, Tolak & Alihkan ke TU)
(5025, 'TEST-DSN-5025', 'Lembar Pengesahan Proposal Skripsi Sistem Informasi', 'Mohon tanda tangan pembimbing akademik untuk seminar proposal', 4,
 101, 'mahasiswa', 101, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Mohon tanda tangan pembimbing',
 (NOW() - INTERVAL '6 HOUR'), (NOW() - INTERVAL '6 HOUR')),

(5026, 'TEST-DSN-5026', 'Permohonan Pengambilan Data Tugas Akhir di Instansi', 'Surat pengantar pengambilan data ke instansi mitra TA', 4,
 102, 'mahasiswa', 102, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Cocok untuk uji fitur Alihkan ke TU (butuh nomor surat resmi)',
 (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '2 DAY')),

(5039, 'TEST-DSN-5039', 'Logbook Bimbingan Tugas Akhir Bab I-III', 'Validasi catatan kemajuan bimbingan Bab I hingga III', 4,
 103, 'mahasiswa', 103, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Cocok untuk uji Tanda Tangani langsung',
 (NOW() - INTERVAL '1 DAY'), (NOW() - INTERVAL '1 DAY')),

(5040, 'TEST-DSN-5040', 'Formulir Persetujuan Judul Skripsi Baru', 'Pengajuan persetujuan judul tugas akhir mahasiswa', 4,
 1, 'mahasiswa', 1, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Cocok untuk uji Tolak dokumen langsung dari mahasiswa',
 (NOW() - INTERVAL '5 DAY'), (NOW() - INTERVAL '5 DAY')),

-- Kajur JTIK (User 4) - 4 dokumen
(5027, 'TEST-DSN-5027', 'Rekomendasi Akademik Beasiswa LPDP Dalam Negeri', 'Surat rekomendasi pimpinan jurusan untuk seleksi LPDP', 4,
 103, 'mahasiswa', 103, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Butuh rekomendasi pimpinan jurusan',
 (NOW() - INTERVAL '12 HOUR'), (NOW() - INTERVAL '12 HOUR')),

(5028, 'TEST-DSN-5028', 'Persetujuan Publikasi Jurnal Mahasiswa SINTA 2', 'Persetujuan naskah publikasi bersama dosen jurusan', 4,
 1, 'mahasiswa', 1, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Draft artikel ilmiah terlampir',
 (NOW() - INTERVAL '3 DAY'), (NOW() - INTERVAL '3 DAY')),

(5041, 'TEST-DSN-5041', 'Lembar Konsultasi Topik Riset Jurusan TIK', 'Persetujuan topik riset terapan jurusan TIK', 4,
 101, 'mahasiswa', 101, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Menunggu paraf dosen pembimbing riset',
 (NOW() - INTERVAL '1 DAY'), (NOW() - INTERVAL '1 DAY')),

(5042, 'TEST-DSN-5042', 'Persetujuan Kelayakan Sidang Komprehensif', 'Kelayakan sidang komprehensif jurusan TIK', 4,
 102, 'mahasiswa', 102, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Lampiran bebas tanggungan lengkap',
 (NOW() - INTERVAL '4 DAY'), (NOW() - INTERVAL '4 DAY')),

-- Dosen Biasa / Pembimbing (User 5: Dr. Budi Santoso - TANPA jabatan Kaprodi/Kajur) - 4 dokumen
(5029, 'TEST-DSN-5029', 'Logbook Bimbingan PKL & TA Minggu ke-8', 'Logbook mingguan PKL dan tugas akhir', 4,
 101, 'mahasiswa', 101, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Mohon paraf/TTD pembimbing',
 (NOW() - INTERVAL '5 DAY'), (NOW() - INTERVAL '5 DAY')),

(5030, 'TEST-DSN-5030', 'Berita Acara Seminar Hasil Tugas Akhir', 'Berita acara pelaksanaan seminar hasil TA', 4,
 102, 'mahasiswa', 102, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Revisi seminar telah diselesaikan',
 (NOW() - INTERVAL '18 HOUR'), (NOW() - INTERVAL '18 HOUR')),

(5031, 'TEST-DSN-5031', 'Persetujuan Pendaftaran Sidang Komprehensif', 'Persetujuan dosen pembimbing untuk daftar sidang', 4,
 103, 'mahasiswa', 103, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Bebas pustaka dan nilai lengkap',
 (NOW() - INTERVAL '4 HOUR'), (NOW() - INTERVAL '4 HOUR')),

(5043, 'TEST-DSN-5043', 'Lembar Revisi Pasca Seminar Proposal', 'Pengesahan perbaikan naskah seminar proposal TA', 4,
 1, 'mahasiswa', 1, 2, 'langsung_dosen', 'waiting_signature', 1, 0,
 'storage/templates/template_persetujuan_ta_jtik.pdf', NULL, NULL, 'Revisi bab pendahuluan dan metodologi selesai',
 (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '2 DAY')),

-- === F. ANTREAN STAFF TU (status = 'checking_staff') ===
(5032, 'TEST-PGJ-5032', 'Surat Pengantar Magang', 'Permohonan Magang di PT Pertamina Hulu Energi', 2,
 101, 'mahasiswa', 101, 2, 'pejabat', 'checking_staff', 1, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, NULL, 'Mohon pemeriksaan Staff TU sebelum ke Kaprodi',
 (NOW() - INTERVAL '1 DAY'), (NOW() - INTERVAL '1 DAY')),

(5033, 'TEST-PGJ-5033', 'Surat Keterangan Mahasiswa Aktif', 'Keperluan Perpanjangan Kartu Tanda Mahasiswa', 1,
 102, 'mahasiswa', 102, 2, 'pejabat', 'checking_staff', 1, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, NULL, 'Siap diteruskan atau disesuaikan rutenya oleh Staff TU',
 (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '2 DAY')),

-- === G. STATUS SIKLUS AKHIR, REVISI, DITOLAK, DRAF & VERIFIKASI QR ===
-- 5034: Selesai & Disahkan resmi (untuk Riwayat Dosen, Arsip TU, & /verification?code=TEST-PGJ-5034)
(5034, 'TEST-PGJ-5034', 'Surat Pengantar Magang', 'Magang Industri Selesai di PT XL Axiata Tbk', 2,
 101, 'mahasiswa', 101, 2, 'pejabat', 'signed', 2, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 'PNJ/TI/2026/0143', NULL, 'Dokumen uji verifikasi resmi selesai disahkan',
 (NOW() - INTERVAL '6 DAY'), (NOW() - INTERVAL '3 DAY')),

-- 5035: Tanda Tangan Mandiri Selesai (/verification?code=TEST-MND-5035)
(5035, 'TEST-MND-5035', 'Pakta Integritas Magang Industri', 'Pakta integritas kepatuhan tata tertib mitra magang', 5,
 102, 'mahasiswa', 102, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'storage/templates/template_bebas_pustaka_mandiri.pdf', 'TEST-MND-5035', NULL, 'Ditandatangani mandiri oleh mahasiswa',
 (NOW() - INTERVAL '4 DAY'), (NOW() - INTERVAL '2 DAY')),

-- 5036: Ditolak Permanen oleh Staff TU (akun demo3@politeknik.ac.id)
(5036, 'TEST-PGJ-5036', 'Surat Keterangan Mahasiswa Aktif', 'Permohonan Keterangan Aktif Beasiswa Daerah', 1,
 103, 'mahasiswa', 103, 2, 'pejabat', 'rejected', 1, 0,
 'storage/templates/template_surat_aktif_jtik.pdf', NULL, 'Lampiran KRS semester berjalan belum terbaca jelas. Silakan ajukan permohonan baru dengan berkas PDF resolusi lebih tajam.', 'Mohon cek ulang lampiran',
 (NOW() - INTERVAL '5 DAY'), (NOW() - INTERVAL '4 DAY')),

-- 5037: Ditolak Permanen (uji status rejected di Mahasiswa, Arsip, dan Riwayat Kajur)
(5037, 'TEST-PGJ-5037', 'Surat Rekomendasi Lomba', 'Delegasi Lomba Esports Nasional Tanpa Surat Undangan', 6,
 101, 'mahasiswa', 101, 2, 'pejabat', 'rejected', 2, 0,
 'storage/templates/template_rekomendasi_lomba_jtik.pdf', NULL, 'Surat undangan resmi dari penyelenggara kompetisi tidak dilampirkan.', 'Delegasi lomba eksternal',
 (NOW() - INTERVAL '7 DAY'), (NOW() - INTERVAL '5 DAY')),

-- 5038: Draf Mahasiswa (uji lanjutkan & kirim pengajuan di akun demo3@politeknik.ac.id)
(5038, 'TEST-PGJ-5038', 'Surat Pengantar Magang', 'Draf Pengantar Magang PT Shopee International Indonesia', 2,
 103, 'mahasiswa', 103, 2, 'pejabat', 'draft', 0, 0,
 'storage/templates/template_pengantar_magang_prodi_TI.pdf', NULL, NULL, 'Draf belum dikirim ke Staff TU',
 (NOW() - INTERVAL '12 HOUR'), (NOW() - INTERVAL '12 HOUR'));

-- ----------------------------------------------------------------------------
-- 3. Versi Berkas Dokumen (ID 5001 .. 5038)
-- ----------------------------------------------------------------------------
INSERT INTO document_versions (
    id, document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final, created_at
) VALUES
(5001, 5001, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 124500, 101, 'Draf pengajuan magang Telkom', 0, (NOW() - INTERVAL '7 DAY')),
(5002, 5002, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 124500, 102, 'Draf pengajuan magang GoTo', 0, (NOW() - INTERVAL '5 DAY')),
(5003, 5003, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 124500, 103, 'Draf pengajuan magang Mandiri', 0, (NOW() - INTERVAL '3 DAY')),
(5004, 5004, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 124500, 1,   'Draf pengajuan magang Traveloka', 0, (NOW() - INTERVAL '2 DAY')),
(5005, 5005, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 124500, 101, 'Draf pengajuan magang Bukalapak', 0, (NOW() - INTERVAL '1 DAY')),
(5006, 5006, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 124500, 102, 'Draf pengajuan magang Astra', 0, (NOW() - INTERVAL '6 HOUR')),
(5007, 5007, 1, 'storage/templates/template_rekomendasi_lomba_jtik.pdf', 124500, 103, 'Draf delegasi CTF', 0, (NOW() - INTERVAL '6 DAY')),
(5008, 5008, 1, 'storage/templates/template_rekomendasi_lomba_jtik.pdf', 124500, 1,   'Draf delegasi LIDM', 0, (NOW() - INTERVAL '10 HOUR')),
(5009, 5009, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 124500, 101, 'Draf surat aktif beasiswa', 0, (NOW() - INTERVAL '8 DAY')),
(5010, 5010, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 124500, 102, 'Draf surat aktif tunjangan ASN', 0, (NOW() - INTERVAL '6 DAY')),
(5011, 5011, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 124500, 103, 'Draf surat aktif visa exchange', 0, (NOW() - INTERVAL '2 DAY')),
(5012, 5012, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 124500, 1,   'Draf surat aktif BPJS', 0, (NOW() - INTERVAL '1 DAY')),
(5013, 5013, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 124500, 101, 'Draf surat aktif magang BUMN', 0, (NOW() - INTERVAL '4 HOUR')),
(5014, 5014, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 124500, 102, 'Draf MBKM Bangkit Academy', 0, (NOW() - INTERVAL '5 DAY')),
(5015, 5015, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 124500, 103, 'Draf MBKM Dicoding', 0, (NOW() - INTERVAL '14 HOUR')),
(5016, 5016, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 124500, 101, 'Draf MBKM Ruangguru', 0, (NOW() - INTERVAL '6 DAY')),
(5017, 5017, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 124500, 102, 'Draf MBKM PMM UGM', 0, (NOW() - INTERVAL '4 DAY')),
(5018, 5018, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 124500, 103, 'Draf MBKM Kampus Mengajar', 0, (NOW() - INTERVAL '2 DAY')),
(5019, 5019, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 124500, 1,   'Draf MBKM Wirausaha Merdeka', 0, (NOW() - INTERVAL '1 DAY')),
(5020, 5020, 1, 'storage/templates/template_persetujuan_mbkm_jtik.pdf', 124500, 101, 'Draf MBKM Riset BRIN', 0, (NOW() - INTERVAL '5 HOUR')),
(5021, 5021, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 124500, 102, 'Draf surat aktif KSE', 0, (NOW() - INTERVAL '5 DAY')),
(5022, 5022, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 124500, 103, 'Draf surat aktif keringanan UKT', 0, (NOW() - INTERVAL '3 HOUR')),
(5023, 5023, 1, 'storage/templates/template_rekomendasi_lomba_jtik.pdf', 124500, 1,   'Draf delegasi robotik IoT', 0, (NOW() - INTERVAL '5 DAY')),
(5024, 5024, 1, 'storage/templates/template_rekomendasi_lomba_jtik.pdf', 124500, 101, 'Draf delegasi Hackathon BI', 0, (NOW() - INTERVAL '18 HOUR')),
(5025, 5025, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 101, 'Lembar pengesahan TA', 0, (NOW() - INTERVAL '6 HOUR')),
(5026, 5026, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 102, 'Pengantar pengambilan data TA', 0, (NOW() - INTERVAL '2 DAY')),
(5027, 5027, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 103, 'Rekomendasi LPDP', 0, (NOW() - INTERVAL '12 HOUR')),
(5028, 5028, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 1,   'Persetujuan publikasi jurnal', 0, (NOW() - INTERVAL '3 DAY')),
(5029, 5029, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 101, 'Logbook bimbingan PKL/TA', 0, (NOW() - INTERVAL '5 DAY')),
(5030, 5030, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 102, 'Berita acara seminar hasil TA', 0, (NOW() - INTERVAL '18 HOUR')),
(5031, 5031, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 103, 'Persetujuan daftar sidang', 0, (NOW() - INTERVAL '4 HOUR')),
(5032, 5032, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 124500, 101, 'Draf magang Pertamina', 0, (NOW() - INTERVAL '1 DAY')),
(5033, 5033, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 124500, 102, 'Draf perpanjangan KTM', 0, (NOW() - INTERVAL '2 DAY')),
(5034, 5034, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 124500, 101, 'Dokumen final magang XL Axiata', 1, (NOW() - INTERVAL '6 DAY')),
(5035, 5035, 1, 'storage/templates/template_bebas_pustaka_mandiri.pdf', 124500, 102, 'Pakta integritas ditandatangani mandiri', 1, (NOW() - INTERVAL '4 DAY')),
(5036, 5036, 1, 'storage/templates/template_surat_aktif_jtik.pdf', 124500, 103, 'Draf awal perlu revisi KRS', 0, (NOW() - INTERVAL '5 DAY')),
(5037, 5037, 1, 'storage/templates/template_rekomendasi_lomba_jtik.pdf', 124500, 101, 'Draf delegasi lomba ditolak', 0, (NOW() - INTERVAL '7 DAY')),
(5038, 5038, 1, 'storage/templates/template_pengantar_magang_prodi_TI.pdf', 124500, 103, 'Draf pengajuan magang Shopee', 0, (NOW() - INTERVAL '12 HOUR')),
(5039, 5039, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 103, 'Logbook bimbingan Bab I-III', 0, (NOW() - INTERVAL '1 DAY')),
(5040, 5040, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 1,   'Formulir judul skripsi baru', 0, (NOW() - INTERVAL '5 DAY')),
(5041, 5041, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 101, 'Lembar konsultasi topik riset', 0, (NOW() - INTERVAL '1 DAY')),
(5042, 5042, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 102, 'Persetujuan kelayakan sidang', 0, (NOW() - INTERVAL '4 DAY')),
(5043, 5043, 1, 'storage/templates/template_persetujuan_ta_jtik.pdf', 124500, 1,   'Lembar revisi sempro', 0, (NOW() - INTERVAL '2 DAY'));

-- ----------------------------------------------------------------------------
-- 4. Tahapan Persetujuan Dokumen (ID 5001 .. 5067)
-- ----------------------------------------------------------------------------
INSERT INTO document_approval_steps (
    id, document_id, step_order, approver_user_id, role_type, role_label,
    action_type, signature_marker, status, rejection_reason, decision_note, action_at, created_at
) VALUES
-- Dokumen 5001..5004: TTD Kaprodi (1 tahap final, agar uji TTD Massal langsung menerbitkan surat selesai)
(5001, 5001, 1, 3, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '7 DAY')),
(5002, 5002, 1, 3, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '5 DAY')),
(5003, 5003, 1, 3, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '3 DAY')),
(5004, 5004, 1, 3, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '2 DAY')),

-- Dokumen 5005..5006: TTD Kaprodi step 1 -> TTD Kajur step 2 (uji estafet 2 penandatangan)
(5005, 5005, 1, 3, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '1 DAY')),
(5006, 5005, 2, 4, 'penandatangan', 'Kajur',   'sign', '{{ttd_2}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '1 DAY')),
(5007, 5006, 1, 3, 'penandatangan', 'Kaprodi', 'sign', '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '6 HOUR')),
(5008, 5006, 2, 4, 'penandatangan', 'Kajur',   'sign', '{{ttd_2}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '6 HOUR')),

-- Dokumen 5007..5008: Grup 2 Kaprodi TTD (step 1 Dosen ACC approved -> step 2 Kaprodi sign pending)
(5009, 5007, 1, 5, 'verifikator',   'Dosen',   'verify', NULL,        'approved', NULL, 'Proposal lomba layak', (NOW() - INTERVAL '5 DAY'), (NOW() - INTERVAL '6 DAY')),
(5010, 5007, 2, 3, 'penandatangan', 'Kaprodi', 'sign',   '{{ttd_1}}', 'pending',  NULL, NULL,                   NULL,                         (NOW() - INTERVAL '6 DAY')),
(5011, 5008, 1, 5, 'verifikator',   'Dosen',   'verify', NULL,        'approved', NULL, 'Berkas tim lengkap',   (NOW() - INTERVAL '8 HOUR'), (NOW() - INTERVAL '10 HOUR')),
(5012, 5008, 2, 3, 'penandatangan', 'Kaprodi', 'sign',   '{{ttd_1}}', 'pending',  NULL, NULL,                   NULL,                         (NOW() - INTERVAL '10 HOUR')),

-- Dokumen 5009..5015: Antrean TTD Kajur (User 4) (step 1 Kaprodi approved -> step 2 Kajur sign pending)
(5013, 5009, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'approved', NULL, 'ACC Kaprodi TI', (NOW() - INTERVAL '6 DAY'),  (NOW() - INTERVAL '8 DAY')),
(5014, 5009, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending',  NULL, NULL,             NULL,                          (NOW() - INTERVAL '8 DAY')),
(5015, 5010, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'approved', NULL, 'ACC Kaprodi TI', (NOW() - INTERVAL '5 DAY'),  (NOW() - INTERVAL '6 DAY')),
(5016, 5010, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending',  NULL, NULL,             NULL,                          (NOW() - INTERVAL '6 DAY')),
(5017, 5011, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'approved', NULL, 'ACC Kaprodi TI', (NOW() - INTERVAL '2 DAY'),  (NOW() - INTERVAL '2 DAY')),
(5018, 5011, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending',  NULL, NULL,             NULL,                          (NOW() - INTERVAL '2 DAY')),
(5019, 5012, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'approved', NULL, 'ACC Kaprodi TI', (NOW() - INTERVAL '1 DAY'),  (NOW() - INTERVAL '1 DAY')),
(5020, 5012, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending',  NULL, NULL,             NULL,                          (NOW() - INTERVAL '1 DAY')),
(5021, 5013, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'approved', NULL, 'ACC Kaprodi TI', (NOW() - INTERVAL '3 HOUR'), (NOW() - INTERVAL '4 HOUR')),
(5022, 5013, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending',  NULL, NULL,             NULL,                          (NOW() - INTERVAL '4 HOUR')),
(5023, 5014, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'approved', NULL, 'Konversi SKS sesuai', (NOW() - INTERVAL '4 DAY'), (NOW() - INTERVAL '5 DAY')),
(5024, 5014, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending',  NULL, NULL,                  NULL,                         (NOW() - INTERVAL '5 DAY')),
(5025, 5015, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'approved', NULL, 'Konversi SKS sesuai', (NOW() - INTERVAL '12 HOUR'), (NOW() - INTERVAL '14 HOUR')),
(5026, 5015, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending',  NULL, NULL,                  NULL,                         (NOW() - INTERVAL '14 HOUR')),

-- Dokumen 5016..5022: Antrean ACC Kaprodi (User 3) step 1 verify -> step 2 Kajur (User 4) sign
(5027, 5016, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'pending', NULL, NULL, NULL, (NOW() - INTERVAL '6 DAY')),
(5028, 5016, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '6 DAY')),
(5029, 5017, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'pending', NULL, NULL, NULL, (NOW() - INTERVAL '4 DAY')),
(5030, 5017, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '4 DAY')),
(5031, 5018, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'pending', NULL, NULL, NULL, (NOW() - INTERVAL '2 DAY')),
(5032, 5018, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '2 DAY')),
(5033, 5019, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'pending', NULL, NULL, NULL, (NOW() - INTERVAL '1 DAY')),
(5034, 5019, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '1 DAY')),
(5035, 5020, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'pending', NULL, NULL, NULL, (NOW() - INTERVAL '5 HOUR')),
(5036, 5020, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '5 HOUR')),
(5037, 5021, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'pending', NULL, NULL, NULL, (NOW() - INTERVAL '5 DAY')),
(5038, 5021, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '5 DAY')),
(5039, 5022, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'pending', NULL, NULL, NULL, (NOW() - INTERVAL '3 HOUR')),
(5040, 5022, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '3 HOUR')),

-- Dokumen 5023..5024: Antrean ACC Kajur (User 4) step 2 verify (step 1 Kaprodi approved) -> step 3 Sekretaris/Kajur sign
(5041, 5023, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'approved', NULL, 'Berkas delegasi sesuai', (NOW() - INTERVAL '4 DAY'), (NOW() - INTERVAL '5 DAY')),
(5042, 5023, 2, 4, 'verifikator',   'Kajur',   'verify', NULL,        'pending',  NULL, NULL,                     NULL,                         (NOW() - INTERVAL '5 DAY')),
(5043, 5023, 3, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending',  NULL, NULL,                     NULL,                         (NOW() - INTERVAL '5 DAY')),
(5044, 5024, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'approved', NULL, 'Berkas delegasi sesuai', (NOW() - INTERVAL '16 HOUR'), (NOW() - INTERVAL '18 HOUR')),
(5045, 5024, 2, 4, 'verifikator',   'Kajur',   'verify', NULL,        'pending',  NULL, NULL,                     NULL,                         (NOW() - INTERVAL '18 HOUR')),
(5046, 5024, 3, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending',  NULL, NULL,                     NULL,                         (NOW() - INTERVAL '18 HOUR')),

-- Dokumen 5025..5031 & 5039..5043: Dari Mahasiswa (langsung_dosen, jalur tunggal {{ttd}})
(5047, 5025, 1, 3, 'penandatangan', 'Kaprodi', 'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '6 HOUR')),
(5048, 5026, 1, 3, 'penandatangan', 'Kaprodi', 'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '2 DAY')),
(5049, 5027, 1, 4, 'penandatangan', 'Kajur',   'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '12 HOUR')),
(5050, 5028, 1, 4, 'penandatangan', 'Kajur',   'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '3 DAY')),
(5051, 5029, 1, 5, 'penandatangan', 'Dosen',   'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '5 DAY')),
(5052, 5030, 1, 5, 'penandatangan', 'Dosen',   'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '18 HOUR')),
(5053, 5031, 1, 5, 'penandatangan', 'Dosen',   'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '4 HOUR')),
(5064, 5039, 1, 3, 'penandatangan', 'Dosen',   'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '1 DAY')),
(5065, 5040, 1, 3, 'penandatangan', 'Dosen',   'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '5 DAY')),
(5066, 5041, 1, 4, 'penandatangan', 'Dosen',   'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '1 DAY')),
(5067, 5042, 1, 4, 'penandatangan', 'Dosen',   'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '4 DAY')),
(5068, 5043, 1, 5, 'penandatangan', 'Dosen',   'sign', '{{ttd}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '2 DAY')),

-- Dokumen 5032..5033: Antrean Staff TU (checking_staff -> siap masuk step 1 saat diteruskan)
(5054, 5032, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'pending', NULL, NULL, NULL, (NOW() - INTERVAL '1 DAY')),
(5055, 5032, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '1 DAY')),
(5056, 5033, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'pending', NULL, NULL, NULL, (NOW() - INTERVAL '2 DAY')),
(5057, 5033, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '2 DAY')),

-- Dokumen 5034: Selesai disahkan resmi
(5058, 5034, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'approved', NULL, 'Disetujui Kaprodi TI', (NOW() - INTERVAL '4 DAY'), (NOW() - INTERVAL '6 DAY')),
(5059, 5034, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'approved', NULL, 'Ditandatangani secara digital', (NOW() - INTERVAL '3 DAY'), (NOW() - INTERVAL '6 DAY')),

-- Dokumen 5036: Revisi oleh Kaprodi
(5060, 5036, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'rejected', 'Lampiran KRS semester berjalan belum terbaca jelas. Silakan unggah ulang berkas PDF dengan resolusi lebih tajam.', NULL, (NOW() - INTERVAL '4 DAY'), (NOW() - INTERVAL '5 DAY')),
(5061, 5036, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending',  NULL, NULL, NULL, (NOW() - INTERVAL '5 DAY')),

-- Dokumen 5037: Ditolak Permanen oleh Kajur
(5062, 5037, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'approved', NULL, 'Diteruskan ke Kajur', (NOW() - INTERVAL '6 DAY'), (NOW() - INTERVAL '7 DAY')),
(5063, 5037, 2, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'rejected', 'Surat undangan resmi dari penyelenggara kompetisi tidak dilampirkan.', NULL, (NOW() - INTERVAL '5 DAY'), (NOW() - INTERVAL '7 DAY'));

-- ----------------------------------------------------------------------------
-- 5. Bukti Tanda Tangan & Alokasi Nomor Surat (untuk Dokumen 5034 & 5035)
-- ----------------------------------------------------------------------------
INSERT INTO signatures (
    id, document_id, user_id, document_approval_step_id, signature_type,
    signature_hash, signed_at, ip_address, user_agent
) VALUES
(5001, 5034, 4, 5059, 'digital',   encode(sha256('TEST-PGJ-5034'::bytea), 'hex'), (NOW() - INTERVAL '3 DAY'), '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'),
(5002, 5035, 102, NULL, 'self_sign', encode(sha256('TEST-MND-5035'::bytea), 'hex'), (NOW() - INTERVAL '2 DAY'), '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');

INSERT INTO letter_numbers (
    id, document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by, allocated_at
) VALUES
(5001, 5034, 2, 'PNJ/TI/2026/0143', 143, 2026, 4, (NOW() - INTERVAL '3 DAY'));

-- ----------------------------------------------------------------------------
-- 6. Tiket Permintaan Surat Dosen (permintaan_dosen ID 5001 .. 5005)
-- ----------------------------------------------------------------------------
INSERT INTO permintaan_dosen (
    id, request_code, title, document_type_id, document_type_category,
    requester_id, assigned_staff_id, target_recipient, purpose,
    activity_date, needed_by, directed_to, signer_role, requester_note,
    status, sent_file_path, sent_file_name, sent_file_size, sent_at, sent_note,
    is_sent_without_official, related_document_id, cancel_reason, created_at, updated_at
) VALUES
(5001, 'TEST-PMT-5001', 'Surat Tugas Pendampingan Lomba Gemastik', 6, 'Kegiatan',
 3, 2, 'Panitia Gemastik Kemendikbudristek',
 'Penugasan dosen pembimbing tim delegasi TI PNJ pada final kompetisi Gemastik',
 (CURRENT_DATE + INTERVAL '10 days')::DATE, (CURRENT_DATE + INTERVAL '4 days')::DATE,
 'Admin Prodi Teknik Informatika', 'Kajur',
 'Mohon diproses untuk keberangkatan tim mahasiswa.',
 'baru', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL,
 (NOW() - INTERVAL '1 DAY'), (NOW() - INTERVAL '1 DAY')),

(5002, 'TEST-PMT-5002', 'Surat Pengantar Kerja Sama Riset Industri', 2, 'Penelitian',
 4, 2, 'PT Telkom Indonesia Digital Lab',
 'Pengantar inisiasi perjanjian kerja sama riset terapan Jurusan TIK tahun 2026',
 (CURRENT_DATE + INTERVAL '14 days')::DATE, (CURRENT_DATE + INTERVAL '5 days')::DATE,
 'Admin Jurusan TIK', 'Kajur',
 'Mohon cantumkan daftar tim peneliti terlampir.',
 'diproses', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL,
 (NOW() - INTERVAL '3 DAY'), (NOW() - INTERVAL '12 HOUR')),

(5003, 'TEST-PMT-5003', 'Surat Tugas Narasumber Workshop AI', 1, 'Kegiatan',
 5, 2, 'LPPM Politeknik Negeri Jakarta',
 'Surat tugas sebagai pemateri workshop kecerdasan buatan untuk dosen dan mahasiswa',
 (CURRENT_DATE - INTERVAL '1 day')::DATE, CURRENT_DATE,
 'Admin Prodi Teknik Informatika', 'Kajur',
 'Untuk kelengkapan laporan BKD semester ganjil.',
 'selesai', 'uploads/permintaan_dosen/selesai/Surat_Tugas_Pengabdian_Masyarakat_Final.pdf', 'surat_tugas_workshop_ai_budi.pdf', 124500,
 (NOW() - INTERVAL '1 DAY'), 'Surat tugas telah disahkan dan siap diunduh.',
 0, NULL, NULL,
 (NOW() - INTERVAL '5 DAY'), (NOW() - INTERVAL '1 DAY')),

(5004, 'TEST-PMT-5004', 'Surat Keterangan Mengajar Kelas Internasional', 1, 'Administrasi',
 3, NULL, 'Bagian Kepegawaian PNJ',
 'Permohonan surat keterangan pengampu mata kuliah berbahasa Inggris',
 NULL, (CURRENT_DATE + INTERVAL '7 days')::DATE,
 'Admin Prodi Teknik Informatika', 'Kajur',
 'Harap konfirmasi daftar mata kuliah yang dicantumkan.',
 'dibatalkan', NULL, NULL, NULL, NULL, NULL,
 0, NULL, 'Dibatalkan oleh dosen pemohon: Jadwal pengajaran kelas internasional disesuaikan ke semester berikutnya.',
 (NOW() - INTERVAL '4 DAY'), (NOW() - INTERVAL '2 DAY')),

(5005, 'TEST-PMT-5005', 'Surat Tugas Perjalanan Dinas Konferensi Internasional', 6, 'Kegiatan',
 3, 2, 'Panitia ICETAS Bali',
 'Permohonan surat tugas dinas luar kota untuk presentasi makalah konferensi internasional',
 (CURRENT_DATE + INTERVAL '18 days')::DATE, (CURRENT_DATE + INTERVAL '10 days')::DATE,
 'Admin Prodi Teknik Informatika', 'Kajur',
 'Mohon diproses segera, jika wewenang Direktur siap diajukan ulang.',
 'ditolak', NULL, NULL, NULL, NULL, NULL,
 0, NULL, 'Surat dinas luar kota dengan tanda tangan Direktur diproses melalui sistem persuratan Srikandi pusat.',
 (NOW() - INTERVAL '5 DAY'), (NOW() - INTERVAL '1 DAY'));

INSERT INTO lampiran_permintaan_dosen (
    id, request_id, file_name, file_path, file_size, file_type, uploaded_at
) VALUES
(5001, 5001, 'daftar_tim_gemastik.pdf', 'uploads/permintaan_dosen/tor_kegiatan.pdf', 124500, 'pdf', (NOW() - INTERVAL '1 DAY')),
(5002, 5002, 'draft_mou_telkom.pdf',    'uploads/permintaan_dosen/rundown.pdf', 124500, 'pdf', (NOW() - INTERVAL '3 DAY'));

-- ----------------------------------------------------------------------------
-- 7. Notifikasi & Jejak Audit Uji (ID 5001+)
-- ----------------------------------------------------------------------------
INSERT INTO notifications (id, user_id, document_id, title, message, is_read, created_at) VALUES
(5001, 3,   5001, 'Dokumen Mendesak Menunggu TTD', 'Pengajuan TEST-PGJ-5001 (Ahmad Fauzi) sudah menunggu 7 hari untuk tanda tangan Kaprodi.', 0, (NOW() - INTERVAL '6 HOUR')),
(5002, 3,   5016, 'Permohonan ACC MBKM Baru', 'Pengajuan TEST-PGJ-5016 (Ahmad Fauzi) menunggu persetujuan ACC Kaprodi.', 0, (NOW() - INTERVAL '5 HOUR')),
(5003, 4,   5009, 'Menunggu Tanda Tangan Kajur', 'Pengajuan TEST-PGJ-5009 telah di-ACC Kaprodi dan menunggu TTD Kajur.', 0, (NOW() - INTERVAL '4 HOUR')),
(5004, 5,   5029, 'Pengajuan Langsung Mahasiswa', 'Mahasiswa Ahmad Fauzi mengirimkan TEST-DSN-5029 langsung kepada Anda.', 0, (NOW() - INTERVAL '4 HOUR')),
(5005, 2,   5032, 'Pengajuan Baru Perlu Diperiksa', 'TEST-PGJ-5032 (Ahmad Fauzi) menunggu pemeriksaan awal Staff TU.', 0, (NOW() - INTERVAL '1 DAY')),
(5006, 101, 5034, 'Dokumen Resmi Telah Terbit', 'Surat TEST-PGJ-5034 telah disahkan dengan nomor PNJ/TI/2026/0143.', 0, (NOW() - INTERVAL '3 DAY')),
(5007, 103, 5036, 'Dokumen Memerlukan Revisi', 'Pengajuan TEST-PGJ-5036 dikembalikan Kaprodi untuk perbaikan lampiran KRS.', 0, (NOW() - INTERVAL '4 DAY'));

INSERT INTO audit_logs (
    id, user_id, document_id, action, description, ip_address, user_agent, academic_unit_id, object_label, created_at
) VALUES
(5001, 101, 5034, 'SUBMIT_DOCUMENT',      'Mahasiswa mengajukan TEST-PGJ-5034', '127.0.0.1', 'SeedTesting/1.0', 2, 'TEST-PGJ-5034', (NOW() - INTERVAL '6 DAY')),
(5002, 3,   5034, 'APPROVE_VERIFICATION', 'Kaprodi TI menyetujui (ACC) TEST-PGJ-5034', '127.0.0.1', 'SeedTesting/1.0', 2, 'TEST-PGJ-5034', (NOW() - INTERVAL '4 DAY')),
(5003, 4,   5034, 'SIGN_DIGITAL',         'Kajur JTIK menandatangani TEST-PGJ-5034 (PNJ/TI/2026/0143)', '127.0.0.1', 'SeedTesting/1.0', 1, 'TEST-PGJ-5034', (NOW() - INTERVAL '3 DAY')),
(5004, 102, 5035, 'SELF_SIGN',            'Dewi Lestari menandatangani mandiri TEST-MND-5035', '127.0.0.1', 'SeedTesting/1.0', 2, 'TEST-MND-5035', (NOW() - INTERVAL '2 DAY')),
(5005, 3,   5036, 'REQUEST_REVISION',     'Kaprodi TI meminta revisi lampiran KRS pada TEST-PGJ-5036', '127.0.0.1', 'SeedTesting/1.0', 2, 'TEST-PGJ-5036', (NOW() - INTERVAL '4 DAY')),
(5006, 4,   5037, 'REJECT_DOCUMENT',      'Kajur JTIK menolak TEST-PGJ-5037 karena lampiran undangan belum ada', '127.0.0.1', 'SeedTesting/1.0', 1, 'TEST-PGJ-5037', (NOW() - INTERVAL '5 DAY'));

-- ----------------------------------------------------------------------------
-- 8. Fixture Dokumen #263 Khusus Uji Antrean Staf (StaffQueueTest & StaffQueueDynamicApprovalFlowTest)
-- ----------------------------------------------------------------------------
INSERT INTO documents (
    id, submission_code, title, subject, document_type_id, created_by,
    applicant_type, applicant_user_id, applicant_academic_unit_id,
    route_type, status, current_step, file_path, is_route_customized, created_at, updated_at
) VALUES (
    263, 'PGJ-2026-0263', 'Pengajuan Persetujuan MBKM & Tugas Akhir', 'Permohonan Dosen Pembimbing', 3, 1,
    'mahasiswa', 1, 2,
    'pejabat', 'in_verification', 1, 'storage/uploads/documents/surat_263.pdf', 1, (NOW() - INTERVAL '2 DAY'), NOW()
) ON CONFLICT (id) DO UPDATE SET status = 'in_verification', current_step = 1, document_type_id = 3;

INSERT INTO document_approval_steps (
    id, document_id, step_order, approver_user_id, role_type, role_label, action_type, signature_marker, status, created_at
) VALUES
(2631, 263, 1, 3, 'verifikator',   'Kaprodi', 'verify', NULL,        'pending', (NOW() - INTERVAL '2 DAY')),
(2632, 263, 2, 5, 'verifikator',   'Dosen',   'verify', NULL,        'pending', (NOW() - INTERVAL '2 DAY')),
(2633, 263, 3, 4, 'penandatangan', 'Kajur',   'sign',   '{{ttd_1}}', 'pending', (NOW() - INTERVAL '2 DAY'))
ON CONFLICT (id) DO UPDATE SET
    role_label = EXCLUDED.role_label,
    signature_marker = EXCLUDED.signature_marker,
    status = 'pending';

INSERT INTO document_versions (
    id, document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final, created_at
) VALUES
(2631, 263, 1, 'storage/uploads/documents/surat_263.pdf', 124500, 1, 'Draf awal', 0, (NOW() - INTERVAL '2 DAY')),
(2632, 263, 2, 'storage/uploads/documents/surat_263_v2.pdf', 135000, 1, 'Revisi draf', 0, (NOW() - INTERVAL '1 DAY'))
ON CONFLICT (id) DO UPDATE SET file_path = EXCLUDED.file_path;

-- Tahap 0: Staff TU (Pemeriksaan Awal) untuk seluruh dokumen pejabat testing
INSERT INTO document_approval_steps (
    id, document_id, step_order, approver_user_id, role_type, role_label,
    action_type, status, rejection_reason, decision_note, action_at, created_at
) VALUES
(5101, 5001, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5102, 5002, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5103, 5003, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5104, 5004, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5105, 5005, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5106, 5006, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5107, 5007, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5108, 5008, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5109, 5009, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5110, 5010, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5111, 5011, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5112, 5012, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5113, 5013, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5114, 5014, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5115, 5015, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5116, 5016, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5117, 5017, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5118, 5018, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5119, 5019, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5120, 5020, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5121, 5021, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5122, 5022, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5123, 5023, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5124, 5024, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5125, 5032, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '3 DAY')),
(5126, 5033, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'pending', NULL, NULL, NULL, (NOW() - INTERVAL '3 DAY')),
(5127, 5034, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5128, 5036, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY')),
(5129, 5037, 0, 2, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', 'approved', NULL, 'Berkas lengkap, diteruskan oleh Staff TU', (NOW() - INTERVAL '2 DAY'), (NOW() - INTERVAL '3 DAY'))
ON CONFLICT (id) DO UPDATE SET
    status = EXCLUDED.status,
    decision_note = EXCLUDED.decision_note,
    action_at = EXCLUDED.action_at;

-- ----------------------------------------------------------------------------
-- Sinkronisasi Sequence PostgreSQL
-- ----------------------------------------------------------------------------
SELECT setval(pg_get_serial_sequence('documents', 'id'), COALESCE((SELECT MAX(id) FROM documents), 1), (SELECT MAX(id) IS NOT NULL FROM documents));
SELECT setval(pg_get_serial_sequence('document_versions', 'id'), COALESCE((SELECT MAX(id) FROM document_versions), 1), (SELECT MAX(id) IS NOT NULL FROM document_versions));
SELECT setval(pg_get_serial_sequence('document_approval_steps', 'id'), COALESCE((SELECT MAX(id) FROM document_approval_steps), 1), (SELECT MAX(id) IS NOT NULL FROM document_approval_steps));
SELECT setval(pg_get_serial_sequence('signatures', 'id'), COALESCE((SELECT MAX(id) FROM signatures), 1), (SELECT MAX(id) IS NOT NULL FROM signatures));
SELECT setval(pg_get_serial_sequence('letter_numbers', 'id'), COALESCE((SELECT MAX(id) FROM letter_numbers), 1), (SELECT MAX(id) IS NOT NULL FROM letter_numbers));
SELECT setval(pg_get_serial_sequence('notifications', 'id'), COALESCE((SELECT MAX(id) FROM notifications), 1), (SELECT MAX(id) IS NOT NULL FROM notifications));
SELECT setval(pg_get_serial_sequence('audit_logs', 'id'), COALESCE((SELECT MAX(id) FROM audit_logs), 1), (SELECT MAX(id) IS NOT NULL FROM audit_logs));
SELECT setval(pg_get_serial_sequence('permintaan_dosen', 'id'), COALESCE((SELECT MAX(id) FROM permintaan_dosen), 1), (SELECT MAX(id) IS NOT NULL FROM permintaan_dosen));
SELECT setval(pg_get_serial_sequence('lampiran_permintaan_dosen', 'id'), COALESCE((SELECT MAX(id) FROM lampiran_permintaan_dosen), 1), (SELECT MAX(id) IS NOT NULL FROM lampiran_permintaan_dosen));

COMMIT;
