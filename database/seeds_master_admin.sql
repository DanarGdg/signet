-- =====================================================================
-- SIGNET Master Admin Database Seeds
-- File: database/seeds_master_admin.sql
-- Karakteristik: IDEMPOTENT (ON DUPLICATE KEY UPDATE / INSERT IGNORE)
-- Memuat data Master Admin & data referensi agar semua frame Figma berisi
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- 1. Unit Akademik: 8 Jurusan & 32 Program Studi
-- 1.1 Jurusan (Total 8 Jurusan)
INSERT INTO `academic_units` (`id`, `name`, `code`, `type`, `parent_id`, `letter_format`, `degree_level`, `is_active`) VALUES
(1, 'Teknik Informatika & Komputer', 'JTIK', 'jurusan', NULL, '{urut}/JTIK/{jenis}/{bulan}/{tahun}', NULL, 1),
(10, 'Teknik Mesin', 'JTM', 'jurusan', NULL, '{urut}/JTM/{jenis}/{bulan}/{tahun}', NULL, 1),
(20, 'Teknik Sipil', 'JTS', 'jurusan', NULL, '{urut}/JTS/{jenis}/{bulan}/{tahun}', NULL, 1),
(30, 'Teknik Elektro', 'JTE', 'jurusan', NULL, '{urut}/JTE/{jenis}/{bulan}/{tahun}', NULL, 1),
(40, 'Akuntansi', 'JAK', 'jurusan', NULL, '{urut}/JAK/{jenis}/{bulan}/{tahun}', NULL, 1),
(50, 'Administrasi Niaga', 'JAN', 'jurusan', NULL, '{urut}/JAN/{jenis}/{bulan}/{tahun}', NULL, 1),
(60, 'Teknik Grafika & Penerbitan', 'JTGP', 'jurusan', NULL, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', NULL, 1),
(70, 'Kemahasiswaan & Layanan Terpadu', 'JKLT', 'jurusan', NULL, '{urut}/JKLT/{jenis}/{bulan}/{tahun}', NULL, 1)
ON DUPLICATE KEY UPDATE 
    `name` = VALUES(`name`),
    `letter_format` = VALUES(`letter_format`),
    `is_active` = VALUES(`is_active`);

-- 1.2 Program Studi (32 Program Studi terdaftar lintas jurusan)
-- JTIK (4 prodi: TI, TMJ, TMD, MI)
INSERT INTO `academic_units` (`id`, `name`, `code`, `type`, `parent_id`, `letter_format`, `degree_level`, `is_active`) VALUES
(2, 'Teknik Informatika', 'JTIK.TI', 'prodi', 1, '{urut}/JTIK/{jenis}/{bulan}/{tahun}', 'D4', 1),
(3, 'Teknik Multimedia dan Jaringan', 'JTIK.TMJ', 'prodi', 1, '{urut}/JTIK/{jenis}/{bulan}/{tahun}', 'D4', 1),
(4, 'Teknik Multimedia Digital', 'JTIK.TMD', 'prodi', 1, '{urut}/JTIK/{jenis}/{bulan}/{tahun}', 'D4', 1),
(5, 'Manajemen Informatika', 'JTIK.MI', 'prodi', 1, '{urut}/JTIK/{jenis}/{bulan}/{tahun}', 'D3', 1),
-- JTM (4 prodi)
(11, 'Teknik Mesin', 'JTM.TM', 'prodi', 10, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D3', 1),
(12, 'Teknologi Rekayasa Manufaktur', 'JTM.TRM', 'prodi', 10, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),
(13, 'Teknik Konversi Energi', 'JTM.TKE', 'prodi', 10, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D3', 1),
(14, 'Teknologi Rekayasa Pembangkit Energi', 'JTM.TRPE', 'prodi', 10, '{urut}/JTM/{jenis}/{bulan}/{tahun}', 'D4', 1),
-- JTS (4 prodi)
(21, 'Konstruksi Sipil', 'JTS.KS', 'prodi', 20, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D3', 1),
(22, 'Teknik Konstruksi Gedung', 'JTS.TKG', 'prodi', 20, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D4', 1),
(23, 'Teknik Perancangan Jalan dan Jembatan', 'JTS.TPJJ', 'prodi', 20, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D4', 1),
(24, 'Manajemen Konstruksi', 'JTS.MK', 'prodi', 20, '{urut}/JTS/{jenis}/{bulan}/{tahun}', 'D4', 1),
-- JTE (5 prodi)
(31, 'Teknik Elektronika Industri', 'JTE.TEI', 'prodi', 30, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D3', 1),
(32, 'Teknik Telekomunikasi', 'JTE.TT', 'prodi', 30, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D3', 1),
(33, 'Teknik Otomasi Listrik Industri', 'JTE.TOLI', 'prodi', 30, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D4', 1),
(34, 'Broadband Multimedia', 'JTE.BM', 'prodi', 30, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D4', 1),
(35, 'Instrumentasi dan Kontrol Industri', 'JTE.IKI', 'prodi', 30, '{urut}/JTE/{jenis}/{bulan}/{tahun}', 'D4', 1),
-- JAK (4 prodi)
(41, 'Akuntansi', 'JAK.AK', 'prodi', 40, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D3', 1),
(42, 'Keuangan dan Perbankan', 'JAK.KP', 'prodi', 40, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D3', 1),
(43, 'Akuntansi Keuangan', 'JAK.AKK', 'prodi', 40, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
(44, 'Manajemen Keuangan Syariah', 'JAK.MKS', 'prodi', 40, '{urut}/JAK/{jenis}/{bulan}/{tahun}', 'D4', 1),
-- JAN (4 prodi)
(51, 'Administrasi Bisnis', 'JAN.AB', 'prodi', 50, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D3', 1),
(52, 'Manajemen Pemasaran', 'JAN.MP', 'prodi', 50, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D3', 1),
(53, 'Administrasi Bisnis Terapan', 'JAN.ABT', 'prodi', 50, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D4', 1),
(54, 'Usaha Perjalanan Wisata', 'JAN.UPW', 'prodi', 50, '{urut}/JAN/{jenis}/{bulan}/{tahun}', 'D4', 1),
-- JTGP (4 prodi)
(61, 'Teknik Grafika', 'JTGP.TG', 'prodi', 60, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D3', 1),
(62, 'Penerbitan (Jurnalistik)', 'JTGP.PJ', 'prodi', 60, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D3', 1),
(63, 'Desain Grafis', 'JTGP.DG', 'prodi', 60, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D4', 1),
(64, 'Teknologi Rekayasa Grafika', 'JTGP.TRG', 'prodi', 60, '{urut}/JTGP/{jenis}/{bulan}/{tahun}', 'D4', 1),
-- JKLT (3 prodi pendukung)
(71, 'Pengelolaan Konvensi dan Acara', 'JKLT.MICE', 'prodi', 70, '{urut}/JKLT/{jenis}/{bulan}/{tahun}', 'D4', 1),
(72, 'Bahasa Komunikasi Terapan', 'JKLT.BKT', 'prodi', 70, '{urut}/JKLT/{jenis}/{bulan}/{tahun}', 'D4', 1),
(73, 'Logistik Terapan', 'JKLT.LT', 'prodi', 70, '{urut}/JKLT/{jenis}/{bulan}/{tahun}', 'D4', 1)
ON DUPLICATE KEY UPDATE 
    `name` = VALUES(`name`),
    `code` = VALUES(`code`),
    `parent_id` = VALUES(`parent_id`),
    `letter_format` = VALUES(`letter_format`),
    `degree_level` = VALUES(`degree_level`),
    `is_active` = VALUES(`is_active`);

-- 2. Akun Pengguna (Users)
-- Password default: password123 (hash: $2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa)
INSERT INTO `users` (`id`, `email`, `password`, `role`, `is_active`) VALUES
(100, 'admin@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'master_admin', 1),
(101, 'nadia.putri@kampus.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(102, 'rina.wulandari@kampus.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1),
(103, 'ahmad.fauzi@kampus.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1),
(104, 'aulia.rahma.jurusan@kampus.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(105, 'rudi.hartono@kampus.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(106, 'budi.santoso.mhs@kampus.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 0),
(107, 'dewi.lestari@kampus.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(108, 'maya.pratiwi@kampus.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1),
(109, 'hendra.saputra@kampus.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', 1),
(110, 'maya.sari@kampus.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'verifikator', 1),
(111, 'dimas.pratama@kampus.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'penandatangan', 1)
ON DUPLICATE KEY UPDATE 
    `email` = VALUES(`email`),
    `password` = VALUES(`password`),
    `role` = VALUES(`role`),
    `is_active` = VALUES(`is_active`);

-- 3. Profil Master Admin (Tabel admins)
INSERT INTO `admins` (`id`, `user_id`, `nip`, `name`, `phone`) VALUES
(1, 100, '198001012005011001', 'Aulia Rahma', '081234567899')
ON DUPLICATE KEY UPDATE 
    `nip` = VALUES(`nip`),
    `name` = VALUES(`name`),
    `phone` = VALUES(`phone`);

-- 4. Profil Staff TU (Tabel staff)
INSERT INTO `staff` (`id`, `user_id`, `nip`, `name`, `academic_unit_id`, `service_category`, `phone`) VALUES
(10, 101, '199003152018032001', 'Nadia Putri', 2, 'Admin Prodi', '081298765431'),
(11, 104, '198802202014042002', 'Aulia Rahma (Staf JTIK)', 1, 'Admin Jurusan', '081298765432'),
(12, 105, '198207102008121002', 'Rudi Hartono', 70, 'Admin Keuangan', '081298765433'),
(13, 107, '199201052020122001', 'Dewi Lestari', 3, 'Admin Prodi', '081298765434'),
(14, 108, '199305122021042001', 'Maya Pratiwi', 4, 'Admin Prodi', '081298765435')
ON DUPLICATE KEY UPDATE 
    `name` = VALUES(`name`),
    `academic_unit_id` = VALUES(`academic_unit_id`),
    `service_category` = VALUES(`service_category`),
    `phone` = VALUES(`phone`);

-- 5. Profil Dosen (Tabel lecturers)
INSERT INTO `lecturers` (`id`, `user_id`, `nip`, `nidn`, `name`, `academic_unit_id`, `position`, `phone`) VALUES
(10, 102, '198504122010122001', '0012048501', 'Dr. Rina Wulandari', 2, 'Kaprodi D4 Teknik Informatika', '081311223344'),
(11, 109, '197508202001121001', '0020087501', 'Dr. Hendra Saputra', 1, 'Ketua Jurusan TIK', '081322334455'),
(12, 110, '197811152003122002', '0015117801', 'Dr. Maya Sari', 1, 'Sekretaris Jurusan TIK', '081333445566'),
(13, 111, '198209252008121003', '0025098201', 'Dr. Dimas Pratama', 11, 'Plt Kaprodi D3 Teknik Mesin', '081344556677')
ON DUPLICATE KEY UPDATE 
    `name` = VALUES(`name`),
    `academic_unit_id` = VALUES(`academic_unit_id`),
    `position` = VALUES(`position`),
    `phone` = VALUES(`phone`);

-- 6. Profil Mahasiswa (Tabel students)
INSERT INTO `students` (`id`, `user_id`, `nim`, `name`, `academic_unit_id`, `semester`, `class_name`, `entry_year`, `phone`) VALUES
(10, 103, '2307411021', 'Ahmad Fauzi', 2, 3, '2A', 2023, '085711223344'),
(11, 106, '2107411034', 'Budi Santoso', 11, 7, '4A', 2021, '085722334455')
ON DUPLICATE KEY UPDATE 
    `name` = VALUES(`name`),
    `academic_unit_id` = VALUES(`academic_unit_id`),
    `semester` = VALUES(`semester`),
    `phone` = VALUES(`phone`);

-- 7. Update Pemetaan Admin Prodi pada academic_units
UPDATE `academic_units` SET `admin_user_id` = 101 WHERE `id` = 2; -- TI -> Nadia Putri
UPDATE `academic_units` SET `admin_user_id` = 107 WHERE `id` = 3; -- TMJ -> Dewi Lestari
UPDATE `academic_units` SET `admin_user_id` = 108 WHERE `id` = 4; -- TMD -> Maya Pratiwi
UPDATE `academic_units` SET `admin_user_id` = NULL WHERE `id` = 5; -- MI -> Belum dipetakan (Figma)

-- 8. Afiliasi Dosen (Tabel lecturer_affiliations)
-- Dr. Rina Wulandari berafiliasi ke 2 prodi: D4 TI & D3 MI (Figma Frame #395:714)
INSERT INTO `lecturer_affiliations` (`id`, `lecturer_id`, `academic_unit_id`, `is_primary`) VALUES
(1, 10, 2, 1),
(2, 10, 5, 0),
(3, 11, 1, 1),
(4, 12, 1, 1),
(5, 13, 11, 1)
ON DUPLICATE KEY UPDATE 
    `is_primary` = VALUES(`is_primary`);

-- 9. Jabatan (Tabel positions)
INSERT INTO `positions` (`id`, `name`, `academic_unit_id`, `lecturer_id`, `status`, `start_date`, `end_date`) VALUES
(1, 'Ketua Jurusan', 1, 11, 'definitif', '2025-01-01', '2028-12-31'),
(2, 'Sekretaris Jurusan', 1, 12, 'definitif', '2025-01-01', '2028-12-31'),
(3, 'Kaprodi', 2, 10, 'definitif', '2025-01-01', '2028-12-31'),
(4, 'Kaprodi', 11, 13, 'plt', '2026-10-01', '2026-11-23'),
(5, 'Sekretaris Jurusan', 20, NULL, 'kosong', NULL, NULL),
(6, 'Ketua Jurusan', 10, NULL, 'definitif', '2024-01-01', '2027-12-31'),
(7, 'Ketua Jurusan', 20, NULL, 'definitif', '2024-01-01', '2027-12-31'),
(8, 'Ketua Jurusan', 30, NULL, 'definitif', '2024-01-01', '2027-12-31')
ON DUPLICATE KEY UPDATE 
    `name` = VALUES(`name`),
    `academic_unit_id` = VALUES(`academic_unit_id`),
    `lecturer_id` = VALUES(`lecturer_id`),
    `status` = VALUES(`status`),
    `start_date` = VALUES(`start_date`),
    `end_date` = VALUES(`end_date`);

-- 10. Audit Logs (Tabel audit_logs - aktivitas lintas jurusan sesuai Figma)
INSERT INTO `audit_logs` (`id`, `user_id`, `document_id`, `action`, `description`, `ip_address`, `created_at`, `academic_unit_id`) VALUES
(1, 101, NULL, 'Memperbarui akun', 'Akun dosen · Dr. Rina Wulandari (Afiliasi: 1 → 2 prodi)', '192.168.1.10', '2026-11-09 10:42:00', 1),
(2, 100, NULL, 'Menetapkan Plt', 'Kaprodi D3 Teknik Mesin (12 dokumen diteruskan)', '192.168.1.1', '2026-11-09 10:15:00', 10),
(3, 105, NULL, 'Verifikasi dokumen', 'PGJ-2026-0153 (Status: menunggu → terverifikasi)', '192.168.1.25', '2026-11-09 09:38:00', 20),
(4, 103, NULL, 'Mengajukan surat', 'PGJ-2026-0162 (Surat Pengantar Magang)', '192.168.1.50', '2026-11-09 09:12:00', 1),
(5, 109, NULL, 'Menandatangani', 'PGJ-2026-0148 (Surat Keterangan Mahasiswa Aktif)', '192.168.1.11', '2026-11-08 15:24:00', 1),
(6, 100, NULL, 'Menonaktifkan akun', 'Budi Santoso (Status: aktif → nonaktif)', '192.168.1.1', '2026-11-08 14:08:00', 10)
ON DUPLICATE KEY UPDATE 
    `action` = VALUES(`action`),
    `description` = VALUES(`description`),
    `created_at` = VALUES(`created_at`),
    `academic_unit_id` = VALUES(`academic_unit_id`);

SET FOREIGN_KEY_CHECKS = 1;
