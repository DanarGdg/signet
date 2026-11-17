-- ============================================================================
-- SIGNET - Migration & Pembaruan Master Admin & Manajemen Pengguna
-- File: database/migration_admin_overhaul.sql
--
-- Pembaruan ini mencakup:
-- 1. Normalisasi kolom service_category pada tabel staff (Admin Prodi, Admin Jurusan, Admin Keuangan)
-- 2. Pembuatan index performa pencarian akun & dropdown
-- 3. Akun pengujian terstandarisasi untuk semua peran (password: password123)
-- 4. Pemetaan admin prodi ke unit program studi
-- ============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. Pastikan kolom service_category memiliki tipe data yang memadai
-- ----------------------------------------------------------------------------
ALTER TABLE `staff`
    MODIFY COLUMN `service_category` VARCHAR(100) NULL DEFAULT 'Admin Prodi';

-- ----------------------------------------------------------------------------
-- 2. Normalisasi Data service_category yang Sudah Ada
-- ----------------------------------------------------------------------------
-- Menyeragamkan label peran internal Staff TU menjadi 3 jenis resmi:
-- - 'Admin Jurusan' (memiliki akses menu Jenis Dokumen)
-- - 'Admin Prodi'   (verifikasi & pengajuan tingkat program studi)
-- - 'Admin Keuangan'(verifikasi administrasi keuangan)
UPDATE `staff`
SET `service_category` = 'Admin Keuangan'
WHERE `service_category` LIKE '%Keuangan%';

UPDATE `staff`
SET `service_category` = 'Admin Jurusan'
WHERE `service_category` LIKE '%Jurusan%';

UPDATE `staff`
SET `service_category` = 'Admin Prodi'
WHERE `service_category` LIKE '%Prodi%'
   OR `service_category` IS NULL
   OR `service_category` = ''
   OR `service_category` NOT IN ('Admin Jurusan', 'Admin Keuangan');

-- ----------------------------------------------------------------------------
-- 3. Akun Pengguna Standar Siap Uji (Password: password123)
-- Hash BCrypt untuk 'password123': $2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa
-- ----------------------------------------------------------------------------

-- A. Akun Otentikasi (Tabel: users)
INSERT INTO `users` (`id`, `email`, `password`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
-- Master Admin
(900, 'admin@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'master_admin', 1, NOW(), NOW()),

-- Staff TU: Admin Prodi
(910, 'admin.prodi@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1, NOW(), NOW()),
(913, 'fajar.prodi@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1, NOW(), NOW()),

-- Staff TU: Admin Jurusan (bisa kelola Jenis Dokumen)
(911, 'admin.jurusan@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1, NOW(), NOW()),

-- Staff TU: Admin Keuangan
(912, 'admin.keuangan@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'staff_tu', 1, NOW(), NOW()),

-- Dosen Pengajar
(920, 'dosen.test@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'dosen', 1, NOW(), NOW()),

-- Mahasiswa
(930, 'mhs.test@politeknik.ac.id', '$2y$10$viMBaya3zaXaaCpLBJebPuJusVuZVOUAd8BFaGCd37q0DVfDMcJWa', 'mahasiswa', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
    `email`     = VALUES(`email`),
    `password`  = VALUES(`password`),
    `role`      = VALUES(`role`),
    `is_active` = VALUES(`is_active`);

-- B. Profil Master Admin (Tabel: admins)
INSERT INTO `admins` (`id`, `user_id`, `nip`, `name`, `phone`) VALUES
(900, 900, '198001012005011001', 'Aulia Rahma (Master Admin)', '081200000900')
ON DUPLICATE KEY UPDATE
    `nip`   = VALUES(`nip`),
    `name`  = VALUES(`name`),
    `phone` = VALUES(`phone`);

-- C. Profil Staff TU (Tabel: staff)
INSERT INTO `staff` (`id`, `user_id`, `nip`, `name`, `academic_unit_id`, `service_category`, `phone`) VALUES
-- Admin Prodi TI (Unit: Prodi Teknik Informatika / ID 2)
(910, 910, '199001012015011001', 'Rina Wulandari, S.Kom.', 2, 'Admin Prodi', '081200000910'),
-- Admin Prodi TRPL (Unit: Prodi TRPL / ID 3)
(913, 913, '199404042020011004', 'Fajar Nugroho, S.Kom.', 3, 'Admin Prodi', '081200000913'),
-- Admin Jurusan TIK (Unit: Jurusan TIK / ID 1)
(911, 911, '198802022014011002', 'Agus Setiawan, S.T.', 1, 'Admin Jurusan', '081200000911'),
-- Admin Keuangan TIK (Unit: Jurusan TIK / ID 1)
(912, 912, '199203032018012003', 'Maya Kartika, S.E.', 1, 'Admin Keuangan', '081200000912')
ON DUPLICATE KEY UPDATE
    `name`             = VALUES(`name`),
    `academic_unit_id` = VALUES(`academic_unit_id`),
    `service_category` = VALUES(`service_category`),
    `phone`            = VALUES(`phone`);

-- D. Profil Dosen (Tabel: lecturers)
INSERT INTO `lecturers` (`id`, `user_id`, `nip`, `nidn`, `name`, `academic_unit_id`, `position`, `phone`) VALUES
(920, 920, '198501012010121005', '0001018501', 'Dr. Budi Raharjo, M.Kom.', 1, 'Dosen Pengajar', '081200000920')
ON DUPLICATE KEY UPDATE
    `name`             = VALUES(`name`),
    `academic_unit_id` = VALUES(`academic_unit_id`),
    `position`         = VALUES(`position`),
    `phone`            = VALUES(`phone`);

-- Afiliasi Dosen ke Jurusan Utama
INSERT IGNORE INTO `lecturer_affiliations` (`lecturer_id`, `academic_unit_id`, `is_primary`) VALUES
(920, 1, 1);

-- E. Profil Mahasiswa (Tabel: students)
INSERT INTO `students` (`id`, `user_id`, `nim`, `name`, `academic_unit_id`, `semester`, `class_name`, `entry_year`, `phone`) VALUES
(930, 930, '4332301999', 'Aditya Pratama', 2, 5, '5C', 2024, '081200000930')
ON DUPLICATE KEY UPDATE
    `name`             = VALUES(`name`),
    `academic_unit_id` = VALUES(`academic_unit_id`),
    `semester`         = VALUES(`semester`),
    `class_name`       = VALUES(`class_name`),
    `phone`            = VALUES(`phone`);

-- ----------------------------------------------------------------------------
-- 4. Pemetaan Penanggung Jawab Admin Prodi ke Program Studi
-- ----------------------------------------------------------------------------
-- Memastikan prodi memiliki admin_user_id yang valid
UPDATE `academic_units` SET `admin_user_id` = 910 WHERE `id` = 2; -- Teknik Informatika -> Rina Wulandari
UPDATE `academic_units` SET `admin_user_id` = 913 WHERE `id` = 3; -- TRPL -> Fajar Nugroho
UPDATE `academic_units` SET `admin_user_id` = 910 WHERE `id` = 201; -- D4 Mesin -> Rina Wulandari

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- Selesai. Seluruh data pengguna dan pemetaan role telah diselaraskan.
-- Anda dapat langsung menguji login dengan kredensial:
--
-- 1. Master Admin   : admin@politeknik.ac.id         | password123
-- 2. Admin Jurusan  : admin.jurusan@politeknik.ac.id | password123  (Ada menu Jenis Dokumen)
-- 3. Admin Prodi    : admin.prodi@politeknik.ac.id   | password123  (Tanpa Jenis Dokumen)
-- 4. Admin Keuangan : admin.keuangan@politeknik.ac.id| password123  (Tanpa Jenis Dokumen)
-- 5. Dosen          : dosen.test@politeknik.ac.id    | password123
-- 6. Mahasiswa      : mhs.test@politeknik.ac.id      | password123
-- ============================================================================
