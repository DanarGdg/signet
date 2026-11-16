-- =====================================================================
-- SIGNET — Master Admin Database Seeds
-- File: database/seeds_master_admin.sql
-- Sifat: IDEMPOTENT (ON DUPLICATE KEY UPDATE / INSERT IGNORE / NOT EXISTS)
-- Tidak menimpa data existing: hanya menambah baris baru dengan ID khusus.
--
-- Prasyarat: database/master_admin.sql sudah dijalankan.
-- Akun login: admin@politeknik.ac.id / NIP 198001012005011001 / password123
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- 1. Akun Master Admin
--    ID 900 dikhususkan agar tidak menabrak data existing (max id 103).
-- ---------------------------------------------------------------------
INSERT INTO `users` (`id`, `email`, `password`, `role`, `is_active`) VALUES
(900, 'admin@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'master_admin', 1)
ON DUPLICATE KEY UPDATE
    email = VALUES(email),
    password = VALUES(password),
    role = VALUES(role),
    is_active = VALUES(is_active);

INSERT INTO `admins` (`id`, `user_id`, `nip`, `name`, `phone`) VALUES
(900, 900, '198001012005011001', 'Aulia Rahma', '081200000900')
ON DUPLICATE KEY UPDATE
    nip = VALUES(nip),
    name = VALUES(name),
    phone = VALUES(phone);

-- ---------------------------------------------------------------------
-- 2. Contoh akun pengguna tambahan (mengisi tab kategori di halaman Pengguna)
--    staff_tu: admin prodi, admin jurusan, admin keuangan
-- ---------------------------------------------------------------------
INSERT INTO `users` (`id`, `email`, `password`, `role`, `is_active`) VALUES
(910, 'rina.wulandari@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(911, 'agus.setiawan@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(912, 'maya.kartika@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(913, 'fajar.nugroho@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 0)
ON DUPLICATE KEY UPDATE
    email = VALUES(email),
    password = VALUES(password),
    role = VALUES(role),
    is_active = VALUES(is_active);

INSERT INTO `staff` (`id`, `user_id`, `nip`, `name`, `academic_unit_id`, `service_category`, `phone`) VALUES
(910, 910, '199001012015011001', 'Rina Wulandari', 2, 'Admin Prodi', '081200000910'),
(911, 911, '198802022014011002', 'Agus Setiawan', 1, 'Admin Jurusan', '081200000911'),
(912, 912, '199203032018012003', 'Maya Kartika', 1, 'Admin Keuangan', '081200000912'),
(913, 913, '199404042020011004', 'Fajar Nugroho', 3, 'Admin Prodi', '081200000913')
ON DUPLICATE KEY UPDATE
    nip = VALUES(nip),
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    service_category = VALUES(service_category),
    phone = VALUES(phone);

-- ---------------------------------------------------------------------
-- 3. Contoh akun dosen tambahan (untuk variasi halaman Pengguna/Jabatan)
-- ---------------------------------------------------------------------
INSERT INTO `users` (`id`, `email`, `password`, `role`, `is_active`) VALUES
(920, 'rina.wijaya@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(921, 'yusuf.hakim@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(922, 'sari.dewanti@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1)
ON DUPLICATE KEY UPDATE
    email = VALUES(email),
    password = VALUES(password),
    role = VALUES(role),
    is_active = VALUES(is_active);

INSERT INTO `lecturers` (`id`, `user_id`, `nip`, `nidn`, `name`, `academic_unit_id`, `position`, `phone`) VALUES
(920, 920, '198705052012012005', '0012058705', 'Dr. Rina Wijaya, S.Kom., M.T.', 2, 'Dosen Pengajar', '081200000920'),
(921, 921, '198309092010011006', '0009098303', 'Yusuf Hakim, S.T., M.Eng.', 101, 'Dosen Pengajar', '081200000921'),
(922, 922, '199101012016012007', '0001019102', 'Sari Dewanti, S.Ak., M.Ak.', 104, 'Dosen Pengajar', '081200000922')
ON DUPLICATE KEY UPDATE
    nip = VALUES(nip),
    nidn = VALUES(nidn),
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    position = VALUES(position),
    phone = VALUES(phone);

-- ---------------------------------------------------------------------
-- 4. Unit akademik tambahan: 7 jurusan + 28 prodi
--    Existing: 1 jurusan (JTIK) + 4 prodi (TI/TRPL/GEO/ANI).
--    Setelah seed: 8 jurusan dan 32 program studi (sesuai angka Figma).
--    ID 101-107 dan 201-228 dipakai agar tidak menabrak unit existing.
-- ---------------------------------------------------------------------
INSERT INTO `academic_units` (`id`, `name`, `code`, `type`, `parent_id`, `letter_format`, `degree_level`, `is_active`) VALUES
(101, 'Jurusan Teknik Mesin', 'JTM', 'jurusan', NULL, '{urut}/JTM/{jenis}/{bulan}/{tahun}', NULL, 1),
(102, 'Jurusan Teknik Sipil', 'JTS', 'jurusan', NULL, '{urut}/JTS/{jenis}/{bulan}/{tahun}', NULL, 1),
(103, 'Jurusan Teknik Elektro', 'JTE', 'jurusan', NULL, '{urut}/JTE/{jenis}/{bulan}/{tahun}', NULL, 1),
(104, 'Jurusan Akuntansi', 'JAK', 'jurusan', NULL, '{urut}/JAK/{jenis}/{bulan}/{tahun}', NULL, 1),
(105, 'Jurusan Administrasi Bisnis', 'JAB', 'jurusan', NULL, '{urut}/JAB/{jenis}/{bulan}/{tahun}', NULL, 1),
(106, 'Jurusan Teknik Geodesi', 'JGD', 'jurusan', NULL, '{urut}/JGD/{jenis}/{bulan}/{tahun}', NULL, 1),
(107, 'Jurusan Bahasa Inggris', 'JBI', 'jurusan', NULL, '{urut}/JBI/{jenis}/{bulan}/{tahun}', NULL, 1)
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    code = VALUES(code),
    type = VALUES(type),
    parent_id = VALUES(parent_id),
    letter_format = VALUES(letter_format),
    degree_level = VALUES(degree_level),
    is_active = VALUES(is_active);

INSERT INTO `academic_units` (`id`, `name`, `code`, `type`, `parent_id`, `letter_format`, `degree_level`, `is_active`) VALUES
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

-- ---------------------------------------------------------------------
-- 5. Pemetaan admin prodi (contoh)
--    Prodi 2 (TI) dipetakan ke Rina Wulandari; prodi 228 sengaja kosong
--    agar banner "prodi belum memiliki admin" tampil.
-- ---------------------------------------------------------------------
UPDATE `academic_units` SET `admin_user_id` = 910 WHERE `id` = 2;
UPDATE `academic_units` SET `admin_user_id` = 910 WHERE `id` = 201;
UPDATE `academic_units` SET `admin_user_id` = 913 WHERE `id` = 3;
UPDATE `academic_units` SET `admin_user_id` = 911 WHERE `id` = 4;
UPDATE `academic_units` SET `admin_user_id` = NULL WHERE `id` = 228;

-- ---------------------------------------------------------------------
-- 6. Afiliasi dosen (primary dari lecturers, plus contoh multi-unit)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `lecturer_affiliations` (`lecturer_id`, `academic_unit_id`, `is_primary`)
SELECT l.id, l.academic_unit_id, 1
FROM `lecturers` l
WHERE l.academic_unit_id IS NOT NULL;

INSERT IGNORE INTO `lecturer_affiliations` (`lecturer_id`, `academic_unit_id`, `is_primary`)
SELECT 1, 3, 0 FROM DUAL
WHERE EXISTS (SELECT 1 FROM `lecturers` WHERE `id` = 1)
  AND EXISTS (SELECT 1 FROM `academic_units` WHERE `id` = 3);

INSERT IGNORE INTO `lecturer_affiliations` (`lecturer_id`, `academic_unit_id`, `is_primary`)
SELECT 3, 5, 0 FROM DUAL
WHERE EXISTS (SELECT 1 FROM `lecturers` WHERE `id` = 3)
  AND EXISTS (SELECT 1 FROM `academic_units` WHERE `id` = 5);

-- ---------------------------------------------------------------------
-- 7. Jabatan: 2 per jurusan (Kajur, Sekretaris Jurusan) + 1 per prodi (Kaprodi)
--    Total 8*2 + 32 = 48 jabatan. ID diturunkan dari ID unit agar stabil.
-- ---------------------------------------------------------------------
INSERT INTO `positions` (`id`, `name`, `academic_unit_id`, `lecturer_id`, `status`, `start_date`, `end_date`)
SELECT 1000 + au.id, 'Kajur', au.id, (au.id % 4) + 1, 'definitif', '2024-01-01', NULL
FROM `academic_units` au
WHERE au.type = 'jurusan'
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    lecturer_id = VALUES(lecturer_id),
    status = VALUES(status),
    start_date = VALUES(start_date),
    end_date = VALUES(end_date);

INSERT INTO `positions` (`id`, `name`, `academic_unit_id`, `lecturer_id`, `status`, `start_date`, `end_date`)
SELECT 2000 + au.id, 'Sekretaris Jurusan', au.id, ((au.id + 1) % 4) + 1, 'definitif', '2024-01-01', NULL
FROM `academic_units` au
WHERE au.type = 'jurusan'
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    lecturer_id = VALUES(lecturer_id),
    status = VALUES(status),
    start_date = VALUES(start_date),
    end_date = VALUES(end_date);

INSERT INTO `positions` (`id`, `name`, `academic_unit_id`, `lecturer_id`, `status`, `start_date`, `end_date`)
SELECT 3000 + au.id, 'Kaprodi', au.id, ((au.id + 2) % 4) + 1, 'definitif', '2024-01-01', NULL
FROM `academic_units` au
WHERE au.type = 'prodi'
ON DUPLICATE KEY UPDATE
    name = VALUES(name),
    academic_unit_id = VALUES(academic_unit_id),
    lecturer_id = VALUES(lecturer_id),
    status = VALUES(status),
    start_date = VALUES(start_date),
    end_date = VALUES(end_date);

-- Penyesuaian status contoh (idempotent karena UPDATE):
-- 3 jabatan kosong
UPDATE `positions` SET `lecturer_id` = NULL, `status` = 'kosong', `start_date` = NULL, `end_date` = NULL WHERE `id` = 2102;
UPDATE `positions` SET `lecturer_id` = NULL, `status` = 'kosong', `start_date` = NULL, `end_date` = NULL WHERE `id` = 3205;
UPDATE `positions` SET `lecturer_id` = NULL, `status` = 'kosong', `start_date` = NULL, `end_date` = NULL WHERE `id` = 3224;

-- 2 jabatan Plt yang berakhir dalam <= 14 hari (periode Nov 2026)
UPDATE `positions` SET `status` = 'plt', `start_date` = '2026-05-01', `end_date` = '2026-11-20' WHERE `id` = 1101;
UPDATE `positions` SET `status` = 'plt', `start_date` = '2026-06-01', `end_date` = '2026-11-24' WHERE `id` = 3201;

-- ---------------------------------------------------------------------
-- 8. Contoh riwayat jabatan (untuk modal "Ubah jabatan & dampak dokumen")
-- ---------------------------------------------------------------------
INSERT INTO `position_history` (`position_id`, `previous_lecturer_id`, `new_lecturer_id`, `status`, `start_date`, `end_date`, `affected_documents_count`, `notes`, `changed_by`, `created_at`)
SELECT 1101, 2, 3, 'plt', '2026-05-01', '2026-11-20', 12, 'Penetapan Pelaksana Tugas Kajur Teknik Mesin.', 900, '2026-05-01 09:00:00'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `position_history` WHERE `position_id` = 1101 AND `notes` = 'Penetapan Pelaksana Tugas Kajur Teknik Mesin.'
);

INSERT INTO `position_history` (`position_id`, `previous_lecturer_id`, `new_lecturer_id`, `status`, `start_date`, `end_date`, `affected_documents_count`, `notes`, `changed_by`, `created_at`)
SELECT 3201, 4, 1, 'plt', '2026-06-01', '2026-11-24', 8, 'Pelaksana Tugas Kaprodi Teknik Mesin Produksi dan Perawatan.', 900, '2026-06-01 10:30:00'
FROM DUAL
WHERE NOT EXISTS (
    SELECT 1 FROM `position_history` WHERE `position_id` = 3201 AND `notes` = 'Pelaksana Tugas Kaprodi Teknik Mesin Produksi dan Perawatan.'
);

-- ---------------------------------------------------------------------
-- 9. Contoh log audit lintas peran (tidak menimpa log existing)
-- ---------------------------------------------------------------------
INSERT INTO `audit_logs` (`user_id`, `action`, `description`, `ip_address`, `academic_unit_id`, `created_at`)
SELECT 900, 'master_admin.map_lecturer_affiliations', 'Dr. Rina Wulandari (Afiliasi: 1 → 2 prodi)', '127.0.0.1', 1, '2026-11-09 10:42:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `audit_logs` WHERE `action` = 'master_admin.map_lecturer_affiliations' AND `description` = 'Dr. Rina Wulandari (Afiliasi: 1 → 2 prodi)');

INSERT INTO `audit_logs` (`user_id`, `action`, `description`, `ip_address`, `academic_unit_id`, `created_at`)
SELECT 900, 'master_admin.position_update', 'Menetapkan Plt Kaprodi D3 Teknik Mesin (12 dokumen diteruskan)', '127.0.0.1', 101, '2026-11-09 10:15:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `audit_logs` WHERE `action` = 'master_admin.position_update' AND `description` = 'Menetapkan Plt Kaprodi D3 Teknik Mesin (12 dokumen diteruskan)');

INSERT INTO `audit_logs` (`user_id`, `action`, `description`, `ip_address`, `academic_unit_id`, `created_at`)
SELECT 2, 'staff.document_verify', 'PGJ-2026-0153 (Status: menunggu → terverifikasi)', '127.0.0.1', 2, '2026-11-09 09:38:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `audit_logs` WHERE `action` = 'staff.document_verify' AND `description` = 'PGJ-2026-0153 (Status: menunggu → terverifikasi)');

INSERT INTO `audit_logs` (`user_id`, `action`, `description`, `ip_address`, `academic_unit_id`, `created_at`)
SELECT 900, 'master_admin.user_create', 'Membuat akun pengguna: Rina Wulandari (rina.wulandari@politeknik.ac.id)', '127.0.0.1', 2, '2026-11-08 14:20:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `audit_logs` WHERE `action` = 'master_admin.user_create' AND `description` = 'Membuat akun pengguna: Rina Wulandari (rina.wulandari@politeknik.ac.id)');

INSERT INTO `audit_logs` (`user_id`, `action`, `description`, `ip_address`, `academic_unit_id`, `created_at`)
SELECT 900, 'master_admin.jurusan_update', 'Memperbarui format nomor surat Jurusan Teknik Sipil', '127.0.0.1', 102, '2026-11-08 09:05:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `audit_logs` WHERE `action` = 'master_admin.jurusan_update' AND `description` = 'Memperbarui format nomor surat Jurusan Teknik Sipil');

INSERT INTO `audit_logs` (`user_id`, `action`, `description`, `ip_address`, `academic_unit_id`, `created_at`)
SELECT 911, 'staff.user_update', 'Memperbarui data admin prodi Teknologi Rekayasa Perangkat Lunak', '127.0.0.1', 3, '2026-11-07 16:48:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `audit_logs` WHERE `action` = 'staff.user_update' AND `description` = 'Memperbarui data admin prodi Teknologi Rekayasa Perangkat Lunak');

-- ---------------------------------------------------------------------
-- 10. Contoh batch impor tervalidasi
-- ---------------------------------------------------------------------
INSERT INTO `admin_import_batches` (`id`, `file_name`, `total_rows`, `valid_rows`, `invalid_rows`, `status`, `notes`, `created_by`, `created_at`)
SELECT 1, 'impor_akun_dosen_nov2026.csv', 24, 21, 3, 'validated', '3 baris ditolak: email duplikat.', 900, '2026-11-09 11:00:00'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `admin_import_batches` WHERE `id` = 1);

SET FOREIGN_KEY_CHECKS = 1;
