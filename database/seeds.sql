-- ============================================================================
-- SIGNET Database Seeds v2 (Generasi ke-2)
-- Data Awal Lengkap untuk Pengujian, Pengembangan, dan Validasi Preservasi
--
-- Karakteristik Data Seeds v2:
-- 1. Preservasi 100% dari seeds.sql, seeds_staff_demo.sql, dan permintaan_dosen_setup.sql (ADR 0009)
-- 2. Role pengguna diselaraskan: 'mahasiswa', 'dosen', 'staff_tu' (ADR 0001)
-- 3. Kredensial tanda tangan (spesimen visual & PIN hash) terpusat di user_signature_credentials (ADR 0005)
-- 4. 17 Dokumen pengujian dipetakan ke relasi created_by dan applicant_* (ADR 0002)
-- 5. Rute approval konkret pada document_approval_steps dengan approver_user_id (ADR 0003)
-- 6. Alokasi nomor surat resmi pada letter_numbers dengan allocated_by merujuk users.id (ADR 0004)
-- 7. 6 Tiket permintaan dosen dan 12 berkas lampiran tersinkronisasi penuh (ADR 0007)
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. Unit Akademik (Jurusan & Program Studi)
-- ----------------------------------------------------------------------------
INSERT INTO academic_units (id, name, code, type, parent_id, letter_format, degree_level, is_active) VALUES
(1, 'Jurusan Teknik Informatika dan Komputer', 'JTIK', 'jurusan', NULL, '{urut}/JTIK/{jenis}/{bulan}/{tahun}', NULL, 1),
(2, 'Teknik Informatika', 'TI', 'prodi', 1, '{urut}/TI/{jenis}/{bulan}/{tahun}', 'D4', 1),
(3, 'Teknologi Rekayasa Perangkat Lunak', 'TRPL', 'prodi', 1, '{urut}/TRPL/{jenis}/{bulan}/{tahun}', 'D4', 1),
(4, 'Teknik Geomatika', 'GEO', 'prodi', 1, '{urut}/GEO/{jenis}/{bulan}/{tahun}', 'D4', 1),
(5, 'Animasi', 'ANI', 'prodi', 1, '{urut}/ANI/{jenis}/{bulan}/{tahun}', 'D4', 1),
-- 7 Jurusan Tambahan
(101, 'Jurusan Teknik Mesin', 'JTM', 'jurusan', NULL, '{urut}/JTM/{jenis}/{bulan}/{tahun}', NULL, 1),
(102, 'Jurusan Teknik Sipil', 'JTS', 'jurusan', NULL, '{urut}/JTS/{jenis}/{bulan}/{tahun}', NULL, 1),
(103, 'Jurusan Teknik Elektro', 'JTE', 'jurusan', NULL, '{urut}/JTE/{jenis}/{bulan}/{tahun}', NULL, 1),
(104, 'Jurusan Akuntansi', 'JAK', 'jurusan', NULL, '{urut}/JAK/{jenis}/{bulan}/{tahun}', NULL, 1),
(105, 'Jurusan Administrasi Bisnis', 'JAB', 'jurusan', NULL, '{urut}/JAB/{jenis}/{bulan}/{tahun}', NULL, 1),
(106, 'Jurusan Teknik Geodesi', 'JGD', 'jurusan', NULL, '{urut}/JGD/{jenis}/{bulan}/{tahun}', NULL, 1),
(107, 'Jurusan Bahasa Inggris', 'JBI', 'jurusan', NULL, '{urut}/JBI/{jenis}/{bulan}/{tahun}', NULL, 1),
-- 28 Program Studi Tambahan
(201, 'D4 Teknik Mesin Produksi dan Perawatan', 'TM01', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),
(202, 'D3 Teknik Mesin', 'TM02', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D3', 1),
(203, 'D4 Teknologi Rekayasa Manufaktur', 'TM03', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),
(204, 'D3 Teknologi Pengelasan', 'TM04', 'prodi', 101, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D3', 1),
(205, 'D4 Teknik Perancangan Jalan dan Jembatan', 'TS01', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D4', 1),
(206, 'D3 Teknik Konstruksi Gedung', 'TS02', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D3', 1),
(207, 'D4 Teknik Rekayasa Konstruksi Bangunan Air', 'TS03', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D4', 1),
(208, 'D3 Teknik Sipil', 'TS04', 'prodi', 102, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D3', 1),
(209, 'D4 Teknik Elektronika', 'TE01', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D4', 1),
(210, 'D3 Teknik Elektronika', 'TE02', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D3', 1),
(211, 'D4 Teknik Listrik', 'TE03', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D4', 1),
(212, 'D3 Teknik Telekomunikasi', 'TE04', 'prodi', 103, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D3', 1),
(213, 'D4 Akuntansi', 'AK01', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
(214, 'D3 Akuntansi', 'AK02', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D3', 1),
(215, 'D4 Akuntansi Perpajakan', 'AK03', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
(216, 'D3 Komputerisasi Akuntansi', 'AK04', 'prodi', 104, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D3', 1),
(217, 'D4 Administrasi Bisnis', 'AB01', 'prodi', 105, '{urut}/JAB/{jenis}/{bulan}/{tahun}', 'D4', 1),
(218, 'D3 Administrasi Bisnis', 'AB02', 'prodi', 105, '{urut}/JAB/{jenis}/{bulan}/{tahun}', 'D3', 1),
(219, 'D4 Bisnis Digital', 'AB03', 'prodi', 105, '{urut}/JAB/{jenis}/{bulan}/{tahun}', 'D4', 1),
(220, 'D3 Manajemen Pemasaran', 'AB04', 'prodi', 105, '{urut}/JAB/{jenis}/{bulan}/{tahun}', 'D3', 1),
(221, 'D4 Teknik Geodesi', 'GD01', 'prodi', 106, '{urut}/JGD/{jenis}/{bulan}/{tahun}', 'D4', 1),
(222, 'D3 Survei dan Pemetaan', 'GD02', 'prodi', 106, '{urut}/JGD/{jenis}/{bulan}/{tahun}', 'D3', 1),
(223, 'D4 Teknik Geomatika', 'GD03', 'prodi', 106, '{urut}/JGD/{jenis}/{bulan}/{tahun}', 'D4', 1),
(224, 'D3 Sistem Informasi Geografis', 'GD04', 'prodi', 106, '{urut}/JGD/{jenis}/{bulan}/{tahun}', 'D3', 1),
(225, 'D4 Bahasa Inggris untuk Komunikasi Bisnis dan Profesional', 'BI01', 'prodi', 107, '{urut}/JBI/{jenis}/{bulan}/{tahun}', 'D4', 1),
(226, 'D3 Bahasa Inggris', 'BI02', 'prodi', 107, '{urut}/JBI/{jenis}/{bulan}/{tahun}', 'D3', 1),
(227, 'D4 Bisnis Internasional', 'BI03', 'prodi', 107, '{urut}/JBI/{jenis}/{bulan}/{tahun}', 'D4', 1),
(228, 'D3 Usaha Perjalanan Wisata', 'BI04', 'prodi', 107, '{urut}/JBI/{jenis}/{bulan}/{tahun}', 'D3', 1)
ON DUPLICATE KEY UPDATE 
    name = VALUES(name), 
    code = VALUES(code),
    type = VALUES(type),
    parent_id = VALUES(parent_id),
    letter_format = VALUES(letter_format),
    degree_level = VALUES(degree_level),
    is_active = VALUES(is_active);

-- ----------------------------------------------------------------------------
-- 2. Pengguna Sistem (Akun Otentikasi Murni)
-- Password default: password123 ($2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa)
-- ----------------------------------------------------------------------------
INSERT INTO users (id, email, password, role, is_active) VALUES
-- Mahasiswa
(1, 'mahasiswa@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(101, 'demo1@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(102, 'demo2@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(103, 'demo3@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),

-- Staff TU
(2, 'stafftu@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(910, 'rina.wulandari@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(911, 'agus.setiawan@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(912, 'maya.kartika@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(913, 'fajar.nugroho@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 0),

-- Dosen (Pejabat Verifikator / Penandatangan / Pengaju Dinas)
(3, 'verifikator@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(4, 'dosen@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(5, 'budi.santoso@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(6, 'hendra.wijaya@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(7, 'rina.kartika@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(8, 'ratna.wulandari@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(9, 'agus.prasetyo@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(10, 'maya.anggraini@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(920, 'rina.wijaya@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(921, 'yusuf.hakim@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(922, 'sari.dewanti@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),

-- Master Admin
(900, 'admin@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'master_admin', 1)
ON DUPLICATE KEY UPDATE 
    email = VALUES(email), 
    password = VALUES(password), 
    role = VALUES(role), 
    is_active = VALUES(is_active);

-- ----------------------------------------------------------------------------
-- 3. Kredensial Penandatanganan Pengguna (Spesimen Tanda Tangan & PIN 6 Digit)
-- PIN default: 123456 ($2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa)
-- ----------------------------------------------------------------------------
INSERT INTO user_signature_credentials (user_id, signature_image, pin_hash) VALUES
(1, 'assets/signatures/sample_student_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(3, 'assets/signatures/sample_kaprodi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(4, 'assets/signatures/sample_kajur_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(5, 'assets/signatures/sample_budi_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(6, 'assets/signatures/sample_hendra_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa'),
(7, 'assets/signatures/sample_rina_sig.png', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa')
ON DUPLICATE KEY UPDATE 
    signature_image = VALUES(signature_image), 
    pin_hash = VALUES(pin_hash);

-- ----------------------------------------------------------------------------
-- 4. Profil Mahasiswa
-- ----------------------------------------------------------------------------
INSERT INTO students (id, user_id, nim, name, academic_unit_id, semester, class_name, entry_year, phone) VALUES
(1, 1, '4332301001', 'Danar Mahasiswa', 2, 5, '5C', 2024, '081234567890'),
(101, 101, '4332301101', 'Ahmad Fauzi', 2, 5, '5C', 2024, '081200000101'),
(102, 102, '4332301102', 'Dewi Lestari', 2, 5, '5C', 2024, '081200000102'),
(103, 103, '4332301103', 'Rizki Pratama', 2, 5, '5D', 2024, '081200000103')
ON DUPLICATE KEY UPDATE 
    name = VALUES(name), 
    academic_unit_id = VALUES(academic_unit_id),
    semester = VALUES(semester), 
    class_name = VALUES(class_name), 
    phone = VALUES(phone);

-- ----------------------------------------------------------------------------
-- 5. Profil Staff Tata Usaha
-- ----------------------------------------------------------------------------
INSERT INTO staff (id, user_id, nip, name, academic_unit_id, service_category, phone) VALUES
(1, 2, '198501012010121001', 'Admin Prodi Teknik Informatika', 2, 'Layanan Akademik & Kemahasiswaan TI', '081234567891'),
(910, 910, '199001012015011001', 'Rina Wulandari', 2, 'Admin Prodi', '081200000910'),
(911, 911, '198802022014011002', 'Agus Setiawan', 1, 'Admin Jurusan', '081200000911'),
(912, 912, '199203032018012003', 'Maya Kartika', 1, 'Admin Keuangan', '081200000912'),
(913, 913, '199404042020011004', 'Fajar Nugroho', 3, 'Admin Prodi', '081200000913')
ON DUPLICATE KEY UPDATE 
    name = VALUES(name), 
    academic_unit_id = VALUES(academic_unit_id),
    service_category = VALUES(service_category), 
    phone = VALUES(phone);

-- ----------------------------------------------------------------------------
-- 6. Profil Dosen
-- ----------------------------------------------------------------------------
INSERT INTO lecturers (id, user_id, nip, nidn, name, academic_unit_id, position, phone) VALUES
(1, 3, '197505052003122002', '0005057501', 'Dr. Siti - Kaprodi TI', 2, 'Ketua Program Studi Teknik Informatika', '081234567892'),
(2, 4, '197002021998031001', '0002027001', 'Prof. Ahmad - Kajur JTIK', 1, 'Ketua Jurusan TIK', '081234567893'),
(3, 5, '197203031997021001', '0003037201', 'Dr. Budi Santoso, M.T.', 1, 'Dosen Penguji / Pembimbing', '081234567895'),
(4, 6, '196808121994031002', '0012086801', 'Ir. Hendra Wijaya, M.T.', 1, 'Sekretaris Jurusan', '081234567896'),
(5, 7, '198204152008122001', '0015048201', 'Dr. Rina Kartika, M.Kom.', 1, 'Dosen Jurusan TIK', '081298765431'),
(6, 8, '198607222010122002', '0022078601', 'Ratna Wulandari, M.T.', 1, 'Dosen Jurusan TIK', '081298765432'),
(7, 9, '197911052005011003', '0005117901', 'Agus Prasetyo, M.Kom.', 1, 'Dosen Jurusan TIK', '081298765433'),
(8, 10, '198403182008012004', '0018038401', 'Maya Anggraini, M.Kom.', 1, 'Dosen Jurusan TIK', '081298765434'),
(920, 920, '198705052012012005', '0012058705', 'Dr. Rina Wijaya, S.Kom., M.T.', 2, 'Dosen Pengajar', '081200000920'),
(921, 921, '198309092010011006', '0009098303', 'Yusuf Hakim, S.T., M.Eng.', 101, 'Dosen Pengajar', '081200000921'),
(922, 922, '199101012016012007', '0001019102', 'Sari Dewanti, S.Ak., M.Ak.', 104, 'Dosen Pengajar', '081200000922')
ON DUPLICATE KEY UPDATE 
    name = VALUES(name), 
    nidn = VALUES(nidn),
    academic_unit_id = VALUES(academic_unit_id),
    position = VALUES(position), 
    phone = VALUES(phone);

-- ----------------------------------------------------------------------------
-- 6a. Profil Master Admin
-- ----------------------------------------------------------------------------
INSERT INTO admins (id, user_id, nip, name, phone) VALUES
(900, 900, '198001012005011001', 'Aulia Rahma', '081200000900')
ON DUPLICATE KEY UPDATE
    nip = VALUES(nip),
    name = VALUES(name),
    phone = VALUES(phone);

-- ----------------------------------------------------------------------------
-- 6b. Pemetaan Admin Program Studi
-- ----------------------------------------------------------------------------
UPDATE academic_units SET admin_user_id = 910 WHERE id = 2;
UPDATE academic_units SET admin_user_id = 910 WHERE id = 201;
UPDATE academic_units SET admin_user_id = 913 WHERE id = 3;
UPDATE academic_units SET admin_user_id = 911 WHERE id = 4;
UPDATE academic_units SET admin_user_id = NULL WHERE id = 228;

-- ----------------------------------------------------------------------------
-- 6c. Afiliasi Dosen ke Unit Akademik (Multi-Unit Assignment)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
SELECT l.id, l.academic_unit_id, 1
FROM lecturers l
WHERE l.academic_unit_id IS NOT NULL;

INSERT IGNORE INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
SELECT 1, 3, 0 FROM DUAL
WHERE EXISTS (SELECT 1 FROM lecturers WHERE id = 1)
  AND EXISTS (SELECT 1 FROM academic_units WHERE id = 3);

INSERT IGNORE INTO lecturer_affiliations (lecturer_id, academic_unit_id, is_primary)
SELECT 3, 5, 0 FROM DUAL
WHERE EXISTS (SELECT 1 FROM lecturers WHERE id = 3)
  AND EXISTS (SELECT 1 FROM academic_units WHERE id = 5);

-- ----------------------------------------------------------------------------
-- 6d. Jabatan Struktural Akademik
-- ----------------------------------------------------------------------------
INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date)
SELECT 1000 + au.id, 'Kajur', au.id, (au.id % 4) + 1, 'definitif', '2024-01-01', NULL
FROM academic_units au
WHERE au.type = 'jurusan'
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    lecturer_id = VALUES(lecturer_id),
    status = VALUES(status),
    start_date = VALUES(start_date),
    end_date = VALUES(end_date);

INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date)
SELECT 2000 + au.id, 'Sekretaris Jurusan', au.id, ((au.id + 1) % 4) + 1, 'definitif', '2024-01-01', NULL
FROM academic_units au
WHERE au.type = 'jurusan'
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    lecturer_id = VALUES(lecturer_id),
    status = VALUES(status),
    start_date = VALUES(start_date),
    end_date = VALUES(end_date);

INSERT INTO positions (id, name, academic_unit_id, lecturer_id, status, start_date, end_date)
SELECT 3000 + au.id, 'Kaprodi', au.id, ((au.id + 2) % 4) + 1, 'definitif', '2024-01-01', NULL
FROM academic_units au
WHERE au.type = 'prodi'
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    lecturer_id = VALUES(lecturer_id),
    status = VALUES(status),
    start_date = VALUES(start_date),
    end_date = VALUES(end_date);

-- Penyesuaian status contoh:
UPDATE positions SET lecturer_id = NULL, status = 'kosong', start_date = NULL, end_date = NULL WHERE id = 2102;
UPDATE positions SET lecturer_id = NULL, status = 'kosong', start_date = NULL, end_date = NULL WHERE id = 3205;
UPDATE positions SET lecturer_id = NULL, status = 'kosong', start_date = NULL, end_date = NULL WHERE id = 3224;

UPDATE positions SET status = 'plt', start_date = '2026-05-01', end_date = '2026-11-20' WHERE id = 1101;
UPDATE positions SET status = 'plt', start_date = '2026-06-01', end_date = '2026-11-24' WHERE id = 3201;

-- ----------------------------------------------------------------------------
-- 6e. Riwayat Suksesi Jabatan & Snapshot Dampak Dokumen
-- ----------------------------------------------------------------------------
INSERT INTO position_history (position_id, previous_lecturer_id, new_lecturer_id, status, start_date, end_date, affected_documents_count, notes, changed_by, created_at)
SELECT 1101, 2, 3, 'plt', '2026-05-01', '2026-11-20', 12, 'Penetapan Pelaksana Tugas Kajur Teknik Mesin.', 900, '2026-05-01 09:00:00'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM position_history WHERE position_id = 1101 AND notes = 'Penetapan Pelaksana Tugas Kajur Teknik Mesin.'
);

INSERT INTO position_history (position_id, previous_lecturer_id, new_lecturer_id, status, start_date, end_date, affected_documents_count, notes, changed_by, created_at)
SELECT 3201, 4, 1, 'plt', '2026-06-01', '2026-11-24', 8, 'Pelaksana Tugas Kaprodi Teknik Mesin Produksi dan Perawatan.', 900, '2026-06-01 10:30:00'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM position_history WHERE position_id = 3201 AND notes = 'Pelaksana Tugas Kaprodi Teknik Mesin Produksi dan Perawatan.'
);

-- ----------------------------------------------------------------------------
-- 6f. Riwayat Batch Impor Data Pengguna
-- ----------------------------------------------------------------------------
INSERT INTO admin_import_batches (id, file_name, total_rows, valid_rows, invalid_rows, status, notes, created_by, created_at)
SELECT 1, 'impor_akun_dosen_nov2026.csv', 24, 21, 3, 'validated', '3 baris ditolak: email duplikat.', 900, '2026-11-09 11:00:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM admin_import_batches WHERE id = 1);

-- ----------------------------------------------------------------------------
-- 7. Master Jenis Dokumen
-- ----------------------------------------------------------------------------
<<<<<<< HEAD
INSERT INTO document_types (id, name, code, category, academic_unit_id, requires_letter_number, description, is_active) VALUES
(1, 'Surat Keterangan Mahasiswa Aktif', 'SK-AKTIF', 'pejabat', 1, 1, 'Surat keterangan resmi status keaktifan mahasiswa.', 1),
(2, 'Surat Pengantar Magang', 'SP-MAGANG', 'pejabat', 1, 1, 'Surat pengantar permohonan magang ke instansi luar.', 1),
(3, 'Surat Persetujuan MBKM', 'ACC-MBKM', 'pejabat', 1, 1, 'Surat persetujuan program MBKM dari program studi.', 1),
(4, 'Persetujuan Pembimbing Tugas Akhir', 'ACC-TA', 'langsung_dosen', 1, 0, 'Lembar pengesahan & persetujuan dosen pembimbing.', 1),
(5, 'Surat Bebas Perpustakaan / Mandiri', 'SBM-01', 'tanda_tangan_mandiri', 1, 0, 'Dokumen pernyataan yang ditandatangani mandiri oleh mahasiswa.', 1),
(6, 'Surat Rekomendasi Lomba', 'REC-LOMBA', 'pejabat', 1, 1, 'Surat rekomendasi resmi dari pimpinan fakultas/jurusan untuk partisipasi kompetisi mahasiswa.', 1),
(7, 'Surat Keterangan Lulus (SKL)', 'SKL-01', 'pejabat', 1, 1, 'Keterangan kelulusan sebelum ijazah diterbitkan.', 1)
=======
INSERT INTO document_types (id, name, code, category, review_scope, academic_unit_id, requires_letter_number, description, is_active) VALUES
(1, 'Surat Keterangan Mahasiswa Aktif', 'SK-AKTIF', 'pejabat', 'jurusan', 1, 1, 'Surat keterangan resmi status keaktifan mahasiswa.', 1),
(2, 'Surat Pengantar Magang', 'SP-MAGANG', 'pejabat', 'jurusan', 1, 1, 'Surat pengantar permohonan magang ke instansi luar.', 1),
(3, 'Surat Persetujuan MBKM', 'ACC-MBKM', 'pejabat', 'jurusan', 1, 1, 'Surat persetujuan program MBKM dari program studi.', 1),
(4, 'Persetujuan Pembimbing Tugas Akhir', 'ACC-TA', 'langsung_dosen', 'dosen', 1, 0, 'Lembar pengesahan & persetujuan dosen pembimbing.', 1),
(5, 'Surat Bebas Perpustakaan / Mandiri', 'SBM-01', 'tanda_tangan_mandiri', 'jurusan', 1, 0, 'Dokumen pernyataan yang ditandatangani mandiri oleh mahasiswa.', 1),
(6, 'Surat Rekomendasi Lomba', 'REC-LOMBA', 'pejabat', 'jurusan', 1, 1, 'Surat rekomendasi resmi dari pimpinan fakultas/jurusan untuk partisipasi kompetisi mahasiswa.', 1)
>>>>>>> 0a77bf7ab4000a596a24245f6ed8c7017cba732f
ON DUPLICATE KEY UPDATE 
    name = VALUES(name), 
    category = VALUES(category), 
    review_scope = VALUES(review_scope),
    requires_letter_number = VALUES(requires_letter_number);

-- ----------------------------------------------------------------------------
-- 8. Master Template Dokumen & Riwayat Versi Resmi
-- ----------------------------------------------------------------------------
INSERT INTO document_templates (id, document_type_id, academic_unit_id, name, description, file_path, version, uploaded_by, is_active) VALUES
(1, 2, 2, 'Surat Pengantar Magang', 'Pengantar resmi untuk permohonan magang ke perusahaan.', 'storage/templates/template_pengantar_magang.pdf', 2, 2, 1),
(2, 2, 2, 'Surat Rekomendasi Magang', 'Rekomendasi dari prodi untuk kebutuhan seleksi magang.', 'storage/templates/template_rekomendasi_magang.pdf', 1, 2, 1),
(3, 1, 2, 'Surat Keterangan Mahasiswa Aktif', 'Bukti status mahasiswa aktif untuk beasiswa atau instansi.', 'storage/templates/template_surat_aktif.pdf', 3, 2, 1),
(4, 7, 2, 'Surat Keterangan Lulus (SKL)', 'Keterangan kelulusan sebelum ijazah diterbitkan.', 'storage/templates/template_skl.pdf', 1, 2, 1),
(5, 3, 2, 'Surat Persetujuan MBKM', 'Persetujuan jurusan untuk mengikuti kegiatan MBKM di luar kampus.', 'storage/templates/template_persetujuan_mbkm.pdf', 2, 2, 1),
(6, 6, 2, 'Surat Rekomendasi Lomba', 'Rekomendasi untuk mengikuti perlombaan tingkat nasional.', 'storage/templates/template_rekomendasi_lomba.pdf', 1, 2, 1)
ON DUPLICATE KEY UPDATE 
    file_path = VALUES(file_path), 
    name = VALUES(name), 
    description = VALUES(description),
    version = VALUES(version);

INSERT INTO document_template_versions (id, template_id, version_string, version_number, file_path, file_name, file_size_kb, change_notes, is_active, uploaded_by, created_at) VALUES
(1, 1, 'v1.0', 1, 'storage/templates/template_pengantar_magang_v1.pdf', 'template_pengantar_magang_v1.pdf', 45, 'Versi rilis perdana', 0, 2, '2026-09-01 08:00:00'),
(2, 1, 'v2.1', 2, 'storage/templates/template_pengantar_magang.pdf', 'template_pengantar_magang.pdf', 48, 'Pembaruan kop surat dan placeholder nomor surat', 1, 2, '2026-10-12 09:30:00'),
(3, 2, 'v1.4', 1, 'storage/templates/template_rekomendasi_magang.pdf', 'template_rekomendasi_magang.pdf', 52, 'Versi rekomendasi magang', 1, 2, '2026-09-28 10:00:00'),
(4, 3, 'v1.0', 1, 'storage/templates/template_surat_aktif_v1.pdf', 'template_surat_aktif_v1.pdf', 40, 'Versi 1 format standar', 0, 2, '2026-08-20 11:00:00'),
(5, 3, 'v2.0', 2, 'storage/templates/template_surat_aktif_v2.pdf', 'template_surat_aktif_v2.pdf', 42, 'Penyesuaian format semester', 0, 2, '2026-09-20 14:00:00'),
(6, 3, 'v3.0', 3, 'storage/templates/template_surat_aktif.pdf', 'template_surat_aktif.pdf', 44, 'Format terbaru dengan QR code verifikasi', 1, 2, '2026-09-02 13:15:00'),
(7, 4, 'v1.2', 1, 'storage/templates/template_skl.pdf', 'template_skl.pdf', 46, 'Format standar kelulusan SKL', 1, 2, '2026-08-15 14:00:00'),
(8, 5, 'v2.0', 2, 'storage/templates/template_persetujuan_mbkm.pdf', 'template_persetujuan_mbkm.pdf', 48, 'Pembaruan syarat MBKM luar kampus', 1, 2, '2026-08-30 08:30:00'),
(9, 6, 'v1.1', 1, 'storage/templates/template_rekomendasi_lomba.pdf', 'template_rekomendasi_lomba.pdf', 50, 'Versi delegasi kompetisi nasional', 1, 2, '2026-10-09 16:00:00')
ON DUPLICATE KEY UPDATE version_string = VALUES(version_string);

-- ----------------------------------------------------------------------------
-- 9. Master Rute Persetujuan Default (Blueprint Workflow)
-- Assigned users: user 3 (Dr. Siti - Kaprodi), user 4 (Prof. Ahmad - Kajur)
-- ----------------------------------------------------------------------------
INSERT INTO approval_routes (id, document_type_id, step_order, role_type, role_label, action_type, assigned_user_id) VALUES
(1, 2, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(2, 2, 2, 'verifikator', 'Kaprodi', 'verify', 3),
(3, 2, 3, 'penandatangan', 'Kajur', 'sign', 4),
(4, 1, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(5, 1, 2, 'verifikator', 'Kaprodi', 'verify', 3),
(6, 1, 3, 'penandatangan', 'Kajur', 'sign', 4),
(7, 3, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(8, 3, 2, 'verifikator', 'Kaprodi', 'verify', 3),
(9, 3, 3, 'penandatangan', 'Kajur', 'sign', 4),
(10, 6, 1, 'staff_tu', 'Staff TU (Pemeriksaan Awal)', 'verify', NULL),
(11, 6, 2, 'verifikator', 'Kaprodi', 'verify', 3),
(12, 6, 3, 'penandatangan', 'Kajur', 'sign', 4)
ON DUPLICATE KEY UPDATE role_label = VALUES(role_label), action_type = VALUES(action_type);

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
 'assets/docs/sample_template.pdf', NULL, NULL, 'Surat dibutuhkan sebelum 5 November', '2026-10-20 09:30:00', '2026-10-20 09:30:00'),

-- 2. Menunggu TTD Kajur
(2, 'PGJ-2026-0153', 'Surat Keterangan Mahasiswa Aktif', 'Permohonan beasiswa Bank Indonesia', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'waiting_signature', 2, 0,
 'assets/docs/sample_template.pdf', NULL, NULL, 'Untuk lampiran pendaftaran beasiswa semester genap', '2026-10-22 14:15:00', '2026-10-22 14:15:00'),

-- 3. Perlu Revisi (dari Dosen)
(3, 'PGJ-2026-0117', 'Surat Pengantar Magang', 'Permohonan magang di PT Solusi Cloud', 2,
 1, 'mahasiswa', 1, 2, 'pejabat', 'revision_needed', 2, 0,
 'assets/docs/sample_template.pdf', NULL, 'Nama kompetisi dan tanggal pelaksanaan belum sesuai dengan surat undangan penyelenggara. Mohon sesuaikan lalu unggah ulang.', 'Format mohon disesuaikan dengan ketentuan terbaru', '2026-10-20 10:00:00', '2026-10-27 15:30:00'),

-- 4. Ditolak Permanen (dari TU/Pejabat)
(4, 'PGJ-2026-0098', 'Surat Keterangan Mahasiswa Aktif', 'Pengajuan kartu mahasiswa internasional', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'rejected', 1, 0,
 'assets/docs/sample_template.pdf', NULL, 'Berkas yang diunggah berupa foto dan sulit dibaca. Unggah ulang dalam format PDF yang jelas sesuai template.', 'Diperlukan untuk program exchange', '2026-10-22 08:30:00', '2026-10-22 11:20:00'),

-- 5. Perlu Revisi
(5, 'PGJ-2026-0084', 'Surat Persetujuan MBKM', 'Persetujuan magang riset laboratorium', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'revision_needed', 2, 0,
 'assets/docs/sample_template.pdf', NULL, 'Nama mitra kegiatan belum tercantum lengkap pada bagian perihal.', 'Riset semester ganjil', '2026-10-21 13:00:00', '2026-10-25 16:40:00'),

-- 6. Diperiksa TU
(6, 'PGJ-2026-0232', 'Surat Rekomendasi Lomba', 'Delegasi Lomba Gemastik 2026 Bidang UX Design', 6,
 1, 'mahasiswa', 1, 2, 'pejabat', 'checking_staff', 1, 0,
 'assets/docs/sample_template.pdf', NULL, NULL, 'Surat delegasi tim kampus', '2026-10-27 16:45:00', '2026-10-27 16:45:00'),

-- 7. Sedang di Meja Kaprodi (in_verification)
(7, 'PGJ-2026-0188', 'Surat Persetujuan MBKM', 'Persetujuan studi independen AI & Cloud', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'in_verification', 1, 0,
 'assets/docs/sample_template.pdf', NULL, NULL, 'Program MSIB Batch 7', '2026-10-21 11:00:00', '2026-10-21 11:00:00'),

-- 8. Selesai & Disahkan
(8, 'PGJ-2026-0112', 'Surat Pengantar Magang', 'Permohonan magang di PT Telkom Indonesia', 2,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0142', NULL, 'Sudah selesai diverifikasi', '2026-10-18 09:00:00', '2026-10-22 16:30:00'),

-- 9. Selesai & Disahkan
(9, 'PGJ-2026-0095', 'Surat Keterangan Mahasiswa Aktif', 'Keperluan pembuatan paspor magang luar negeri', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0128', NULL, 'Telah disetujui Kaprodi dan Kajur', '2026-10-15 10:15:00', '2026-10-19 14:00:00'),

-- 10. Selesai & Disahkan
(10, 'PGJ-2026-0081', 'Surat Persetujuan MBKM', 'Persetujuan pertukaran mahasiswa merdeka', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0115', NULL, 'Disetujui penuh', '2026-10-12 11:30:00', '2026-10-16 15:45:00'),

-- 11. Ditandatangani Sendiri (Mandiri)
(11, 'MND-2026-0041', 'Surat Pernyataan Kesanggupan', 'Surat pernyataan kesanggupan kegiatan', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'assets/docs/sample_template.pdf', 'MND-2026-0041', NULL, 'Tanda tangan mandiri', '2026-10-20 14:10:00', '2026-10-20 14:15:00'),

-- 12. Ditandatangani Sendiri (Mandiri)
(12, 'MND-2026-0038', 'Formulir Bimbingan PKL Minggu 4', 'Logbook PKL industri minggu 4', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'assets/docs/sample_template.pdf', 'MND-2026-0038', NULL, 'Bimbingan mandiri', '2026-10-22 16:20:00', '2026-10-22 16:25:00'),

-- 13. Ditandatangani Sendiri (Mandiri)
(13, 'MND-2026-0035', 'Surat Permohonan Cuti Akademik', 'Permohonan cuti satu semester', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'assets/docs/sample_template.pdf', 'MND-2026-0035', NULL, 'Alasan kesehatan', '2026-10-21 10:05:00', '2026-10-21 10:10:00'),

-- 14. Arsip Persetujuan MBKM
(14, 'PGJ-2026-0117-MBKM', 'Surat Persetujuan MBKM', 'Persetujuan MBKM kampus mitra', 3,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0117', NULL, 'Arsip', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 15. Arsip Tanda Tangan Mandiri
(15, 'MND-2026-0099', 'Berkas Tanda Tangan Sendiri', 'Pernyataan bebas tanggungan', 5,
 1, 'mahasiswa', 1, 2, 'tanda_tangan_mandiri', 'signed', 1, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0099', NULL, 'Arsip mandiri', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 16. Surat Rekomendasi Dosen (Jalur Langsung Dosen)
(16, 'PNJ-TI-2026-0118-DOSEN', 'Surat Rekomendasi Dosen', 'Rekomendasi dosen pembimbing akademik', 4,
 1, 'mahasiswa', 1, 2, 'langsung_dosen', 'signed', 1, 0,
 'assets/docs/sample_template.pdf', 'PNJ/TI/2026/0118', NULL, 'Dosen wali', '2026-10-12 08:30:00', '2026-10-12 14:00:00'),

-- 17. Surat Keterangan Aktif Kuliah (Resmi Selesai)
(17, 'PGJ-2026-0101', 'Surat Keterangan Aktif Kuliah (Resmi)', 'Permohonan tunjangan keluarga PNS', 1,
 1, 'mahasiswa', 1, 2, 'pejabat', 'signed', 3, 0,
 'assets/docs/sample_template.pdf', '042/PL27.15/KM/2026', NULL, 'Resmi diterbitkan', '2026-10-15 08:00:00', '2026-10-16 14:30:00')
ON DUPLICATE KEY UPDATE 
    submission_code = VALUES(submission_code), 
    status = VALUES(status), 
    letter_number = VALUES(letter_number);

-- ----------------------------------------------------------------------------
-- 11. Versi Berkas Dokumen (Histori File)
-- ----------------------------------------------------------------------------
INSERT INTO document_versions (id, document_id, version_number, file_path, file_size, uploaded_by, change_notes, is_final, created_at) VALUES
(1, 1, 1, 'assets/docs/sample_template.pdf', 124500, 1, 'Draf pengajuan awal', 0, '2026-10-20 09:30:00'),
(2, 2, 1, 'assets/docs/sample_template.pdf', 115200, 1, 'Draf pengajuan awal beasiswa', 0, '2026-10-22 14:15:00'),
(3, 3, 1, 'assets/docs/sample_template_v1.pdf', 120000, 1, 'Pengajuan magang awal', 0, '2026-10-20 10:00:00'),
(4, 3, 2, 'assets/docs/sample_template.pdf', 128000, 1, 'Revisi tanggal pelaksanaan dan instansi mitra', 0, '2026-10-27 15:30:00'),
(5, 4, 1, 'assets/docs/sample_template.pdf', 98000, 1, 'Draf surat mahasiswa aktif', 0, '2026-10-22 08:30:00'),
(6, 5, 1, 'assets/docs/sample_template.pdf', 134000, 1, 'Pengajuan draf MBKM', 0, '2026-10-21 13:00:00'),
(7, 6, 1, 'assets/docs/sample_template.pdf', 110000, 1, 'Draf delegasi lomba Gemastik', 0, '2026-10-27 16:45:00'),
(8, 7, 1, 'assets/docs/sample_template.pdf', 142000, 1, 'Draf MSIB Batch 7', 0, '2026-10-21 11:00:00'),
(9, 8, 1, 'assets/docs/sample_template.pdf', 130000, 1, 'Pengantar Telkom Indonesia', 1, '2026-10-18 09:00:00'),
(10, 9, 1, 'assets/docs/sample_template.pdf', 125000, 1, 'Keterangan aktif paspor magang', 1, '2026-10-15 10:15:00'),
(11, 10, 1, 'assets/docs/sample_template.pdf', 138000, 1, 'Persetujuan PMM', 1, '2026-10-12 11:30:00'),
(12, 11, 1, 'assets/docs/sample_template.pdf', 105000, 1, 'Pernyataan kesanggupan', 1, '2026-10-20 14:10:00'),
(13, 12, 1, 'assets/docs/sample_template.pdf', 108000, 1, 'Logbook PKL industri', 1, '2026-10-22 16:20:00'),
(14, 13, 1, 'assets/docs/sample_template.pdf', 95000, 1, 'Permohonan cuti semester', 1, '2026-10-21 10:05:00'),
(15, 14, 1, 'assets/docs/sample_template.pdf', 140000, 1, 'Arsip MBKM kampus mitra', 1, '2026-10-12 08:30:00'),
(16, 15, 1, 'assets/docs/sample_template.pdf', 90000, 1, 'Pernyataan bebas tanggungan', 1, '2026-10-12 08:30:00'),
(17, 16, 1, 'assets/docs/sample_template.pdf', 112000, 1, 'Rekomendasi dosen wali', 1, '2026-10-12 08:30:00'),
(18, 17, 1, 'assets/docs/sample_template.pdf', 126000, 1, 'Surat aktif tunjangan resmi PNS', 1, '2026-10-15 08:00:00')
ON DUPLICATE KEY UPDATE file_path = VALUES(file_path);

-- ----------------------------------------------------------------------------
-- 12. Tahapan Persetujuan Dokumen (Instansiasi Alur Konkret)
-- Approver: user 3 (Kaprodi), user 4 (Kajur), user 5 (Dosen Pembimbing)
-- ----------------------------------------------------------------------------
INSERT INTO document_approval_steps (id, document_id, step_order, approver_user_id, role_type, role_label, action_type, status, rejection_reason, decision_note, action_at) VALUES
-- Dokumen 1 (PGJ-2026-0142: Sedang Diperiksa TU)
(1, 1, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending', NULL, NULL, NULL),
(2, 1, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', NULL, NULL, NULL),

-- Dokumen 2 (PGJ-2026-0153: Menunggu TTD Kajur)
(3, 2, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'approved', NULL, 'Dokumen lengkap dan memenuhi syarat beasiswa', '2026-10-23 09:00:00'),
(4, 2, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', NULL, NULL, NULL),

-- Dokumen 6 (PGJ-2026-0232: Diperiksa TU)
(5, 6, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending', NULL, NULL, NULL),
(6, 6, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', NULL, NULL, NULL),

-- Dokumen 7 (PGJ-2026-0188: Sedang di Meja Kaprodi)
(7, 7, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'pending', NULL, NULL, NULL),
(8, 7, 2, 4, 'penandatangan', 'Kajur', 'sign', 'pending', NULL, NULL, NULL),

-- Dokumen Selesai (14 & 17)
(9, 14, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'approved', NULL, 'ACC Prodi', '2026-10-15 10:05:00'),
(10, 14, 2, 4, 'penandatangan', 'Kajur', 'sign', 'approved', NULL, 'Disahkan', '2026-10-15 14:00:00'),
(11, 17, 1, 3, 'verifikator', 'Kaprodi', 'verify', 'approved', NULL, 'Disetujui', '2026-10-15 11:00:00'),
(12, 17, 2, 4, 'penandatangan', 'Kajur', 'sign', 'approved', NULL, 'Ditandatangani secara digital', '2026-10-16 09:15:00')
ON DUPLICATE KEY UPDATE status = VALUES(status), action_at = VALUES(action_at);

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
(7, 10, 4, NULL, 'digital', 'c3d4e5f60718293a4b5c6d7e8f90123456789abcdef0123456789abcdef012', '2026-10-16 15:45:00', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)')
ON DUPLICATE KEY UPDATE signature_type = VALUES(signature_type);

-- ----------------------------------------------------------------------------
-- 14. Alokasi Nomor Surat Resmi Instansi
-- ----------------------------------------------------------------------------
INSERT INTO letter_numbers (id, document_id, academic_unit_id, letter_number, sequence_number, year, allocated_by, allocated_at) VALUES
(1, 8, 2, 'PNJ/TI/2026/0142', 142, 2026, 4, '2026-10-22 16:30:00'),
(2, 9, 2, 'PNJ/TI/2026/0128', 128, 2026, 4, '2026-10-19 14:00:00'),
(3, 10, 2, 'PNJ/TI/2026/0115', 115, 2026, 4, '2026-10-16 15:45:00'),
(4, 14, 2, 'PNJ/TI/2026/0117', 117, 2026, 4, '2026-10-12 14:00:00'),
(5, 16, 2, 'PNJ/TI/2026/0118', 118, 2026, 5, '2026-10-12 14:00:00'),
(6, 17, 2, '042/PL27.15/KM/2026', 42, 2026, 4, '2026-10-16 14:30:00')
ON DUPLICATE KEY UPDATE letter_number = VALUES(letter_number);

-- ----------------------------------------------------------------------------
-- 15. Tiket Permintaan Dosen (Preserved dari permintaan_dosen_setup.sql & 6 Skenario Realistis)
-- Skenario 1 (baru): Surat Permohonan Kunjungan Industri (Dr. Rina, ID 7)
-- Skenario 2 (baru - Lainnya): Surat Rekomendasi Hibah Lomba Inovasi (Ir. Hendra, ID 6, Kaprodi)
-- Skenario 3 (diproses): Surat Permohonan Narasumber Kuliah Tamu (Agus, ID 9, Assigned Staff 2)
-- Skenario 4 (menunggu_info): Surat Pengantar Observasi Riset (Maya, ID 10, Catatan Staf Proposal Revisi)
-- Skenario 5 (selesai): Surat Tugas Pengabdian Masyarakat (Ratna, ID 8, Kirim Langsung & Bulan Berjalan)
-- Skenario 6 (dialihkan): Surat Izin Studi Banding (Dr. Rina, ID 7, Alasan Dosen Batalkan)
-- ----------------------------------------------------------------------------
INSERT INTO permintaan_dosen (
    id, request_code, title, document_type_id, document_type_category, 
    requester_id, assigned_staff_id, target_recipient, purpose, activity_date, needed_by, directed_to, signer_role, requester_note, 
    status, sent_file_path, sent_file_name, sent_file_size, sent_at, sent_note, is_sent_without_official, related_document_id, cancel_reason, created_at, updated_at
) VALUES
(1, 'PMT-2026-0834', 'Surat Permohonan Kunjungan Industri', 2, 'Kegiatan',
 7, 2, 'PT Nusantara Digital, Jakarta',
 'Kunjungan industri mahasiswa semester 5 ke kantor pusat PT Nusantara Digital',
 '2026-11-20', '2026-11-25', 'Admin Prodi Teknik Informatika', 'Kajur',
 'Mohon surat dibuat atas nama jurusan. Daftar peserta menyusul setelah konfirmasi dari perusahaan.',
 'baru', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-05 08:40:00', '2026-11-05 08:40:00'),

(2, 'PMT-2026-0833', 'Surat Rekomendasi Hibah Lomba Inovasi', 6, 'Lainnya',
 6, NULL, 'Tim Hibah Inovasi Mahasiswa Kemendikbudristek',
 'Rekomendasi tim mahasiswa bimbingan lomba inovasi teknologi nasional dalam hibah pendanaan PKM',
 '2026-12-05', '2026-11-28', 'Admin Prodi Teknik Informatika', 'Kaprodi',
 'Mohon surat rekomendasi ditandatangani oleh Kaprodi untuk keperluan submit berkas hibah.',
 'baru', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-06 09:15:00', '2026-11-06 09:15:00'),

(3, 'PMT-2026-0831', 'Surat Tugas Pengabdian Masyarakat', 2, 'Pengabdian',
 8, 2, 'Desa Cibeureum, Kabupaten Bogor',
 'Kegiatan pengabdian kepada masyarakat skema kemitraan desa binaan vokasi 2026',
 '2026-11-25', '2026-11-12', 'Admin Prodi Teknik Informatika', 'Kajur',
 'Tolong diprioritaskan karena keberangkatan tim awal pekan depan.',
 'selesai', 'uploads/permintaan_dosen/selesai/Surat_Tugas_Pengabdian_Masyarakat_Final.pdf', 'Surat_Tugas_Pengabdian_Masyarakat_Final.pdf', 214580, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 2 DAY), 'Surat tugas telah selesai diproses oleh Staff TU dan diserahkan langsung ke dosen pemohon tanpa tanda tangan basah pejabat.', 1, NULL, NULL, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 7 DAY), DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 2 DAY)),

(4, 'PMT-2026-0830', 'Surat Permohonan Narasumber Kuliah Tamu', 1, 'Kegiatan',
 9, 2, 'Bapak/Ibu Pakar AI dari PT Artifisial Intelijen Indonesia',
 'Mengundang narasumber ahli AI untuk kuliah tamu program studi Teknik Informatika',
 '2026-11-28', '2026-11-22', 'Admin Prodi Teknik Informatika', 'Kajur',
 'Sudah berkoordinasi dengan narasumber mengenai jadwal perkuliahan tamu.',
 'diproses', NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, '2026-11-02 10:30:00', '2026-11-07 09:00:00'),

(5, 'PMT-2026-0828', 'Surat Pengantar Observasi Riset', 2, 'Penelitian',
 10, 2, 'PT Telkom Indonesia Regional Jawa Barat',
 'Observasi dan pengumpulan data untuk penelitian dosen tentang implementasi AI di BUMN',
 '2026-12-01', '2026-11-20', 'Admin Prodi Teknik Informatika', 'Kajur',
 'Membutuhkan surat resmi bermaterai untuk lampiran proposal penelitian.',
 'menunggu_info', NULL, NULL, NULL, NULL, 'Mohon lengkapi lampiran proposal revisi dan rincian jadwal observasi lapangan sesuai format jurusan.', 0, NULL, NULL, '2026-10-31 11:00:00', '2026-11-06 14:30:00'),

(6, 'PMT-2026-0820', 'Surat Izin Studi Banding', 2, 'Kegiatan',
 7, NULL, 'Politeknik Elektronika Negeri Surabaya',
 'Studi banding kurikulum vokasi program studi D4 Teknik Informatika',
 '2026-12-10', '2026-11-30', 'Admin Prodi Teknik Informatika', 'Kajur',
 'Rencana studi banding laboratorium bersama dosen prodi.',
 'dialihkan', NULL, NULL, NULL, NULL, NULL, 0, NULL, 'Dibatalkan oleh dosen pemohon: Agenda studi banding ditunda ke semester depan karena bentrok dengan jadwal akreditasi program studi.', '2026-10-25 09:00:00', '2026-10-26 14:00:00')
ON DUPLICATE KEY UPDATE 
    request_code = VALUES(request_code),
    title = VALUES(title),
    document_type_id = VALUES(document_type_id),
    document_type_category = VALUES(document_type_category),
    requester_id = VALUES(requester_id),
    assigned_staff_id = VALUES(assigned_staff_id),
    target_recipient = VALUES(target_recipient),
    purpose = VALUES(purpose),
    activity_date = VALUES(activity_date),
    needed_by = VALUES(needed_by),
    directed_to = VALUES(directed_to),
    signer_role = VALUES(signer_role),
    requester_note = VALUES(requester_note),
    status = VALUES(status),
    sent_file_path = VALUES(sent_file_path),
    sent_file_name = VALUES(sent_file_name),
    sent_file_size = VALUES(sent_file_size),
    sent_at = VALUES(sent_at),
    sent_note = VALUES(sent_note),
    is_sent_without_official = VALUES(is_sent_without_official),
    related_document_id = VALUES(related_document_id),
    cancel_reason = VALUES(cancel_reason),
    created_at = VALUES(created_at),
    updated_at = VALUES(updated_at);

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
(12, 6, 'estimasi_biaya_kegiatan.xlsx', 'uploads/permintaan_dosen/estimasi_biaya_kegiatan.xlsx', 45056, 'xlsx', '2026-10-25 09:00:00')
ON DUPLICATE KEY UPDATE 
    request_id = VALUES(request_id),
    file_name = VALUES(file_name),
    file_path = VALUES(file_path),
    file_size = VALUES(file_size),
    file_type = VALUES(file_type),
    uploaded_at = VALUES(uploaded_at);

-- ----------------------------------------------------------------------------
-- 17. Notifikasi Pengguna Realistis
-- ----------------------------------------------------------------------------
INSERT INTO notifications (id, user_id, document_id, title, message, is_read, created_at) VALUES
(1, 1, 1, 'Pengajuan Terkirim', 'Dokumen Surat Pengantar Magang berhasil diajukan dan sedang menunggu pemeriksaan Staff TU.', 1, '2026-10-20 09:30:00'),
(2, 2, 1, 'Dokumen Masuk', 'Mahasiswa Danar Mahasiswa mengajukan Surat Pengantar Magang baru.', 1, '2026-10-20 09:30:00'),
(3, 1, 3, 'Revisi Diperlukan', 'Pengajuan Surat Pengantar Magang Anda memerlukan perbaikan berkas dari Kaprodi.', 0, '2026-10-27 15:30:00'),
(4, 4, 2, 'Menunggu Tanda Tangan', 'Surat Keterangan Mahasiswa Aktif (PGJ-2026-0153) siap untuk Anda tandatangani.', 0, '2026-10-23 09:05:00'),
(5, 1, 17, 'Dokumen Selesai Disahkan', 'Surat Keterangan Aktif Kuliah Anda telah selesai ditandatangani dengan nomor 042/PL27.15/KM/2026.', 1, '2026-10-16 14:30:00')
ON DUPLICATE KEY UPDATE title = VALUES(title);

-- ----------------------------------------------------------------------------
-- 18. Log Audit Kepatuhan Sistem
-- ----------------------------------------------------------------------------
INSERT INTO audit_logs (id, user_id, document_id, action, description, ip_address, user_agent, created_at) VALUES
(1, 1, 1, 'SUBMIT_DOCUMENT', 'Mahasiswa mengajukan Surat Pengantar Magang baru (PGJ-2026-0142)', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 09:30:00'),
(2, 2, 1, 'CHECK_DOCUMENT', 'Staff TU memeriksa kelayakan berkas draf PGJ-2026-0142', '192.168.1.50', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 10:15:00'),
(3, 3, 2, 'APPROVE_VERIFICATION', 'Kaprodi menyetujui verifikasi draf PGJ-2026-0153', '192.168.1.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-23 09:00:00'),
(4, 4, 17, 'SIGN_DIGITAL', 'Kajur membubuhkan tanda tangan digital pada PGJ-2026-0101 dan mengalokasikan nomor 042/PL27.15/KM/2026', '192.168.1.105', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-16 14:30:00'),
(5, 1, 11, 'SELF_SIGN', 'Mahasiswa melakukan tanda tangan mandiri pada dokumen MND-2026-0041', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)', '2026-10-20 14:15:00')
ON DUPLICATE KEY UPDATE action = VALUES(action);

-- Log Audit Tambahan Master Admin
INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.map_lecturer_affiliations', 'Dr. Rina Wulandari (Afiliasi: 1 → 2 prodi)', '127.0.0.1', 1, '2026-11-09 10:42:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.map_lecturer_affiliations' AND description = 'Dr. Rina Wulandari (Afiliasi: 1 → 2 prodi)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.position_update', 'Menetapkan Plt Kaprodi D3 Teknik Mesin (12 dokumen diteruskan)', '127.0.0.1', 101, '2026-11-09 10:15:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.position_update' AND description = 'Menetapkan Plt Kaprodi D3 Teknik Mesin (12 dokumen diteruskan)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 2, 'staff.document_verify', 'PGJ-2026-0153 (Status: menunggu → terverifikasi)', '127.0.0.1', 2, '2026-11-09 09:38:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'staff.document_verify' AND description = 'PGJ-2026-0153 (Status: menunggu → terverifikasi)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.user_create', 'Membuat akun pengguna: Rina Wulandari (rina.wulandari@politeknik.ac.id)', '127.0.0.1', 2, '2026-11-08 14:20:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.user_create' AND description = 'Membuat akun pengguna: Rina Wulandari (rina.wulandari@politeknik.ac.id)');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 900, 'master_admin.jurusan_update', 'Memperbarui format nomor surat Jurusan Teknik Sipil', '127.0.0.1', 102, '2026-11-08 09:05:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'master_admin.jurusan_update' AND description = 'Memperbarui format nomor surat Jurusan Teknik Sipil');

INSERT INTO audit_logs (user_id, action, description, ip_address, academic_unit_id, created_at)
SELECT 911, 'staff.user_update', 'Memperbarui data admin prodi Teknologi Rekayasa Perangkat Lunak', '127.0.0.1', 3, '2026-11-07 16:48:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM audit_logs WHERE action = 'staff.user_update' AND description = 'Memperbarui data admin prodi Teknologi Rekayasa Perangkat Lunak');

SET FOREIGN_KEY_CHECKS = 1;
